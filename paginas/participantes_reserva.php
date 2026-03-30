<?php
session_start();
include('../includes/verificar_sesion.php');
include('../includes/conexion.php');
include_once('../includes/enviarCorreo.php'); // Wrapper de correo

if (!isset($_SESSION['usuario_id'])) {
    echo "<script>alert('⚠️ Debes iniciar sesión para realizar una reserva.'); window.location='../login.php';</script>";
    exit;
}

$id_usuario = intval($_SESSION['usuario_id']);

// Obtener datos del usuario logueado
$sql_user = "SELECT nombre, apellido, documento, correo FROM usuarios WHERE id_usuario = ?";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->bind_param("i", $id_usuario);
$stmt_user->execute();
$stmt_user->bind_result($nombre_usuario, $apellido_usuario, $doc_usuario, $correo_usuario);
$stmt_user->fetch();
$stmt_user->close();

if (empty($nombre_usuario) || empty($apellido_usuario)) {
    echo "<script>alert('Tu sesión no tiene los datos de nombre o apellido cargados. Por favor vuelve a iniciar sesión.'); window.location='../login.php';</script>";
    exit;
}

// Validar parámetros de la URL
if (!isset($_GET['id_actividad']) || !isset($_GET['cantidad'])) {
    echo "<script>alert('Faltan datos para realizar la reserva grupal.'); window.location='actividades.php';</script>";
    exit;
}

$id_actividad = intval($_GET['id_actividad']);
$cantidad = intval($_GET['cantidad']);
if ($cantidad < 2) {
    echo "<script>alert('La reserva grupal debe tener al menos 2 participantes.'); window.location='actividades.php';</script>";
    exit;
}

// Función para log de errores de email
function log_error_email($texto) {
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) mkdir($logDir, 0755, true);
    $logFile = $logDir . '/email_errors.log';
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $texto . PHP_EOL;
    @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
}

// Obtener cupos disponibles
function obtenerCuposDisponibles($conn, $id_actividad, $fecha_visita)
{
    $cupo_maximo = 0;
    $sql_act = "SELECT cupo_maximo FROM actividades WHERE id_actividad = ?";
    $stmt = $conn->prepare($sql_act);
    $stmt->bind_param("i", $id_actividad);
    $stmt->execute();
    $stmt->bind_result($cupo_maximo);
    $stmt->fetch();
    $stmt->close();

    if (!$cupo_maximo || $cupo_maximo <= 0) $cupo_maximo = 0;

    $cupos_reservados = 0;
    $sql_cupos = "SELECT cupos_reservados FROM cupos_actividad WHERE id_actividad = ? AND fecha = ?";
    $stmt2 = $conn->prepare($sql_cupos);
    $stmt2->bind_param("is", $id_actividad, $fecha_visita);
    $stmt2->execute();
    $stmt2->bind_result($cupos_reservados);
    $stmt2->fetch();
    $stmt2->close();

    $cupos_reservados = $cupos_reservados ?? 0;
    return max($cupo_maximo - $cupos_reservados, 0);
}

// Calcular edad desde fecha de nacimiento
function calcularEdad($fecha_nac) {
    $hoy = new DateTime();
    $nacimiento = new DateTime($fecha_nac);
    return $hoy->diff($nacimiento)->y;
}

