<?php

$url = getenv("DATABASE_URL");

if (!$url) {
    http_response_code(500);
    exit("No se encontró DATABASE_URL");
}

$db = parse_url($url);

$conexion = new mysqli(
    $db["host"],
    $db["user"],
    $db["pass"],
    ltrim($db["path"], "/"),
    $db["port"] ?? 3306
);

if ($conexion->connect_error) {
    http_response_code(500);
    exit("Error al conectar con la base de datos");
}

$conexion->set_charset("utf8mb4");

?>
