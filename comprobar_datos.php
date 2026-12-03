<?php
require_once __DIR__ . '/../public/conexion.php';
header('Content-Type: text/plain; charset=UTF-8');
echo "=== ESPECIES REGISTRADAS ===\n";
foreach ($conn->query('SELECT id_especie, nombre FROM especies ORDER BY id_especie') as $fila) echo 'ID: ' . $fila['id_especie'] . ' | Especie: ' . $fila['nombre'] . "\n";
foreach (['equipos','cultivos'] as $tabla) { $total = $conn->query("SELECT COUNT(*) FROM {$tabla}")->fetchColumn(); echo "\nTotal de {$tabla}: {$total}\n"; }
