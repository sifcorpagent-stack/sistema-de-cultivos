<?php
require_once __DIR__ . '/../public/conexion.php';
header('Content-Type: text/plain; charset=UTF-8');
$consultas = [
    "ALTER TABLE cultivos ADD COLUMN IF NOT EXISTS nombre_planta VARCHAR(80) DEFAULT NULL",
    "ALTER TABLE cultivos ADD COLUMN IF NOT EXISTS estado_actual VARCHAR(40) DEFAULT 'Pendiente'",
    "ALTER TABLE cultivos ADD COLUMN IF NOT EXISTS fecha_cosecha DATE DEFAULT NULL"
];
foreach ($consultas as $sql) { try { $conn->exec($sql); echo "Actualización aplicada correctamente\n"; } catch (PDOException $e) { echo "Error: " . $e->getMessage() . "\n"; } }
