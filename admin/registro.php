<?php

// Registro del panel (instancia 1: solo maquetado, sin registro real ni permisos).
// Reutiliza el layout del panel de administración.

$titulo = 'Registro';

require_once __DIR__ . '/inc/header.php';
require_once __DIR__ . '/inc/sidebar.php';

?>

<h1>Registro</h1>

<form action="login.php" method="post">
    <label for="nombre">Nombre</label>
    <input type="text" id="nombre" name="nombre" required>

    <label for="email">Email</label>
    <input type="email" id="email" name="email" required>

    <label for="password">Contraseña</label>
    <input type="password" id="password" name="password" required>

    <label for="confirmacion">Confirmar contraseña</label>
    <input type="password" id="confirmacion" name="confirmacion" required>

    <button type="submit">Registrarse</button>
</form>

<p><a href="login.php">Volver a iniciar sesión</a></p>

<?php require_once __DIR__ . '/inc/footer.php'; ?>
