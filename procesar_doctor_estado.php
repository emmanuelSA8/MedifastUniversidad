<?php
require 'conexion.php';
require 'csrf.php';
require 'flash.php';
if (session_status() === PHP_SESSION_NONE) session_start();

verify_csrf_or_die();

if (!isset($_SESSION['id']) || ($_SESSION['rol'] ?? '') !== 'doctor') {
  flash_set('error','Debes iniciar sesión como doctor.'); header('Location: login.php'); exit;
}

$cita_id = (int)($_POST['cita_id'] ?? 0);
$accion  = $_POST['accion'] ?? '';

if (!$cita_id || !in_array($accion, ['confirmar','cancelar'], true)) {
  flash_set('error','Solicitud inválida.'); header('Location: ver_citas.php?modo=doctor'); exit;
}

/* Obtener el doctor_id del doctor logueado.
   Opción A: si tu tabla doctores tiene el mismo email que el usuario:
*/
$email = $_SESSION['email'] ?? '';
$stmt = $conexion->prepare("SELECT id FROM doctores WHERE email=? LIMIT 1");
$stmt->bind_param('s', $email);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();
$doctor_id = (int)($row['id'] ?? 0);

/* Opción B alternativa:
   Si no tienes email en doctores, mapea por nombre o guarda doctor_id en la sesión al loguear.
   $doctor_id = (int)($_SESSION['doctor_id'] ?? 0);
*/

if (!$doctor_id) {
  flash_set('error','No se pudo identificar al doctor.'); header('Location: ver_citas.php?modo=doctor'); exit;
}

/* Verifica que la cita pertenezca a este doctor */
$chk = $conexion->prepare("SELECT id FROM citas WHERE id=? AND doctor_id=? LIMIT 1");
$chk->bind_param('ii', $cita_id, $doctor_id);
$chk->execute(); $chk->store_result();
if ($chk->num_rows === 0) {
  $chk->close();
  flash_set('error','No puedes modificar esta cita.'); header('Location: ver_citas.php?modo=doctor'); exit;
}
$chk->close();

/* Actualiza estado */
if ($accion === 'confirmar') {
  $up = $conexion->prepare("UPDATE citas SET estado='confirmada' WHERE id=?");
  $up->bind_param('i', $cita_id);
} else { // cancelar
  $up = $conexion->prepare("UPDATE citas SET estado='cancelada' WHERE id=?");
  $up->bind_param('i', $cita_id);
}
$up->execute();
$ok = $up->affected_rows > 0;
$up->close();

flash_set($ok ? 'success' : 'error', $ok ? 'Cita actualizada.' : 'No se pudo actualizar la cita.');
header('Location: ver_citas.php?modo=doctor'); exit;
