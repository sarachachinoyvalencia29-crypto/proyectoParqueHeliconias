<?php
session_start();
include('../includes/verificar_admin.php');
include('../includes/conexion.php');
include('header_admin.php');

// Consultar todos los usuarios
$sql = "SELECT u.id_usuario, u.nombre, u.correo, r.nombre AS rol, u.ultimo_login
        FROM usuarios u
        INNER JOIN roles r ON u.id_rol = r.id_rol
        ORDER BY u.id_usuario ASC";
$resultado = $conn->query($sql);
?>

<div class="contenedor-panel">
    <h2 class="titulo-bienvenida">👥 Gestión de Usuarios</h2>
    <p class="texto-subtitulo">Administra las cuentas registradas en el sistema.</p>

    <table class="tabla-gestion">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Correo</th>
                <th>Rol</th>
                <th>Último acceso</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($resultado->num_rows > 0): ?>
                <?php while ($usuario = $resultado->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $usuario['id_usuario']; ?></td>
                        <td><?php echo htmlspecialchars($usuario['nombre']); ?></td>
                        <td><?php echo htmlspecialchars($usuario['correo']); ?></td>
                        <td><?php echo htmlspecialchars($usuario['rol']); ?></td>
                        <td><?php echo $usuario['ultimo_login'] ?? '—'; ?></td>
                        <td>
                            <a href="editar_usuario.php?id=<?php echo $usuario['id_usuario']; ?>" class="btn-editar">✏️</a>
                            <a href="eliminar_usuario.php?id=<?php echo $usuario['id_usuario']; ?>" class="btn-eliminar" onclick="return confirm('¿Seguro que deseas eliminar este usuario?');">🗑️</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6">No hay usuarios registrados.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include('footer_admin.php'); ?>
