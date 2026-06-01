<?php
// procesar_login.php
if (session_status() === PHP_SESSION_NONE) session_start();

require 'conexion.php';
require 'csrf.php';
require 'flash.php';

// Solo aceptamos POST para evitar redirecciones raras
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php'); exit;
}

verify_csrf_or_die();

// ------- Entradas -------
$email    = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    flash_set('error', 'Ingresa tu correo y contraseña.');
    header('Location: login.php'); exit;
}

// ------- Consulta usuario -------
$stmt = $conexion->prepare('SELECT id, nombre, email, rol, password FROM usuarios WHERE email = ? LIMIT 1');
$stmt->bind_param('s', $email);
$stmt->execute();
$res = $stmt->get_result();

if ($u = $res->fetch_assoc()) {
    $stored = $u['password'] ?? '';

    // ¿Es hash (bcrypt/argon)?
    $is_hash = (strpos($stored, '$2y$') === 0) || (strpos($stored, '$argon2') === 0);

    $valid = false;

    if ($is_hash) {
        // Compara con hash
        $valid = password_verify($password, $stored);

        // Si el hash está viejo, rehash
        if ($valid && password_needs_rehash($stored, PASSWORD_BCRYPT)) {
            $new = password_hash($password, PASSWORD_BCRYPT);
            $up = $conexion->prepare('UPDATE usuarios SET password = ? WHERE id = ?');
            $up->bind_param('si', $new, $u['id']);
            $up->execute();
            $up->close();
        }
    } else {
        // Modo legado: si en la DB había texto plano
        $valid = hash_equals($stored, $password);
        if ($valid) {
            $new = password_hash($password, PASSWORD_BCRYPT);
            $up = $conexion->prepare('UPDATE usuarios SET password = ? WHERE id = ?');
            $up->bind_param('si', $new, $u['id']);
            $up->execute();
            $up->close();
        }
    }

    if ($valid) {
        // ------- Login OK -------
        session_regenerate_id(true);
        $_SESSION['id']     = (int)$u['id'];
        $_SESSION['nombre'] = $u['nombre'];
        $_SESSION['email']  = $u['email'];
        $_SESSION['rol']    = $u['rol'];

        flash_set('success', '¡Bienvenido, '.$u['nombre'].'!');

        $stmt->close();
        $conexion->close();

        // Redirección por rol (evita bucles de redirección)
        if ($u['rol'] === 'doctor') {
            header('Location: citas_doctor.php'); exit;
        } elseif ($u['rol'] === 'admin') {
            header('Location: ver_usuarios.php'); exit;
        } else { // paciente
            header('Location: home.php'); exit;
        }
    }
}

// ------- Fallo de credenciales -------
flash_set('error', 'Credenciales incorrectas.');
if (isset($stmt) && $stmt) $stmt->close();
$conexion->close();
header('Location: login.php'); exit;
