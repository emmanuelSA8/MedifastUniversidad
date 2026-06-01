<?php
// admin_guard.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'flash.php';

function require_admin(): void {
    if (!isset($_SESSION['id']) || (($_SESSION['rol'] ?? '') !== 'admin')) {
        flash_set('error', 'Acceso solo para administradores.');
        header('Location: login.php'); exit;
    }
}
