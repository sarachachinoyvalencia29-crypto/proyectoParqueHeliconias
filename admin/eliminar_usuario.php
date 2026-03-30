<?php
session_start();
include('../includes/verificar_admin.php');
include('../includes/conexion.php');

$id_usuario = $_GET['id'] ?? null;

if ($id_usuario) {
    $sql = "DELETE FROM usuarios WHERE id_usuario = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_usuario);

    if ($stmt->execute()) {
        echo "<script>alert('🗑️ Usuario eliminado correctamente'); window.location='usuarios.php';</script>";
    } else {
        echo "<script>alert('❌ Error al eliminar usuario'); window.location='usuarios.php';</script>";
    }
} else {
    echo "<script>alert('ID inválido'); window.location='usuarios.php';</script>";
}
