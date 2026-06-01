<?php include("navbar.php"); ?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Servicios - Medifast</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background-color: #f8f9fa;">
  <section class="container py-5">
    <h2 class="text-center text-primary mb-5">Nuestros Servicios</h2>

    <div class="row g-4">
      <?php
        $servicios = [
          ["Consulta General", "Evaluaciones médicas, control de signos vitales y chequeos generales."],
          ["Atención Pediátrica", "Cuidados especializados para niños, desde recién nacidos hasta adolescentes."],
          ["Ginecología", "Planificación familiar, control prenatal y salud femenina integral."],
          ["Laboratorio Clínico", "Exámenes de laboratorio como sangre, orina y pruebas especiales."],
          ["Medicina Preventiva", "Vacunación, chequeos periódicos y educación en salud."]
        ];

        foreach ($servicios as $serv) {
          echo '<div class="col-md-6 col-lg-4">';
          echo '  <div class="card h-100 shadow-sm">';
          echo '    <div class="card-body">';
          echo '      <h5 class="card-title text-primary">' . $serv[0] . '</h5>';
          echo '      <p class="card-text">' . $serv[1] . '</p>';
          echo '    </div>';
          echo '  </div>';
          echo '</div>';
        }
      ?>
    </div>
  </section>
</body>
</html>
