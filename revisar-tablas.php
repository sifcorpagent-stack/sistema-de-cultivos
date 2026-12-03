<?php
require_once __DIR__ . '/../public/conexion.php';
header('Content-Type: text/plain; charset=UTF-8');
$rows = $conn->query("SELECT tablename FROM pg_catalog.pg_tables WHERE schemaname = 'public' ORDER BY tablename")->fetchAll(PDO::FETCH_COLUMN);
echo "TABLAS DE LA BASE DE DATOS\n\n" . implode("\n", $rows) . "\n\nREVISION TERMINADA\n";
