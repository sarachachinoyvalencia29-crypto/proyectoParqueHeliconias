<?php
// includes/conexion.php
$host = "localhost";
$usuario = "root";
$contrasena = "";
$base_datos = "parqueheliconias";

$conn = new mysqli($host, $usuario, $contrasena, $base_datos);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}
?>