// Procesar envío del formulario
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fecha_visita = $_POST['fecha_visita'] ?? null;
    if (empty($fecha_visita)) {
        echo "<script>alert('⚠️ Debes seleccionar una fecha de visita.'); window.history.back();</script>";
        exit;
    }

    $cupos_disponibles = obtenerCuposDisponibles($conn, $id_actividad, $fecha_visita);
    if ($cupos_disponibles < $cantidad) {
        echo "<script>alert('⚠️ Lo sentimos, solo quedan $cupos_disponibles cupos disponibles para esta fecha.'); window.history.back();</script>";
        exit;
    }

    // Crear reserva grupal
    $stmt = $conn->prepare("INSERT INTO reservas (id_usuario, id_actividad, fecha_reserva, fecha_visita, estado, tipo_reserva, numero_participantes)
                            VALUES (?, ?, NOW(), ?, 'pendiente', 'grupal', ?)");
    $stmt->bind_param("iisi", $id_usuario, $id_actividad, $fecha_visita, $cantidad);
    $stmt->execute();
    $id_reserva = $conn->insert_id;
    $stmt->close();

    // Datos del grupo
    $nacionalidad = $_POST['nacionalidad'] ?? 'Colombiana';
    $nombre_grupo = $_POST['nombre_grupo'] ?? null;
    $institucion_nombre = trim($_POST['institucion'] ?? '');

    // Guardar participante 1 (usuario logueado)
    $fecha_nacimiento_creador = $_POST['fecha_nacimiento_creador'] ?? null;
    $edad_creador = calcularEdad($fecha_nacimiento_creador);

    $stmt1 = $conn->prepare("INSERT INTO participantes_reserva
        (id_reserva, nombre, apellido, documento, telefono, edad, sexo, ciudad_origen, observaciones, fecha_nacimiento, es_usuario_registrado)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
    $telefono_creador = $_POST['telefono_creador'] ?? '';
    $sexo_creador = $_POST['sexo_creador'] ?? '';
    $ciudad_creador = $_POST['ciudad_creador'] ?? '';
    $observaciones_creador = $_POST['observaciones_creador'] ?? '';

    $stmt1->bind_param(
        "issssissss",
        $id_reserva,
        $nombre_usuario,
        $apellido_usuario,
        $doc_usuario,
        $telefono_creador,
        $edad_creador,
        $sexo_creador,
        $ciudad_creador,
        $observaciones_creador,
        $fecha_nacimiento_creador
    );

    $stmt1->execute();
    $stmt1->close();

    // Registrar institución si aplica
    if (!empty($institucion_nombre)) {
        $stmt_inst = $conn->prepare("INSERT INTO instituciones (nombre_institucion) VALUES (?) 
            ON DUPLICATE KEY UPDATE id_institucion = LAST_INSERT_ID(id_institucion)");
        $stmt_inst->bind_param("s", $institucion_nombre);
        $stmt_inst->execute();
        $id_institucion = $conn->insert_id;

        $stmt_update = $conn->prepare("UPDATE reservas SET id_institucion = ? WHERE id_reserva = ?");
        $stmt_update->bind_param("ii", $id_institucion, $id_reserva);
        $stmt_update->execute();
    }

    // Guardar participantes adicionales
    $stmt2 = $conn->prepare("INSERT INTO participantes_reserva
        (id_reserva, nombre, apellido, documento, telefono, edad, sexo, ciudad_origen, observaciones, fecha_nacimiento, es_usuario_registrado)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)");

    for ($i = 0; $i < $cantidad - 1; $i++) {
        $nombre = trim($_POST['nombre'][$i] ?? '');
        $apellido = trim($_POST['apellido'][$i] ?? '');
        $documento = trim($_POST['documento'][$i] ?? '');
        $telefono = trim($_POST['telefono'][$i] ?? '');
        $sexo = trim($_POST['sexo'][$i] ?? '');
        $ciudad = trim($_POST['ciudad_origen'][$i] ?? '');
        $observaciones = trim($_POST['observaciones'][$i] ?? '');
        $fecha_nacimiento = $_POST['fecha_nacimiento'][$i] ?? '';
        $edad = calcularEdad($fecha_nacimiento);

        $stmt2->bind_param(
            "issssissss",
            $id_reserva,
            $nombre,
            $apellido,
            $documento,
            $telefono,
            $edad,
            $sexo,
            $ciudad,
            $observaciones,
            $fecha_nacimiento
        );
        $stmt2->execute();
    }
    $stmt2->close();

    // Envío de correo (igual que antes)
    $nombre_actividad = '';
    $sql_act = "SELECT nombre FROM actividades WHERE id_actividad = ?";
    $stmt_act = $conn->prepare($sql_act);
    if ($stmt_act) {
        $stmt_act->bind_param("i", $id_actividad);
        $stmt_act->execute();
        $stmt_act->bind_result($nombre_actividad);
        $stmt_act->fetch();
        $stmt_act->close();
    }

    $nombre_completo_usuario = trim($nombre_usuario . ' ' . $apellido_usuario);
    $mail_sent = false;
    $mail_error_text = '';

    if (!empty($correo_usuario) && function_exists('enviarCorreoReserva')) {
        try {
            $res = @enviarCorreoReserva($correo_usuario, $nombre_completo_usuario, $id_reserva, $fecha_visita, $nombre_actividad);
            if ($res === true || $res === null) $mail_sent = true;
            else $mail_error_text = 'Wrapper returned false.';
        } catch (Throwable $t) {
            $mail_error_text = 'Wrapper exception: ' . $t->getMessage();
        }
    } else {
        $mail_error_text = empty($correo_usuario) ? 'Usuario no tiene correo.' : 'Función enviarCorreoReserva() no existe.';
    }

    if (!$mail_sent) {
        log_error_email("Reserva grupal ID $id_reserva - No se envió correo. Detalle: $mail_error_text. Destino: $correo_usuario");
    }

    // Notificaciones (igual)
    $titulo_admin = "Nueva reserva grupal registrada";
    $mensaje_admin = "Un usuario ha realizado una nueva reserva grupal (ID: #$id_reserva).";
    $id_admin = 1;
    $tipo_info = "info";
    $stmt_notif_admin = $conn->prepare("INSERT INTO notificaciones (id_usuario, id_reserva, titulo, mensaje, tipo, leida)
        VALUES (?, ?, ?, ?, ?, 0)");
    $stmt_notif_admin->bind_param("iisss", $id_admin, $id_reserva, $titulo_admin, $mensaje_admin, $tipo_info);
    $stmt_notif_admin->execute();

    $titulo_user = "Tu reserva grupal ha sido registrada";
    $mensaje_user = "Has realizado una reserva grupal (ID: #$id_reserva) para el día $fecha_visita.";
    $tipo_user = "exito";
    $stmt_notif_user = $conn->prepare("INSERT INTO notificaciones (id_usuario, id_reserva, titulo, mensaje, tipo, leida)
        VALUES (?, ?, ?, ?, ?, 0)");
    $stmt_notif_user->bind_param("iisss", $id_usuario, $id_reserva, $titulo_user, $mensaje_user, $tipo_user);
    $stmt_notif_user->execute();

    if ($mail_sent) {
        echo "<script>alert('✅ ¡Reserva grupal registrada exitosamente! Se ha enviado un correo de confirmación.'); window.location='mis_reservas.php';</script>";
    } else {
        echo "<script>alert('✅ ¡Reserva grupal registrada exitosamente! Sin embargo, ocurrió un error al enviar el correo (se registró en logs).'); window.location='mis_reservas.php';</script>";
    }
    exit;
}
?>

<!-- Formulario HTML -->
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Reserva Grupal - Parque Las Heliconias</title>
<link rel="stylesheet" href="../assets/css/estilos.css">
<style>
/* Igual que antes */
</style>
</head>
<body>
<?php include('../includes/header.php'); ?>

<main class="contenedor-panel detalle-wrapper">
<section class="detalle-card">
<h2>👥 Reserva Grupal</h2>
<p>Completa los datos para los <b><?php echo $cantidad; ?></b> participantes.</p>

<form method="POST">
<label>📅 Fecha de visita:</label>
<input type="date" name="fecha_visita" required min="<?php echo date('Y-m-d'); ?>">

<h3>🏫 Datos del grupo</h3>
<div class="form-grid">
  <div><label>Nacionalidad:</label><input type="text" name="nacionalidad"></div>
  <div><label>Nombre del grupo:</label><input type="text" name="nombre_grupo"></div>
  <div><label>Institución / Organización:</label><input type="text" name="institucion"></div>
</div>

<h3>🧍 Participante 1 (Usuario logueado)</h3>
<div class="form-grid">
  <div><label>Nombre:</label><input type="text" value="<?php echo htmlspecialchars($nombre_usuario); ?>" disabled></div>
  <div><label>Apellido:</label><input type="text" value="<?php echo htmlspecialchars($apellido_usuario); ?>" disabled></div>
  <div><label>Documento:</label><input type="text" value="<?php echo htmlspecialchars($doc_usuario); ?>" disabled></div>
  <div><label>Sexo:</label>
    <select name="sexo_creador" required>
      <option value="">Seleccionar...</option>
      <option value="Femenino">Femenino</option>
      <option value="Masculino">Masculino</option>
      <option value="Otro">Otro</option>
    </select>
  </div>
  <div><label>Ciudad / País de origen:</label><input type="text" name="ciudad_creador" required></div>
  <div><label>Teléfono:</label><input type="text" name="telefono_creador"></div>
  <div><label>Fecha de nacimiento:</label><input type="date" name="fecha_nacimiento_creador" required></div>
  <div><label>Observaciones:</label><textarea name="observaciones_creador" rows="2"></textarea></div>
</div>

<h3>👥 Participantes adicionales</h3>
<div id="carruselParticipantes">
<?php for ($i = 1; $i < $cantidad; $i++): ?>
<fieldset class="participante-card <?php echo $i === 1 ? 'active' : ''; ?>">
<legend>Participante <?php echo $i + 1; ?></legend>
<div class="form-grid">
  <div><label>Nombre:</label><input type="text" name="nombre[]" required></div>
  <div><label>Apellido:</label><input type="text" name="apellido[]" required></div>
  <div><label>Documento:</label><input type="text" name="documento[]" required></div>
  <div><label>Sexo:</label>
    <select name="sexo[]" required>
      <option value="">Seleccionar...</option>
      <option value="Femenino">Femenino</option>
      <option value="Masculino">Masculino</option>
      <option value="Otro">Otro</option>
    </select>
  </div>
  <div><label>Ciudad / País de origen:</label><input type="text" name="ciudad_origen[]" required></div>
  <div><label>Teléfono:</label><input type="text" name="telefono[]"></div>
  <div><label>Fecha de nacimiento:</label><input type="date" name="fecha_nacimiento[]" required></div>
  <div><label>Observaciones:</label><textarea name="observaciones[]" rows="2"></textarea></div>
</div>
</fieldset>
<?php endfor; ?>
</div>

<div style="text-align:center;margin-top:15px;">
  <button type="button" onclick="moverCarrusel(-1)">⬅ Anterior</button>
  <button type="button" onclick="moverCarrusel(1)">Siguiente ➡</button>
</div>

<div style="display:flex;justify-content:space-between;margin-top:20px;">
  <a href="actividades.php" style="background:#ccc;color:#333;padding:8px 14px;border-radius:8px;text-decoration:none;">← Volver</a>
  <button type="submit">✅ Confirmar Reserva</button>
</div>
</form>
</section>
</main>

<script>
let indice = 0;
const tarjetas = document.querySelectorAll(".participante-card");
function moverCarrusel(dir) {
  tarjetas[indice].classList.remove("active");
  indice = (indice + dir + tarjetas.length) % tarjetas.length;
  tarjetas[indice].classList.add("active");
}
</script>

<?php include('../includes/footer.php'); ?>
</body>
</html>
