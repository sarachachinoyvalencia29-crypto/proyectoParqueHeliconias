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

// ✅ Verificar que se haya enviado una actividad
if (!isset($_GET['id_actividad'])) {
    echo "<script>
        alert('⚠️ No se especificó la actividad.');
        window.location = 'actividades.php';
    </script>";
    exit;
}

$id_actividad = intval($_GET['id_actividad']);

// ✅ Obtener datos de la actividad
$sql = "SELECT nombre, descripcion FROM actividades WHERE id_actividad = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_actividad);
$stmt->execute();
$result = $stmt->get_result();
$actividad = $result->fetch_assoc();

if (!$actividad) {
    echo "<script>
        alert('⚠️ Actividad no encontrada.');
        window.location = 'actividades.php';
    </script>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reserva Individual - Parque de las Heliconias</title>
    <link rel="stylesheet" href="../assets/css/estilos.css">

    <style>
        body {
            background: #f5f9f5;
            font-family: "Poppins", sans-serif;
        }
        .form-container {
            max-width: 700px;
            margin: 40px auto;
            background: #fff;
            padding: 30px 40px;
            border-radius: 15px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            border-top: 5px solid #3a7a3b;
        }
        .titulo-bienvenida {
            color: #2f6930;
            text-align: center;
            margin-bottom: 10px;
        }
        .texto-subtitulo {
            text-align: center;
            color: #444;
            font-size: 15px;
            margin-bottom: 20px;
        }
        h3 {
            color: #2f6930;
            margin-top: 25px;
            font-size: 18px;
            border-bottom: 2px solid #cde0ce;
            padding-bottom: 5px;
        }
        label {
            font-weight: 600;
            color: #333;
            margin-top: 10px;
            display: block;
        }
        input, select, textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
            margin-top: 5px;
            transition: border 0.3s;
            font-size: 15px;
        }
        input:focus, select:focus, textarea:focus {
            border-color: #2f6930;
            outline: none;
        }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        .acciones-detalle {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 30px;
        }
        .btn {
            display: inline-block;
            padding: 10px 25px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            text-align: center;
        }
        .boton-verde {
            background: #3a7a3b;
            color: #fff;
        }
        .boton-verde:hover { background: #2d5f2e; }
        .btn-confirmar {
            background: #d43f3a;
            color: white;
            border: none;
        }
        .btn-confirmar:hover { background: #b32f2a; }

        .actividad-titulo {
            color: #1a4b1a;
            text-align: center;
            font-size: 20px;
            margin-top: 10px;
        }
        .actividad-descripcion {
            text-align: center;
            font-size: 15px;
            color: #555;
            margin-bottom: 25px;
        }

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

        @media (max-width: 600px) { .form-grid { grid-template-columns: 1fr; } }
    </style>
</head>

<body>
<?php include('../includes/header.php'); ?>

<main>
<section class="form-container">
    <h2 class="titulo-bienvenida">🌿 Reserva Individual</h2>
    <p class="texto-subtitulo">Completa tus datos y selecciona la fecha de tu visita para la actividad:</p>

    <h3 class="actividad-titulo"><?php echo htmlspecialchars($actividad['nombre']); ?></h3>
    <p class="actividad-descripcion"><?php echo htmlspecialchars($actividad['descripcion']); ?></p>

    <form action="reservas.php" method="POST" id="formReserva">
        <input type="hidden" name="id_actividad" value="<?php echo $id_actividad; ?>">
        <input type="hidden" name="tipo_reserva" value="individual">

        <h3>📅 Fecha de visita</h3>
        <input type="date" id="fecha_visita" name="fecha_visita" required min="<?php echo date('Y-m-d'); ?>">

        <h3>🧾 Datos del visitante</h3>

        <div class="form-grid">
            <div>
                <label>Tipo de documento:</label>
                <select name="tipo_documento" required>
                    <option value="CC">Cédula de Ciudadanía</option>
                    <option value="TI">Tarjeta de Identidad</option>
                    <option value="CE">Cédula de Extranjería</option>
                    <option value="PEP">PEP</option>
                    <option value="Otro">Otro</option>
                </select>
            </div>
            <div>
                <label>Número de identificación:</label>
                <input type="text" name="numero_identificacion" class="solo-numeros" required placeholder="Ejemplo: 1234567890">
            </div>
        </div>

        <div class="form-grid">
            <div>
                <label>Fecha de nacimiento:</label>
                <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" required>
            </div>

            <div>
                <label>Género:</label>
                <select name="sexo" required>
                    <option value="">Seleccionar...</option>
                    <option value="Femenino">Femenino</option>
                    <option value="Masculino">Masculino</option>
                    <option value="Otro">Otro</option>
                </select>
            </div>
        </div>

        <div class="form-grid">
            <div>
                <label>Ciudad / País de origen:</label>
                <input type="text" name="ciudad_origen" class="solo-letras" placeholder="Ejemplo: Medellín / Colombia" required>
            </div>
            <div>
                <label>Teléfono:</label>
                <input type="text" name="telefono" class="solo-numeros" placeholder="Ejemplo: 3001234567" required>
            </div>
        </div>

        <label>Observaciones (opcional):</label>
        <textarea name="observaciones" rows="2" placeholder="Ejemplo: Alergias, requerimientos especiales, etc."></textarea>

        <div class="form-grid">
            <div>
                <label>Nacionalidad:</label>
                <input type="text" name="nacionalidad" placeholder="Ejemplo: Colombiano">
            </div>
            <div>
                <label>Nombre del grupo o centro educativo (opcional):</label>
                <input type="text" name="nombre_grupo" placeholder="Ejemplo: Colegio San José">
            </div>
        </div>

        <label>Institución / Organización (opcional):</label>
        <input type="text" name="institucion" placeholder="Ejemplo: Universidad del Valle">

        <div class="acciones-detalle">
            <a href="actividades.php" class="btn boton-verde">← Volver</a>
            <button type="submit" class="btn btn-confirmar">✅ Confirmar Reserva</button>
        </div>
    </form>
</section>
</main>

<script>
// 🌿 Burbujas animadas de validación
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

// Solo letras
document.querySelectorAll(".solo-letras").forEach(input => {
  input.addEventListener("input", e => {
    const valor = e.target.value;
    if (/[^a-zA-ZáéíóúÁÉÍÓÚñÑ\s]/.test(valor)) {
      e.target.value = valor.replace(/[^a-zA-ZáéíóúÁÉÍÓÚñÑ\s]/g, "");
      showBubble(input, "Solo se permiten letras 🌸");
    }
  });
});

// Solo números
document.querySelectorAll(".solo-numeros").forEach(input => {
  input.addEventListener("input", e => {
    const valor = e.target.value;
    if (/[^0-9]/.test(valor)) {
      e.target.value = valor.replace(/[^0-9]/g, "");
      showBubble(input, "Solo se permiten números 📞");
    }
  });
});
</script>

<script>
// Calcular edad automáticamente
document.getElementById("fecha_nacimiento").addEventListener("change", function() {
    const nacimiento = new Date(this.value);
    const hoy = new Date();

    let edad = hoy.getFullYear() - nacimiento.getFullYear();
    const m = hoy.getMonth() - nacimiento.getMonth();

    if (m < 0 || (m === 0 && hoy.getDate() < nacimiento.getDate())) {
        edad--;
    }

    // crear el input hidden si no existe
    let inputEdad = document.getElementById("edad_calculada");
    if (!inputEdad) {
        inputEdad = document.createElement("input");
        inputEdad.type = "hidden";
        inputEdad.name = "edad";
        inputEdad.id = "edad_calculada";
        document.getElementById("formReserva").appendChild(inputEdad);
    }

    inputEdad.value = edad;
});
</script>


<?php include('../includes/footer.php'); ?>
</body>
</html>


