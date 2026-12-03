<?php
require_once __DIR__ . '/../public/conexion.php';
header('Content-Type: application/json; charset=UTF-8');
$row = $conn->query('SELECT current_database() AS base_datos, version() AS version')->fetch();
echo json_encode(['status'=>'ok', 'mensaje'=>'Conexión con Aiven PostgreSQL exitosa', 'base_datos'=>$row['base_datos']], JSON_UNESCAPED_UNICODE);
