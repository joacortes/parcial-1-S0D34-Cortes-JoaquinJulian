<?php

// Tarjeta de producto reutilizable.
// Requiere $producto y $base_url. Se incluye con require/include DENTRO del foreach
// (no require_once) para generar una tarjeta por cada producto.
//
// Campos (productos desde MariaDB): nombre, imagen, precio, id; marca_nombre; ranking_promedio (0 si no hay aprobados); destacado.
// Datos dinámicos escapados con htmlspecialchars(). Ya no hay compatibilidad con arrays estáticos (data/data.php eliminado).

$marcaCard = $producto['marca_nombre'] ?? '';
$rankingCard = $producto['ranking_promedio'] ?? 0;
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

// ranking numérico para estrellas (presentación; no altera datos). 0..5.
$rankingNum = (float) $rankingCard;
$rankingNum = max(0.0, min(5.0, $rankingNum));
$starsFull = (int) floor($rankingNum);
$starsFull = max(0, min(5, $starsFull));
$starsEmpty = 5 - $starsFull;
$rankingTexto = number_format($rankingNum, 1);
$destacadoCard = ((int) ($producto['destacado'] ?? 0)) === 1;

?>
<article class="producto<?php echo $destacadoCard ? ' producto-destacado' : ''; ?>">
    <div class="producto-media">
        <?php if ($destacadoCard): ?>
            <span class="producto-etiqueta">Destacado</span>
        <?php endif; ?>
        <img class="producto-imagen"
             src="<?php echo $e($base_url . '/assets/img/' . $producto['imagen']); ?>"
             alt="<?php echo $e($producto['nombre']); ?>"
             loading="lazy">
    </div>

    <div class="producto-contenido">
        <p class="producto-marca"><?php echo $e($marcaCard); ?></p>
        <h3 class="producto-nombre"><?php echo $e($producto['nombre']); ?></h3>

        <div class="producto-ranking" role="img" aria-label="Ranking <?php echo $e($rankingTexto); ?> de 5">
            <span class="producto-estrellas" aria-hidden="true"><?php
                echo str_repeat('<span class="star star-full">&#9733;</span>', $starsFull);
                echo str_repeat('<span class="star star-empty">&#9734;</span>', $starsEmpty);
            ?></span>
            <span class="producto-ranking-num"><?php echo $e($rankingTexto); ?>/5</span>
        </div>

        <p class="producto-precio">$<?php echo $e($producto['precio']); ?></p>

        <a class="producto-accion"
           href="<?php echo $e($base_url . '/producto.php?id=' . $producto['id']); ?>">Ver detalle</a>
    </div>
</article>
