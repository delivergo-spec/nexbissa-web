<?php
/* NEXBISSA · reservar una reunión (nexbissa.com/reunion/).
 * Todos los enlaces de reunión de la web y del área privada pasan por aquí, para no mostrar la dirección del proveedor
 * de reservas. Redirige a la página de reservas del equipo o, con ?con=CÓDIGO, a la agenda propia de esa persona.
 * Solo redirige a la página de reservas de NEXBISSA (no es una redirección abierta). Los demás parámetros se conservan. */
declare(strict_types=1);
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
const NX_RESERVAS = 'https://nexbissa.zohobookings.eu/274424000000037045';
const NX_RESERVAS_PREFIJO = 'https://nexbissa.zohobookings.eu/';
$dest = NX_RESERVAS;
$con = is_string($_GET['con'] ?? null) ? $_GET['con'] : '';
if (preg_match('/^OR-[A-Z2-9]{4}$/', $con)) {
  $f = __DIR__ . '/../privado/datos/area.json';
  $a = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
  $ag = $a['equipo'][$con]['agenda'] ?? '';
  if (!empty($a['equipo'][$con]['activo']) && is_string($ag) && strpos($ag, NX_RESERVAS_PREFIJO) === 0) $dest = $ag;
}
// Se reenvía la consulta tal cual (PHP cambiaría los espacios de los nombres de campo por «_»), sin «con».
$partes = [];
foreach (explode('&', substr((string) ($_SERVER['QUERY_STRING'] ?? ''), 0, 2000)) as $x) {
  if ($x === '' || strncmp($x, 'con=', 4) === 0 || preg_match('/[\r\n]/', rawurldecode($x))) continue;
  $partes[] = $x;
}
$sep = strpos($dest, '?') === false ? '?' : '&';
header('Location: ' . $dest . ($partes ? $sep . implode('&', $partes) : ''), true, 302);
exit;
