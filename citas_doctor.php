<?php
// citas_doctor.php
if (session_status() === PHP_SESSION_NONE) session_start();

require 'csrf.php';
require 'flash.php';
require 'conexion.php';
require 'availability.php'; // útil si luego implementas reprogramar con slots

// Solo DOCTOR
if (!isset($_SESSION['id']) || (($_SESSION['rol'] ?? '') !== 'doctor')) {
    flash_set('error', 'Acceso solo para doctores.');
    header('Location: login.php'); exit;
}

/* ------------------------------------------------------------------
   Mapeo del usuario doctor -> registro en tabla doctores (id)
   Importante: hoy vinculamos por NOMBRE. Debe coincidir exactamente
   el nombre del usuario (sesión) con el campo doctores.nombre
------------------------------------------------------------------- */
$doctor_nombre = $_SESSION['nombre'] ?? '';
$docRow = null;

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

/* ------------------ Citas de este doctor (siempre TODAS) ------------------ */
$sql = "SELECT c.id, c.fecha, c.hora_inicio, c.hora_fin, c.estado, c.motivo,
               u.nombre AS paciente
        FROM citas c
        JOIN usuarios u ON u.id = c.paciente_id
        WHERE c.doctor_id = ?
        ORDER BY (c.estado='pendiente') DESC, c.fecha, c.hora_inicio";

$st = $conexion->prepare($sql);
$st->bind_param('i', $doctor_id_doctores);
$st->execute();
$res = $st->get_result();
$citas = $res->fetch_all(MYSQLI_ASSOC);
$st->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Mis Citas (Doctor) - Medifast</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'navbar.php'; ?>

<div class="container py-4">

  <!-- Encabezado con botón para crear nueva cita -->
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Citas del Doctor</h1>
    <a class="btn btn-success" href="nueva_cita_doctor.php">+ Nueva Cita</a>
  </div>

  <?php flash_render(); ?>

  <?php if (!$citas): ?>
    <div class="alert alert-light border">No hay citas.</div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-dark table-striped align-middle">
        <thead class="table-primary">
          <tr>
            <th>Fecha</th>
            <th>Hora</th>
            <th>Paciente</th>
            <th>Estado</th>
            <th>Motivo</th>
            <th class="text-center">Acciones</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($citas as $c): ?>
          <?php
            $estado       = $c['estado'];
            $isConfirmada = ($estado === 'confirmada');
            $isCancelada  = ($estado === 'cancelada');
          ?>
          <tr>
            <td><?= htmlspecialchars(date('d/m/Y', strtotime($c['fecha']))) ?></td>
            <td><?= htmlspecialchars($c['hora_inicio'].' - '.$c['hora_fin']) ?></td>
            <td><?= htmlspecialchars($c['paciente']) ?></td>
            <td>
              <?php if ($isConfirmada): ?>
                <span class="badge bg-success">Confirmada</span>
              <?php elseif ($estado === 'pendiente'): ?>
                <span class="badge bg-warning text-dark">Pendiente</span>
              <?php else: ?>
                <span class="badge bg-secondary">Cancelada</span>
              <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($c['motivo'] ?? '') ?></td>
            <td class="text-center">
              <?php if (!$isConfirmada && !$isCancelada): ?>
                <!-- Confirmar disponible sólo si no está confirmada ni cancelada -->
                <form class="d-inline" method="post" action="accion_cita.php">
                  <?php csrf_field(); ?>
                  <input type="hidden" name="id_cita" value="<?= (int)$c['id'] ?>">
                  <input type="hidden" name="accion" value="confirmar">
                  <button class="btn btn-sm btn-success">Confirmar</button>
                </form>
              <?php endif; ?>

              <?php if (!$isCancelada): ?>
                <!-- Cancelar disponible mientras no esté cancelada -->
                <form class="d-inline" method="post" action="accion_cita.php"
                      onsubmit="return confirm('¿Cancelar esta cita?');">
                  <?php csrf_field(); ?>
                  <input type="hidden" name="id_cita" value="<?= (int)$c['id'] ?>">
                  <input type="hidden" name="accion" value="cancelar">
                  <button class="btn btn-sm btn-danger">Cancelar</button>
                </form>

                <!-- Reprogramar disponible mientras no esté cancelada -->
                <a class="btn btn-sm btn-outline-info" href="reprogramar_cita.php?id=<?= (int)$c['id'] ?>">
                  Reprogramar
                </a>
              <?php else: ?>
                <span class="text-muted">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
</body>
</html>
