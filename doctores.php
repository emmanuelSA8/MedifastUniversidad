<?php
include("conexion.php");
include("navbar.php");
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Doctores - Medifast</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background-color: #f8f9fa;">
  <section class="container py-5">
    <h2 class="text-center text-primary mb-5">Nuestro Equipo Médico</h2>

    <div class="row g-4">
      <?php
        $sql = "SELECT * FROM doctores";
        $resultado = $conexion->query($sql);

        if ($resultado->num_rows > 0) {
          while ($doc = $resultado->fetch_assoc()) {
            echo '<div class="col-md-6 col-lg-4">';
            echo '  <div class="card h-100 shadow-sm">';
            echo '    <div class="card-body">';
            echo '      <h5 class="card-title text-primary">' . htmlspecialchars($doc["nombre"]) . '</h5>';
            echo '      <p class="mb-1"><strong>Especialidad:</strong> ' . htmlspecialchars($doc["especialidad"]) . '</p>';
            echo '      <p class="mb-1"><strong>Correo:</strong> ' . htmlspecialchars($doc["correo"]) . '</p>';
            echo '      <p class="mb-1"><strong>Teléfono:</strong> ' . htmlspecialchars($doc["telefono"]) . '</p>';
            echo '      <p>' . htmlspecialchars($doc["descripcion"]) . '</p>';
            echo '    </div>';
            echo '  </div>';
            echo '</div>';
          }
        } else {
          echo '<p class="text-center text-muted">No hay doctores registrados.</p>';
        }
      ?>
    </div>
  </section>
</body>
</html>
