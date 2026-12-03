<?php
require_once __DIR__ . '/../public/conexion.php';
header('Content-Type: text/plain; charset=UTF-8');
$tablas = ['equipos','especies','cultivos','bitacora_crecimiento','cuidados_agricolas','docentes'];
foreach ($tablas as $tabla) {
    echo "\n============================\nTABLA: {$tabla}\n============================\n";
    $stmt = $conn->prepare("SELECT column_name, data_type FROM information_schema.columns WHERE table_schema = 'public' AND table_name = ? ORDER BY ordinal_position");
    $stmt->execute([$tabla]);
    foreach ($stmt->fetchAll() as $col) echo $col['column_name'] . ' | ' . $col['data_type'] . "\n";
}
