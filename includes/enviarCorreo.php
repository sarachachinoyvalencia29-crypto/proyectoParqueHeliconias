<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . "/PHPMailer/src/Exception.php";
require __DIR__ . "/PHPMailer/src/PHPMailer.php";
require __DIR__ . "/PHPMailer/src/SMTP.php";

function enviarCorreoReserva($correoDestino, $nombreUsuario, $id_reserva, $fecha_visita, $actividad)
{
    $mail = new PHPMailer(true);

    try {
        // ============================
        // CONFIGURACIÓN DEL SERVIDOR SMTP
        // ============================
        $mail->isSMTP();
        $mail->Host = "smtp.gmail.com";
        $mail->SMTPAuth = true;
        $mail->Username = "pruebaheliconas@gmail.com";
        $mail->Password = "wuwa asyl thes woxw";  // Contraseña de aplicación
        $mail->SMTPSecure = "tls";
        $mail->Port = 587;

        // ============================
        // REMITENTE Y DESTINATARIO
        // ============================
        $mail->setFrom("pruebaheliconas@gmail.com", "Parque Las Heliconias");
        $mail->addAddress($correoDestino, $nombreUsuario);

        // ============================
        // LOGO (CID)
        // ============================
        $rutaLogo = __DIR__ . "/../assets/img/logoo.png";

        if (file_exists($rutaLogo)) {
            $mail->AddEmbeddedImage($rutaLogo, "logoHeliconias", "logoo.png");
        }

        // ============================
        // CONTENIDO HTML ESTILIZADO
        // ============================
        $mail->isHTML(true);
        $mail->Subject = "Confirmación de Reserva #$id_reserva - Parque Las Heliconias";

        $mail->Body = '
        <div style="width: 100%; background: #f0f7f0; padding: 30px 0; font-family: Arial, sans-serif;">
            <div style="max-width: 600px; background: #ffffff; margin: auto; padding: 25px; 
                        border-radius: 10px; box-shadow: 0px 4px 12px rgba(0,0,0,0.1);">

                <div style="text-align: center;">
                    <img src="cid:logoHeliconias" alt="Logo Parque Las Heliconias" 
                         style="width: 120px; margin-bottom: 15px;">
                </div>

                <h2 style="color: #2e6a30; text-align: center; margin-bottom: 10px;">
                    🌿 ¡Tu reserva ha sido registrada exitosamente!
                </h2>

                <p style="font-size: 15px; color: #333;">
                    Hola <strong>' . htmlspecialchars($nombreUsuario) . '</strong>,
                </p>

                <p style="font-size: 15px; color: #333;">
                    Nos alegra informarte que tu reserva en el <strong>Parque Las Heliconias</strong> ha sido confirmada.
                </p>

                <div style="background: #eaf5ea; padding: 15px; border-radius: 8px; margin: 15px 0;">
                    <p style="margin: 5px 0; font-size: 14px;">
                        <strong>ID de la reserva:</strong> ' . $id_reserva . '
                    </p>
                    <p style="margin: 5px 0; font-size: 14px;">
                        <strong>Actividad:</strong> ' . htmlspecialchars($actividad) . '
                    </p>
                    <p style="margin: 5px 0; font-size: 14px;">
                        <strong>Fecha de visita:</strong> ' . $fecha_visita . '
                    </p>
                </div>

                <p style="font-size: 15px; color: #333;">
                    🔔 <strong>Importante:</strong><br>
                    Mantente atento a tu correo y WhatsApp, donde recibirás notificaciones y más indicaciones sobre tu visita.
                </p>

                <p style="font-size: 15px; color: #333;">
                    Gracias por confiar en nosotros y apoyar las experiencias ecoturísticas del Parque.
                </p>

                <div style="text-align: center; margin-top: 20px;">
                    <a href="#" style="display: inline-block; padding: 12px 20px; background: #2e6a30; 
                                       color: white; border-radius: 6px; text-decoration: none; font-weight: bold;">
                        Ver detalles de la reserva
                    </a>
                </div>

                <hr style="margin: 25px 0; border: none; border-top: 1px solid #ddd;">

                <p style="font-size: 13px; color: #777; text-align: center;">
                    © ' . date("Y") . ' Parque Las Heliconias — Todos los derechos reservados.<br>
                    Este es un mensaje automático, por favor no responder.
                </p>
            </div>
        </div>';

        // Enviar correo
        $mail->send();
        return true;

    } catch (Exception $e) {
        return false;
    }
}
?>
