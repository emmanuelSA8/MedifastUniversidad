<?php
$host = "localhost";
$usuario = "root";
$contrasena = "emma1234"; 
$base_de_datos = "medifast";

// Crear conexión
$conexion = new mysqli($host, $usuario, $contrasena, $base_de_datos);

// Verificar conexión
if ($conexion->connect_error) {
    die("Conexión fallida: " . $conexion->connect_error);
}

// Opcional: cambiar a UTF-8
$conexion->set_charset("utf8");
?>
