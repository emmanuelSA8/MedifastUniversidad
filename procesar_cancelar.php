<?php
require 'conexion.php';
require 'csrf.php';
require 'flash.php';
if (session_status() === PHP_SESSION_NONE) session_start();

verify_csrf_or_die();

if (!isset($_SESSION['id'])) { flash_set('error','Inicia sesión.'); header('Location: login.php'); exit; }

$cita_id = (int)($_POST['cita_id'] ?? 0);
if (!$cita_id) { flash_set('error','Cita inválida.'); header('Location: ver_citas.php'); exit; }

$rol = $_SESSION['rol'] ?? 'paciente';
$uid = (int)$_SESSION['id'];

if ($rol === 'paciente') {
  $stmt = $conexion->prepare("UPDATE citas SET estado='cancelada' WHERE id=? AND paciente_id=?");
  $stmt->bind_param('ii', $cita_id, $uid);
} else if ($rol === 'doctor') {
  $stmt = $conexion->prepare("UPDATE citas SET estado='cancelada' WHERE id=?");
  $stmt->bind_param('i', $cita_id);
} else { // admin
  $stmt = $conexion->prepare("UPDATE citas SET estado='cancelada' WHERE id=?");
  $stmt->bind_param('i', $cita_id);
}
$stmt->execute();
$ok = $stmt->affected_rows > 0;
$stmt->close();

flash_set($ok ? 'success' : 'error', $ok ? 'Cita cancelada.' : 'No se pudo cancelar.');
header('Location: ver_citas.php'); exit;
