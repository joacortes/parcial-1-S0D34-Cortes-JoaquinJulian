<?php

// Componente compartido: <head> del panel de administración.
// Requiere $base_url (definido en config/config.php). $titulo es opcional.

if (!isset($titulo)) {
    $titulo = 'Administración - City Farmac';
}

?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $titulo; ?></title>
    <link rel="stylesheet" href="<?php echo $base_url; ?>/assets/css/styles.css">
</head>
