<?php

// Tarjeta de producto reutilizable.
// Requiere $producto y $base_url. Se incluye con require/include DENTRO del foreach
// (no require_once) para generar una tarjeta por cada producto.

?>
<article class="producto">
    <img src="<?php echo $base_url; ?>/assets/img/<?php echo $producto['imagen']; ?>" alt="<?php echo $producto['nombre']; ?>">
    <h3><?php echo $producto['nombre']; ?></h3>
    <p>Marca: <?php echo $producto['marca']; ?></p>
    <p>Precio: $<?php echo $producto['precio']; ?></p>
    <p>Ranking: <?php echo $producto['ranking']; ?>/5</p>
    <a href="<?php echo $base_url; ?>/producto.php?id=<?php echo $producto['id']; ?>">Ver producto</a>
</article>
