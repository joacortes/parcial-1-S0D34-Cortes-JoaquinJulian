<?php

// config/database.php
// Conexión centralizada a la base de datos mediante PDO.
// Reutilizable desde las futuras clases/modelos. No toca config/config.php.

// Devuelve siempre la misma conexión PDO (una sola conexión por petición).
function database(): PDO
{
    static $pdo = null;

    // Si ya conectamos en esta petición, reutilizamos la conexión.
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    // Configuración local de XAMPP (MariaDB 10.4).
    $host     = 'localhost';        // servidor
    $port     = 3306;               // puerto por defecto de MariaDB
    $dbname   = 'city_farmac';      // base de datos
    $user     = 'root';             // usuario por defecto de XAMPP
    $password = '';                 // contraseña vacía en XAMPP
    $charset  = 'utf8mb4';          // codificación (tildes, eñes, etc.)

    // DSN: cadena de conexión (Data Source Name).
    $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset}";

    // Opciones de configuración de PDO.
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // errores -> PDOException
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // fetch devuelve arrays asociativos
        PDO::ATTR_EMULATE_PREPARES   => false,                   // sentencias preparadas reales
    ];

    try {
        // new PDO(DSN, usuario, contraseña, opciones)
        $pdo = new PDO($dsn, $user, $password, $options);
    } catch (PDOException $e) {
        // No se expone información técnica ni sensible al usuario final.
        // (Opcional: error_log(...) al log del servidor, no a la pantalla.)
        throw new RuntimeException('No se pudo conectar con la base de datos.');
    }

    return $pdo;
}
