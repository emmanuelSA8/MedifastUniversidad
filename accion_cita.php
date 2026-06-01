<?php
// accion_cita.php
if (session_status() === PHP_SESSION_NONE) session_start();

require 'csrf.php';
require 'flash.php';
require 'conexion.php';

verify_csrf_or_die();

// Solo DOCTOR
if (!isset($_SESSION['id']) || (($_SESSION['rol'] ?? '') !== 'doctor')) {
    flash_set('error', 'Acceso solo para doctores.');
    header('Location: login.php'); exit;
}

/* ------------------------------------------------------------------
   Mapeo de usuario->doctores.id por nombre (igual que en citas_doctor.php)
------------------------------------------------------------------- */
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

$id_cita = (int)($_POST['id_cita'] ?? 0);
$accion  = $_POST['accion'] ?? '';

if ($id_cita <= 0 || !in_array($accion, ['confirmar','cancelar'], true)) {
    flash_set('error', 'Solicitud inválida.');
    header('Location: citas_doctor.php'); exit;
}

// Comprueba que la cita pertenezca a este doctor y obtén estado actual
$st = $conexion->prepare("SELECT estado FROM citas WHERE id=? AND doctor_id=? LIMIT 1");
$st->bind_param('ii', $id_cita, $doctor_id_doctores);
$st->execute();
$row = $st->get_result()->fetch_assoc();
$st->close();

if (!$row) {
    flash_set('error', 'Cita no encontrada.');
    header('Location: citas_doctor.php'); exit;
}

$estado = $row['estado'];

if ($accion === 'confirmar') {
    if ($estado !== 'cancelada' && $estado !== 'confirmada') {
        $up = $conexion->prepare("UPDATE citas SET estado='confirmada' WHERE id=? AND doctor_id=? AND estado<>'cancelada'");
        $up->bind_param('ii', $id_cita, $doctor_id_doctores);
        $up->execute();
        $ok = ($up->affected_rows > 0);
        $up->close();
        flash_set($ok ? 'success' : 'error', $ok ? 'Cita confirmada.' : 'No se pudo confirmar (¿ya estaba confirmada?).');
    } else {
        flash_set('error', 'No puedes confirmar una cita cancelada o ya confirmada.');
    }
} else { // cancelar
    if ($estado !== 'cancelada') {
        $up = $conexion->prepare("UPDATE citas SET estado='cancelada' WHERE id=? AND doctor_id=? AND estado<>'cancelada'");
        $up->bind_param('ii', $id_cita, $doctor_id_doctores);
        $up->execute();
        $ok = ($up->affected_rows > 0);
        $up->close();
        flash_set($ok ? 'success' : 'error', $ok ? 'Cita cancelada.' : 'No se pudo cancelar.');
    } else {
        flash_set('error', 'La cita ya estaba cancelada.');
    }
}

header('Location: citas_doctor.php'); exit;
