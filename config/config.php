<?php

// config/config.php — ruta base dinámica ($base_url). NO se hardcodea ningún nombre de carpeta.
// Funciona en Windows y Linux, con o sin barra final en DOCUMENT_ROOT, instalado en la raíz del
// servidor o en una subcarpeta, y con virtual hosts de Laragon (DOCUMENT_ROOT == carpeta del proyecto).
// Usa __DIR__ (ruta real del archivo) + $_SERVER['DOCUMENT_ROOT'].

// Normaliza separadores ('\' -> '/') y quita la barra final. (Comparación case-insensitive en Windows se hace con stripos.)
function normalizarRuta(string $ruta): string
{
    $ruta = str_replace('\\', '/', $ruta);
    return rtrim($ruta, '/');
}

// Calcula $base_url. Puro (no toca superglobales): testeable con rutas simuladas Windows/Linux.
//   $rutaProyecto: ruta absoluta real del proyecto (dirname(__DIR__)).
//   $rutaServidor: DOCUMENT_ROOT normalizado ('' si vacío; sin barra final).
//   $windows: comparación de rutas. null -> autodetectar por DIRECTORY_SEPARATOR.
// Comparación INSENSIBLE a mayúsculas/minúsculas en Windows; SENSIBLE en Linux.
// Devuelve '' si proyecto == DOCUMENT_ROOT (raíz / virtual host) o si NO pertenece al DOCUMENT_ROOT; si no, '/subcarpeta'.
function calcularBaseUrl(string $rutaProyecto, string $rutaServidor, ?bool $windows = null): string
{
    $rutaProyecto = normalizarRuta($rutaProyecto);
    $rutaServidor = normalizarRuta($rutaServidor);
    $windows = $windows ?? (DIRECTORY_SEPARATOR === '\\');   // Windows insensible; Linux sensible

    // instalación directamente en la raíz del servidor, o virtual host cuyo DOCUMENT_ROOT es el propio proyecto
    if ($rutaServidor === '' || mismaRuta($rutaProyecto, $rutaServidor, $windows)) {
        return '';
    }

    // ¿el proyecto está REALMENTE dentro del DOCUMENT_ROOT?
    // prefijo con separador al final evita coincidencias parciales de nombres (ej. '/www/a' vs '/www/ab').
    // no es un reemplazo ciego; prefijo según sensibilidad del SO.
    $prefijo = $rutaServidor . '/';

    $enRaiz = $windows ? (stripos($rutaProyecto, $prefijo) === 0) : (strpos($rutaProyecto, $prefijo) === 0);

    if ($enRaiz) {
        $base = substr($rutaProyecto, strlen($prefijo));   // lo que sigue a DOCUMENT_ROOT/
        $base = trim($base, '/');
        return $base === '' ? '' : '/' . $base;            // '' o '/subcarpeta', sin barra final
    }

    // la ruta del proyecto NO pertenece al DOCUMENT_ROOT: no reemplazar nada; base segura ''
    return '';
}

// comparación de rutas exactas: insensible en Windows (strcasecmp), sensible en Linux
function mismaRuta(string $a, string $b, bool $windows): bool
{
    return $windows ? (strcasecmp($a, $b) === 0) : ($a === $b);
}

// --- ruta real del proyecto (este archivo está en <proyecto>/config/config.php) ---
$rutaProyecto = normalizarRuta((string) (realpath(dirname(__DIR__)) ?: dirname(__DIR__)));

// --- raíz web; contempla vacío y barra final; case no sensible; resuelve symlinks si es posible ---
$documentRootCrudo = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '');
$documentRootReal = realpath($documentRootCrudo);
$rutaServidor = normalizarRuta((string) ($documentRootReal !== false ? $documentRootReal : $documentRootCrudo));

$base_url = calcularBaseUrl($rutaProyecto, $rutaServidor);
