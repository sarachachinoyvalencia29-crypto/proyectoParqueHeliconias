<?php
session_start();
include('../includes/verificar_admin.php');
include('../includes/conexion.php');
include('header_admin.php');

$id_usuario = $_GET['id'] ?? null;
if (!$id_usuario) {
    echo "<script>alert('ID de usuario inválido'); window.location='usuarios.php';</script>";
    exit;
}

// Obtener datos del usuario
$sql = "SELECT * FROM usuarios WHERE id_usuario = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_usuario);
$stmt->execute();
$usuario = $stmt->get_result()->fetch_assoc();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = $_POST['nombre'];
    $correo = $_POST['correo'];
    $rol = $_POST['id_rol'];

    $update = "UPDATE usuarios SET nombre=?, correo=?, id_rol=? WHERE id_usuario=?";
    $stmt = $conn->prepare($update);
    $stmt->bind_param("ssii", $nombre, $correo, $rol, $id_usuario);

    if ($stmt->execute()) {
        echo "<script>alert('✅ Usuario actualizado correctamente'); window.location='usuarios.php';</script>";
    } else {
        echo "<script>alert('❌ Error al actualizar usuario');</script>";
    }
}
?>

<div class="contenedor-panel">
    <h2>✏️ Editar Usuario</h2>

    <form method="POST" class="form-admin">
        <label>Nombre:</label>
        <input type="text" name="nombre" value="<?php echo htmlspecialchars($usuario['nombre']); ?>" required>

        <label>Correo:</label>
        <input type="email" name="correo" value="<?php echo htmlspecialchars($usuario['correo']); ?>" required>

        <label>Rol:</label>
        <select name="id_rol" required>
            <option value="1" <?php if ($usuario['id_rol'] == 1) echo 'selected'; ?>>Administrador</option>
            <option value="2" <?php if ($usuario['id_rol'] == 2) echo 'selected'; ?>>Usuario</option>
        </select>

        <button type="submit" class="btn-confirmar">Guardar Cambios</button>
    </form>
</div>

<?php include('footer_admin.php'); ?>
