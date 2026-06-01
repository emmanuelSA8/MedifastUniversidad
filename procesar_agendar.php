<?php
// procesar_agendar.php
if (session_status() === PHP_SESSION_NONE) session_start();

require 'csrf.php';
require 'flash.php';
require 'conexion.php';
require 'availability.php'; // normalizeDate(), get_free_slots(), get_doctor_day_rules(), timeToMin(), minToTime()

// Lanza excepciones en errores de mysqli (más simple de manejar)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ---- Solo PACIENTES ----
if (!isset($_SESSION['id']) || (($_SESSION['rol'] ?? '') !== 'paciente')) {
    flash_set('error', 'Debes iniciar sesión como paciente.');
    header('Location: login.php'); exit;
}

verify_csrf_or_die();

// --------- Entrada ---------
$paciente_id = (int)$_SESSION['id'];
$doctor_id   = (int)($_POST['doctor_id'] ?? 0);          // debe ser doctores.id
$fecha       = normalizeDate($_POST['fecha'] ?? '');     // yyyy-mm-dd seguro
$hora_inicio = trim($_POST['hora_inicio'] ?? '');
$motivo      = trim($_POST['motivo'] ?? '');

// Limpieza básica
if (mb_strlen($motivo) > 200) $motivo = mb_substr($motivo, 0, 200);

// Validaciones mínimas
if ($doctor_id <= 0 || !$fecha || !$hora_inicio) {
    flash_set('error', 'Datos incompletos para agendar.');
    header('Location: agendar.php?doctor_id='.$doctor_id.'&fecha='.urlencode($fecha));
    exit;
}

// No permitir fechas pasadas (opcional; quítalo si quieres permitir)
$hoy = date('Y-m-d');
if ($fecha < $hoy) {
    flash_set('error', 'No puedes agendar en una fecha pasada.');
    header('Location: agendar.php?doctor_id='.$doctor_id.'&fecha='.urlencode($fecha));
    exit;
}

try {
    // 0) Verificar que el doctor exista (en doctores)
    $chk = $conexion->prepare("SELECT id FROM doctores WHERE id = ? LIMIT 1");
    $chk->bind_param('i', $doctor_id);
    $chk->execute();
    $exist = $chk->get_result()->fetch_row();
    $chk->close();

    if (!$exist) {
        flash_set('error', 'El doctor seleccionado no existe.');
        header('Location: agendar.php'); exit;
    }

    // 1) Revalidar que el slot sigue libre
    $slots = get_free_slots($conexion, $doctor_id, $fecha);
    if (!in_array($hora_inicio, $slots, true)) {
        flash_set('error', 'Ese horario ya no está disponible. Elige otro.');
        header('Location: agendar.php?doctor_id='.$doctor_id.'&fecha='.urlencode($fecha));
        exit;
    }

    // 2) Calcular hora_fin según la regla del día
    $reglas = get_doctor_day_rules($conexion, $doctor_id, $fecha);
    if (!$reglas) {
        flash_set('error', 'El doctor no atiende ese día.');
        header('Location: agendar.php?doctor_id='.$doctor_id.'&fecha='.urlencode($fecha));
        exit;
    }

    $inicioMin = timeToMin($hora_inicio);
    $duracion  = null;

    // Buscar la regla que cubre exactamente el slot elegido
    foreach ($reglas as $r) {
        $start = timeToMin($r['hora_inicio']);
        $end   = timeToMin($r['hora_fin']);
        $step  = (int)$r['duracion_slot_min'];

        // Genera los saltos de esa franja y encuentra el inicio exacto
        for ($t = $start; $t + $step <= $end; $t += $step) {
            if ($t === $inicioMin) {
                $duracion = $step;
                break 2;
            }
        }
    }
    if ($duracion === null) {
        // fallback prudente
        $duracion = 30;
    }
    $hora_fin = minToTime($inicioMin + $duracion);

    // 3) Insertar la cita en estado PENDIENTE
    //    (si ya existe otra cita en ese exacto doctor/fecha/hora_inicio, el índice único lo impedirá)
    $sql = "INSERT INTO citas (paciente_id, doctor_id, fecha, hora_inicio, hora_fin, estado, motivo)
            VALUES (?, ?, ?, ?, ?, 'pendiente', ?)";
    $st  = $conexion->prepare($sql);
    $st->bind_param('iissss', $paciente_id, $doctor_id, $fecha, $hora_inicio, $hora_fin, $motivo);
    $st->execute();
    $st->close();

    flash_set('success', 'Cita creada en estado PENDIENTE. El doctor debe confirmarla.');
    header('Location: mis_citas.php');  // página del paciente con su listado
    exit;

} catch (mysqli_sql_exception $e) {
    // 1062 -> duplicado (índice único de doctor_id + fecha + hora_inicio)
    if ((int)$e->getCode() === 1062) {
        flash_set('error', 'Ese horario ya se ocupó. Elige otro.');
    } else {
        // Mensaje general
        flash_set('error', 'No se pudo crear la cita. Intenta de nuevo.');
    }
    header('Location: agendar.php?doctor_id='.$doctor_id.'&fecha='.urlencode($fecha));
    exit;

} catch (Throwable $e) {
    // Cualquier otro error no-Mysqli
    flash_set('error', 'Ocurrió un error al crear la cita.');
    header('Location: agendar.php?doctor_id='.$doctor_id.'&fecha='.urlencode($fecha));
    exit;
}
