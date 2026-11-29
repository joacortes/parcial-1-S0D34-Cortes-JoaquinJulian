<?php

// Contacto (instancia 1 template). Formulario con validación HTML5.
// NO envío real, NO persistencia, NO email (envío de contacto fuera de alcance instancia 2).
// No se procesa POST (se eliminó el mensaje simulado); no se incluye alert.php sin mensaje.

require_once __DIR__ . '/inc/header.php';

?>

<section class="form-card">
    <span class="form-eyebrow">City Farmac</span>
    <h2>Contáctenos</h2>
    <p>Dejanos tu consulta. (Formulario visual; no se envía ni persiste.)</p>

    <form method="post" class="form-moderna">
        <div class="form-row">
            <div class="filtro-campo">
                <label for="nombre">Nombre</label>
                <input type="text" id="nombre" name="nombre" required>
            </div>
            <div class="filtro-campo">
                <label for="apellido">Apellido</label>
                <input type="text" id="apellido" name="apellido" required>
            </div>
        </div>

        <div class="filtro-campo">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required>
        </div>

        <div class="filtro-campo">
            <label for="telefono">Teléfono</label>
            <input type="tel" id="telefono" name="telefono">
        </div>

        <div class="filtro-campo">
            <label for="area">Área</label>
            <select id="area" name="area" required>
                <option value=""> Seleccionar</option>
                <option value="ventas">Ventas</option>
                <option value="administracion">Administración</option>
                <option value="reclamos">Reclamos</option>
            </select>
        </div>

        <div class="filtro-campo">
            <label for="comentario">Comentario</label>
            <textarea id="comentario" name="comentario" required></textarea>
        </div>

        <button type="submit" class="aplicar-filtros">Enviar</button>
    </form>
</section>

<?php

require_once 'inc/footer.php';

?>
