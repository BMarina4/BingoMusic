<?php
declare(strict_types=1);

function db(): PDO
{
    static $conexion = null;
    if ($conexion instanceof PDO) {
        return $conexion;
    }

    $host = getenv('DB_HOST') ?: 'mariadb';
    $nombre = getenv('DB_NAME') ?: 'bingo';
    $usuario = getenv('DB_USER') ?: '';
    $clave = getenv('DB_PASSWORD') ?: '';
    if ($clave === '') {
        throw new ErrorApi(503, 'db_not_configured', 'La base de datos no está configurada');
    }

    try {
        $conexion = new PDO(
            "mysql:host=$host;dbname=$nombre;charset=utf8mb4",
            $usuario,
            $clave,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    } catch (PDOException $error) {
        error_log('[bingo] MariaDB: ' . $error->getMessage());
        throw new ErrorApi(503, 'db_unavailable', 'La base de datos no está disponible');
    }

    return $conexion;
}
