<?php

// Detalle dinámico (instancia 2): producto desde MariaDB vía Producto; comentarios aprobados vía Comentario.
// No se escribe SQL aquí. Datos desde MariaDB (data/data.php eliminado). No public submission de comentarios.
// Toda la validación + resolución ocurre ANTES de renderizar el header (no se emite salida previa):
//   - id ausente/id inválido -> HTTP 404 ANTES de instanciar Producto o conectar a MariaDB.
//   - producto inexistente o NO visible -> HTTP 404.
//   - error de BD (producto) -> HTTP 500, NO 404.
//   - error al recuperar comentarios aprobados -> $errorComentarios + HTTP 500, distinto de "no hay comentarios".
// Sin info técnica/credenciales/trazas.

require_once __DIR__ . '/modelos/Producto.php';
require_once __DIR__ . '/modelos/Comentario.php';

// id estricto (sin cast silencioso; arrays/no-numéricos/negativos/overflow/'' -> null)
function idValidoDetalle($valor): ?int
{
    if ($valor === null || is_array($valor) || is_bool($valor)) return null;
    if (!is_int($valor) && !is_string($valor)) return null;
    $n = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $n === false ? null : $n;
}

$id = idValidoDetalle($_GET['id'] ?? null);

// ---- HTTP 404 ANTES de instanciar Producto o conectar a MariaDB ----
if ($id === null) {
    http_response_code(404);
    require_once __DIR__ . '/404.php';
    exit;
}

$producto = null;
$comentarios = [];
$errorBD = false;
$errorComentarios = false;

try {
    $productoModel = new Producto();                 // aquí recién se instancia + se conecta (database())
    $producto = $productoModel->obtenerVisiblePorId($id);   // null si inexistente o NO visible
} catch (PDOException $e) { $errorBD = true; }       // error de BD, no "no encontrado"
  catch (RuntimeException $e) { $errorBD = true; }   // incluye conexión; no se expone info técnica

// ---- error de BD: HTTP 500, NO 404 ----
if ($errorBD) {
    http_response_code(500);
} elseif ($producto === null) {
    // ---- producto inexistente o no visible: HTTP 404 ----
    http_response_code(404);
    require_once __DIR__ . '/404.php';
    exit;
} else {
    // comentarios aprobados (producto visible); error aquí NO es 404 y se DISTINGUE de "no hay comentarios"
    try {
        $comentarioModel = new Comentario();
        $comentarios = $comentarioModel->obtenerAprobadosPorProducto((int) $producto['id']);
    } catch (PDOException $e) { $errorComentarios = true; $comentarios = []; }
      catch (RuntimeException $e) { $errorComentarios = true; $comentarios = []; }

    if ($errorComentarios) { http_response_code(500); }   // HTTP 500 por error al recuperar comentarios
}

// $base_url (config; header también lo hace)
require_once __DIR__ . '/config/config.php';
$base_url = isset($base_url) ? $base_url : '';

// ---- header recién ahora (código HTTP ya fijado) ----
require_once __DIR__ . '/inc/header.php';

$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

?>

<?php if ($errorBD): ?>

    <h2>No se pudo cargar el producto.</h2>
    <p>Ocurrió un error al acceder a los datos. Intentá nuevamente más tarde.</p>   <!-- error de BD; no 404; sin info técnica -->
    <a href="<?php echo $e($base_url . '/productos.php'); ?>">Volver al catálogo</a>

<?php else: ?>

