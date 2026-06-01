<?php
// reprogramar_paciente_guardar.php
if (session_status() === PHP_SESSION_NONE) session_start();

require 'csrf.php';
require 'flash.php';
require 'conexion.php';
require 'availability.php'; // normalizeDate(), get_doctor_day_rules(), timeToMin(), minToTime()

verify_csrf_or_die();

// Solo PACIENTE
if (!isset($_SESSION['id']) || (($_SESSION['rol'] ?? '') !== 'paciente')) {
    flash_set('error', 'Acceso solo para pacientes.');
    header('Location: login.php'); exit;
}
$paciente_id = (int)$_SESSION['id'];

// -------- Entrada --------
$cita_id     = (int)($_POST['id_cita'] ?? 0);
$fecha_nueva = normalizeDate($_POST['fecha'] ?? '');
$hora_ini    = trim($_POST['hora_inicio'] ?? '');

if ($cita_id <= 0 || !$fecha_nueva || $hora_ini === '') {
    flash_set('error', 'Datos incompletos para reprogramar.');
    header('Location: mis_citas.php'); exit;
}

// -------- Traer la cita y validar pertenencia --------
$st = $conexion->prepare("
    SELECT id, doctor_id, fecha, hora_inicio, hora_fin, estado
    FROM citas
    WHERE id=? AND paciente_id=?
    LIMIT 1
");
$st->bind_param('ii', $cita_id, $paciente_id);
$st->execute();
$cita = $st->get_result()->fetch_assoc();
$st->close();

if (!$cita) {
    flash_set('error', 'Cita no encontrada.');
    header('Location: mis_citas.php'); exit;
}
if ($cita['estado'] === 'cancelada') {
    flash_set('error', 'No puedes reprogramar una cita cancelada.');
    header('Location: mis_citas.php'); exit;
}

$doctor_id = (int)$cita['doctor_id'];

// -------- Duración según reglas del doctor --------
$reglas = get_doctor_day_rules($conexion, $doctor_id, $fecha_nueva);
if (!$reglas) {
    flash_set('error', 'El doctor no atiende ese día.');
    header('Location: reprogramar_paciente.php?id='.$cita_id.'&fecha='.urlencode($fecha_nueva)); exit;
}

$inicioMin = timeToMin($hora_ini);
$duracion  = null;
foreach ($reglas as $r) {
    $start = timeToMin($r['hora_inicio']);
    $end   = timeToMin($r['hora_fin']);
    $step  = (int)$r['duracion_slot_min'];
    for ($t=$start; $t + $step <= $end; $t += $step) {
        if ($t === $inicioMin) { $duracion = $step; break 2; }
    }
}
if ($duracion === null) $duracion = 30;
$hora_fin_nueva = minToTime($inicioMin + $duracion);

// -------- Validar solapamientos (excluye esta misma cita) --------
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
$st->bind_param('isiss', $doctor_id, $fecha_nueva, $cita_id, $hora_ini, $hora_fin_nueva);
$st->execute();
$conflicto = $st->get_result()->fetch_row();
$st->close();

if ($conflicto) {
    flash_set('error', 'Ese horario se solapa con otra cita. Elige otro.');
    header('Location: reprogramar_paciente.php?id='.$cita_id.'&fecha='.urlencode($fecha_nueva)); exit;
}

// -------- Actualizar: deja estado = 'pendiente' --------
$st = $conexion->prepare("
    UPDATE citas
    SET fecha=?, hora_inicio=?, hora_fin=?, estado='pendiente'
    WHERE id=? AND paciente_id=?
");
$st->bind_param('sssii', $fecha_nueva, $hora_ini, $hora_fin_nueva, $cita_id, $paciente_id);
$st->execute();
$ok = ($st->affected_rows >= 0);
$st->close();

if ($ok) {
    flash_set('success', 'Cita reprogramada. Quedó en estado PENDIENTE para confirmación del doctor.');
} else {
    flash_set('error', 'No se pudo reprogramar la cita.');
}

header('Location: mis_citas.php'); exit;
