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
    <img src="<?php echo $e($base_url . '/assets/img/' . $producto['imagen']); ?>" alt="<?php echo $e($producto['nombre']); ?>">

    <h2><?php echo $e($producto['nombre']); ?></h2>
    <p><?php echo $e($producto['descripcion']); ?></p>
    <?php if ($producto['modelo'] !== null && $producto['modelo'] !== ''): ?>
        <p>Modelo: <?php echo $e($producto['modelo']); ?></p>
    <?php endif; ?>
    <p>Marca: <?php echo $e($producto['marca_nombre']); ?></p>
    <p>Categoría: <?php echo $e($producto['categoria_padre_nombre'] ?? $producto['categoria_nombre']); ?></p>
    <?php if ($producto['categoria_padre_nombre'] !== null): ?>
        <p>Subcategoría: <?php echo $e($producto['categoria_nombre']); ?></p>
    <?php endif; ?>
    <p>Precio: $<?php echo $e($producto['precio']); ?></p>
    <p>Ranking: <?php echo $e(round((float) $producto['ranking_promedio'], 1)); ?>/5
        (<?php echo (int) $producto['comentarios_aprobados']; ?> comentarios aprobados)</p>
</article>

<p><a href="<?php echo $e($base_url . '/productos.php'); ?>">Volver al catálogo</a></p>

<h3>Comentarios aprobados</h3>
<?php if ($errorComentarios): ?>
    <p>No se pudieron cargar los comentarios. Intentá nuevamente más tarde.</p>   <!-- error al recuperar comentarios; no es "no hay"; sin info técnica -->
<?php elseif (empty($comentarios)): ?>
    <p>No hay comentarios aprobados.</p>
<?php else: foreach ($comentarios as $comentario): ?>
    <article class="comentario">
        <p><?php echo $e($comentario['comentario']); ?></p>
        <p>Ranking: <?php echo (int) $comentario['ranking']; ?>/5</p>
        <small><?php echo $e($comentario['fecha_creacion']); ?></small>
        <!-- no se muestra IP ni información personal innecesaria -->
    </article>
<?php endforeach; endif; ?>

<!-- Formulario de comentario (maquetado instancia 1); NO se envía ni persiste (fuera de alcance instancia 2) -->
<form>
    <label for="email">Email</label>
    <input type="email" id="email" name="email" required>

    <label for="comentario">Comentario</label>
    <textarea name="comentario" id="comentario" required></textarea>

    <label for="ranking">Valoración</label>
    <input type="number" id="ranking" name="ranking" min="1" max="5" required>
    <button type="submit">Enviar comentario</button>
</form>

<?php endif; ?>

<?php require_once __DIR__ . '/inc/footer.php'; ?>
