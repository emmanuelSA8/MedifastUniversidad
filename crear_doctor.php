<?php
// crear_doctor.php — Admin crea un doctor y opcionalmente el usuario (rol doctor)
if (session_status() === PHP_SESSION_NONE) session_start();
require 'conexion.php';
require 'csrf.php';
require 'flash.php';
require 'admin_guard.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_die();

    $nombre = trim($_POST['nombre'] ?? '');
    $esp    = trim($_POST['especialidad'] ?? '');

    $crearUsuario = isset($_POST['crear_usuario']) && $_POST['crear_usuario'] === '1';
    $emailUser    = trim($_POST['user_email'] ?? '');
    $passUser     = $_POST['user_password']  ?? '';
    $passUser2    = $_POST['user_password2'] ?? '';

    if ($nombre === '') {
        flash_set('error', 'Ingresa el nombre del doctor.');
        header('Location: crear_doctor.php'); exit;
    }

    // Evitar duplicado por nombre (opcional)
    $st = $conexion->prepare("SELECT id FROM doctores WHERE nombre=? LIMIT 1");
    $st->bind_param('s', $nombre);
    $st->execute();
    if ($st->get_result()->fetch_assoc()) {
        $st->close();
        flash_set('error', 'Ya existe un doctor con ese nombre.');
        header('Location: crear_doctor.php'); exit;
    }
    $st->close();

    // 1) Crear doctor
    $st = $conexion->prepare("INSERT INTO doctores (nombre, especialidad) VALUES (?,?)");
    $st->bind_param('ss', $nombre, $esp);
    $okDoctor = $st->execute();
    $st->close();

    if (!$okDoctor) {
        flash_set('error', 'No se pudo crear el doctor.');
        header('Location: crear_doctor.php'); exit;
    }

    // 2) (Opcional) Crear también usuario con rol DOCTOR
    if ($crearUsuario) {
        if (!filter_var($emailUser, FILTER_VALIDATE_EMAIL)) {
            flash_set('error', 'Email del usuario doctor inválido.');
            header('Location: crear_doctor.php'); exit;
        }
        if (strlen($passUser) < 6) {
            flash_set('error', 'La contraseña del usuario doctor debe tener al menos 6 caracteres.');
            header('Location: crear_doctor.php'); exit;
        }
        if ($passUser !== $passUser2) {
            flash_set('error', 'Las contraseñas del usuario doctor no coinciden.');
            header('Location: crear_doctor.php'); exit;
        }

        // Email único en usuarios
        $st = $conexion->prepare("SELECT id FROM usuarios WHERE email=? LIMIT 1");
        $st->bind_param('s', $emailUser);
        $st->execute();
        if ($st->get_result()->fetch_assoc()) {
            $st->close();
            flash_set('error', 'Ese email ya está registrado como usuario.');
            header('Location: crear_doctor.php'); exit;
        }
        $st->close();

        $hash = password_hash($passUser, PASSWORD_BCRYPT);
        $rolDoctor = 'doctor';
        $st = $conexion->prepare("INSERT INTO usuarios (nombre, email, rol, password) VALUES (?,?,?,?)");
        $st->bind_param('ssss', $nombre, $emailUser, $rolDoctor, $hash);
        $okUser = $st->execute();
        $st->close();

        if (!$okUser) {
            flash_set('error', 'Se creó el doctor, pero no se pudo crear el usuario doctor.');
            header('Location: ver_doctores.php'); exit;
        }
    }

    flash_set('success', 'Doctor creado correctamente'.($crearUsuario ? ' (con usuario doctor).' : '.'));
    header('Location: ver_doctores.php'); exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Crear Doctor - Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'navbar.php'; ?>
<div class="container py-4">
  <?php flash_render(); ?>
  <h1 class="h4 mb-3">Crear Doctor</h1>

  <form method="post" class="card card-body bg-dark text-white">
    <?php csrf_field(); ?>

    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Nombre</label>
        <input name="nombre" class="form-control" required>
      </div>
      <div class="col-md-6">
        <label class="form-label">Especialidad</label>
        <input name="especialidad" class="form-control" placeholder="Ej. Medicina General">
      </div>
    </div>

    <div class="mt-4 p-3 border rounded" style="background:#2a2f34;">
      <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" value="1" id="crearUsuarioCheck" name="crear_usuario" checked>
        <label class="form-check-label" for="crearUsuarioCheck">
          <strong>Crear también Usuario <span class="text-info">(rol doctor)</span> para el doctor</strong>
        </label>
      </div>

      <div class="row g-3">
        <div class="col-md-12">
          <label class="form-label">Email (usuario doctor)</label>
          <input name="user_email" type="email" class="form-control" placeholder="doctor@medifast.com">
        </div>
        <div class="col-md-6">
          <label class="form-label">Contraseña</label>
          <input name="user_password" type="password" class="form-control" minlength="6">
        </div>
        <div class="col-md-6">
          <label class="form-label">Repite Contraseña</label>
          <input name="user_password2" type="password" class="form-control" minlength="6">
        </div>
      </div>
    </div>

    <div class="mt-3">
      <button class="btn btn-success">Guardar</button>
      <a class="btn btn-secondary" href="ver_doctores.php">Volver</a>
    </div>
  </form>
</div>
</body>
</html>
