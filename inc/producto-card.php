<?php

// Tarjeta de producto reutilizable.
// Requiere $producto y $base_url. Se incluye con require/include DENTRO del foreach
// (no require_once) para generar una tarjeta por cada producto.
//
// Campos (productos desde MariaDB): nombre, imagen, precio, id; marca_nombre; ranking_promedio (0 si no hay aprobados).
// Datos dinámicos escapados con htmlspecialchars(). Ya no hay compatibilidad con arrays estáticos (data/data.php eliminado).

$marcaCard = $producto['marca_nombre'] ?? '';
$rankingCard = $producto['ranking_promedio'] ?? 0;
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

?>
<article class="producto">
    <img src="<?php echo $e($base_url . '/assets/img/' . $producto['imagen']); ?>" alt="<?php echo $e($producto['nombre']); ?>">
    <h3><?php echo $e($producto['nombre']); ?></h3>
    <p>Marca: <?php echo $e($marcaCard); ?></p>
    <p>Precio: $<?php echo $e($producto['precio']); ?></p>
    <p>Ranking: <?php echo $e(round((float) $rankingCard, 1)); ?>/5</p>
    <a href="<?php echo $e($base_url . '/producto.php?id=' . $producto['id']); ?>">Ver producto</a>
</article>
