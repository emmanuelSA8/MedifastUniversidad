<?php
// nueva_cita_doctor.php — El doctor crea una cita para un paciente
if (session_status() === PHP_SESSION_NONE) session_start();

require 'csrf.php';
require 'flash.php';
require 'conexion.php';
require 'availability.php'; // normalizeDate(), get_free_slots(), get_doctor_day_rules(), timeToMin(), minToTime()

// Solo DOCTOR
if (!isset($_SESSION['id']) || (($_SESSION['rol'] ?? '') !== 'doctor')) {
    flash_set('error', 'Acceso solo para doctores.');
    header('Location: login.php'); exit;
}

/* -------- Mapeo del usuario doctor -> doctores.id --------
   Si luego agregas un user_id en doctores, actualiza este mapeo. */
$doctor_nombre = $_SESSION['nombre'] ?? '';
$st = $conexion->prepare("SELECT id, nombre, especialidad FROM doctores WHERE nombre = ? LIMIT 1");
$st->bind_param('s', $doctor_nombre);
$st->execute();
$res = $st->get_result();
$docRow = $res->fetch_assoc();
$st->close();

if (!$docRow) {
    flash_set('error', 'No se encontró tu registro en "doctores". Verifica que el nombre del usuario coincida con el de la tabla doctores.');
    header('Location: home.php'); exit;
}
$doctor_id_doctores = (int)$docRow['id'];

// Pacientes para el select
$pacientes = [];
$rs = $conexion->query("SELECT id, nombre, email FROM usuarios WHERE rol='paciente' ORDER BY nombre");
if ($rs) $pacientes = $rs->fetch_all(MYSQLI_ASSOC);

// Parámetros iniciales (GET)
$hoy       = date('Y-m-d');
$paciente_id = isset($_GET['paciente_id']) ? (int)$_GET['paciente_id'] : 0;
$fecha_raw   = $_GET['fecha'] ?? $hoy;
$fecha       = normalizeDate($fecha_raw);

// Slots para esa fecha
$slots = get_free_slots($conexion, $doctor_id_doctores, $fecha);

/* ----------------------- POST (Crear cita) ----------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_die();

    $paciente_id = (int)($_POST['paciente_id'] ?? 0);
    $fecha       = normalizeDate($_POST['fecha'] ?? '');
    $hora_inicio = trim($_POST['hora_inicio'] ?? '');
    $motivo      = trim($_POST['motivo'] ?? '');

    if ($paciente_id <= 0 || !$fecha || $hora_inicio === '') {
        flash_set('error', 'Completa paciente, fecha y horario.');
        header('Location: nueva_cita_doctor.php?paciente_id='.$paciente_id.'&fecha='.urlencode($fecha)); exit;
    }

    // Validar que el slot sigue libre
    $slotsCheck = get_free_slots($conexion, $doctor_id_doctores, $fecha);
    if (!in_array($hora_inicio, $slotsCheck, true)) {
        flash_set('error', 'Ese horario ya no está disponible. Elige otro.');
        header('Location: nueva_cita_doctor.php?paciente_id='.$paciente_id.'&fecha='.urlencode($fecha)); exit;
    }

    // Calcular hora_fin a partir de la regla del doctor
    $reglas = get_doctor_day_rules($conexion, $doctor_id_doctores, $fecha);
    if (!$reglas) {
        flash_set('error', 'No tienes horario para ese día.');
        header('Location: nueva_cita_doctor.php?paciente_id='.$paciente_id.'&fecha='.urlencode($fecha)); exit;
    }

    $duracion = null;
    $inicioMin = timeToMin($hora_inicio);
    foreach ($reglas as $r) {
        $start = timeToMin($r['hora_inicio']);
        $end   = timeToMin($r['hora_fin']);
        $step  = (int)$r['duracion_slot_min'];
        for ($t = $start; $t + $step <= $end; $t += $step) {
            if ($t === $inicioMin) { $duracion = $step; break 2; }
        }
    }
    if ($duracion === null) $duracion = 30; // fallback
    $hora_fin = minToTime($inicioMin + $duracion);

    // Insertar como CONFIRMADA (puedes cambiar a 'pendiente' si prefieres)
    $st = $conexion->prepare("INSERT INTO citas
        (paciente_id, doctor_id, fecha, hora_inicio, hora_fin, estado, motivo)
        VALUES (?,?,?,?,?,'confirmada',?)");
    $st->bind_param('iissss', $paciente_id, $doctor_id_doctores, $fecha, $hora_inicio, $hora_fin, $motivo);
    $ok = $st->execute();
    $st->close();

    if ($ok) {
        flash_set('success', 'Cita creada y confirmada.');
        header('Location: citas_doctor.php'); exit;
    } else {
        flash_set('error', 'No se pudo crear la cita. Intenta de nuevo.');
        header('Location: nueva_cita_doctor.php?paciente_id='.$paciente_id.'&fecha='.urlencode($fecha)); exit;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Nueva Cita (Doctor) - Medifast</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'navbar.php'; ?>

<div class="container py-4">
  <h1 class="h4 mb-3">Crear nueva cita</h1>
  <?php flash_render(); ?>

  <!-- Formulario GET para elegir paciente y fecha -->
  <form method="get" class="row g-3 mb-4">
    <div class="col-md-6">
      <label class="form-label">Paciente</label>
      <select name="paciente_id" class="form-select" required>
        <option value="">Seleccione...</option>
        <?php foreach ($pacientes as $p): ?>
          <option value="<?= (int)$p['id'] ?>" <?= $paciente_id===(int)$p['id']?'selected':'' ?>>
            <?= htmlspecialchars($p['nombre']) ?><?= $p['email'] ? ' — '.htmlspecialchars($p['email']) : '' ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="col-md-3">
      <label class="form-label">Fecha</label>
      <input type="date" name="fecha" class="form-control"
             value="<?= htmlspecialchars($fecha) ?>" min="<?= htmlspecialchars($hoy) ?>" required>
    </div>

    <div class="col-md-3 align-self-end">
      <button class="btn btn-primary w-100">Buscar horarios</button>
    </div>
  </form>

  <?php if ($paciente_id > 0): ?>
    <div class="card card-body">
      <h2 class="h6 mb-3">Horarios disponibles para el <?= htmlspecialchars(date('d/m/Y', strtotime($fecha))) ?></h2>
      <?php if (!$slots): ?>
        <div class="alert alert-light border">No hay horarios disponibles.</div>
      <?php else: ?>
        <form method="post" class="row g-2">
          <?php csrf_field(); ?>
          <input type="hidden" name="paciente_id" value="<?= (int)$paciente_id ?>">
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
            <input type="text" name="motivo" class="form-control" placeholder="Motivo (opcional)" maxlength="200">
          </div>
          <div class="col-12 mt-3">
            <button class="btn btn-success">Crear cita</button>
            <a class="btn btn-secondary" href="citas_doctor.php">Volver</a>
          </div>
        </form>
      <?php endif; ?>
    </div>
  <?php endif; ?>

</div>
</body>
</html>
