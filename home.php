<?php
session_start();
if (!isset($_SESSION["id"])) {
    header("Location: login.html");
    exit();
}

$nombre = $_SESSION["nombre"];
$rol = $_SESSION["rol"];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Inicio - Medifast</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark">
  <div class="container">
    <a class="navbar-brand" href="home.php">Medifast</a>
    <div class="collapse navbar-collapse">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link" href="servicios.php">Servicios</a></li>
        <li class="nav-item"><a class="nav-link" href="doctores.php">Doctores</a></li>
        <li class="nav-item"><a class="nav-link" href="nosotros.php">Sobre Nosotros</a></li>
        <li class="nav-item"><a class="nav-link" href="ubicacion.php">Ubicación</a></li>
      </ul>
      <a href="logout.php" class="nav-link text-warning">Cerrar Sesión</a>
    </div>
  </div>
</nav>

<!-- Contenido -->
<section class="container text-center py-5">
    <h1 class="display-4">Bienvenido, <?= htmlspecialchars($nombre); ?> 👋</h1>
    <p class="lead">Rol: <strong><?= ucfirst($rol); ?></strong></p>

    <div class="mt-4">
        <?php if ($rol === "paciente"): ?>
            <a href="agendar.php" class="btn btn-outline-primary mb-2">Agendar Cita</a><br>
            <a href="ver_citas.php" class="btn btn-outline-info">Mis Citas</a>

        <?php elseif ($rol === "doctor"): ?>
            <a href="ver_citas.php" class="btn btn-outline-info">Citas Asignadas</a>

        <?php elseif ($rol === "admin"): ?>
            <a href="doctores.php" class="btn btn-outline-primary mb-2">Gestionar Doctores</a><br>
            <a href="ver_usuarios.php" class="btn btn-outline-secondary">Ver Usuarios</a>
        <?php endif; ?>
    </div>
</section>

<!-- Footer -->
<footer class="text-center py-4 mt-5">
    <p>&copy; 2025 Medifast</p>
</footer>

</body>
</html>
