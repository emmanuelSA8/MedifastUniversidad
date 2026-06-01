<?php
require 'conexion.php';
require 'csrf.php';
require 'flash.php';
require 'availability.php';
if (session_status() === PHP_SESSION_NONE) session_start();

verify_csrf_or_die();
if (!isset($_SESSION['id'])) { flash_set('error','Inicia sesión.'); header('Location: login.php'); exit; }

$cita_id    = (int)($_POST['cita_id'] ?? 0);
$fecha      = trim($_POST['fecha'] ?? '');
$hora_inicio= trim($_POST['hora_inicio'] ?? '');

if (!$cita_id || !$fecha || !$hora_inicio) { flash_set('error','Datos incompletos.'); header('Location: ver_citas.php'); exit; }

// Traer cita y doctor
$stmt = $conexion->prepare("SELECT doctor_id FROM citas WHERE id=?");
$stmt->bind_param('i', $cita_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$row) { flash_set('error','Cita no existe.'); header('Location: ver_citas.php'); exit; }

$doctor_id = (int)$row['doctor_id'];
$rules = get_doctor_day_rules($conexion, $doctor_id, $fecha);
if (!$rules) { flash_set('error','El doctor no atiende ese día.'); header("Location: reagendar.php?id=$cita_id&fecha=$fecha"); exit; }
$dur = (int)$rules[0]['duracion_slot_min'];
$hora_fin = (new DateTime("$fecha $hora_inicio"))->add(new DateInterval("PT".$dur."M"))->format("H:i:s");

// Anti-solape en transacción
$conexion->begin_transaction();
try {
    // ¿Sigue libre?
    $q = $conexion->prepare("SELECT id FROM citas 
                             WHERE doctor_id=? AND fecha=? AND hora_inicio=? AND id<>? AND estado<>'cancelada' LIMIT 1");
    $q->bind_param('issi', $doctor_id, $fecha, $hora_inicio, $cita_id);
    $q->execute();
    $q->store_result();
    if ($q->num_rows > 0) {
        $q->close(); $conexion->rollback();
        flash_set('error','Ese horario ya fue tomado. Intenta otro.');
        header("Location: reagendar.php?id=$cita_id&fecha=$fecha"); exit;
    }
    $q->close();

    // Actualizar
    $up = $conexion->prepare("UPDATE citas SET fecha=?, hora_inicio=?, hora_fin=?, estado='pendiente' WHERE id=?");
    $up->bind_param('sssi', $fecha, $hora_inicio, $hora_fin, $cita_id);
    $up->execute();
    $up->close();

    $conexion->commit();
    flash_set('success','Cita reagendada correctamente.');
    header('Location: ver_citas.php'); exit;

} catch (Throwable $e) {
    $conexion->rollback();
    flash_set('error','No se pudo reagendar. Intenta de nuevo.');
    header("Location: reagendar.php?id=$cita_id&fecha=$fecha"); exit;
}
