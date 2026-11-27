<?php

require_once 'data/data.php';
require_once 'inc/header.php';

?>

<section>
    <h2>Productos destacados</h2>
    <div class="productos">
        <?php

        $cantidadDestacados = 0;

        foreach($productos as $producto){
            if($producto['destacado'] == true &&
            $producto['activo'] == true &&
            $cantidadDestacados < 6){
                ?>
                <?php require __DIR__ . '/inc/producto-card.php'; ?>
                <?php
                $cantidadDestacados++;
            }
        }
        ?> 
    </div>
</section>

<?php

require_once 'inc/footer.php';

?>