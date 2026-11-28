<?php

// Home dinámico (instancia 2): productos desde MariaDB vía clase Producto.
// No se escribe SQL aquí. Sin SQL en la vista. data/data.php no se elimina (otras vistas), pero home ya no lo usa.

require_once __DIR__ . '/inc/header.php';
require_once __DIR__ . '/modelos/Producto.php';

$productos = [];

try {
    $producto = new Producto();
    $productos = $producto->obtenerParaInicio();   // hasta 6 visibles, al azar (Tarea 22)
} catch (PDOException $e) {
    $productos = [];                               // no se expone información técnica
} catch (RuntimeException $e) {
    $productos = [];                               // incluye conexión (database()) ; no se expone
}

?>

<section>
    <h2>Productos destacados</h2>
    <div class="productos">
        <?php if (empty($productos)): ?>
            <p>No hay productos para mostrar.</p>
        <?php else: foreach ($productos as $producto): ?>
            <?php require __DIR__ . '/inc/producto-card.php'; ?>   <!-- require, NO require_once -->
        <?php endforeach; endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/inc/footer.php'; ?>
