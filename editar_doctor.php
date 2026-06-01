<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require 'conexion.php';
require 'csrf.php';
require 'flash.php';
require 'admin_guard.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$st = $conexion->prepare("SELECT id, nombre, especialidad FROM doctores WHERE id=? LIMIT 1");
$st->bind_param('i', $id); $st->execute();
$d = $st->get_result()->fetch_assoc(); $st->close();

if (!$d) { flash_set('error','Doctor no encontrado.'); header('Location: ver_doctores.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_die();
    $nombre = trim($_POST['nombre'] ?? '');
    $esp    = trim($_POST['especialidad'] ?? '');

    if ($nombre === '') { flash_set('error','Nombre requerido.'); header("Location: editar_doctor.php?id=$id"); exit; }

    // opcional: duplicado por nombre
    $st = $conexion->prepare("SELECT id FROM doctores WHERE nombre=? AND id<>? LIMIT 1");
    $st->bind_param('si', $nombre, $id); $st->execute();
    if ($st->get_result()->fetch_assoc()) {
        flash_set('error','Ya existe otro doctor con ese nombre.'); header("Location: editar_doctor.php?id=$id"); exit;
    }
    $st->close();

    $st = $conexion->prepare("UPDATE doctores SET nombre=?, especialidad=? WHERE id=?");
    $st->bind_param('ssi', $nombre, $esp, $id); $ok = $st->execute(); $st->close();

    flash_set($ok ? 'success':'error', $ok ? 'Doctor actualizado.' : 'No se pudo actualizar.');
    header('Location: ver_doctores.php'); exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"><title>Editar Doctor - Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'navbar.php'; ?>
<div class="container py-4">
  <?php flash_render(); ?>
  <h1 class="h4 mb-3">Editar Doctor</h1>
  <form method="post" class="card card-body bg-dark text-white">
    <?php csrf_field(); ?>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Nombre</label>
        <input name="nombre" class="form-control" value="<?= htmlspecialchars($d['nombre']) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label">Especialidad</label>
        <input name="especialidad" class="form-control" value="<?= htmlspecialchars($d['especialidad'] ?? '') ?>">
      </div>
    </div>
    <div class="mt-3">
      <button class="btn btn-primary">Guardar Cambios</button>
      <a class="btn btn-secondary" href="ver_doctores.php">Volver</a>
    </div>
  </form>
</div>
</body>
</html>
