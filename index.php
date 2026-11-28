<?php

// Home dinámico (instancia 2): productos desde MariaDB vía clase Producto.
// No se escribe SQL aquí. Sin SQL en la vista. data/data.php no se elimina, pero home no lo usa.
// Lógica ANTES de renderizar el header para poder fijar el código HTTP (500) sin salida previa.
// $errorBD distingue ERROR de conexión/consulta de LISTADO VACÍO (no hay productos visibles).
// Criterio de selección aleatoria NO modificado (Producto::obtenerParaInicio).

require_once __DIR__ . '/modelos/Producto.php';

$productos = [];
$errorBD = false;

try {
    $producto = new Producto();
    $productos = $producto->obtenerParaInicio();   // hasta 6 visibles, al azar (sin cambios)
} catch (PDOException $e) { $errorBD = true; }      // no se expone información técnica
  catch (RuntimeException $e) { $errorBD = true; }  // incluye conexión (database())

// HTTP 500 ANTES de renderizar cualquier salida
if ($errorBD) { http_response_code(500); }

require_once __DIR__ . '/inc/header.php';

?>

<section>
    <h2>Productos destacados</h2>
    <div class="productos">
        <?php if ($errorBD): ?>
            <p>Ocurrió un error al cargar los productos. Intentá nuevamente más tarde.</p>   <!-- error BD, distinto de vacío; sin info técnica -->
        <?php elseif (empty($productos)): ?>
            <p>No hay productos para mostrar.</p>                                            <!-- listado sin productos visibles -->
        <?php else: foreach ($productos as $producto): ?>
            <?php require __DIR__ . '/inc/producto-card.php'; ?>   <!-- require, NO require_once -->
        <?php endforeach; endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/inc/footer.php'; ?>
