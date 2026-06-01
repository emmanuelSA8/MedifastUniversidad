<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require 'csrf.php';
require 'flash.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Registrarse - Medifast</title>
  <link rel="stylesheet" href="style.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<?php include 'navbar.php'; ?>

<section class="d-flex justify-content-center align-items-center" style="min-height: 100vh;">
  <div class="card p-4 bg-dark text-white shadow" style="width: 100%; max-width: 450px;">
    <h2 class="text-center text-primary mb-4">Crear Cuenta</h2>

    <form action="procesar_registro.php" method="POST">
      <?php csrf_field(); ?>
      <div class="mb-3">
        <label class="form-label">Nombre completo</label>
        <input type="text" name="nombre" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Correo electrónico</label>
        <input type="email" name="email" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Contraseña</label>
        <input type="password" name="password" class="form-control" required minlength="6">
      </div>

      <!-- El rol real se fuerza a 'paciente' en procesar_registro.php -->
      <button type="submit" class="btn btn-primary w-100">Registrarse</button>
    </form>

    <div class="mt-3 text-center">
      <a href="login.php" class="text-info">¿Ya tienes cuenta? Inicia sesión</a>
    </div>
    <a href="index.php" class="btn btn-link text-info mt-3">← Volver al inicio</a>
  </div>
</section>

</body>
</html>
