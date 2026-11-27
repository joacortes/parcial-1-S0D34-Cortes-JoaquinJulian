<?php

// inc/imagenes.php — procesamiento reutilizable de subida de imágenes de producto.
// PHP puro. Sin frameworks. Solo JPEG/PNG/WebP, MIME real (finfo), máx 2 MB, nombres seguros.
// Valida otros campos ANTES (en la vista); CSRF ANTES (en la vista). No guarda SQL. No borra originales.

const IMAGEN_MAX_BYTES = 2097152;   // 2 MB

// MIME real permitido => extensión segura (no se usa la extensión original ni $_FILES['type'])
const IMAGEN_MIME_EXT = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

/*
 * procesarImagen(array $archivo, string $directorio): array
 *   $archivo: un elemento $_FILES['imagen'] (name,type,tmp_name,error,size).
 * Devuelve [bool $ok, string|null $nombre, string|null $error, string|null $creado].
 *   - $nombre: nombre único seguro guardado en $directorio (solo nombre de archivo, sin ruta).
 *   - $creado: ruta absoluta del archivo recién creado (para @unlink si falla la BD).
 * No mueve nada si la validación falla. move_uploaded_file() solo para archivos subidos por HTTP.
 */
function procesarImagen(array $archivo, string $directorio): array
{
    // ---- estructura de $_FILES ----
    $requeridas = ['name', 'type', 'tmp_name', 'error', 'size'];
    foreach ($requeridas as $k) {
        if (!array_key_exists($k, $archivo)) {
            return [false, null, 'Estructura de archivo inválida.', null];
        }
    }
    if (is_array($archivo['name']) || is_array($archivo['tmp_name']) || is_array($archivo['error']) || is_array($archivo['size'])) {
        return [false, null, 'Estructura de archivo inválida.', null];
    }

    // ---- códigos UPLOAD_ERR_* ----
    $error = $archivo['error'];
    if ($error !== UPLOAD_ERR_OK) {
        return [false, null, mensajeUploadErr((int) $error), null];
    }

    // ---- subida válida ----
    $tmp = $archivo['tmp_name'];
    if (!is_string($tmp) || $tmp === '' || !is_uploaded_file($tmp)) {
        return [false, null, 'Archivo de imagen no válido.', null];
    }

    // ---- tamaño <= 2 MB (no confiar solo en lo que envía el navegador) ----
    $size = (int) $archivo['size'];
    $real = @filesize($tmp);
    $size = ($real !== false) ? $real : $size;   // tamaño real del temporal
    if ($size <= 0) {
        return [false, null, 'La imagen está vacía.', null];
    }
    if ($size > IMAGEN_MAX_BYTES) {
        return [false, null, 'La imagen supera el tamaño máximo de 2 MB.', null];
    }

    // ---- MIME REAL con finfo (no la extensión ni $_FILES['type']) ----
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $tmp) : false;
    if ($finfo) { finfo_close($finfo); }

    if ($mime === false || !isset(IMAGEN_MIME_EXT[$mime])) {
        return [false, null, 'Formato de imagen no permitido. Solo JPEG, PNG o WebP.', null];
    }

    // ---- verificar que sea una imagen válida (no solo MIME declarado) ----
    $info = @getimagesize($tmp);
    if ($info === false) {
        return [false, null, 'El archivo no es una imagen válida.', null];
    }
    $tiposValidos = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
    if (!isset($info[2]) || !in_array($info[2], $tiposValidos, true)) {
        return [false, null, 'Formato de imagen no permitido. Solo JPEG, PNG o WebP.', null];
    }

    // ---- nombre único y seguro (no el nombre original; sin rutas; extensión de MIME) ----
    $ext = IMAGEN_MIME_EXT[$mime];
    $nombre = bin2hex(random_bytes(16)) . '.' . $ext;

    $destino = rtrim($directorio, '/\\') . DIRECTORY_SEPARATOR . $nombre;

    // ---- mover el archivo subido ----
    if (!@move_uploaded_file($tmp, $destino)) {
        return [false, null, 'No se pudo guardar la imagen en el servidor.', null];
    }

    // no ejecutable: permisos de solo lectura si el SO lo permite
    @chmod($destino, 0644);

    return [true, $nombre, null, $destino];
}

// mensajes para los códigos UPLOAD_ERR_* de PHP
function mensajeUploadErr(int $error): string
{
    switch ($error) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return 'La imagen supera el tamaño máximo permitido (2 MB).';
        case UPLOAD_ERR_PARTIAL:
            return 'La imagen se subió de forma incompleta.';
        case UPLOAD_ERR_NO_FILE:
            return 'No se seleccionó ninguna imagen.';
        case UPLOAD_ERR_NO_TMP_DIR:
            return 'Falta el directorio temporal del servidor.';
        case UPLOAD_ERR_CANT_WRITE:
            return 'No se pudo escribir la imagen en el servidor.';
        case UPLOAD_ERR_EXTENSION:
            return 'La subida fue detenida por una extensión de PHP.';
        default:
            return 'Error al subir la imagen.';
    }
}
