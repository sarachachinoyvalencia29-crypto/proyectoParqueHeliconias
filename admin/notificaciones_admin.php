<?php
include('header_admin.php');
include('../includes/conexion.php');

// 🔹 ID del administrador (ajústalo si usas otro)
$id_admin = 1;

// 🔹 Obtener notificaciones dirigidas al administrador
$sql = "SELECT n.id_notificacion, n.titulo, n.mensaje, n.tipo, n.fecha_creacion, 
               r.id_reserva, u.nombre, u.apellido
        FROM notificaciones n
        LEFT JOIN reservas r ON n.id_reserva = r.id_reserva
        LEFT JOIN usuarios u ON r.id_usuario = u.id_usuario
        WHERE n.id_usuario = ?
        ORDER BY n.fecha_creacion DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_admin);
$stmt->execute();
$result = $stmt->get_result();

// 🔹 Marcar como leídas las no vistas
$update = $conn->prepare("UPDATE notificaciones SET leida = 1 WHERE id_usuario = ? AND leida = 0");
$update->bind_param("i", $id_admin);
$update->execute();
?>

<section class="admin-reservas">
  <h2 class="titulo-dashboard">🔔 Notificaciones del Administrador</h2>
  <p class="subtitulo-dashboard">Aquí verás las alertas sobre nuevas reservas o acciones de los usuarios.</p>

  <style>
    .notificaciones-lista-admin {
      display: flex;
      flex-direction: column;
      gap: 1rem;
      margin-top: 20px;
    }
    .notificacion-card {
      padding: 1rem;
      border-radius: 10px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
      color: #333;
    }
    .notificacion-card.info { background-color: #e8f4ff; border-left: 5px solid #1e88e5; }
    .notificacion-card.exito { background-color: #e6f9ed; border-left: 5px solid #2e7d32; }
    .notificacion-card.error { background-color: #fdecea; border-left: 5px solid #c62828; }
    .notificacion-card.alerta { background-color: #fff7e6; border-left: 5px solid #f9a825; }
    .notificacion-card h3 {
      margin: 0 0 0.5rem 0;
      font-size: 1.1rem;
    }
    .notificacion-card .fecha {
      font-size: 0.9rem;
      color: #555;
      display: block;
      margin-top: 8px;
    }
    .sin-registros {
      margin-top: 40px;
      text-align: center;
      color: #666;
    }
  </style>

  <?php if ($result->num_rows > 0): ?>
    <div class="notificaciones-lista-admin">
      <?php while ($row = $result->fetch_assoc()): ?>
        <div class="notificacion-card <?php echo htmlspecialchars($row['tipo']); ?>">
          <h3><?php echo htmlspecialchars($row['titulo']); ?></h3>
          <p><?php echo htmlspecialchars($row['mensaje']); ?></p>

          <?php if (!empty($row['nombre'])): ?>
            <p><b>Usuario:</b> <?php echo htmlspecialchars($row['nombre'] . " " . $row['apellido']); ?></p>
          <?php endif; ?>

          <?php if (!empty($row['id_reserva'])): ?>
            <p><b>Reserva:</b> #<?php echo $row['id_reserva']; ?></p>
          <?php endif; ?>

          <span class="fecha">📅 <?php echo date("d/m/Y H:i", strtotime($row['fecha_creacion'])); ?></span>
        </div>
      <?php endwhile; ?>
    </div>
  <?php else: ?>
    <p class="sin-registros">No hay notificaciones nuevas para mostrar 🌿.</p>
  <?php endif; ?>
</section>

<?php include('footer_admin.php'); ?>

