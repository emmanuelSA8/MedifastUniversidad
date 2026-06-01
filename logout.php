<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require 'flash.php';

// Vaciar variables de sesión
$_SESSION = [];

// Borrar cookie de sesión (si aplica)
if (ini_get('session.use_cookies')) {
  $p = session_get_cookie_params();
  setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}

// Destruir sesión y regenerar ID
session_destroy();
session_write_close();
session_regenerate_id(true);

// Mensaje y redirección correcta
flash_set('info', 'Sesión cerrada.');
header('Location: login.php');
exit;
