<?php
require 'conexion.php';

$tests = [
  ['email' => 'admin@medifast.com',    'plain' => 'admin123'],
  ['email' => 'paciente@medifast.com', 'plain' => 'paciente123'],
  ['email' => 'doctor@medifast.com',   'plain' => 'doctor123'],
];

foreach ($tests as $t) {
    $stmt = $conexion->prepare('SELECT password FROM usuarios WHERE email=?');
    $stmt->bind_param('s', $t['email']);
    $stmt->execute();
    $hash = $stmt->get_result()->fetch_assoc()['password'] ?? null;

    echo "<pre>";
    echo "Usuario: {$t['email']}\n";
    echo "Largo hash: " . ($hash ? strlen($hash) : 0) . "\n";
    echo "password_verify: " . ( $hash && password_verify($t['plain'], $hash) ? 'true' : 'false') . "\n";
    echo "</pre>";
}
