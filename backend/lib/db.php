<?php
declare(strict_types=1);

function obtenerConexion(): PDO
{
    static $conexion = null;

    if ($conexion instanceof PDO) {
        return $conexion;
    }

    $host = (string) getenv('DB_HOST');
    $nombre = (string) getenv('DB_NAME');
    $usuario = (string) getenv('DB_USER');
    $contrasena = (string) getenv('DB_PASSWORD');

    if ($host === '' || $nombre === '' || $usuario === '' || $contrasena === '') {
        throw new RuntimeException('La conexión de MariaDB no está configurada.');
    }

    $dsn = "mysql:host={$host};dbname={$nombre};charset=utf8mb4";
    $conexion = new PDO($dsn, $usuario, $contrasena, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $conexion;
}
