<?php
require 'conexion.php';

$usuarios = [
  ['email' => 'admin@medifast.com',    'pass' => 'admin123'],
  ['email' => 'paciente@medifast.com', 'pass' => 'paciente123'],
  ['email' => 'doctor@medifast.com',   'pass' => 'doctor123'],
];

foreach ($usuarios as $u) {
    $hash = password_hash($u['pass'], PASSWORD_BCRYPT);
    $stmt = $conexion->prepare("UPDATE usuarios SET password=? WHERE email=?");
    $stmt->bind_param("ss", $hash, $u['email']);
    $stmt->execute();
    echo "Usuario {$u['email']} actualizado. Hash generado: {$hash} (len=" . strlen($hash) . ")<br>";
}
