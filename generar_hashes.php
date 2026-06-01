<?php
echo "Admin: " . password_hash("admin123", PASSWORD_BCRYPT) . "\n";
echo "Paciente: " . password_hash("paciente123", PASSWORD_BCRYPT) . "\n";
echo "Doctor: " . password_hash("doctor123", PASSWORD_BCRYPT) . "\n";
?>
