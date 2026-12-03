<?php
require_once __DIR__ . '/../public/conexion.php';
header('Content-Type: text/plain; charset=UTF-8');
$sql = "SELECT e.id_equipo, e.grupo, e.nombre_equipo, c.id_cultivo, c.nombre_maceta, s.nombre AS especie FROM equipos e LEFT JOIN cultivos c ON e.id_equipo = c.id_equipo LEFT JOIN especies s ON c.id_especie = s.id_especie ORDER BY e.grupo, e.id_equipo, c.id_cultivo";
foreach ($conn->query($sql) as $fila) {
 echo 'Equipo: ' . $fila['id_equipo'] . "\nGrupo: " . $fila['grupo'] . "\nMaceta: " . ($fila['id_cultivo'] ?? 'SIN MACETA') . "\nNombre: " . ($fila['nombre_maceta'] ?? 'Pendiente') . "\nEspecie: " . ($fila['especie'] ?? 'Sin asignar') . "\n--------------------------\n";
}
