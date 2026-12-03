<?php
// Conexion centralizada a Aiven PostgreSQL mediante variables de entorno.
$host = getenv('AIVEN_HOST') ?: '';
$puerto = (int) (getenv('AIVEN_PORT') ?: 0);
$usuario = getenv('AIVEN_USER') ?: '';
$password = getenv('AIVEN_PASSWORD') ?: '';
$base_datos = getenv('AIVEN_DATABASE') ?: 'defaultdb';
$sslmode = getenv('AIVEN_SSLMODE') ?: 'require';

if (!$host || !$puerto || !$usuario || !$password || !$base_datos) {
    error_log('GreenTrack: faltan variables de entorno de Aiven PostgreSQL.');
    http_response_code(500);
    die(json_encode(['status'=>'error','mensaje'=>'La conexión con la base de datos no está configurada.'], JSON_UNESCAPED_UNICODE));
}

try {
    $dsn = "pgsql:host={$host};port={$puerto};dbname={$base_datos};sslmode={$sslmode}";
    $conn = new PDO($dsn, $usuario, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 10,
    ]);
    $conn->exec("SET client_encoding TO 'UTF8'");
} catch (PDOException $e) {
    error_log('GreenTrack PostgreSQL: ' . $e->getMessage());
    http_response_code(500);
    die(json_encode(['status'=>'error','mensaje'=>'No se pudo conectar con Aiven PostgreSQL. Revisa las variables de entorno y el acceso de red.'], JSON_UNESCAPED_UNICODE));
}
