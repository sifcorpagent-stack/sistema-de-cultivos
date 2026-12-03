<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/conexion.php';

$datos = json_decode(file_get_contents('php://input'), true) ?? [];
$accion = $datos['accion'] ?? '';

function responder($status, $mensaje, $extra = []) {
    echo json_encode(array_merge(['status'=>$status, 'mensaje'=>$mensaje], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}
function verificarCultivo(PDO $conn, int $id_cultivo): void {
    if (!isset($_SESSION['id_equipo'])) responder('error', 'Debes iniciar sesión');
    $stmt = $conn->prepare('SELECT id_cultivo FROM cultivos WHERE id_cultivo = ? AND id_equipo = ?');
    $stmt->execute([$id_cultivo, (int)$_SESSION['id_equipo']]);
    if (!$stmt->fetch()) responder('error', 'Esta maceta no pertenece a tu equipo');
}

try {
    if ($accion === 'login') {
        $id_equipo = (int)($datos['id_equipo'] ?? 0);
        $clave = (string)($datos['clave'] ?? '');
        $stmt = $conn->prepare('SELECT id_equipo, grupo, nombre_equipo, contrasena_inicial FROM equipos WHERE id_equipo = ?');
        $stmt->execute([$id_equipo]);
        $equipo = $stmt->fetch();
        if (!$equipo || !hash_equals((string)$equipo['contrasena_inicial'], $clave)) responder('error', 'ID o contraseña incorrectos');
        session_regenerate_id(true);
        $_SESSION['id_equipo'] = (int)$equipo['id_equipo'];
        unset($equipo['contrasena_inicial']);
        responder('ok', 'Bienvenido al huerto', ['equipo'=>$equipo]);
    }

    if ($accion === 'logout') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time()-42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        responder('ok', 'Sesión cerrada');
    }

    if ($accion === 'obtener_cultivos') {
        if (!empty($datos['id_equipo'])) {
            if (!isset($_SESSION['id_equipo']) || (int)$datos['id_equipo'] !== (int)$_SESSION['id_equipo']) responder('error', 'Acceso no autorizado');
            $stmt = $conn->prepare('SELECT c.*, s.nombre AS especie FROM cultivos c INNER JOIN especies s ON c.id_especie = s.id_especie WHERE c.id_equipo = ? ORDER BY c.id_cultivo');
            $stmt->execute([(int)$_SESSION['id_equipo']]);
        } else {
            $stmt = $conn->query('SELECT c.*, e.grupo, e.nombre_equipo, s.nombre AS especie FROM cultivos c INNER JOIN equipos e ON c.id_equipo = e.id_equipo INNER JOIN especies s ON c.id_especie = s.id_especie ORDER BY c.id_cultivo');
        }
        echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($accion === 'bautizar') {
        $id = (int)($datos['id_cultivo'] ?? 0);
        $nombre = trim((string)($datos['nombre_planta'] ?? ''));
        $fecha = (string)($datos['fecha_siembra'] ?? '');
        verificarCultivo($conn, $id);
        if ($nombre === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) responder('error', 'Completa correctamente el nombre y la fecha');
        $stmt = $conn->prepare("UPDATE cultivos SET nombre_planta = ?, fecha_siembra = ?, estado_actual = 'En crecimiento' WHERE id_cultivo = ?");
        $stmt->execute([$nombre, $fecha, $id]);
        responder('ok', '¡Planta bautizada correctamente!');
    }

    if ($accion === 'guardar_bitacora') {
        $id = (int)($datos['id_cultivo'] ?? 0);
        $fecha = (string)($datos['fecha'] ?? '');
        $altura = (float)($datos['altura'] ?? 0);
        $hojas = (int)($datos['hojas'] ?? 0);
        $observaciones = trim((string)($datos['cambios'] ?? ''));
        verificarCultivo($conn, $id);
        if ($altura < 0 || $hojas < 0) responder('error', 'La altura y las hojas no pueden ser negativas');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) responder('error', 'Fecha no válida');
        $stmt = $conn->prepare('INSERT INTO bitacora_crecimiento (id_cultivo, fecha_registro, altura_cm, numero_hojas, observaciones) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$id, $fecha, $altura, $hojas, $observaciones]);
        responder('ok', 'Medición guardada correctamente');
    }

    if ($accion === 'guardar_cuidado') {
        $id = (int)($datos['id_cultivo'] ?? 0);
        $tipo = (string)($datos['tipo'] ?? '');
        $fecha = (string)($datos['fecha'] ?? '');
        $descripcion = trim((string)($datos['detalles'] ?? ''));
        verificarCultivo($conn, $id);
        $tiposPermitidos = ['Riego', 'Polinización', 'Abono', 'Cosecha'];
        if (!in_array($tipo, $tiposPermitidos, true)) responder('error', 'Tipo de cuidado no válido');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) responder('error', 'Fecha no válida');
        $conn->beginTransaction();
        $stmt = $conn->prepare('INSERT INTO cuidados_agricolas (id_cultivo, fecha_cuidado, tipo_cuidado, descripcion) VALUES (?, ?, ?, ?)');
        $stmt->execute([$id, $fecha, $tipo, $descripcion]);
        if ($tipo === 'Cosecha') {
            $upd = $conn->prepare("UPDATE cultivos SET estado_actual = 'Cosechado', fecha_cosecha = ? WHERE id_cultivo = ?");
            $upd->execute([$fecha, $id]);
        }
        $conn->commit();
        responder('ok', 'Evento de ' . $tipo . ' registrado correctamente');
    }

    responder('error', 'Acción no reconocida');
} catch (Throwable $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    error_log('GreenTrack API: ' . $e->getMessage());
    responder('error', 'Ocurrió un problema al procesar la solicitud. Revisa la estructura de las tablas.');
}
