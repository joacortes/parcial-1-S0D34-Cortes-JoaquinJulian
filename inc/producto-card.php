<?php

// Tarjeta de producto reutilizable.
// Requiere $producto y $base_url. Se incluye con require/include DENTRO del foreach
// (no require_once) para generar una tarjeta por cada producto.
//
// Compatibilidad de campos:
//   nombre      : $producto['nombre']
//   marca       : $producto['marca']  (arrays estáticos)  o  $producto['marca_nombre'] (MariaDB JOIN)
//   ranking     : $producto['ranking'] (arrays estáticos) o  $producto['ranking_promedio'] (MariaDB; 0 si no hay aprobados)
//   precio, imagen, id
// Datos dinámicos escapados con htmlspecialchars().

$marcaCard = $producto['marca'] ?? $producto['marca_nombre'] ?? '';
$rankingCard = $producto['ranking'] ?? $producto['ranking_promedio'] ?? 0;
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
