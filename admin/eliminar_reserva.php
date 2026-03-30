<?php
include('../includes/conexion.php');
include('../includes/verificar_admin.php');

if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "<script>alert('❌ ID no especificado'); window.location='reservas.php';</script>";
    exit;
}

$id = intval($_GET['id']);

$sql = "DELETE FROM reservas WHERE id_reserva = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    echo "<script>alert('✅ Reserva eliminada correctamente'); window.location='reservas.php';</script>";
} else {
    echo "<script>alert('❌ No se pudo eliminar la reserva'); window.history.back();</script>";
}

$stmt->close();
$conn->close();
?>
