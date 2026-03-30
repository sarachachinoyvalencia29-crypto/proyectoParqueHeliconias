<?php include('header_admin.php'); ?>
<?php include('../includes/conexion.php'); ?>

<?php
// === CONSULTAS RÁPIDAS PARA LOS CONTADORES ===
$total_actividades = $conn->query("SELECT COUNT(*) AS total FROM actividades")->fetch_assoc()['total'];
$total_reservas = $conn->query("SELECT COUNT(*) AS total FROM reservas")->fetch_assoc()['total'];
$total_usuarios = $conn->query("SELECT COUNT(*) AS total FROM usuarios")->fetch_assoc()['total'];
$reservas_pendientes = $conn->query("SELECT COUNT(*) AS total FROM reservas WHERE estado = 'pendiente'")->fetch_assoc()['total'];
?>

<section class="admin-dashboard">
  <h2 class="titulo-dashboard">🌿 Panel de Control</h2>
  <p class="subtitulo-dashboard">Bienvenido, administrador. Aquí puedes gestionar y monitorear las principales actividades del sistema.</p>

  <div class="tarjetas-dashboard">
    <div class="tarjeta-admin">
      <div class="icono-tarjeta">🎫</div>
      <div class="info-tarjeta">
        <h3><?php echo $total_actividades; ?></h3>
        <p>Actividades registradas</p>
      </div>
    </div>

    <div class="tarjeta-admin">
      <div class="icono-tarjeta">📅</div>
      <div class="info-tarjeta">
        <h3><?php echo $total_reservas; ?></h3>
        <p>Total de reservas</p>
      </div>
    </div>

    <div class="tarjeta-admin">
      <div class="icono-tarjeta">👥</div>
      <div class="info-tarjeta">
        <h3><?php echo $total_usuarios; ?></h3>
        <p>Usuarios registrados</p>
      </div>
    </div>

    <div class="tarjeta-admin pendiente">
      <div class="icono-tarjeta">⏳</div>
      <div class="info-tarjeta">
        <h3><?php echo $reservas_pendientes; ?></h3>
        <p>Reservas pendientes</p>
      </div>
    </div>
  </div>

  <div class="acciones-rapidas">
    <h3>⚙️ Accesos rápidos</h3>
    <div class="botones-rapidos">
      <a href="actividades.php" class="btn-admin">Gestionar Actividades</a>
      <a href="reservas.php" class="btn-admin">Ver Reservas</a>
      <a href="usuarios.php" class="btn-admin">Usuarios</a>
      <a href="reportes.php" class="btn-admin">Reportes</a>
    </div>
  </div>
</section>

<?php include('footer_admin.php'); ?>

