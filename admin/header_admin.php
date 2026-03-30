<?php
include('../includes/verificar_admin.php');
include('../includes/conexion.php');

// 🔹 ID del administrador
$id_admin = 1;

// 🔔 Consultar cantidad de notificaciones nuevas (no leídas)
$sql_noti = "SELECT COUNT(*) AS total FROM notificaciones WHERE id_usuario = ? AND leida = 0";
$stmt_noti = $conn->prepare($sql_noti);
$stmt_noti->bind_param("i", $id_admin);
$stmt_noti->execute();
$result_noti = $stmt_noti->get_result();
$notiAdminCount = $result_noti->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panel Administrativo - Parque Las Heliconias</title>
  <link rel="stylesheet" href="../assets/css/estilos.css">
  <link rel="stylesheet" href="css/admin.css">
  <link rel="icon" type="image/png" href="../assets/img/logoo.png">
  <style>
    /* 🔔 Estilo del contador (badge) */
    .noti-admin-link {
      position: relative;
      display: inline-block;
    }
    .icono-notificacion {
      width: 24px;
      height: 24px;
    }
    .badge {
      position: absolute;
      top: -5px;
      right: -8px;
      background-color: #e53935;
      color: white;
      border-radius: 50%;
      padding: 2px 6px;
      font-size: 12px;
      font-weight: bold;
      box-shadow: 0 0 4px rgba(0,0,0,0.2);
    }
  </style>
</head>
<body>

<header class="admin-header">
  <div class="admin-header-content">
    <div class="admin-logo">
      <img src="../assets/img/logoo.png" alt="Logo Parque Las Heliconias">
      <h1>Panel Administrativo</h1>
    </div>

    <nav class="admin-nav">
      <ul>
        <li><a href="index.php">🏠 Inicio</a></li>
        <li><a href="actividades.php">🎫 Actividades</a></li>
        <li><a href="reservas.php">📅 Reservas</a></li>
        <li><a href="usuarios.php">👥 Usuarios</a></li>
        <li><a href="reportes.php">📊 Reportes</a></li>

        <!-- 🔔 Notificaciones del administrador -->
        <li>
          <a href="notificaciones_admin.php" class="noti-admin-link" title="Ver notificaciones">
            <img src="../assets/img/bell.svg" alt="Notificaciones" class="icono-notificacion">
            <?php if ($notiAdminCount > 0): ?>
              <span class="badge"><?php echo $notiAdminCount; ?></span>
            <?php endif; ?>
          </a>
        </li>

        <li><a href="logout.php" class="btn-cerrar-sesion">🔒 Cerrar sesión</a></li>
      </ul>
    </nav>
  </div>
</header>

<main class="admin-main">

