<?php include("navbar.php"); ?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Ubicación - Medifast</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background-color: #f8f9fa;">
  <section class="container py-5">
    <h2 class="text-center text-primary mb-5">Nuestros Centros de Atención en Costa Rica</h2>

    <?php
    $mapas = [
      ["San José - Clínica Bíblica", "https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3939.058393640407!2d-84.08276342569362!3d9.928624673723858!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x8fa0e35cfe6f48e9%3A0xe9c938e03409701!2sHospital%20Cl%C3%ADnica%20B%C3%ADblica!5e0!3m2!1ses!2scr!4v1693789260609!5m2!1ses!2scr"],
      ["Heredia - Hospital San Vicente de Paúl", "https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d15701.546012441775!2d-84.11256311837853!3d10.003261154885575!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x8fa0fb23093f49ff%3A0x88141ad49d415010!2sHospital%20San%20Vicente%20de%20Paul%2C%20Heredia!5e0!3m2!1ses!2scr!4v1693789532986!5m2!1ses!2scr"],
      ["Cartago - Hospital Max Peralta", "https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3936.0134513484435!2d-83.92295472569026!3d9.862506590189716!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x8fa1e1100f8a52e5%3A0x54a401ef9ad64cf6!2sHospital%20Dr.%20Max%20Peralta%20Jim%C3%A9nez!5e0!3m2!1ses!2scr!4v1693789612101!5m2!1ses!2scr"]
    ];

    foreach ($mapas as $mapa) {
      echo '<div class="mb-5">';
      echo '  <h4 class="text-primary mb-3">' . $mapa[0] . '</h4>';
      echo '  <iframe src="' . $mapa[1] . '" width="100%" height="350" style="border:0;" allowfullscreen="" loading="lazy"></iframe>';
      echo '</div>';
    }
    ?>
  </section>
</body>
</html>
