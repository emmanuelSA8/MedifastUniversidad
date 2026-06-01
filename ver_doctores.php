<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require 'conexion.php';
require 'csrf.php';
require 'flash.php';
require 'admin_guard.php';
require_admin();

$rs = $conexion->query("SELECT id, nombre, especialidad FROM doctores ORDER BY id ASC");
$docs = $rs ? $rs->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"><title>Doctores - Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'navbar.php'; ?>
<div class="container py-4">
  <?php flash_render(); ?>
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4">Doctores</h1>
    <a href="crear_doctor.php" class="btn btn-success">+ Nuevo Doctor</a>
  </div>

  <div class="table-responsive">
    <table class="table table-dark table-striped align-middle">
      <thead class="table-primary">
        <tr><th>ID</th><th>Nombre</th><th>Especialidad</th><th class="text-center">Acciones</th></tr>
      </thead>
      <tbody>
        <?php foreach ($docs as $d): ?>
        <tr>
          <td><?= (int)$d['id'] ?></td>
          <td><?= htmlspecialchars($d['nombre']) ?></td>
          <td><?= htmlspecialchars($d['especialidad'] ?? '') ?></td>
          <td class="text-center">
            <a class="btn btn-sm btn-primary" href="editar_doctor.php?id=<?= (int)$d['id'] ?>">Editar</a>
            <form action="eliminar_doctor.php" method="post" class="d-inline" onsubmit="return confirm('¿Eliminar doctor?');">
              <?php csrf_field(); ?>
              <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
              <button class="btn btn-sm btn-danger">Eliminar</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>
