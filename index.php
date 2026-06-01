<?php
if (session_status() === PHP_SESSION_NONE) session_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Bienvenido a Medifast</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { font-family: "Segoe UI", sans-serif; background-color: #f8f9fa; }
    .hero { background: linear-gradient(to right, #007bff, #0056b3); color: white; padding: 100px 20px; text-align: center; }
    .hero h1 { font-size: 3rem; font-weight: bold; }
    .hero p { font-size: 1.2rem; margin-top: 15px; }
    .btn-acceso { margin-top: 25px; }
    .icono { font-size: 2rem; color: #007bff; }
    .seccion { padding: 60px 20px; }
    footer { background-color: #212529; color: white; text-align: center; padding: 20px; }
    .card { border: none; transition: transform 0.3s; }
    .card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
  </style>
</head>
<body>

  <?php include 'navbar.php'; ?>

  <!-- Sección Hero -->
  <section class="hero">
    <h1>Bienvenido a Medifast</h1>
    <p>Tu salud, nuestra prioridad. Atención médica profesional y humana a tu alcance.</p>

    <?php
      $logeado = isset($_SESSION['id']);
      $rol = $_SESSION['rol'] ?? null;

      // CTA dinámico según estado/rol
      if (!$logeado) {
        echo '<a href="login.php" class="btn btn-light btn-lg btn-acceso">Iniciar Sesión</a>';
      } else {
        if ($rol === 'paciente') {
          echo '<a href="agendar.php" class="btn btn-light btn-lg btn-acceso">Agendar cita</a>
                <a href="ver_citas.php" class="btn btn-outline-light btn-lg btn-acceso ms-2">Mis citas</a>';
        } elseif ($rol === 'doctor') {
          echo '<a href="ver_citas.php?modo=doctor" class="btn btn-light btn-lg btn-acceso">Ver mis citas</a>';
        } elseif ($rol === 'admin') {
          echo '<a href="ver_usuarios.php" class="btn btn-light btn-lg btn-acceso">Panel administrador</a>';
        }
      }
    ?>
  </section>

  <!-- Servicios -->
  <section class="seccion text-center">
    <h2 class="text-primary mb-5">Nuestros Servicios</h2>
    <div class="container">
      <div class="row g-4">
        <div class="col-md-4">
          <div class="card p-4 shadow-sm h-100">
            <div class="icono mb-3">🩺</div>
            <h5 class="fw-bold text-primary">Consulta General</h5>
            <p>Evaluaciones, chequeos y seguimiento clínico general para todas las edades.</p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card p-4 shadow-sm h-100">
            <div class="icono mb-3">👶</div>
            <h5 class="fw-bold text-primary">Pediatría</h5>
            <p>Cuidado especializado para niños y adolescentes por profesionales capacitados.</p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card p-4 shadow-sm h-100">
            <div class="icono mb-3">👩‍⚕️</div>
            <h5 class="fw-bold text-primary">Ginecología</h5>
            <p>Salud femenina integral: planificación, control prenatal y más.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Doctores destacados -->
  <section class="seccion text-center bg-light">
    <h2 class="text-primary mb-5">Nuestro Equipo Médico</h2>
    <div class="container">
      <div class="row g-4">
        <div class="col-md-6 col-lg-4">
          <div class="card p-4 shadow-sm h-100">
            <h5 class="text-primary fw-bold">Dra. María López</h5>
            <p>Especialista en Medicina General</p>
          </div>
        </div>
        <div class="col-md-6 col-lg-4">
          <div class="card p-4 shadow-sm h-100">
            <h5 class="text-primary fw-bold">Dr. Juan Pérez</h5>
            <p>Especialista en Pediatría</p>
          </div>
        </div>
        <div class="col-md-6 col-lg-4">
          <div class="card p-4 shadow-sm h-100">
            <h5 class="text-primary fw-bold">Dra. Ana Gómez</h5>
            <p>Especialista en Ginecología</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Ubicación -->
  <section class="seccion text-center">
    <h2 class="text-primary mb-4">Encuéntranos</h2>
    <div class="container">
      <div class="ratio ratio-16x9 shadow-sm">
        <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3939.058393640407!2d-84.08276342569362!3d9.928624673723858!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x8fa0e35cfe6f48e9%3A0xe9c938e03409701!2sHospital%20Cl%C3%ADnica%20B%C3%ADblica!5e0!3m2!1ses!2scr!4v1693789260609!5m2!1ses!2scr" allowfullscreen loading="lazy" style="border:0;"></iframe>
      </div>
    </div>
  </section>

  <footer class="mt-5">
    <p>&copy; 2025 Medifast | Tu bienestar es nuestra misión</p>
  </footer>
</body>
</html>
