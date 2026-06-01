<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require 'csrf.php';
require 'flash.php';
require 'conexion.php';
require 'availability.php';

if (!isset($_SESSION['id'])) { flash_set('error','Inicia sesión.'); header('Location: login.php'); exit; }

$cita_id = (int)($_GET['id'] ?? 0);
if (!$cita_id) { flash_set('error','Cita inválida.'); header('Location: ver_citas.php'); exit; }

$rol = $_SESSION['rol'] ?? 'paciente';
$uid = (int)$_SESSION['id'];

$stmt = $conexion->prepare("SELECT c.*, d.nombre AS doctor_nombre FROM citas c JOIN doctores d ON d.id=c.doctor_id WHERE c.id=?");
$stmt->bind_param('i', $cita_id);
$stmt->execute();
$cita = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$cita) { flash_set('error','Cita no encontrada.'); header('Location: ver_citas.php'); exit; }
if ($rol==='paciente' && (int)$cita['paciente_id'] !== $uid) { flash_set('error','No puedes modificar esta cita.'); header('Location: ver_citas.php'); exit; }

$fecha = $_GET['fecha'] ?? $cita['fecha'];
$slots = get_free_slots($conexion, (int)$cita['doctor_id'], $fecha);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Reagendar Cita</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="container py-4">
  <h1 class="h5 mb-3">Reagendar — Dr(a). <?= htmlspecialchars($cita['doctor_nombre']) ?></h1>

  <form class="row g-3 mb-3" method="get">
    <input type="hidden" name="id" value="<?= $cita_id ?>">
    <div class="col-md-3">
      <label class="form-label">Fecha</label>
      <input type="date" name="fecha" class="form-control" value="<?= htmlspecialchars($fecha) ?>">
    </div>
    <div class="col-md-2 align-self-end">
      <button class="btn btn-primary">Ver horarios</button>
    </div>
  </form>

  <div class="card card-body">
    <?php if (!$slots): ?>
      <div class="text-muted">No hay horarios disponibles para ese día.</div>
    <?php else: ?>
      <form action="procesar_reagendar.php" method="post" class="row g-2">
        <?php csrf_field(); ?>
        <input type="hidden" name="cita_id" value="<?= $cita_id ?>">
        <input type="hidden" name="fecha" value="<?= htmlspecialchars($fecha) ?>">
        <?php foreach ($slots as $s): ?>
          <div class="col-6 col-md-3">
            <label class="w-100">
              <input type="radio" class="btn-check" name="hora_inicio" value="<?= $s ?>" required>
              <span class="btn btn-outline-primary w-100"><?= $s ?></span>
            </label>
          </div>
        <?php endforeach; ?>
        <div class="col-12">
          <button class="btn btn-success mt-2">Confirmar nuevo horario</button>
        </div>
      </form>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
