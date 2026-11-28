<?php

// Componente reutilizable de mensajes.
// $mensaje: texto del mensaje (se escapa con htmlspecialchars).
// $tipo: 'exito' | 'error' (por defecto 'exito'). El componente no hace nada si no hay $mensaje.

if (isset($mensaje) && trim((string) $mensaje) !== '') {   // no renderizar alerta vacía ni solo-espacios

    $tipo = isset($tipo) ? $tipo : 'exito';

    if ($tipo !== 'exito' && $tipo !== 'error') {
        $tipo = 'exito';
    }

?>

    <div class="alerta alerta-<?php echo $tipo; ?>" role="alert">
        <?php echo htmlspecialchars((string) $mensaje, ENT_QUOTES, 'UTF-8'); ?>
    </div>

<?php

}

?>
