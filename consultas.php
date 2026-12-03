<?php
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/conexion.php';
$consultas = [
'concat'=>['CONCAT: nombre y especie',"SELECT id_cultivo, CONCAT(nombre_cultivo, ' - ', especie) AS resultado FROM greentrack.cultivos ORDER BY id_cultivo"],
'length'=>['LENGTH: caracteres de la especie',"SELECT id_cultivo, especie, LENGTH(especie) AS numero_caracteres FROM greentrack.cultivos ORDER BY id_cultivo"],
'upper'=>['UPPER: nombres en mayúsculas',"SELECT id_cultivo, nombre_cultivo, UPPER(nombre_cultivo) AS resultado FROM greentrack.cultivos ORDER BY id_cultivo"],
'lower'=>['LOWER: especie en minúsculas',"SELECT id_cultivo, especie, LOWER(especie) AS resultado FROM greentrack.cultivos ORDER BY id_cultivo"],
'substring'=>['SUBSTRING: primeras cuatro letras',"SELECT id_cultivo, especie, SUBSTRING(especie FROM 1 FOR 4) AS primeras_cuatro FROM greentrack.cultivos ORDER BY id_cultivo"],
'trim'=>['TRIM: quitar espacios sobrantes',"SELECT id_cultivo, especie, TRIM(especie) AS resultado FROM greentrack.cultivos ORDER BY id_cultivo"],
'timestamp'=>['Fecha y hora actuales',"SELECT CURRENT_TIMESTAMP AS fecha_y_hora_actual"],
'current_date'=>['Fecha actual',"SELECT CURRENT_DATE AS fecha_actual"],
'date_add'=>['Agregar 15 días a la siembra',"SELECT id_cultivo, fecha_siembra, fecha_siembra + 15 AS fecha_mas_15_dias FROM greentrack.cultivos ORDER BY id_cultivo"],
'date_diff'=>['Días entre siembra y cosecha',"SELECT id_cultivo, fecha_siembra, fecha_cosecha_esperada, fecha_cosecha_esperada - fecha_siembra AS dias_entre_fechas FROM greentrack.cultivos ORDER BY id_cultivo"],
'year'=>['Año de siembra',"SELECT id_cultivo, fecha_siembra, EXTRACT(YEAR FROM fecha_siembra)::INTEGER AS anio_siembra FROM greentrack.cultivos ORDER BY id_cultivo"],
'month'=>['Mes de siembra',"SELECT id_cultivo, fecha_siembra, EXTRACT(MONTH FROM fecha_siembra)::INTEGER AS mes_siembra FROM greentrack.cultivos ORDER BY id_cultivo"],
'day'=>['Día de siembra',"SELECT id_cultivo, fecha_siembra, EXTRACT(DAY FROM fecha_siembra)::INTEGER AS dia_siembra FROM greentrack.cultivos ORDER BY id_cultivo"],
'cast'=>['CAST: ID convertido a texto',"SELECT id_cultivo, CAST(id_cultivo AS CHAR(10)) AS id_como_texto FROM greentrack.cultivos ORDER BY id_cultivo"],
'case'=>['CASE: clasificar cosecha',"SELECT id_cultivo, fecha_cosecha_esperada, CASE WHEN fecha_cosecha_esperada <= DATE '2026-12-15' THEN 'Cosecha cercana' ELSE 'Cosecha posterior' END AS estado_cosecha FROM greentrack.cultivos ORDER BY id_cultivo"],
'if'=>['IF: función PL/pgSQL',"SELECT id_cultivo, fecha_siembra, greentrack.evaluar_fecha_siembra(fecha_siembra) AS etapa_siembra FROM greentrack.cultivos ORDER BY id_cultivo"],
'riego'=>['Registros de riego',"SELECT r.id_riego, c.nombre_cultivo, c.especie, r.fecha, r.riego, r.observaciones FROM greentrack.riego r INNER JOIN greentrack.cultivos c ON c.id_cultivo=r.id_cultivo ORDER BY r.id_riego"],
'resumen'=>['Resumen de registros',"SELECT (SELECT COUNT(*) FROM greentrack.cultivos) AS total_cultivos, (SELECT COUNT(*) FROM greentrack.riego) AS total_riegos"]
];
$key = $_GET['consulta'] ?? '';
if (!isset($consultas[$key])) { http_response_code(400); echo json_encode(['error'=>'Consulta no válida']); exit; }
try {
 $stmt=$conn->query($consultas[$key][1]); $rows=$stmt->fetchAll(PDO::FETCH_ASSOC);
 echo json_encode(['titulo'=>$consultas[$key][0],'columnas'=>$rows?array_keys($rows[0]):[],'filas'=>$rows],JSON_UNESCAPED_UNICODE);
} catch(Throwable $e) { error_log('GreenTrack consultas: '.$e->getMessage()); http_response_code(500); echo json_encode(['error'=>'No se pudo ejecutar. Ejecuta database/ejercicio_2_postgresql.sql en Aiven.'],JSON_UNESCAPED_UNICODE); }
