<?php
/* NEXBISSA — Suscripción privada al calendario de reuniones (sin enlaces de sala). Clave personal y revocable. */
require __DIR__ . '/../privado/area/nucleo.php';
$em = nx_cal_por_token($_GET['k'] ?? '');
if (!$em) { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); echo "Enlace no válido / Link inválido / Invalid link\n"; exit; }
header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: inline; filename="NEXBISSA.ics"');
header('Cache-Control: private, max-age=900');
header('X-Robots-Tag: noindex');
echo nx_cal_feed($em);
