<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require 'csrf.php';
require 'flash.php';

/* Si YA hay sesión, no mostramos el formulario.
   Llevamos directo al dashboard según rol. */
if (!empty($_SESSION['id'])) {
  $rol = $_SESSION['rol'] ?? '';
  if ($rol === 'doctor') { header('Location: citas_doctor.php'); exit; }
  if ($rol === 'admin')  { header('Location: ver_usuarios.php'); exit; }
  header('Location: home.php'); exit; // paciente (u otro)
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Iniciar Sesión - Medifast</title>
  <link rel="stylesheet" href="style.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<?php include 'navbar.php'; ?>

<section class="d-flex justify-content-center align-items-center" style="min-height: 100vh;">
  <div class="card p-4 bg-dark text-white shadow" style="width: 100%; max-width: 400px;">
    <h2 class="text-center text-primary mb-4">Iniciar Sesión</h2>

    <?php flash_render(); ?>

    <form action="procesar_login.php" method="POST">
      <?php csrf_field(); ?>
      <div class="mb-3">
        <label for="email" class="form-label">Correo electrónico</label>
        <input type="email" name="email" id="email" class="form-control" placeholder="ejemplo@correo.com" required>
      </div>
      <div class="mb-3">
        <label for="password" class="form-label">Contraseña</label>
        <input type="password" name="password" id="password" class="form-control" placeholder="Tu contraseña" required>
      </div>
      <button type="submit" class="btn btn-primary w-100">Ingresar</button>
    </form>

    <div class="mt-3 text-center">
      <a href="register.php" class="text-info">¿No tienes cuenta? Regístrate</a><br>
      <a href="recuperar.php" class="text-info">¿Olvidaste tu contraseña?</a>
    </div>

    <a href="index.php" class="btn btn-link text-info mt-3">← Volver al inicio</a>
  </div>
</section>

<footer class="text-center py-4 mt-5">
  <p>&copy; 2025 Medifast</p>
</footer>
</body>
</html>
