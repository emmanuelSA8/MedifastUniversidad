<?php
session_start();
if (!isset($_SESSION["rol"]) || $_SESSION["rol"] !== "admin") {
    header("Location: login.html");
    exit();
}
include("conexion.php");
include("navbar.php");
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Usuarios - Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background-color: #f8f9fa;">
<section class="container py-5">
  <h2 class="text-center text-primary mb-4">Usuarios Registrados</h2>
  <div class="text-end mb-3">
    <a href="crear_usuario.php" class="btn btn-success">+ Nuevo Usuario</a>
  </div>

  <table class="table table-bordered table-hover bg-white shadow-sm text-center">
    <thead class="table-primary">
      <tr>
        <th>ID</th>
        <th>Nombre</th>
        <th>Email</th>
        <th>Rol</th>
      </tr>
    </thead>
    <tbody>
      <?php
        $usuarios = $conexion->query("SELECT * FROM usuarios");
        while ($u = $usuarios->fetch_assoc()):
      ?>
      <tr>
        <td><?= $u["id"] ?></td>
        <td><?= htmlspecialchars($u["nombre"]) ?></td>
        <td><?= htmlspecialchars($u["email"]) ?></td>
        <td><?= ucfirst($u["rol"]) ?></td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</section>
</body>
</html>
