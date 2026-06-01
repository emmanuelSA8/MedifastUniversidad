<?php
require 'conexion.php';
require 'csrf.php';
require 'flash.php';
if (session_status() === PHP_SESSION_NONE) session_start();

verify_csrf_or_die();

$nombre   = trim($_POST['nombre']  ?? '');
$email    = trim($_POST['email']   ?? '');
$password =        $_POST['password'] ?? '';

// Alta pública: siempre como paciente
$rol = 'paciente';

// Validaciones básicas
if ($nombre === '' || $email === '' || $password === '') {
    flash_set('error', 'Todos los campos son obligatorios.');
    header('Location: register.php'); exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash_set('error', 'El correo no es válido.');
    header('Location: register.php'); exit;
}

// Correo único
$chk = $conexion->prepare('SELECT id FROM usuarios WHERE email = ? LIMIT 1');
$chk->bind_param('s', $email);
$chk->execute();
$chk->store_result();
if ($chk->num_rows > 0) {
    $chk->close();
    flash_set('error', 'Ese correo ya está registrado.');
    header('Location: register.php'); exit;
}
$chk->close();

// Hash de contraseña
$hash = password_hash($password, PASSWORD_BCRYPT);

// Insert
$stmt = $conexion->prepare('INSERT INTO usuarios (nombre, email, password, rol) VALUES (?, ?, ?, ?)');
$stmt->bind_param('ssss', $nombre, $email, $hash, $rol);

if ($stmt->execute()) {
    $stmt->close(); 
    $conexion->close();
    flash_set('success', 'Registro exitoso. Ahora puedes iniciar sesión.');
    header('Location: login.php'); exit;
} else {
    $err = $stmt->error;
    $stmt->close(); 
    $conexion->close();
    flash_set('error', 'Error al registrar: '.$err);
    header('Location: register.php'); exit;
}
