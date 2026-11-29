// assets/js/productos.js — vista previa dinámica de imagen en admin/productos.php. JS puro. Sin frameworks.
// No envía el formulario. No reemplaza la validación PHP del lado del servidor.
// DOM + addEventListener + evento 'change' + input.files + URL.createObjectURL + URL.revokeObjectURL.

document.addEventListener('DOMContentLoaded', function () {
    var input = document.getElementById('imagen');              // <input type="file" name="imagen">
    var preview = document.getElementById('vista-previa-imagen'); // <img> de vista previa
    var sinImagen = document.getElementById('sin-imagen');      // mensaje "Sin imagen seleccionada"

    if (!input || !preview) {
        return;   // si la vista no tiene el formulario/imagen, no hacer nada
    }

    var originalSrc = preview.getAttribute('src') || '';   // imagen actual (modificación) o '' (alta)
    var hayOriginal = originalSrc !== '';                  // si hay imagen original para restaurar
    var objectUrl = null;                                   // URL temporal creada con createObjectURL

    // mostrar una imagen (src) y ocultar "sin imagen"
    function mostrar(src) {
        preview.setAttribute('src', src);
        preview.hidden = false;
        if (sinImagen) { sinImagen.hidden = true; }
    }

    // ocultar imagen y mostrar "sin imagen seleccionada"
    function ocultar() {
        preview.setAttribute('src', '');
        preview.hidden = true;
        if (sinImagen) { sinImagen.hidden = false; }
    }

    // liberar la URL temporal anterior para no acumular memoria
    function revocarTemporal() {
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }
    }

    // selección limpiada: restaurar la imagen original si la hay; si no, estado sin imagen
    function restaurar() {
        revocarTemporal();
        if (hayOriginal) {
            mostrar(originalSrc);
        } else {
            ocultar();
        }
    }

    // evento change del <input type="file"> (no dispara envío del formulario)
    input.addEventListener('change', function () {
        var file = (input.files && input.files.length > 0) ? input.files[0] : null;

        if (!file) {
            restaurar();   // selección vacía
            return;
        }

        // mostrar inmediatamente el archivo local seleccionado, sin recargar ni enviar
        revocarTemporal();                       // revocar URL anterior
        objectUrl = URL.createObjectURL(file);   // URL temporal (blob:) del File
        mostrar(objectUrl);
    });
});
