<?php
// reprogramar_cita.php
if (session_status() === PHP_SESSION_NONE) session_start();

require 'csrf.php';
require 'flash.php';
require 'conexion.php';
require 'availability.php'; // normalizeDate(), get_free_slots()

// Solo DOCTOR
if (!isset($_SESSION['id']) || (($_SESSION['rol'] ?? '') !== 'doctor')) {
    flash_set('error', 'Acceso solo para doctores.');
    header('Location: login.php'); exit;
}

// Mapeo usuario->doctores.id por nombre (igual que en citas_doctor.php)
$doctor_nombre = $_SESSION['nombre'] ?? '';
$st = $conexion->prepare("SELECT id, nombre FROM doctores WHERE nombre=? LIMIT 1");
$st->bind_param('s', $doctor_nombre);
$st->execute();
$res = $st->get_result();
$doc = $res->fetch_assoc();
$st->close();

if (!$doc) {
    flash_set('error', 'No se encontró tu registro en doctores.');
    header('Location: citas_doctor.php'); exit;
}
$doctor_id_doctores = (int)$doc['id'];

// -------- Obtener la cita --------
$cita_id = (int)($_GET['id'] ?? 0);
if ($cita_id <= 0) {
    flash_set('error', 'Falta el ID de la cita.');
    header('Location: citas_doctor.php'); exit;
}

$st = $conexion->prepare("
    SELECT id, paciente_id, doctor_id, fecha, hora_inicio, hora_fin, estado, motivo
    FROM citas
    WHERE id=? AND doctor_id=?
    LIMIT 1
");
$st->bind_param('ii', $cita_id, $doctor_id_doctores);
$st->execute();
$cita = $st->get_result()->fetch_assoc();
$st->close();

if (!$cita) {
    flash_set('error', 'Cita no encontrada o no pertenece a tu panel.');
    header('Location: citas_doctor.php'); exit;
}
if ($cita['estado'] === 'cancelada') {
    flash_set('error', 'No puedes reprogramar una cita cancelada.');
    header('Location: citas_doctor.php'); exit;
}

// Fecha seleccionada (por defecto, la de la cita)
$fecha_sel = normalizeDate($_GET['fecha'] ?? $cita['fecha']);

// Slots libres para la fecha seleccionada
$slots = get_free_slots($conexion, $doctor_id_doctores, $fecha_sel);

// Si estás viendo el mismo día de la cita, añade también el slot actual,
// para permitir mantener la misma hora sin que “desaparezca” del listado.
if ($fecha_sel === $cita['fecha']) {
    if (!in_array($cita['hora_inicio'], $slots, true)) {
        $slots[] = $cita['hora_inicio'];
    }
    sort($slots);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Reprogramar Cita - Medifast</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'navbar.php'; ?>

<div class="container py-4">
  <h1 class="h4 mb-3">Reprogramar Cita</h1>
  <?php flash_render(); ?>

  <div class="card shadow-sm mb-3">
    <div class="card-body">
      <p class="mb-2"><strong>Paciente:</strong> <?= htmlspecialchars($_SESSION['nombre'] ?? '') === $doctor_nombre ? htmlspecialchars($cita['motivo'] ?? '') : htmlspecialchars($cita['motivo'] ?? '') ?></p>
      <p class="mb-2"><strong>Fecha/hora actual:</strong>
        <?= htmlspecialchars(date('d/m/Y', strtotime($cita['fecha']))) ?>
        — <?= htmlspecialchars($cita['hora_inicio'].' - '.$cita['hora_fin']) ?>
      </p>
      <p class="mb-0"><strong>Estado:</strong>
        <?php if ($cita['estado'] === 'confirmada'): ?>
          <span class="badge bg-success">Confirmada</span>
        <?php elseif ($cita['estado'] === 'pendiente'): ?>
          <span class="badge bg-warning text-dark">Pendiente</span>
        <?php else: ?>
          <span class="badge bg-secondary">Cancelada</span>
        <?php endif; ?>
      </p>
    </div>
  </div>

  <form class="row g-3 mb-3" method="get" action="reprogramar_cita.php">
    <input type="hidden" name="id" value="<?= (int)$cita_id ?>">
    <div class="col-md-4">
      <label class="form-label">Fecha nueva</label>
      <input type="date" name="fecha" class="form-control"
             value="<?= htmlspecialchars($fecha_sel) ?>" required>
    </div>
    <div class="col-md-2 align-self-end">
      <button class="btn btn-primary w-100">Buscar horarios</button>
    </div>
    <div class="col-md-2 align-self-end">
      <a class="btn btn-outline-secondary w-100" href="citas_doctor.php">Volver</a>
    </div>
  </form>

  <div class="card shadow-sm">
    <div class="card-body">
      <h2 class="h6 mb-3">Horarios disponibles para el <?= htmlspecialchars(date('d/m/Y', strtotime($fecha_sel))) ?></h2>

      <?php if (empty($slots)): ?>
        <div class="alert alert-light border text-muted mb-0">
          No hay horarios disponibles para ese día.
        </div>
      <?php else: ?>
        <form action="reprogramar_guardar.php" method="post" class="row g-2">
          <?php csrf_field(); ?>
          <input type="hidden" name="id_cita" value="<?= (int)$cita_id ?>">
          <input type="hidden" name="fecha" value="<?= htmlspecialchars($fecha_sel) ?>">

          <?php foreach ($slots as $s): ?>
            <div class="col-6 col-sm-4 col-md-3 col-lg-2">
              <label class="w-100">
                <input type="radio" class="btn-check" name="hora_inicio"
                       value="<?= htmlspecialchars($s) ?>"
                       <?= ($fecha_sel === $cita['fecha'] && $s === $cita['hora_inicio']) ? 'checked' : '' ?>
                       required>
                <span class="btn btn-outline-primary w-100"><?= htmlspecialchars($s) ?></span>
              </label>
            </div>
          <?php endforeach; ?>

          <div class="col-12 mt-3">
            <button class="btn btn-success">Guardar cambios</button>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>
</body>
</html>
