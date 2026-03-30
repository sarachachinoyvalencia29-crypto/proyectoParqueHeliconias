<?php
session_start();
include('../includes/verificar_sesion_admin.php');
include('../includes/conexion.php');

// --- Validar datos recibidos ---
if (!isset($_POST['id_reserva']) || !isset($_POST['estado'])) {
    $_SESSION['toast'] = [
        'mensaje' => '❌ Datos incompletos para actualizar la reserva.',
        'tipo' => 'error'
    ];
    header("Location: reservas.php");
    exit;
}

$id_reserva = intval($_POST['id_reserva']);
$nuevo_estado = $_POST['estado'];

// --- 1️⃣ Verificar que la reserva exista ---
$sql_check = "SELECT id_usuario FROM reservas WHERE id_reserva = ?";
$stmt = $conn->prepare($sql_check);
$stmt->bind_param("i", $id_reserva);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['toast'] = [
        'mensaje' => '⚠️ La reserva no existe.',
        'tipo' => 'warning'
    ];
    header("Location: reservas.php");
    exit;
}

$reserva = $result->fetch_assoc();
$id_usuario = $reserva['id_usuario'];
$stmt->close();

// --- 2️⃣ Actualizar estado de la reserva ---
$sql_update = "UPDATE reservas SET estado = ? WHERE id_reserva = ?";
$stmt_up = $conn->prepare($sql_update);
$stmt_up->bind_param("si", $nuevo_estado, $id_reserva);

if ($stmt_up->execute()) {

    // --- 3️⃣ Crear notificación según el estado ---
    if ($nuevo_estado === 'confirmada') {
        $titulo = '🎉 ¡Reserva Confirmada!';
        $mensaje = 'Tu reserva ha sido confirmada por el administrador. Te esperamos para disfrutar del Parque de las Heliconias.';
        $tipo = 'exito';
    } elseif ($nuevo_estado === 'cancelada') {
        $titulo = '❌ Reserva Cancelada';
        $mensaje = 'Tu reserva ha sido cancelada por el administrador. Puedes volver a realizar otra cuando desees.';
        $tipo = 'error';
    } else {
        $titulo = 'ℹ️ Estado actualizado';
        $mensaje = 'El estado de tu reserva ha sido actualizado.';
        $tipo = 'info';
    }

    $sql_notif = "INSERT INTO notificaciones (id_usuario, id_reserva, titulo, mensaje, tipo)
                  VALUES (?, ?, ?, ?, ?)";
    $stmt_n = $conn->prepare($sql_notif);
    $stmt_n->bind_param("iisss", $id_usuario, $id_reserva, $titulo, $mensaje, $tipo);
    $stmt_n->execute();
    $stmt_n->close();

    $_SESSION['toast'] = [
        'mensaje' => '✅ Estado actualizado correctamente.',
        'tipo' => 'exito'
    ];
} else {
    $_SESSION['toast'] = [
        'mensaje' => '❌ Error al actualizar el estado de la reserva.',
        'tipo' => 'error'
    ];
}

$stmt_up->close();
$conn->close();

// --- 4️⃣ Redirigir ---
header("Location: reservas.php");
exit;
?>
