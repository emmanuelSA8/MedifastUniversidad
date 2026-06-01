<?php
// agendar.php
if (session_status() === PHP_SESSION_NONE) session_start();
require 'csrf.php';
require 'flash.php';
require 'conexion.php';
require 'availability.php';

// Solo PACIENTE puede agendar
if (!isset($_SESSION['id']) || ($_SESSION['rol'] ?? '') !== 'paciente') {
  flash_set('error','Debes iniciar sesión como paciente.');
  header('Location: login.php'); exit;
}

// Parámetros de búsqueda
$doctor_id = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;
$fecha     = $_GET['fecha'] ?? date('Y-m-d');

// Listado de doctores (si solo usas a la Dra. María López, igual dejamos el combo listo)
$docs = $conexion->query("SELECT id, nombre, especialidad FROM doctores ORDER BY nombre")->fetch_all(MYSQLI_ASSOC);

// Slots libres (si ya eligió doctor)
$slots = [];
if ($doctor_id > 0 && $fecha) {
  $slots = get_free_slots($conexion, $doctor_id, $fecha);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Agendar Cita - Medifast</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container py-4">
  <h1 class="h4 mb-4">Agendar Cita</h1>

  <!-- Filtros: doctor + fecha -->
  <form class="row g-3 mb-4" method="get">
    <div class="col-md-5">
      <label class="form-label">Doctor</label>
      <select name="doctor_id" class="form-select" required>
        <option value="">Seleccione...</option>
        <?php foreach ($docs as $d): ?>
          <option value="<?= $d['id'] ?>" <?= $doctor_id===$d['id'] ? 'selected':'' ?>>
            <?= htmlspecialchars($d['nombre']) ?><?= $d['especialidad'] ? ' — '.htmlspecialchars($d['especialidad']) : '' ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="col-md-3">
      <label class="form-label">Fecha</label>
      <input type="date" name="fecha" class="form-control" value="<?= htmlspecialchars($fecha) ?>" required>
    </div>

    <div class="col-md-2 align-self-end">
      <button class="btn btn-primary w-100">Buscar horarios</button>
    </div>
  </form>

  <?php if ($doctor_id > 0): ?>
    <div class="card">
      <div class="card-body">
        <h2 class="h6 mb-3">Horarios disponibles — <?= date('d/m/Y', strtotime($fecha)) ?></h2>

        <?php if (!$slots): ?>
          <div class="alert alert-info mb-0">No hay horarios disponibles para esa fecha.</div>
        <?php else: ?>
          <form action="procesar_agendar.php" method="post" class="row g-2">
            <?php csrf_field(); ?>
            <input type="hidden" name="doctor_id" value="<?= $doctor_id ?>">
            <input type="hidden" name="fecha" value="<?= htmlspecialchars($fecha) ?>">

            <?php foreach ($slots as $s): ?>
              <div class="col-6 col-sm-4 col-md-3 col-lg-2">
                <label class="w-100">
                  <input type="radio" class="btn-check" name="hora_inicio" value="<?= $s ?>" required>
                  <span class="btn btn-outline-primary w-100"><?= $s ?></span>
                </label>
              </div>
            <?php endforeach; ?>

            <div class="col-12 mt-3">
              <input type="text" name="motivo" class="form-control" placeholder="Motivo (opcional)">
            </div>

            <div class="col-12 mt-2">
              <button class="btn btn-success">Confirmar cita</button>
              <a class="btn btn-outline-secondary ms-2" href="ver_citas.php">Ver mis citas</a>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>
</div>

</body>
</html>
