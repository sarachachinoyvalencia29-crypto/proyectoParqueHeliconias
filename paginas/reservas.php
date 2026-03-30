<?php
session_start();
include('../includes/verificar_sesion.php');
include('../includes/conexion.php');

// ✅ Verificar sesión
if (!isset($_SESSION['usuario_id'])) {
    echo "<script>
        alert('⚠️ Debes iniciar sesión para realizar una reserva.');
        window.location = '../login.php';
    </script>";
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id_usuario   = $_SESSION['usuario_id'];
    $id_actividad = intval($_POST['id_actividad']);
    $tipo_reserva = $_POST['tipo_reserva'];

    // --------------------------
    // 🔎 FUNCIÓN: OBTENER CUPOS DISPONIBLES
    // --------------------------
    function obtenerCuposDisponibles($conn, $id_actividad, $fecha_visita) {
        $cupo_maximo = 0;

        // Obtener cupo máximo de la actividad
        $sql_act = "SELECT cupo_maximo FROM actividades WHERE id_actividad = ?";
        $stmt = $conn->prepare($sql_act);
        $stmt->bind_param("i", $id_actividad);
        $stmt->execute();
        $stmt->bind_result($cupo_maximo);
        $stmt->fetch();
        $stmt->close();

        if (!$cupo_maximo || $cupo_maximo <= 0) {
            $cupo_maximo = 0;
        }

        // Cupos ya reservados para esa fecha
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

    // ✅ Si es reserva grupal
    if ($tipo_reserva === "grupal") {
        $cantidad = intval($_POST['cantidad']);
        if ($cantidad < 2) {
            echo "<script>alert('⚠️ La reserva grupal debe tener al menos 2 participantes.'); window.history.back();</script>";
            exit;
        }

        header("Location: participantes_reserva.php?id_actividad=$id_actividad&cantidad=$cantidad");
        exit;
    }

    // ✅ Si es reserva individual
    if ($tipo_reserva === "individual") {
        if (empty($_POST['fecha_visita'])) {
            header("Location: fecha_reserva.php?id_actividad=$id_actividad");
            exit;
        }

        $fecha_visita = $_POST['fecha_visita'];
        $cantidad = 1;

        // ✅ Verificar cupos disponibles
        $cupos_disponibles = obtenerCuposDisponibles($conn, $id_actividad, $fecha_visita);
        if ($cupos_disponibles < $cantidad) {
            echo "<script>
                alert('⚠️ Lo sentimos, solo quedan $cupos_disponibles cupos disponibles para esta fecha.');
                window.history.back();
            </script>";
            exit;
        }

        // ✅ Insertar reserva
        $sql = "INSERT INTO reservas (id_usuario, id_actividad, fecha_reserva, fecha_visita, estado, tipo_reserva, numero_participantes)
                VALUES (?, ?, NOW(), ?, 'pendiente', 'individual', 1)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iis", $id_usuario, $id_actividad, $fecha_visita);

        if ($stmt->execute()) {
            $id_reserva = $conn->insert_id;

            // ------------------------------
            // 📧 ENVIAR CORREO DE CONFIRMACIÓN
            // ------------------------------
            // Sólo se intenta enviar si existe el archivo enviar_correo.php y el usuario tiene correo.
            include_once("../includes/enviarCorreo.php");

            // Obtener correo del usuario
            $correo_usuario = null;
            $sql_correo = "SELECT correo FROM usuarios WHERE id_usuario = ?";
            $stmt_correo = $conn->prepare($sql_correo);
            if ($stmt_correo) {
                $stmt_correo->bind_param("i", $id_usuario);
                $stmt_correo->execute();
                $stmt_correo->bind_result($correo_usuario);
                $stmt_correo->fetch();
                $stmt_correo->close();
            }

            // Obtener nombre de la actividad (para incluir en el correo)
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

            // ------------------------------
            // ✅ Obtener datos del usuario desde la BD
            // ------------------------------
            $sql_user = "SELECT nombre, apellido FROM usuarios WHERE id_usuario = ?";
            $stmt_user = $conn->prepare($sql_user);
            $stmt_user->bind_param("i", $id_usuario);
            $stmt_user->execute();
            $stmt_user->bind_result($nombre_usuario, $apellido_usuario);
            $stmt_user->fetch();
            $stmt_user->close();

            $nombre_final = $_SESSION['usuario_nombre'] ?? $nombre_usuario ?? 'Invitado';
            $apellido_final = $_SESSION['usuario_apellido'] ?? $apellido_usuario ?? '';

            // Si hay correo, intentar enviar (no detiene ejecución si falla)
            if (!empty($correo_usuario)) {
                $nombre_completo_usuario = trim($nombre_final . ' ' . $apellido_final);
                // enviarCorreoReserva devuelve true/false; no interrumpe el flujo si falla
                try {
                    @enviarCorreoReserva($correo_usuario, $nombre_completo_usuario, $id_reserva, $fecha_visita, $nombre_actividad);
                } catch (Exception $e) {
                    // opcional: podrías registrar el error en un log si deseas
                }
            }
            // ------------------------------------------------

            // ✅ Guardar datos del visitante con campos nuevos
            $tipo_documento = $_POST['tipo_documento'] ?? 'CC';
            $numero_identificacion = $_POST['numero_identificacion'] ?? '';
            $nacionalidad = $_POST['nacionalidad'] ?? 'Colombiana';
            $nombre_grupo = $_POST['nombre_grupo'] ?? null;
            $institucion_nombre = trim($_POST['institucion'] ?? '');

            $fecha_nacimiento = $_POST['fecha_nacimiento'];
            $edad = intval($_POST['edad']);  // viene calculada del JS
            $sexo = $_POST['sexo'] ?? null;
            $ciudad_origen = $_POST['ciudad_origen'] ?? null;
            $telefono = $_POST['telefono'] ?? null;
            $observaciones = $_POST['observaciones'] ?? null;

            $sql_asistencia = "INSERT INTO asistencia 
            (id_reserva, nombre, apellido, tipo_documento, numero_identificacion, nacionalidad, nombre_grupo, edad, sexo, ciudad_origen, telefono, observaciones, fecha_nacimiento)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt_asistencia = $conn->prepare($sql_asistencia); // ← AQUÍ ESTABA EL ERROR

            $stmt_asistencia->bind_param(
                "issssssisssss",
                $id_reserva,
                $nombre_final,
                $apellido_final,
                $tipo_documento,
                $numero_identificacion,
                $nacionalidad,
                $nombre_grupo,
                $edad,
                $sexo,
                $ciudad_origen,
                $telefono,
                $observaciones,
                $fecha_nacimiento
            );

            $stmt_asistencia->execute();


            // ✅ Registrar institución si aplica
            if (!empty($institucion_nombre)) {
                $stmt_inst = $conn->prepare("INSERT INTO instituciones (nombre_institucion) VALUES (?) 
                    ON DUPLICATE KEY UPDATE id_institucion = LAST_INSERT_ID(id_institucion)");
                $stmt_inst->bind_param("s", $institucion_nombre);
                $stmt_inst->execute();
                $id_institucion = $conn->insert_id;

                $stmt_update_reserva = $conn->prepare("UPDATE reservas SET id_institucion = ? WHERE id_reserva = ?");
                $stmt_update_reserva->bind_param("ii", $id_institucion, $id_reserva);
                $stmt_update_reserva->execute();
            }

            // ✅ Actualizar los cupos reservados
            $sql_update_cupo = "
                INSERT INTO cupos_actividad (id_actividad, fecha, cupos_reservados)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE cupos_reservados = cupos_reservados + VALUES(cupos_reservados)";
            $stmt_cupo = $conn->prepare($sql_update_cupo);
            $stmt_cupo->bind_param("isi", $id_actividad, $fecha_visita, $cantidad);
            $stmt_cupo->execute();

            // ✅ Notificaciones
            $titulo_admin = "Nueva reserva individual registrada";
            $mensaje_admin = "Un usuario ha realizado una nueva reserva (ID: #$id_reserva).";
            $id_admin = 1;
            $tipo_info = "info";

            $stmt_notif_admin = $conn->prepare("INSERT INTO notificaciones (id_usuario, id_reserva, titulo, mensaje, tipo, leida)
                VALUES (?, ?, ?, ?, ?, 0)");
            $stmt_notif_admin->bind_param("iisss", $id_admin, $id_reserva, $titulo_admin, $mensaje_admin, $tipo_info);
            $stmt_notif_admin->execute();

            $titulo_user = "Tu reserva ha sido registrada";
            $mensaje_user = "Has realizado una reserva (ID: #$id_reserva) para el día $fecha_visita.";
            $tipo_user = "exito";
            $stmt_notif_user = $conn->prepare("INSERT INTO notificaciones (id_usuario, id_reserva, titulo, mensaje, tipo, leida)
                VALUES (?, ?, ?, ?, ?, 0)");
            $stmt_notif_user->bind_param("iisss", $id_usuario, $id_reserva, $titulo_user, $mensaje_user, $tipo_user);
            $stmt_notif_user->execute();

            echo "<script>
                alert('✅ ¡Reserva realizada exitosamente!');
                window.location = 'mis_reservas.php';
            </script>";
        } else {
            echo "<script>
                alert('❌ Error al realizar la reserva. Inténtalo nuevamente.');
                window.history.back();
            </script>";
        }
        $stmt->close();
    }
} else {
    echo "<script>
        alert('⚠️ Acceso no válido.');
        window.location = 'actividades.php';
    </script>";
}

$conn->close();
?>

<!-- 🌿 Validación visual animada -->
<style>
.bubble-alert {
  position: absolute;
  background: rgba(214, 61, 61, 0.95);
  color: #fff;
  padding: 8px 12px;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 500;
  animation: fadeIn 0.3s ease, fadeOut 0.5s ease 2.5s forwards;
  z-index: 10;
  box-shadow: 0 3px 8px rgba(0, 0, 0, 0.2);
}
@keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
@keyframes fadeOut { to { opacity: 0; transform: translateY(-10px); } }
</style>

<script>
// 🌿 Mostrar burbuja animada
function showBubble(input, message) {
  const bubble = document.createElement("div");
  bubble.classList.add("bubble-alert");
  bubble.textContent = message;
  const rect = input.getBoundingClientRect();
  bubble.style.top = rect.top + window.scrollY - 5 + "px";
  bubble.style.left = rect.right + 10 + "px";
  document.body.appendChild(bubble);
  setTimeout(() => bubble.remove(), 3000);
}

// 🧾 Validaciones en tiempo real
document.addEventListener("DOMContentLoaded", () => {
  const nombreInputs = document.querySelectorAll("input[name='nombre'], input[name='apellido'], input[name='nombre_grupo']");
  const telefonoInputs = document.querySelectorAll("input[name='telefono'], input[name='numero_identificacion']");

  nombreInputs.forEach(input => {
    input.addEventListener("input", e => {
      const regex = /^[a-zA-ZÁÉÍÓÚáéíóúÑñ\s]*$/;
      if (!regex.test(e.target.value)) {
        e.target.value = e.target.value.replace(/[^a-zA-ZÁÉÍÓÚáéíóúÑñ\s]/g, "");
        showBubble(input, "Solo se permiten letras 🌸");
      }
    });
  });

  telefonoInputs.forEach(input => {
    input.addEventListener("input", e => {
      const regex = /^[0-9]*$/;
      if (!regex.test(e.target.value)) {
        e.target.value = e.target.value.replace(/[^0-9]/g, "");
        showBubble(input, "Solo se permiten números 📞");
      }
    });
  });
});
</script>
