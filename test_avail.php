<?php
require 'conexion.php';
require 'availability.php';

$doctor_id = 1;
$fecha     = '2025-08-20'; // también puedes probar '20/08/2025'

$slots = get_free_slots($conexion, $doctor_id, $fecha);

echo "<pre>";
echo "Doctor: $doctor_id\n";
echo "Fecha normalizada: " . normalizeDate($fecha) . "\n\n";

echo "Reglas del día:\n";
print_r(get_doctor_day_rules($conexion, $doctor_id, $fecha));

echo "\nBloqueos del día:\n";
print_r(get_blockers($conexion, $doctor_id, $fecha));

echo "\nCitas del día:\n";
print_r(get_taken_slots($conexion, $doctor_id, $fecha));

echo "\nSLOTS LIBRES:\n";
print_r($slots);
