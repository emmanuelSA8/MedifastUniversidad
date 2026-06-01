<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require 'conexion.php';
require 'csrf.php';
require 'flash.php';
require 'admin_guard.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$st = $conexion->prepare("SELECT id, nombre, email, rol FROM usuarios WHERE id=? LIMIT 1");
$st->bind_param('i', $id); $st->execute();
$u = $st->get_result()->fetch_assoc(); $st->close();

if (!$u) { flash_set('error','Usuario no encontrado.'); header('Location: ver_usuarios.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_die();

    $nombre = trim($_POST['nombre'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $rol    = $_POST['rol'] ?? 'paciente';
    $pass   = $_POST['password'] ?? '';

    if ($nombre === '' || $email === '') {
        flash_set('error','Nombre y email son obligatorios.');
        header("Location: editar_usuario.php?id=$id"); exit;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash_set('error','Email inválido.'); header("Location: editar_usuario.php?id=$id"); exit;
    }
    if (!in_array($rol, ['admin','doctor','paciente'], true)) $rol = 'paciente';

    // email único (excepto el mismo)
    $st = $conexion->prepare("SELECT id FROM usuarios WHERE email=? AND id<>? LIMIT 1");
    $st->bind_param('si', $email, $id); $st->execute();
    if ($st->get_result()->fetch_assoc()) {
        flash_set('error','Ese email ya está en uso.'); header("Location: editar_usuario.php?id=$id"); exit;
    }
    $st->close();

    if ($pass !== '') {
        $hash = password_hash($pass, PASSWORD_BCRYPT);
        $st = $conexion->prepare("UPDATE usuarios SET nombre=?, email=?, rol=?, password=? WHERE id=?");
        $st->bind_param('ssssi', $nombre, $email, $rol, $hash, $id);
    } else {
        $st = $conexion->prepare("UPDATE usuarios SET nombre=?, email=?, rol=? WHERE id=?");
        $st->bind_param('sssi', $nombre, $email, $rol, $id);
    }
    $ok = $st->execute(); $st->close();

    if ($ok) { flash_set('success','Usuario actualizado.'); }
    else    { flash_set('error','No se pudo actualizar.'); }

    header('Location: ver_usuarios.php'); exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"><title>Editar Usuario - Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'navbar.php'; ?>
<div class="container py-4">
  <?php flash_render(); ?>
  <h1 class="h4 mb-3">Editar Usuario</h1>

  <form method="post" class="card card-body bg-dark text-white">
    <?php csrf_field(); ?>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Nombre</label>
        <input name="nombre" class="form-control" value="<?= htmlspecialchars($u['nombre']) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label">Email</label>
        <input name="email" type="email" class="form-control" value="<?= htmlspecialchars($u['email']) ?>" required>
      </div>
      <div class="col-md-4">
        <label class="form-label">Rol</label>
        <select name="rol" class="form-select">
          <option value="paciente" <?= $u['rol']==='paciente'?'selected':'' ?>>Paciente</option>
          <option value="doctor"   <?= $u['rol']==='doctor'?'selected':'' ?>>Doctor</option>
          <option value="admin"    <?= $u['rol']==='admin'?'selected':'' ?>>Admin</option>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Contraseña (opcional)</label>
        <input name="password" type="password" class="form-control" placeholder="Dejar en blanco para no cambiar">
      </div>
    </div>
    <div class="mt-3">
      <button class="btn btn-primary">Guardar Cambios</button>
      <a class="btn btn-secondary" href="ver_usuarios.php">Volver</a>
    </div>
  </form>
</div>
</body>
</html>
