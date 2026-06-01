<?php
/**
 * availability.php
 * Utilidades para obtener horarios disponibles de un doctor en una fecha.
 *
 * Requiere:
 *   - Tabla horarios_doctor(doctor_id, dia_semana, hora_inicio, hora_fin, duracion_slot_min, activo)
 *   - Tabla bloqueos_doctor(doctor_id, fecha, hora_inicio, hora_fin)            [opcional]
 *   - Tabla citas(paciente_id, doctor_id, fecha, hora_inicio, hora_fin, estado) [estado <> 'cancelada' = ocupado]
 *
 * Este archivo NO abre conexión; recibe mysqli $cx desde afuera.
 */

/* ============================
 *  Helpers: fechas y tiempos
 * ============================ */

/**
 * Normaliza la fecha de entrada a Y-m-d.
 * Acepta d/m/Y o Y-m-d (cualquier otra cosa intenta con strtotime()).
 */
function normalizeDate(string $s): string {
    $s = trim($s);
    if ($s === '') return date('Y-m-d');

    // d/m/Y -> Y-m-d
    if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $s)) {
        [$d,$m,$y] = explode('/', $s);
        return sprintf('%04d-%02d-%02d', (int)$y, (int)$m, (int)$d);
    }

    // Y-m-d -> Y-m-d
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) {
        return $s;
    }

    $ts = strtotime($s);
    return $ts ? date('Y-m-d', $ts) : date('Y-m-d');
}

/** "HH:MM" -> minutos desde 00:00 */
function timeToMin(string $hhmm): int {
    $hhmm = substr($hhmm, 0, 5);
    [$h,$m] = array_map('intval', explode(':', $hhmm));
    return $h * 60 + $m;
}

/** minutos -> "HH:MM" */
function minToTime(int $m): string {
    $h = intdiv($m, 60);
    $mm = $m % 60;
    return sprintf('%02d:%02d', $h, $mm);
}

/** ¿Se solapa [i,f) con alguno de $ranges (cada rango tiene ['i'=>min,'f'=>min])? */
function rangesOverlapAny(int $i, int $f, array $ranges): bool {
    foreach ($ranges as $r) {
        if (max($i, $r['i']) < min($f, $r['f'])) return true;
    }
    return false;
}


/* ============================
 *  Consultas base
 * ============================ */

/**
 * Devuelve reglas (horarios_doctor) para un doctor en la fecha dada.
 * Intenta primero dia_semana = 1..7 (Lun..Dom). Si no hay, intenta dia_semana = 0..6 (Dom..Sáb).
 */
function get_doctor_day_rules(mysqli $cx, int $doctor_id, string $fecha): array {
    $fecha = normalizeDate($fecha);
    $ts    = strtotime($fecha);
    if ($ts === false) return [];

    // 1..7 (Lun..Dom)
    $dowN = (int) date('N', $ts);      // 1..7
    $sql  = "SELECT hora_inicio, hora_fin, duracion_slot_min
             FROM horarios_doctor
             WHERE doctor_id = ? AND dia_semana = ? AND activo = 1";
    $stmt = $cx->prepare($sql);
    $stmt->bind_param('ii', $doctor_id, $dowN);
    $stmt->execute();
    $res  = $stmt->get_result();
    $rows = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    if ($rows) return $rows;

    // 0..6 (Dom..Sáb) Fallback
    $dow0 = (int) date('w', $ts);      // 0..6 (0=Domingo)
    $stmt = $cx->prepare($sql);
    $stmt->bind_param('ii', $doctor_id, $dow0);
    $stmt->execute();
    $res  = $stmt->get_result();
    $rows = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

/** Devuelve bloqueos (vacaciones/feriados/etc.) para la fecha dada. */
function get_blockers(mysqli $cx, int $doctor_id, string $fecha): array {
    $fecha = normalizeDate($fecha);
    $stmt = $cx->prepare(
        "SELECT hora_inicio, hora_fin
         FROM bloqueos_doctor
         WHERE doctor_id = ? AND fecha = ?"
    );
    $stmt->bind_param('is', $doctor_id, $fecha);
    $stmt->execute();
    $res  = $stmt->get_result();
    $rows = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

/** Devuelve las franjas ya ocupadas del doctor en esa fecha (estado <> 'cancelada'). */
function get_taken_slots(mysqli $cx, int $doctor_id, string $fecha): array {
    $fecha = normalizeDate($fecha);
    $stmt = $cx->prepare(
        "SELECT TIME_FORMAT(hora_inicio, '%H:%i') AS hi,
                TIME_FORMAT(hora_fin,    '%H:%i') AS hf
         FROM citas
         WHERE doctor_id = ? AND fecha = ? AND estado <> 'cancelada'"
    );
    $stmt->bind_param('is', $doctor_id, $fecha);
    $stmt->execute();
    $res  = $stmt->get_result();
    $rows = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}


/* ============================
 *  Generación de disponibilidad
 * ============================ */

/**
 * Genera los slots libres para un doctor y fecha dada.
 * Retorna array de strings "HH:MM".
 */
function get_free_slots(mysqli $cx, int $doctor_id, string $fecha): array {
    $fecha = normalizeDate($fecha);

    $rules = get_doctor_day_rules($cx, $doctor_id, $fecha);
    if (!$rules) return []; // No atiende ese día

    $blocks = get_blockers($cx, $doctor_id, $fecha);
    $taken  = get_taken_slots($cx, $doctor_id, $fecha);

    // Normalizamos bloqueos/citas a minutos
    $blockRanges = array_map(fn($r) => [
        'i' => timeToMin($r['hora_inicio']),
        'f' => timeToMin($r['hora_fin']),
    ], $blocks);

    $takenRanges = array_map(fn($r) => [
        'i' => timeToMin($r['hi']),
        'f' => timeToMin($r['hf']),
    ], $taken);

    $nowDate = date('Y-m-d');
    $nowMin  = timeToMin(date('H:i'));

    $free = [];

    foreach ($rules as $r) {
        $start = timeToMin($r['hora_inicio']);
        $end   = timeToMin($r['hora_fin']);
        $step  = max(1, (int)$r['duracion_slot_min']); // seguridad

        for ($t = $start; $t + $step <= $end; $t += $step) {
            $slotI = $t;
            $slotF = $t + $step;

            // No ofrecer horas pasadas si la fecha es hoy
            if ($fecha === $nowDate && $slotI <= $nowMin) continue;

            // Filtra por bloqueos y por citas tomadas
            if (rangesOverlapAny($slotI, $slotF, $blockRanges)) continue;
            if (rangesOverlapAny($slotI, $slotF, $takenRanges)) continue;

            $free[] = minToTime($slotI);
        }
    }

    sort($free, SORT_STRING);
    return $free;
}
