<?php
declare(strict_types=1);

/**
 * Endpoint del formulario de contacto.
 * Recibe JSON (fetch) o formulario urlencoded ( fallback sin JavaScript )
 * y envía el correo con PHPMailer por SMTP.
 */
require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/config/correo.php';

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responder(int $codigo, array $datos): void
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

function texto(array $datos, string $clave): string
{
    return trim(strip_tags((string) ($datos[$clave] ?? '')));
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    responder(405, ['error' => 'Método no permitido. Usa POST.']);
}

$datos = json_decode(file_get_contents('php://input'), true);
if (!is_array($datos)) {
    $datos = $_POST;
}

// Anti-bots: si el campo oculto tiene contenido, se descarta sin avisar.
if (texto($datos, 'website') !== '') {
    responder(200, ['ok' => true, 'mensaje' => '¡Mensaje recibido! Te responderemos pronto.']);
}

$nombre = texto($datos, 'nombre');
$correo = texto($datos, 'correo');
$asunto = texto($datos, 'asunto');
$mensaje = texto($datos, 'mensaje');

if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 100) {
    responder(422, ['error' => 'Escribe un nombre de 2 a 100 caracteres.']);
}
if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 150) {
    responder(422, ['error' => 'Escribe un correo electrónico válido.']);
}
if (mb_strlen($asunto) < 3 || mb_strlen($asunto) > 150) {
    responder(422, ['error' => 'Escribe un asunto de 3 a 150 caracteres.']);
}
if (mb_strlen($mensaje) < 10 || mb_strlen($mensaje) > 2000) {
    responder(422, ['error' => 'El mensaje debe tener entre 10 y 2000 caracteres.']);
}

if (!configuracionCorreoLista()) {
    responder(500, ['error' => 'Configura los datos SMTP en config/correo.php: puerto, dominio, cuenta, key y credenciales.']);
}

// Si el proveedor usa la KEY como contraseña SMTP, se usa automáticamente.
$password = (SMTP_PASSWORD !== '' && stripos(SMTP_PASSWORD, 'REEMPLAZAR') === false)
    ? SMTP_PASSWORD
    : SMTP_KEY;

$cifrado = strtolower(SMTP_ENCRYPTION);
$secure = match ($cifrado) {
    'ssl' => PHPMailer::ENCRYPTION_SMTPS,
    'tls' => PHPMailer::ENCRYPTION_STARTTLS,
    default => '',
};

try {
    $mail = new PHPMailer(true);
    $mail->CharSet = 'UTF-8';
    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->Port = (int) SMTP_PORT;
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USER;
    $mail->Password = $password;
    $mail->SMTPSecure = $secure;
    $mail->Timeout = 20;

    $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
    $mail->addAddress(CORREO_DESTINO, NOMBRE_DESTINO);
    $mail->addReplyTo($correo, $nombre);

    $esc = static fn(string $valor): string => htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $mail->isHTML(true);
    $mail->Subject = 'Nuevo contacto web: ' . $asunto;
    $mail->Body = '<h2>Nuevo mensaje desde el formulario de contacto</h2>'
        . '<p><strong>Nombre:</strong> ' . $esc($nombre) . '</p>'
        . '<p><strong>Correo:</strong> ' . $esc($correo) . '</p>'
        . '<p><strong>Asunto:</strong> ' . $esc($asunto) . '</p>'
        . '<p><strong>Mensaje:</strong><br>' . nl2br($esc($mensaje)) . '</p>';
    $mail->AltBody = "Nombre: $nombre\nCorreo: $correo\nAsunto: $asunto\n\n$mensaje";

    $mail->send();

    responder(200, ['ok' => true, 'mensaje' => '¡Mensaje enviado! Te responderemos pronto.']);
} catch (Throwable $e) {
    error_log('Error al enviar correo: ' . $e->getMessage());
    responder(500, ['error' => 'No se pudo enviar el correo. Revisa la configuración SMTP o intenta más tarde.']);
}
