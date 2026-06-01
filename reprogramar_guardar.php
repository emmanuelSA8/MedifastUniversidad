<?php
// reprogramar_guardar.php
if (session_status() === PHP_SESSION_NONE) session_start();

require 'csrf.php';
require 'flash.php';
require 'conexion.php';
require 'availability.php'; // normalizeDate(), get_doctor_day_rules(), timeToMin(), minToTime()

verify_csrf_or_die();

// Solo DOCTOR
if (!isset($_SESSION['id']) || (($_SESSION['rol'] ?? '') !== 'doctor')) {
    flash_set('error', 'Acceso solo para doctores.');
    header('Location: login.php'); exit;
}

// Mapeo usuario->doctores.id por nombre
$doctor_nombre = $_SESSION['nombre'] ?? '';
$st = $conexion->prepare("SELECT id FROM doctores WHERE nombre=? LIMIT 1");
$st->bind_param('s', $doctor_nombre);
$st->execute();
$res = $st->get_result();
$doc = $res->fetch_assoc();
$st->close();

if (!$doc) {
    flash_set('error', 'No se encontró tu registro en doctores.');
    header('Location: citas_doctor.php'); exit;
}
$doctor_id_doctores = (int)$doc['id'];

// ----------- Entrada -----------
$cita_id     = (int)($_POST['id_cita'] ?? 0);
$fecha_nueva = normalizeDate($_POST['fecha'] ?? '');
$hora_ini    = trim($_POST['hora_inicio'] ?? '');

if ($cita_id <= 0 || !$fecha_nueva || $hora_ini === '') {
    flash_set('error', 'Datos incompletos para reprogramar.');
    header('Location: citas_doctor.php'); exit;
}

// ----------- Traer la cita y validar pertenencia -----------
$st = $conexion->prepare("
    SELECT id, fecha, hora_inicio, hora_fin, estado
    FROM citas
    WHERE id=? AND doctor_id=?
    LIMIT 1
");
$st->bind_param('ii', $cita_id, $doctor_id_doctores);
$st->execute();
$cita = $st->get_result()->fetch_assoc();
$st->close();

if (!$cita) {
    flash_set('error', 'Cita no encontrada.');
    header('Location: citas_doctor.php'); exit;
}
if ($cita['estado'] === 'cancelada') {
    flash_set('error', 'No puedes reprogramar una cita cancelada.');
    header('Location: citas_doctor.php'); exit;
}

// ----------- Determinar duración según reglas del día -----------
$reglas = get_doctor_day_rules($conexion, $doctor_id_doctores, $fecha_nueva);
if (!$reglas) {
    flash_set('error', 'El doctor no atiende ese día.');
    header('Location: reprogramar_cita.php?id='.$cita_id.'&fecha='.urlencode($fecha_nueva)); exit;
}

$inicioMin = timeToMin($hora_ini);
$duracion  = null;

// Busca una regla cuyo “grid” contenga ese inicio
foreach ($reglas as $r) {
    $start = timeToMin($r['hora_inicio']);
    $end   = timeToMin($r['hora_fin']);
    $step  = (int)$r['duracion_slot_min'];

    for ($t=$start; $t + $step <= $end; $t += $step) {
        if ($t === $inicioMin) {
            $duracion = $step;
            break 2;
        }
    }
}
// fallback: 30 min si no pudiera inferirse (no debería pasar si usas slots generados)
if ($duracion === null) $duracion = 30;

$hora_fin_nueva = minToTime($inicioMin + $duracion);

// ----------- Validar solapamientos (excluyendo esta misma cita) -----------
$st = $conexion->prepare("
    SELECT 1
    FROM citas
    WHERE doctor_id = ?
      AND fecha = ?
      AND id <> ?
      AND estado <> 'cancelada'
      AND NOT ( ? >= hora_fin OR ? <= hora_inicio )
    LIMIT 1
");
$st->bind_param('isiss',
    $doctor_id_doctores,
    $fecha_nueva,
    $cita_id,
    $hora_ini,      // nuevo inicio
    $hora_fin_nueva // nuevo fin
);
$st->execute();
$conflicto = $st->get_result()->fetch_row();
$st->close();

if ($conflicto) {
    flash_set('error', 'Ese horario se solapa con otra cita. Elige otro.');
    header('Location: reprogramar_cita.php?id='.$cita_id.'&fecha='.urlencode($fecha_nueva)); exit;
}

// ----------- Actualizar la cita (mantiene el estado) -----------
$st = $conexion->prepare("
    UPDATE citas
    SET fecha=?, hora_inicio=?, hora_fin=?
    WHERE id=? AND doctor_id=?
");
$st->bind_param('sssii', $fecha_nueva, $hora_ini, $hora_fin_nueva, $cita_id, $doctor_id_doctores);
$st->execute();
$ok = ($st->affected_rows >= 0); // >=0 porque puede ser el mismo valor (sin cambios) y sería 0
$st->close();

if ($ok) {
    flash_set('success', 'Cita reprogramada correctamente.');
} else {
    flash_set('error', 'No se pudo reprogramar la cita.');
}

header('Location: citas_doctor.php'); exit;