<article class="detalle-producto">
    <div class="detalle-media">
        <?php if (((int) ($producto['destacado'] ?? 0)) === 1): ?>
            <span class="producto-etiqueta">Destacado</span>
        <?php endif; ?>
        <img class="detalle-imagen" src="<?php echo $e($base_url . '/assets/img/' . $producto['imagen']); ?>" alt="<?php echo $e($producto['nombre']); ?>">
    </div>

    <div class="detalle-info">
        <p class="producto-marca">Marca: <?php echo $e($producto['marca_nombre']); ?></p>
        <h2 class="producto-nombre"><?php echo $e($producto['nombre']); ?></h2>

        <p class="detalle-precio">Precio: $<?php echo $e($producto['precio']); ?></p>

        <?php
            $rankingNum = max(0.0, min(5.0, (float) $producto['ranking_promedio']));
            $starsFull = max(0, min(5, (int) floor($rankingNum)));
            $starsEmpty = 5 - $starsFull;
            $rankingTexto = number_format($rankingNum, 1);
        ?>
        <div class="producto-ranking" role="img" aria-label="Ranking <?php echo $e($rankingTexto); ?> de 5">
            <span class="producto-estrellas" aria-hidden="true"><?php
                echo str_repeat('<span class="star star-full">&#9733;</span>', $starsFull);
                echo str_repeat('<span class="star star-empty">&#9734;</span>', $starsEmpty);
            ?></span>
            <span class="producto-ranking-num"><?php echo $e($rankingTexto); ?>/5</span>
            (<?php echo (int) $producto['comentarios_aprobados']; ?> comentarios aprobados)
        </div>

        <div class="detalle-descripcion">
            <h3>Descripción</h3>
            <p><?php echo $e($producto['descripcion']); ?></p>
        </div>

        <dl class="producto-caracteristicas">
            <?php if ($producto['modelo'] !== null && $producto['modelo'] !== ''): ?>
                <dt>Modelo</dt><dd><?php echo $e($producto['modelo']); ?></dd>
            <?php endif; ?>
            <dt>Marca</dt><dd><?php echo $e($producto['marca_nombre']); ?></dd>
            <dt>Categoría</dt><dd><?php echo $e($producto['categoria_padre_nombre'] ?? $producto['categoria_nombre']); ?></dd>
            <?php if ($producto['categoria_padre_nombre'] !== null): ?>
                <dt>Subcategoría</dt><dd><?php echo $e($producto['categoria_nombre']); ?></dd>
            <?php endif; ?>
        </dl>

        <a class="estado-boton estado-boton-secundario" href="<?php echo $e($base_url . '/productos.php'); ?>">Volver al catálogo</a>
    </div>
</article>

<section class="comentarios">
    <h3>Comentarios aprobados</h3>
    <?php if ($errorComentarios): ?>
        <p class="catalogo-vacio">No se pudieron cargar los comentarios. Intentá nuevamente más tarde.</p>   <!-- error al recuperar comentarios; no es "no hay"; sin info técnica -->
    <?php elseif (empty($comentarios)): ?>
        <p class="catalogo-vacio">No hay comentarios aprobados.</p>
    <?php else: foreach ($comentarios as $comentario): ?>
        <article class="comentario">
            <p><?php echo $e($comentario['comentario']); ?></p>
            <?php
                $cRank = max(0, min(5, (int) $comentario['ranking']));
                $cFull = $cRank; $cEmpty = 5 - $cRank;
            ?>
            <div class="producto-ranking" role="img" aria-label="Ranking <?php echo (int) $comentario['ranking']; ?> de 5">
                <span class="producto-estrellas" aria-hidden="true"><?php
                    echo str_repeat('<span class="star star-full">&#9733;</span>', $cFull);
                    echo str_repeat('<span class="star star-empty">&#9734;</span>', $cEmpty);
                ?></span>
                <span class="producto-ranking-num"><?php echo (int) $comentario['ranking']; ?>/5</span>
            </div>
            <small><?php echo $e($comentario['fecha_creacion']); ?></small>
            <!-- no se muestra IP ni información personal innecesaria -->
        </article>
    <?php endforeach; endif; ?>

    <!-- Formulario de comentario (maquetado instancia 1); NO se envía ni persiste (fuera de alcance instancia 2) -->
    <form class="comentario-form form-moderna">
        <h4>Dejá un comentario</h4>
        <div class="filtro-campo">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required>
        </div>

        <div class="filtro-campo">
            <label for="comentario">Comentario</label>
            <textarea name="comentario" id="comentario" required></textarea>
        </div>

        <div class="filtro-campo">
            <label for="ranking">Valoración</label>
            <input type="number" id="ranking" name="ranking" min="1" max="5" required>
        </div>
        <button type="submit" class="aplicar-filtros">Enviar comentario</button>
    </form>
</section>

<?php endif; ?>

<?php require_once __DIR__ . '/inc/footer.php'; ?>
