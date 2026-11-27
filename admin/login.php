<?php

// Login del panel (instancia 1: solo maquetado, sin autenticación real).
// No se usa un layout completo, pero sí el <head> compartido.

require_once __DIR__ . '/../config/config.php';

$titulo = 'Login';

?>
<!DOCTYPE html>
<html lang="es">

<?php require_once __DIR__ . '/inc/head.php'; ?>

<body>
    <main class="login">
        <h1>Ingresar al panel</h1>
        <form action="index.php" method="post">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required>

            <label for="password">Contraseña</label>
            <input type="password" id="password" name="password" required>

            <button type="submit">Ingresar</button>
        </form>

        <a href="registro.php">Registrarse</a>
    </main>
</body>
</html>
