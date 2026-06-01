<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require 'conexion.php';
require 'csrf.php';
require 'flash.php';
require 'admin_guard.php';
require_admin();
verify_csrf_or_die();

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) { flash_set('error','Solicitud inválida.'); header('Location: ver_usuarios.php'); exit; }
if ($id === (int)$_SESSION['id']) { flash_set('error','No puedes eliminar tu propia cuenta.'); header('Location: ver_usuarios.php'); exit; }

$st = $conexion->prepare("DELETE FROM usuarios WHERE id=? LIMIT 1");
$st->bind_param('i', $id); $ok = $st->execute(); $st->close();

flash_set($ok ? 'success':'error', $ok ? 'Usuario eliminado.' : 'No se pudo eliminar.');
header('Location: ver_usuarios.php'); exit;
