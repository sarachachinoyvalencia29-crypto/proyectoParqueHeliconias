<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: /parqueheliconias/paginas/login.php");
    exit();
}

include(__DIR__ . '/../includes/conexion.php');
$id_usuario = intval($_SESSION['usuario_id']);

// ✅ Eliminar una notificación específica
if (isset($_GET['borrar'])) {
    $id_notif = intval($_GET['borrar']);
    $stmt = $conn->prepare("DELETE FROM notificaciones WHERE id_notificacion = ? AND id_usuario = ?");
    $stmt->bind_param("ii", $id_notif, $id_usuario);
    $stmt->execute();
    header("Location: notificaciones.php");
    exit;
}

// ✅ Eliminar todas las notificaciones
if (isset($_GET['borrar_todas'])) {
    $stmt = $conn->prepare("DELETE FROM notificaciones WHERE id_usuario = ?");
    $stmt->bind_param("i", $id_usuario);
    $stmt->execute();
    header("Location: notificaciones.php");
    exit;
}

// ✅ Obtener notificaciones agrupadas por día
$sql = "SELECT DATE(fecha_creacion) AS fecha, GROUP_CONCAT(id_notificacion) AS ids, 
               GROUP_CONCAT(titulo SEPARATOR '||') AS titulos, 
               GROUP_CONCAT(mensaje SEPARATOR '||') AS mensajes,
               GROUP_CONCAT(tipo SEPARATOR '||') AS tipos
        FROM notificaciones
        WHERE id_usuario = ?
        GROUP BY DATE(fecha_creacion)
        ORDER BY fecha_creacion DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_usuario);
$stmt->execute();
$result = $stmt->get_result();

// ✅ Marcar todas como leídas
$conn->query("UPDATE notificaciones SET leida = 1 WHERE id_usuario = $id_usuario AND leida = 0");
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mis Notificaciones - Parque Las Heliconias</title>
<link rel="stylesheet" href="/parqueheliconias/assets/css/estilos.css">
<link rel="icon" type="image/png" href="/parqueheliconias/assets/img/logo.png">
<style>
body { background:#f5f9f5; font-family:"Poppins",sans-serif; }
.detalle-card {
  max-width:850px; margin:40px auto; background:#fff;
  padding:30px 40px; border-radius:15px;
  box-shadow:0 4px 15px rgba(0,0,0,0.1);
  border-top:5px solid #3a7a3b;
}
h2 { color:#2f6930; text-align:center; }
.texto-subtitulo { text-align:center; color:#666; margin-bottom:25px; }

.acordeon-dia {
  background:#e8f5e9; border-radius:10px; margin-bottom:10px;
  padding:10px 15px; cursor:pointer; font-weight:600;
  color:#2f6930; transition:0.2s;
}
.acordeon-dia:hover { background:#dcedc8; }

.contenido-dia { display:none; padding:10px 15px; }
.notificacion-card {
  border-radius:10px; padding:10px 12px; margin:8px 0;
  box-shadow:0 2px 4px rgba(0,0,0,0.05);
  position:relative;
}
.notificacion-card.info { background:#e8f4ff; border-left:5px solid #1e88e5; }
.notificacion-card.exito { background:#e6f9ed; border-left:5px solid #2e7d32; }
.notificacion-card.error { background:#fdecea; border-left:5px solid #c62828; }
.notificacion-card.alerta { background:#fff7e6; border-left:5px solid #f9a825; }
.notificacion-card h4 { margin:0 0 5px; font-size:1rem; }
.borrar-btn {
  position:absolute; top:8px; right:10px;
  background:none; border:none; color:#c0392b;
  font-weight:bold; font-size:1.2rem; cursor:pointer;
}
.borrar-btn:hover { color:#922b21; }
.btn-borrar-todo {
  display:inline-block; background:#c0392b; color:#fff;
  padding:8px 14px; border-radius:8px; font-weight:600;
  text-decoration:none; transition:0.3s;
}
.btn-borrar-todo:hover { background:#a93226; }
</style>
</head>

<body>
<?php include(__DIR__ . '/../includes/header.php'); ?>

<main class="detalle-card">
  <h2>🔔 Mis Notificaciones</h2>
  <p class="texto-subtitulo">Consulta tus avisos importantes sobre reservas y actividades.</p>

  <?php if ($result->num_rows > 0): ?>
    <div style="text-align:right; margin-bottom:10px;">
      <a href="?borrar_todas=1" class="btn-borrar-todo" onclick="return confirm('¿Borrar todas las notificaciones?');">🗑️ Borrar todas</a>
    </div>

    <?php while ($grupo = $result->fetch_assoc()): 
      $fecha = date("d/m/Y", strtotime($grupo['fecha']));
      $titulos = explode('||', $grupo['titulos']);
      $mensajes = explode('||', $grupo['mensajes']);
      $tipos = explode('||', $grupo['tipos']);
      $ids = explode(',', $grupo['ids']);
    ?>
      <div class="acordeon-dia" onclick="toggleAcordeon(this)">
        📅 <?php echo $fecha; ?> (<?php echo count($titulos); ?>)
      </div>
      <div class="contenido-dia">
        <?php foreach ($titulos as $i => $titulo): ?>
          <div class="notificacion-card <?php echo htmlspecialchars($tipos[$i]); ?>">
            <button class="borrar-btn" onclick="borrarNotificacion(<?php echo $ids[$i]; ?>)">×</button>
            <h4><?php echo htmlspecialchars($titulo); ?></h4>
            <p><?php echo htmlspecialchars($mensajes[$i]); ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endwhile; ?>
  <?php else: ?>
    <p style="text-align:center; color:#666; margin-top:40px;">No tienes notificaciones por el momento 🌿.</p>
  <?php endif; ?>
</main>

<script>
function toggleAcordeon(elem) {
  const content = elem.nextElementSibling;
  content.style.display = content.style.display === "block" ? "none" : "block";
}
function borrarNotificacion(id) {
  if (confirm("¿Deseas eliminar esta notificación?")) {
    window.location = "?borrar=" + id;
  }
}
</script>

<?php include(__DIR__ . '/../includes/footer.php'); ?>
</body>
</html>






