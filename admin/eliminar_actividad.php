<?php
include('../includes/conexion.php');
include('../includes/verificar_admin.php');

if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "<script>alert('❌ ID de actividad no especificado'); window.location='actividades.php';</script>";
    exit;
}

$id = intval($_GET['id']);

$sql = "DELETE FROM actividades WHERE id_actividad = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    echo "<script>alert('✅ Actividad eliminada exitosamente'); window.location='actividades.php';</script>";
} else {
    echo "<script>alert('❌ No se pudo eliminar la actividad (verifica dependencias)'); window.history.back();</script>";
}

$stmt->close();
$conn->close();
?>
