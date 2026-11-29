<?php

http_response_code(404);

require_once 'inc/header.php';

?>

<section class="estado-error">
    <span class="estado-codigo">404</span>
    <h2>Página no encontrada</h2>
    <p>La página que estás buscando no existe o no está disponible.</p>
    <div class="estado-acciones">
        <a class="estado-boton" href="<?php echo $base_url; ?>/index.php">Volver al inicio</a>
        <a class="estado-boton estado-boton-secundario" href="<?php echo $base_url; ?>/productos.php">Ver catálogo</a>
    </div>
</section>

<?php

require_once 'inc/footer.php';

?>