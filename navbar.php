<?php
// navbar.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'flash.php';

$logeado = isset($_SESSION['id']);
$nombre  = $_SESSION['nombre'] ?? null;
$rol     = $_SESSION['rol'] ?? null;
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-bold text-primary" href="<?= $logeado ? 'home.php' : 'index.php' ?>">Medifast</a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain" aria-controls="navMain" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navMain">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item">
          <a class="nav-link" href="servicios.php">Servicios</a>
        </li>

        <li class="nav-item">
          <a class="nav-link" href="<?= ($rol === 'admin') ? 'ver_doctores.php' : 'doctores.php' ?>">
            Doctores
          </a>
        </li>

        <li class="nav-item">
          <a class="nav-link" href="ubicacion.php">Ubicación</a>
        </li>

        <li class="nav-item">
          <a class="nav-link" href="nosotros.php">Sobre Nosotros</a>
        </li>

        <?php if ($logeado && $rol === 'paciente'): ?>
          <li class="nav-item">
            <a class="nav-link" href="agendar.php">Agendar</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="mis_citas.php">Mis Citas</a>
          </li>
        <?php endif; ?>

        <?php if ($logeado && $rol === 'doctor'): ?>
          <li class="nav-item">
            <a class="nav-link" href="citas_doctor.php">Mis Citas (Doctor)</a>
          </li>
        <?php endif; ?>

        <?php if ($logeado && $rol === 'admin'): ?>
          <li class="nav-item">
            <a class="nav-link" href="ver_usuarios.php">Usuarios</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="crear_usuario.php">Crear Paciente</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="crear_doctor.php">Crear Doctor</a>
          </li>
        <?php endif; ?>
      </ul>

      <div class="d-flex align-items-center">
        <?php if ($logeado): ?>
          <span class="me-3 text-white">Hola, <?= htmlspecialchars($nombre) ?></span>
          <a href="logout.php" class="btn btn-outline-warning btn-sm">Cerrar Sesión</a>
        <?php else: ?>
          <a href="login.php" class="btn btn-outline-light btn-sm">Iniciar Sesión</a>
          <a href="register.php" class="btn btn-primary btn-sm ms-2">Registrarse</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<?php // Mensajes flash
flash_render(); ?>
