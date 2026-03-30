<?php
/**
 * Dagarweb - Procesador de formulario de contacto
 * Envío mediante SMTP propio
 *
 * Requiere PHPMailer (composer require phpmailer/phpmailer)
 * o usa la versión incluida en /lib/PHPMailer/
 */

header('Content-Type: application/json; charset=UTF-8');

// =============================================
// CONFIGURACIÓN — edita estos valores
// =============================================
define('SMTP_HOST',     'mail.tudominio.com');   // Servidor SMTP
define('SMTP_PORT',     587);                     // 587 (TLS) o 465 (SSL)
define('SMTP_SECURE',   'tls');                   // 'tls' o 'ssl'
define('SMTP_USER',     'info@tudominio.com');    // Usuario SMTP
define('SMTP_PASS',     'TU_CONTRASEÑA_AQUI');   // Contraseña SMTP
define('MAIL_FROM',     'info@tudominio.com');    // De: (debe coincidir con SMTP_USER)
define('MAIL_FROM_NAME','Dagarweb');              // Nombre remitente
define('MAIL_TO',       'info@tudominio.com');    // Destinatario (tu email)
define('MAIL_SUBJECT_PREFIX', '[Web Dagarweb] '); // Prefijo del asunto
// =============================================

// Solo aceptar POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método no permitido']);
    exit;
}

// Recoger y limpiar campos
$nombre   = trim(strip_tags($_POST['nombre']   ?? ''));
$email    = trim(strip_tags($_POST['email']    ?? ''));
$telefono = trim(strip_tags($_POST['telefono'] ?? ''));
$asunto   = trim(strip_tags($_POST['asunto']   ?? 'Consulta general'));
$mensaje  = trim(strip_tags($_POST['mensaje']  ?? ''));

// Validación básica
if (!$nombre || !$email || !$mensaje) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Faltan campos obligatorios']);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Email no válido']);
    exit;
}

// Cargar PHPMailer
$autoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoload)) {
    require $autoload;
} else {
    // Fallback: intenta cargar desde /lib
    require __DIR__ . '/lib/PHPMailer/src/Exception.php';
    require __DIR__ . '/lib/PHPMailer/src/PHPMailer.php';
    require __DIR__ . '/lib/PHPMailer/src/SMTP.php';
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer(true);

try {
    // Configuración SMTP
    $mail->isSMTP();
    $mail->Host       = SMTP_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = SMTP_USER;
    $mail->Password   = SMTP_PASS;
    $mail->SMTPSecure = SMTP_SECURE;
    $mail->Port       = SMTP_PORT;
    $mail->CharSet    = 'UTF-8';

    // Remitente y destinatario
    $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
    $mail->addAddress(MAIL_TO);
    $mail->addReplyTo($email, $nombre);  // Responder directamente al visitante

    // Asunto
    $mail->Subject = MAIL_SUBJECT_PREFIX . $asunto;

    // Cuerpo HTML
    $mail->isHTML(true);
    $mail->Body = '
    <!DOCTYPE html>
    <html lang="es">
    <head><meta charset="UTF-8"><style>
      body { font-family: Arial, sans-serif; color: #334155; background:#f8faff; margin:0; padding:0; }
      .wrap { max-width:580px; margin:30px auto; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 4px 24px rgba(0,0,0,.08); }
      .header { background:linear-gradient(135deg,#1e3a8a,#1d4ed8); padding:30px 36px; }
      .header h1 { color:#fff; font-size:22px; margin:0; }
      .header p  { color:rgba(255,255,255,.7); font-size:13px; margin:6px 0 0; }
      .body { padding:32px 36px; }
      .field { margin-bottom:20px; }
      .label { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:#94a3b8; margin-bottom:4px; }
      .value { font-size:15px; color:#0f172a; }
      .msg-box { background:#f1f5f9; border-radius:8px; padding:16px 20px; font-size:15px; color:#334155; line-height:1.6; white-space:pre-wrap; }
      .footer { background:#f8faff; padding:20px 36px; text-align:center; font-size:12px; color:#94a3b8; border-top:1px solid #e2e8f0; }
    </style></head>
    <body>
      <div class="wrap">
        <div class="header">
          <h1>Nuevo mensaje de contacto</h1>
          <p>Formulario web — ' . date('d/m/Y H:i') . '</p>
        </div>
        <div class="body">
          <div class="field">
            <div class="label">Nombre</div>
            <div class="value">' . htmlspecialchars($nombre) . '</div>
          </div>
          <div class="field">
            <div class="label">Email</div>
            <div class="value"><a href="mailto:' . htmlspecialchars($email) . '">' . htmlspecialchars($email) . '</a></div>
          </div>
          ' . ($telefono ? '<div class="field"><div class="label">Teléfono</div><div class="value">' . htmlspecialchars($telefono) . '</div></div>' : '') . '
          <div class="field">
            <div class="label">Servicio de interés</div>
            <div class="value">' . htmlspecialchars($asunto) . '</div>
          </div>
          <div class="field">
            <div class="label">Mensaje</div>
            <div class="msg-box">' . htmlspecialchars($mensaje) . '</div>
          </div>
        </div>
        <div class="footer">Dagarweb · Cehegín, Murcia · info@dagarweb.com</div>
      </div>
    </body></html>';

    // Versión de texto plano
    $mail->AltBody = "Nuevo mensaje de contacto\n\n"
        . "Nombre: $nombre\n"
        . "Email: $email\n"
        . ($telefono ? "Teléfono: $telefono\n" : '')
        . "Servicio: $asunto\n\n"
        . "Mensaje:\n$mensaje";

    $mail->send();
    echo json_encode(['ok' => true, 'msg' => 'Mensaje enviado correctamente']);

} catch (Exception $e) {
    error_log('[Dagarweb] Error al enviar email: ' . $mail->ErrorInfo);
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error al enviar el mensaje. Por favor, inténtalo de nuevo.']);
}
