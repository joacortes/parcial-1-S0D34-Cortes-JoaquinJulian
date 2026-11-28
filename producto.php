<?php

// Detalle dinámico (instancia 2): producto desde MariaDB vía Producto; comentarios aprobados vía Comentario.
// No se escribe SQL aquí. data/data.php NO se usa (no se elimina del repo). No public submission de comentarios.
// SEGURIDAD: validar + resolver ANTES de renderizar el header (no se emite salida previa) para poder enviar http_response_code(404).
// PRODUCTO inexistente/id inválido/no visible -> 404 real. ERROR de BD -> NO 404 (se informa), sin info técnica.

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

$producto = null;
$comentarios = [];
$errorBD = false;

try {
    $productoModel = new Producto();                 // database() puede lanzar RuntimeException
    if ($id !== null) {
        $producto = $productoModel->obtenerVisiblePorId($id);   // null si inexistente o NO visible
    }
} catch (PDOException $e) { $errorBD = true; }       // error de BD, no "no encontrado"
  catch (RuntimeException $e) { $errorBD = true; }   // incluye conexión; no se expone info técnica

// ---- 404 real ANTES de cualquier salida/header ----
if (!$errorBD && $producto === null) {
    http_response_code(404);
    require_once __DIR__ . '/404.php';
    exit;
}

// comentarios aprobados (solo si el producto es visible); error aquí NO es 404
if (!$errorBD) {
    try {
        $comentarioModel = new Comentario();
        $comentarios = $comentarioModel->obtenerAprobadosPorProducto((int) $producto['id']);
    } catch (PDOException $e) { $comentarios = []; }
      catch (RuntimeException $e) { $comentarios = []; }
}

$base = (isset($GLOBALS['base_url']) ? $GLOBALS['base_url'] : '');
// require config para $base_url (header también lo hace; aquí para construir rutas antes)
require_once __DIR__ . '/config/config.php';
$base_url = isset($base_url) ? $base_url : '';

require_once __DIR__ . '/inc/header.php';

$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

?>

<?php if ($errorBD): ?>

    <h2>No se pudo cargar el producto.</h2>
    <p>Ocurrió un error al acceder a los datos. Intentá nuevamente más tarde.</p>   <!-- error de BD, no 404; sin info técnica -->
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
<?php if (empty($comentarios)): ?>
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
