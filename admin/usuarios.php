<?php
require_once 'inc/header.php';
require_once 'inc/sidebar.php';
?>
<h1>Usuarios</h1>

<!-- Instancia 1: solo maquetado; no autenticación ni ABM de usuarios (instancia 3). -->
<form method="post">
    <label for="nombre">Nombre</label>
    <input type="text" id="nombre" name="nombre" required>

    <label for="email">Email</label>
    <input type="email" id="email" name="email" required>

    <label for="password">Contraseña</label>
    <input type="password" id="password" name="password" required>

    <label for="perfil">Perfil</label>

    <select id="perfil" name="perfil">
        <option value="administrador">Administrador</option>
        <option value="editor">Editor</option>
    </select>

    <button type="submit">Guardar</button>
</form>
<div class="table-responsive">
<table>
    <thead>
        <tr>
            <th>Nombre</th>
            <th>Email</th>
            <th>Perfil</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>Administrador</td>
            <td>admin@cityfarmac.com</td>
            <td>Administrador</td>
            <td>Activo</td>
            <td>
                <button>Modificar</button>
                <button>Activar/Inactivar</button>
            </td>
        </tr>
    </tbody>
</table>
</div>

<?php
require_once 'inc/footer.php';
?>
