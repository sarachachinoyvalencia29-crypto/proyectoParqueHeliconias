<?php
session_start();
include('../includes/verificar_sesion.php');
include('../includes/conexion.php');

$id_usuario = $_SESSION['usuario_id'];

// Validar ID recibido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['toast'] = [
        'tipo' => 'warning',
        'mensaje' => '⚠️ Parámetro inválido para cancelar la reserva.'
    ];
    header("Location: mis_reservas.php");
    exit;
}

$id_reserva = intval($_GET['id']);

// Verificar si la reserva pertenece al usuario y está pendiente
$sql = "SELECT estado FROM reservas WHERE id_reserva = ? AND id_usuario = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $id_reserva, $id_usuario);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['toast'] = [
        'tipo' => 'warning',
        'mensaje' => '⚠️ No se encontró la reserva o no pertenece a tu cuenta.'
    ];
    header("Location: mis_reservas.php");
    exit;
}

$reserva = $result->fetch_assoc();

if ($reserva['estado'] !== 'pendiente') {
    $_SESSION['toast'] = [
        'tipo' => 'error',
        'mensaje' => '❌ Solo se pueden cancelar reservas en estado pendiente.'
    ];
    header("Location: mis_reservas.php");
    exit;
}

// Actualizar estado a "cancelada"
$update = "UPDATE reservas SET estado = 'cancelada', fecha_cancelacion = NOW() WHERE id_reserva = ?";
$stmt2 = $conn->prepare($update);
$stmt2->bind_param("i", $id_reserva);

if ($stmt2->execute()) {
    $_SESSION['toast'] = [
        'tipo' => 'success',
        'mensaje' => '✅ ¡Reserva cancelada exitosamente!'
    ];
} else {
    $_SESSION['toast'] = [
        'tipo' => 'error',
        'mensaje' => '❌ Error al cancelar la reserva. Intenta nuevamente.'
    ];
}

$stmt->close();
$stmt2->close();
$conn->close();

// Redirigir de vuelta al listado
header("Location: mis_reservas.php");
exit;
?>
