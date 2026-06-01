<?php
// reprogramar_paciente.php
if (session_status() === PHP_SESSION_NONE) session_start();

require 'csrf.php';
require 'flash.php';
require 'conexion.php';
require 'availability.php'; // normalizeDate(), get_free_slots()

// Solo PACIENTE
if (!isset($_SESSION['id']) || (($_SESSION['rol'] ?? '') !== 'paciente')) {
    flash_set('error', 'Acceso solo para pacientes.');
    header('Location: login.php'); exit;
}

$paciente_id = (int)$_SESSION['id'];

// -------- Obtener la cita --------
$cita_id = (int)($_GET['id'] ?? 0);
if ($cita_id <= 0) {
    flash_set('error', 'Falta el ID de la cita.');
    header('Location: mis_citas.php'); exit;
}

$st = $conexion->prepare("
    SELECT c.id, c.paciente_id, c.doctor_id, c.fecha, c.hora_inicio, c.hora_fin, c.estado, c.motivo,
           d.nombre AS doctor_nombre, d.especialidad
    FROM citas c
    JOIN doctores d ON d.id = c.doctor_id
    WHERE c.id=? AND c.paciente_id=?
    LIMIT 1
");
$st->bind_param('ii', $cita_id, $paciente_id);
$st->execute();
$cita = $st->get_result()->fetch_assoc();
$st->close();

if (!$cita) {
    flash_set('error', 'Cita no encontrada.');
    header('Location: mis_citas.php'); exit;
}
if ($cita['estado'] === 'cancelada') {
    flash_set('error', 'No puedes reprogramar una cita cancelada.');
    header('Location: mis_citas.php'); exit;
}

// Fecha seleccionada (por defecto, la de la cita)
$fecha_sel = normalizeDate($_GET['fecha'] ?? $cita['fecha']);

// Slots libres para la fecha seleccionada
$slots = get_free_slots($conexion, (int)$cita['doctor_id'], $fecha_sel);

// Si es el mismo día, incluye el slot actual para no “perderlo”
if ($fecha_sel === $cita['fecha'] && !in_array($cita['hora_inicio'], $slots, true)) {
    $slots[] = $cita['hora_inicio'];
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
      <p class="mb-1"><strong>Doctor:</strong>
        <?= htmlspecialchars($cita['doctor_nombre']) ?>
        <?php if (!empty($cita['especialidad'])): ?>
          — <?= htmlspecialchars($cita['especialidad']) ?>
        <?php endif; ?>
      </p>
      <p class="mb-1"><strong>Fecha/hora actual:</strong>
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

  <form class="row g-3 mb-3" method="get" action="reprogramar_paciente.php">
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
      <a class="btn btn-outline-secondary w-100" href="mis_citas.php">Volver</a>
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
        <form action="reprogramar_paciente_guardar.php" method="post" class="row g-2">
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
