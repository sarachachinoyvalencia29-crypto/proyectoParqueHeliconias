<?php
include('../includes/conexion.php');
include('../includes/verificar_admin.php');

if (isset($_GET['id']) && isset($_GET['estado'])) {
    $id = intval($_GET['id']);
    $estado = $_GET['estado'];

    if (!in_array($estado, ['pendiente', 'confirmada', 'cancelada'])) {
        echo "<script>alert('❌ Estado no válido'); window.history.back();</script>";
        exit;
    }

    // Si es cancelada, registra la fecha
    if ($estado === 'cancelada') {
        $sql = "UPDATE reservas SET estado = ?, fecha_cancelacion = NOW() WHERE id_reserva = ?";
    } else {
        $sql = "UPDATE reservas SET estado = ? WHERE id_reserva = ?";
    }

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $estado, $id);

    if ($stmt->execute()) {
        echo "<script>alert('✅ Estado de la reserva actualizado correctamente'); window.location='reservas.php';</script>";
    } else {
        echo "<script>alert('❌ Error al actualizar la reserva'); window.history.back();</script>";
    }

    $stmt->close();
    $conn->close();
} else {
    echo "<script>alert('Acceso no válido'); window.location='reservas.php';</script>";
}
?>
