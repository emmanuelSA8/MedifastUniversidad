<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require 'conexion.php';
require 'csrf.php';
require 'flash.php';
require 'admin_guard.php';
require_admin();
verify_csrf_or_die();

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) { flash_set('error','Solicitud inválida.'); header('Location: ver_doctores.php'); exit; }

// (Opcional) Evitar borrado si tiene citas asociadas
// $st = $conexion->prepare("SELECT COUNT(*) AS n FROM citas WHERE doctor_id=?");
// $st->bind_param('i',$id); $st->execute(); $n = $st->get_result()->fetch_assoc()['n'] ?? 0; $st->close();
// if ($n > 0) { flash_set('error','No se puede eliminar: tiene citas asociadas.'); header('Location: ver_doctores.php'); exit; }

$st = $conexion->prepare("DELETE FROM doctores WHERE id=? LIMIT 1");
$st->bind_param('i', $id); $ok = $st->execute(); $st->close();

flash_set($ok ? 'success':'error', $ok ? 'Doctor eliminado.' : 'No se pudo eliminar.');
header('Location: ver_doctores.php'); exit;
