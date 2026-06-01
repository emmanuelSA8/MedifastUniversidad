<?php
// mis_citas.php
if (session_status() === PHP_SESSION_NONE) session_start();

require 'csrf.php';
require 'flash.php';
require 'conexion.php';

// Solo PACIENTE
if (!isset($_SESSION['id']) || (($_SESSION['rol'] ?? '') !== 'paciente')) {
    flash_set('error', 'Debes iniciar sesión como paciente.');
    header('Location: login.php'); exit;
}

$paciente_id = (int)$_SESSION['id'];

$sql = "SELECT c.id, c.fecha, c.hora_inicio, c.hora_fin, c.estado, c.motivo,
               d.nombre AS doctor, d.especialidad
        FROM citas c
        JOIN doctores d ON d.id = c.doctor_id
        WHERE c.paciente_id = ?
        ORDER BY c.fecha DESC, c.hora_inicio DESC";

$st = $conexion->prepare($sql);
$st->bind_param('i', $paciente_id);
$st->execute();
$res = $st->get_result();
$citas = $res->fetch_all(MYSQLI_ASSOC);
$st->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Mis Citas - Medifast</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'navbar.php'; ?>

<div class="container py-4">
  <h1 class="h4 mb-3">Mis Citas</h1>
  <?php flash_render(); ?>

  <?php if (!$citas): ?>
    <div class="alert alert-light border">Aún no tienes citas.</div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-dark table-striped align-middle">
        <thead class="table-primary">
          <tr>
            <th>Fecha</th>
            <th>Hora</th>
            <th>Doctor</th>
            <th>Estado</th>
            <th>Motivo</th>
            <th class="text-center">Acciones</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($citas as $c): ?>
          <tr>
            <td><?= htmlspecialchars(date('d/m/Y', strtotime($c['fecha']))) ?></td>
            <td><?= htmlspecialchars($c['hora_inicio'].' - '.$c['hora_fin']) ?></td>
            <td>
              <?= htmlspecialchars($c['doctor']) ?>
              <?php if (!empty($c['especialidad'])): ?>
                — <?= htmlspecialchars($c['especialidad']) ?>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($c['estado'] === 'confirmada'): ?>
                <span class="badge bg-success">Confirmada</span>
              <?php elseif ($c['estado'] === 'pendiente'): ?>
                <span class="badge bg-warning text-dark">Pendiente</span>
              <?php else: ?>
                <span class="badge bg-secondary">Cancelada</span>
              <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($c['motivo'] ?? '') ?></td>
            <td class="text-center">
              <?php if ($c['estado'] !== 'cancelada'): ?>
                <a class="btn btn-sm btn-outline-info"
                   href="reprogramar_paciente.php?id=<?= (int)$c['id'] ?>">
                  Reprogramar
                </a>
                <!--
                Si más adelante quieres permitir que el paciente cancele,
                puedes añadir un formulario POST con CSRF hacia un handler tipo
                'accion_cita_paciente.php' que ponga estado='cancelada'.
                -->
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
