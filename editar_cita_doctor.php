<?php
// editar_cita_doctor.php
if (session_status() === PHP_SESSION_NONE) session_start();

require 'csrf.php';
require 'flash.php';
require 'conexion.php';
require 'availability.php';

if (!isset($_SESSION['id']) || (($_SESSION['rol'] ?? '') !== 'doctor')) {
    flash_set('error','Acceso solo para doctores.');
    header('Location: login.php'); exit;
}

$id_cita = (int)($_GET['id'] ?? 0);
if ($id_cita <= 0) { header('Location: citas_doctor.php'); exit; }

// Mapeo usuario->doctores.id
$doctor_nombre = $_SESSION['nombre'] ?? '';
$st = $conexion->prepare("SELECT id FROM doctores WHERE nombre=? LIMIT 1");
$st->bind_param('s', $doctor_nombre);
$st->execute();
$res = $st->get_result();
$doc = $res->fetch_assoc();
$st->close();
if (!$doc) { flash_set('error','No se encontró tu registro en doctores.'); header('Location: citas_doctor.php'); exit; }
$doctor_id_doctores = (int)$doc['id'];

// Traer cita
$st = $conexion->prepare("SELECT id, fecha, hora_inicio, hora_fin, estado, motivo, paciente_id, doctor_id
                          FROM citas WHERE id=? AND doctor_id=?");
$st->bind_param('ii', $id_cita, $doctor_id_doctores);
$st->execute();
$res = $st->get_result();
$cita = $res->fetch_assoc();
$st->close();

if (!$cita) { flash_set('error','Cita no encontrada.'); header('Location: citas_doctor.php'); exit; }

$fecha = normalizeDate($_GET['fecha'] ?? $cita['fecha']);
$slots = get_free_slots($conexion, $doctor_id_doctores, $fecha);

// Incluir el slot actual por si el doctor lo quiere mantener
if (!in_array(substr($cita['hora_inicio'],0,5), $slots, true)) {
    array_unshift($slots, substr($cita['hora_inicio'],0,5));
}

// Procesar actualización
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_die();

    $nueva_fecha = normalizeDate($_POST['fecha'] ?? '');
    $nuevo_ini   = trim($_POST['hora_inicio'] ?? '');
    if (!$nueva_fecha || !$nuevo_ini) {
        flash_set('error', 'Completa fecha y hora.'); header('Location: editar_cita_doctor.php?id='.$id_cita.'&fecha='.$nueva_fecha); exit;
    }

    // Duración según regla
    $reglas = get_doctor_day_rules($conexion, $doctor_id_doctores, $nueva_fecha);
    $dur = 30;
    $inicioMin = timeToMin($nuevo_ini);
    foreach ($reglas as $r) {
        $start = timeToMin($r['hora_inicio']);
        $end   = timeToMin($r['hora_fin']);
        $step  = (int)$r['duracion_slot_min'];
        for ($t=$start; $t+$step<=$end; $t+=$step) {
            if ($t === $inicioMin) { $dur = $step; break 2; }
        }
    }
    $nuevo_fin = minToTime($inicioMin + $dur);

    $st = $conexion->prepare("UPDATE citas
                              SET fecha=?, hora_inicio=?, hora_fin=?
                              WHERE id=? AND doctor_id=?");
    $st->bind_param('sssii', $nueva_fecha, $nuevo_ini, $nuevo_fin, $id_cita, $doctor_id_doctores);
    $st->execute();
    if ($st->affected_rows > 0) {
        flash_set('success', 'Cita reprogramada.');
    } else {
        flash_set('error', 'No se actualizó la cita (¿mismos datos?).');
    }
    $st->close();
    header('Location: citas_doctor.php'); exit;
}

?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Reprogramar Cita - Medifast</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'navbar.php'; ?>

<div class="container py-4">
  <h1 class="h5 mb-3">Reprogramar Cita</h1>
  <?php flash_render(); ?>

  <form method="get" class="row g-2 mb-3">
    <input type="hidden" name="id" value="<?= (int)$id_cita ?>">
    <div class="col-auto">
      <label class="form-label">Fecha</label>
      <input type="date" name="fecha" value="<?= htmlspecialchars($fecha) ?>" class="form-control" required>
    </div>
    <div class="col-auto align-self-end">
      <button class="btn btn-outline-primary">Buscar horarios</button>
    </div>
  </form>

  <form method="post" class="row g-2">
    <?php csrf_field(); ?>
    <input type="hidden" name="fecha" value="<?= htmlspecialchars($fecha) ?>">
    <div class="col-12">
      <label class="form-label">Elige hora</label>
      <div class="row g-2">
        <?php foreach ($slots as $s): ?>
          <div class="col-6 col-sm-4 col-md-3 col-lg-2">
            <label class="w-100">
              <input type="radio" class="btn-check" name="hora_inicio" value="<?= htmlspecialchars($s) ?>"
                     <?= ($s === substr($cita['hora_inicio'],0,5) ? 'checked' : '') ?> required>
              <span class="btn btn-outline-primary w-100"><?= htmlspecialchars($s) ?></span>
            </label>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="col-12 mt-3">
      <button class="btn btn-success">Guardar cambios</button>
      <a href="citas_doctor.php" class="btn btn-outline-secondary">Volver</a>
    </div>
  </form>
</div>
</body>
</html>
