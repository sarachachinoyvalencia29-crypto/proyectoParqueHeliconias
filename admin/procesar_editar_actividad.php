<?php
include('../includes/conexion.php');
include('../includes/verificar_admin.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = intval($_POST['id_actividad']);
    $nombre = $_POST['nombre'];
    $descripcion = $_POST['descripcion'];
    $duracion = $_POST['duracion_minutos'];
    $cupo = $_POST['cupo_maximo'];
    $activo = $_POST['activo'];

    $sql = "UPDATE actividades 
            SET nombre = ?, descripcion = ?, duracion_minutos = ?, cupo_maximo = ?, activo = ? 
            WHERE id_actividad = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssiiii", $nombre, $descripcion, $duracion, $cupo, $activo, $id);

    if ($stmt->execute()) {
        echo "<script>alert('✅ Actividad actualizada correctamente'); window.location='actividades.php';</script>";
    } else {
        echo "<script>alert('❌ Error al actualizar la actividad'); window.history.back();</script>";
    }

    $stmt->close();
    $conn->close();
}
?>
