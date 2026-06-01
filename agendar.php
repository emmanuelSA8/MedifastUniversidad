<?php
// agendar.php
if (session_status() === PHP_SESSION_NONE) session_start();

require 'csrf.php';
require 'flash.php';
require 'conexion.php';
require 'availability.php'; // normalizeDate(), get_free_slots()

/* ────────────── Guards de acceso ────────────── */
if (!isset($_SESSION['id'])) {
  flash_set('error', 'Inicia sesión para continuar.');
  header('Location: login.php'); exit;
}

$rol = $_SESSION['rol'] ?? '';
if ($rol !== 'paciente') {
  flash_set('error', 'Esta página es solo para pacientes.');
  if ($rol === 'doctor') {
    header('Location: citas_doctor.php');   // Panel del médico
  } elseif ($rol === 'admin') {
    header('Location: ver_usuarios.php');   // Panel admin
  } else {
    header('Location: home.php');           // Fallback
  }
  exit;
}

/* ────────────── Parámetros base ────────────── */
$hoy       = date('Y-m-d');
$fecha_raw = $_GET['fecha'] ?? $hoy;
$fecha     = normalizeDate($fecha_raw); // Normaliza a Y-m-d (acepta dd/mm/yyyy)

/* ────────────── Doctores para el select ────────────── */
$docs_rs = $conexion->query("SELECT id, nombre, especialidad FROM doctores ORDER BY nombre");
$docs    = $docs_rs ? $docs_rs->fetch_all(MYSQLI_ASSOC) : [];

$doctor_id = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;
if ($doctor_id <= 0 && !empty($docs)) {
  // UX: si no han elegido, seleccionamos el primero
  $doctor_id = (int)$docs[0]['id'];
}

/* ────────────── Slots disponibles ────────────── */
$slots = [];
if ($doctor_id > 0) {
  $slots = get_free_slots($conexion, $doctor_id, $fecha);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Agendar cita - Medifast</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'navbar.php'; ?>

<div class="container py-4">
  <h1 class="h4 mb-3">Agendar Cita</h1>

  <?php flash_render(); ?>

  <form class="row g-3 mb-4" method="get" action="agendar.php" novalidate>
    <div class="col-md-5">
      <label class="form-label">Doctor</label>
      <select name="doctor_id" class="form-select" required>
        <option value="">Seleccione...</option>
        <?php foreach ($docs as $d): ?>
          <option value="<?= (int)$d['id'] ?>" <?= ($doctor_id === (int)$d['id']) ? 'selected' : '' ?>>
            <?= htmlspecialchars($d['nombre']) ?>
            <?php if (!empty($d['especialidad'])): ?>
              — <?= htmlspecialchars($d['especialidad']) ?>
            <?php endif; ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="col-md-3">
      <label class="form-label">Fecha</label>
      <input
        type="date"
        name="fecha"
        class="form-control"
        value="<?= htmlspecialchars($fecha) ?>"
        min="<?= htmlspecialchars($hoy) ?>"
        required
      >
    </div>

    <div class="col-md-2 align-self-end">
      <button class="btn btn-primary w-100">Buscar horarios</button>
    </div>

    <div class="col-md-2 align-self-end">
      <a class="btn btn-outline-secondary w-100" href="agendar.php">Limpiar</a>
    </div>
  </form>

  <?php if ($doctor_id > 0): ?>
    <div class="card shadow-sm">
      <div class="card-body">
        <h2 class="h6 mb-3">
          Horarios disponibles para el <?= htmlspecialchars(date('d/m/Y', strtotime($fecha))) ?>
        </h2>

        <?php if (empty($slots)): ?>
          <div class="alert alert-light border text-muted mb-0">
            No hay horarios disponibles.
          </div>
        <?php else: ?>
          <form action="procesar_agendar.php" method="post" class="row g-2">
            <?php csrf_field(); ?>
            <input type="hidden" name="doctor_id" value="<?= (int)$doctor_id ?>">
            <input type="hidden" name="fecha" value="<?= htmlspecialchars($fecha) ?>">

            <?php foreach ($slots as $s): ?>
              <div class="col-6 col-sm-4 col-md-3 col-lg-2">
                <label class="w-100">
                  <input type="radio" class="btn-check" name="hora_inicio" value="<?= htmlspecialchars($s) ?>" required>
                  <span class="btn btn-outline-primary w-100"><?= htmlspecialchars($s) ?></span>
                </label>
              </div>
            <?php endforeach; ?>

            <div class="col-12 mt-3">
              <input
                type="text"
                name="motivo"
                class="form-control"
                placeholder="Motivo (opcional)"
                maxlength="200"
              >
            </div>

            <div class="col-12 mt-3">
              <button class="btn btn-success">Confirmar cita</button>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>
</div>

</body>
</html>
