<?php
// Recibe el formulario de contacto de la landing y lo envía por mail a Alejandro.
header('Content-Type: application/json; charset=utf-8');

$DESTINO   = 'alejandro@excelenciadaruma.com.ar';
$REMITENTE = 'web@excelenciadaruma.com.ar';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok' => false]); exit; }

function campo($k, $max) {
  $v = isset($_POST[$k]) ? trim((string)$_POST[$k]) : '';
  $v = str_replace(["\r", "\0"], '', $v);
  return mb_substr($v, 0, $max);
}

// Trampa anti-spam: los bots completan este campo oculto
if (campo('web', 200) !== '') { echo json_encode(['ok' => true]); exit; }

$nombre    = str_replace("\n", ' ', campo('nombre', 120));
$email     = str_replace("\n", '', campo('email', 160));
$empresa   = str_replace("\n", ' ', campo('empresa', 160));
$industria = str_replace("\n", ' ', campo('industria', 80));
$mensaje   = campo('mensaje', 5000);

if ($nombre === '' || $mensaje === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
  http_response_code(400); echo json_encode(['ok' => false]); exit;
}

$asunto = 'Nuevo contacto desde la web: ' . $nombre . ($empresa !== '' ? ' (' . $empresa . ')' : '');
$cuerpo = "Nombre: $nombre\nCorreo: $email\nEmpresa: $empresa\nIndustria: $industria\n\nMensaje:\n$mensaje\n\n--\nEnviado desde el formulario de excelenciadaruma.com.ar";

$headers  = "From: DARUMA Web <$REMITENTE>\r\n";
$headers .= "Reply-To: $email\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

$ok = mail($DESTINO, '=?UTF-8?B?' . base64_encode($asunto) . '?=', $cuerpo, $headers, '-f' . $REMITENTE);
if (!$ok) http_response_code(500);
echo json_encode(['ok' => (bool)$ok]);
