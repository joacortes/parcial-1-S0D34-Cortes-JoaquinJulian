
<?php
require_once 'inc/header.php';
require_once 'inc/sidebar.php';
?>

<h1>Perfiles</h1>

<form>
    <label for="nombre">Nombre del perfil</label>
    <input type="text" id="nombre" required>

    <h3>Permisos</h3>
    <label><input type="checkbox">Productos</label>
    <label><input type="checkbox">Categorías</label>
    <label><input type="checkbox">Marcas</label>
    <label><input type="checkbox">Comentarios</label>
    <label><input type="checkbox">Usuarios</label>
    <label><input type="checkbox">Perfiles</label>
    <button type="submit">Guardar</button>
</form>

<h2>Perfiles existentes</h2>
<div class="table-responsive">
<table>
    <thead>
        <tr>
            <th>Nombre del perfil</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>Administrador</td>
            <td>Activo</td>
            <td>
                <button>Modificar</button>
                <button>Activar/Inactivar</button>
            </td>
        </tr>
        <tr>
            <td>Editor</td>
            <td>Activo</td>
            <td>
                <button>Modificar</button>
                <button>Activar/Inactivar</button>
            </td>
        </tr>
        <tr>
            <td>Moderador</td>
            <td>Inactivo</td>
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