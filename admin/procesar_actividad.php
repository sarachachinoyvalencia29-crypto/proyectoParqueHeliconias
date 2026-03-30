<?php
include('../includes/conexion.php');
include('../includes/verificar_admin.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = $_POST['nombre'];
    $descripcion = $_POST['descripcion'];
    $duracion = $_POST['duracion_minutos'];
    $cupo = $_POST['cupo_maximo'];
    $activo = $_POST['activo'];

    $sql = "INSERT INTO actividades (nombre, descripcion, duracion_minutos, cupo_maximo, activo)
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssiii", $nombre, $descripcion, $duracion, $cupo, $activo);

    if ($stmt->execute()) {
        echo "<script>alert('✅ Actividad agregada exitosamente'); window.location='actividades.php';</script>";
    } else {
        echo "<script>alert('❌ Error al guardar la actividad'); window.history.back();</script>";
    }

    $stmt->close();
    $conn->close();
}
?>
