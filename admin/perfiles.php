
<?php
require_once 'inc/header.php';
require_once 'inc/sidebar.php';
?>

<h1>Perfiles</h1>

<!-- Instancia 1: solo maquetado; no permisos reales ni persistencia (instancia 3). -->
<form method="post">
    <label for="nombre">Nombre del perfil</label>
    <input type="text" id="nombre" name="nombre" required>

    <h3>Permisos</h3>
    <label><input type="checkbox" name="secciones[]" value="productos">Productos</label>
    <label><input type="checkbox" name="secciones[]" value="categorias">Categorías</label>
    <label><input type="checkbox" name="secciones[]" value="marcas">Marcas</label>
    <label><input type="checkbox" name="secciones[]" value="comentarios">Comentarios</label>
    <label><input type="checkbox" name="secciones[]" value="usuarios">Usuarios</label>
    <label><input type="checkbox" name="secciones[]" value="perfiles">Perfiles</label>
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