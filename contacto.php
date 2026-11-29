<?php

// Contacto (instancia 1 template). Formulario con validación HTML5.
// NO envío real, NO persistencia, NO email (envío de contacto fuera de alcance instancia 2).
// No se procesa POST (se eliminó el mensaje simulado); no se incluye alert.php sin mensaje.

require_once __DIR__ . '/inc/header.php';

?>

<h2>Contáctenos</h2>

<form method="post">
    <label for="nombre">Nombre</label>
    <input type="text" id="nombre" name="nombre" required>

    <label for="apellido">Apellido</label>
    <input type="text" id="apellido" name="apellido" required>

    <label for="email">Email</label>
    <input type="email" id="email" name="email" required>

    <label for="telefono">Teléfono</label>
    <input type="tel" id="telefono" name="telefono">

    <label for="area">Área</label>
    <select id="area" name="area" required>
        <option value=""> Seleccionar</option>
        <option value="ventas">Ventas</option>
        <option value="administracion">Administración</option>
        <option value="reclamos">Reclamos</option>
    </select>

    <label for="comentario">Comentario</label>
    <textarea id="comentario" name="comentario" required></textarea>

    <button type="submit">Enviar</button>
</form>

<?php

require_once 'inc/footer.php';

?>
