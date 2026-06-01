<?php
// crear_usuario.php  — Admin crea SOLO Pacientes
if (session_status() === PHP_SESSION_NONE) session_start();
require 'conexion.php';
require 'csrf.php';
require 'flash.php';
require 'admin_guard.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_die();

    $nombre = trim($_POST['nombre'] ?? '');
    $email  = trim($_POST['email']  ?? '');
    $pass   = $_POST['password']   ?? '';
    $pass2  = $_POST['password2']  ?? '';

    // Forzamos siempre a PACIENTE (aunque alguien intente enviar otro Rol)
    $rol = 'paciente';

    if ($nombre === '' || $email === '' || $pass === '') {
        flash_set('error', 'Completa nombre, email y contraseña.');
        header('Location: crear_usuario.php'); exit;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash_set('error', 'Email inválido.');
        header('Location: crear_usuario.php'); exit;
    }
    if (strlen($pass) < 6) {
        flash_set('error', 'La contraseña debe tener al menos 6 caracteres.');
        header('Location: crear_usuario.php'); exit;
    }
    if ($pass !== $pass2) {
        flash_set('error', 'Las contraseñas no coinciden.');
        header('Location: crear_usuario.php'); exit;
    }

    // Email único
    $st = $conexion->prepare("SELECT id FROM usuarios WHERE email=? LIMIT 1");
    $st->bind_param('s', $email);
    $st->execute();
    if ($st->get_result()->fetch_assoc()) {
        $st->close();
        flash_set('error', 'Ese email ya está registrado.');
        header('Location: crear_usuario.php'); exit;
    }
    $st->close();

    $hash = password_hash($pass, PASSWORD_BCRYPT);
    $st = $conexion->prepare("INSERT INTO usuarios (nombre, email, rol, password) VALUES (?,?,?,?)");
    $st->bind_param('ssss', $nombre, $email, $rol, $hash);
    $ok = $st->execute();
    $st->close();

    if ($ok) {
        flash_set('success', 'Paciente creado correctamente.');
        header('Location: ver_usuarios.php'); exit;
    } else {
        flash_set('error', 'No se pudo crear el paciente.');
        header('Location: crear_usuario.php'); exit;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Crear Paciente - Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'navbar.php'; ?>
<div class="container py-4">
  <?php flash_render(); ?>
  <h1 class="h4 mb-3">Crear Paciente</h1>

  <form method="post" class="card card-body bg-dark text-white">
    <?php csrf_field(); ?>

    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Nombre</label>
        <input name="nombre" class="form-control" required>
      </div>
      <div class="col-md-6">
        <label class="form-label">Email</label>
        <input name="email" type="email" class="form-control" required>
      </div>

      <div class="col-12">
        <label class="form-label">Rol</label>
        <input class="form-control" value="Paciente" disabled>
        <!-- rol forzado -->
        <input type="hidden" name="rol" value="paciente">
      </div>

      <div class="col-md-6">
        <label class="form-label">Contraseña</label>
        <input name="password" type="password" class="form-control" required minlength="6">
      </div>
      <div class="col-md-6">
        <label class="form-label">Repite Contraseña</label>
        <input name="password2" type="password" class="form-control" required minlength="6">
      </div>
    </div>

    <div class="mt-3">
      <button class="btn btn-success">Guardar</button>
      <a class="btn btn-secondary" href="ver_usuarios.php">Volver</a>
    </div>
  </form>
</div>
</body>
</html>
