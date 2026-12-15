<?php
/* NEXBISSA — Página de un envío protegido, con la identidad del destinatario. Nunca se sirve el PDF. */
require __DIR__ . '/../privado/area/nucleo.php';
nx_sesion();
$no = function ($c, $x) { http_response_code($c); nx_cabeceras(); header('Content-Type: text/plain; charset=utf-8'); exit($x); };
$t = (string) ($_GET['t'] ?? ''); $did = (string) ($_GET['d'] ?? ''); $pg = (int) ($_GET['p'] ?? 0);
$f = nx_env_buscar($t);
if (!$f || !nx_env_vigente($f[2])) $no(404, 'No disponible.');
[$pid, $eid, $env] = $f;
$ses = $_SESSION['nx_env_' . $eid] ?? [];
if (empty($ses['ok']) || time() - $ses['ok'] >= NX_ENV_SESION) $no(403, 'Sesión caducada.');
$d = nx_sala($pid)['docs'][$did] ?? null;
if (!$d || empty($d['activo']) || !in_array($did, $env['docs'], true) || $pg < 1 || $pg > (int) $d['paginas']) $no(404, 'No disponible.');
$rit = nx_sala_ritmo('e' . $eid);
if ($rit === 'alerta') {
  nx_sala_anotar($pid, $env['email'], $did, $pg, 'ALERTA (enlace blindado): demasiadas páginas en muy poco tiempo; pausa 15 minutos');
  $tx = "{$env['nombre']} ({$env['empresa']}) <{$env['email']}> ha pasado más de 40 páginas en 2 minutos con el enlace protegido de $pid (posible intento de capturarlo todo). Se ha pausado 15 minutos. Si lo considera necesario, corte el enlace:\n" . nx_base() . '/sala.php?id=' . rawurlencode($pid) . "#envios\n";
  nx_avisar("NEXBISSA · $pid · ALERTA de lectura anómala (enlace)", $tx); nx_sala_avisar_titulares($pid, "NEXBISSA · $pid · Alerta de seguridad", $tx);
}
if ($rit !== 'ok') $no(429, 'Por seguridad, el acceso está en pausa unos minutos.');
$h = (int) floor(time() / 3600); $rl = $_SESSION['nx_env_rl'] ?? [0, 0];
if ($rl[0] !== $h) $rl = [$h, 0];
if (++$rl[1] > NX_SALA_PAG_HORA) { $_SESSION['nx_env_rl'] = $rl; $no(429, 'Máximo de páginas por hora alcanzado.'); }
$_SESSION['nx_env_rl'] = $rl;
$jpg = nx_sala_leer($pid, $did, 'p' . $pg . '.bin');
if ($jpg === false) $no(404, 'No disponible.');
try { $out = nx_sala_marcar($jpg, $env['nombre'], $env['empresa'], $env['email'], $ses['rastro'] ?? 'ENV'); } catch (Throwable $e) { $no(500, 'No se pudo preparar la página.'); }
nx_sala_anotar($pid, $env['email'], $did, $pg, 've (envío protegido)');
nx_cabeceras();
header('Content-Type: image/jpeg');
header('Content-Disposition: inline; filename="pagina.jpg"');
header('Content-Length: ' . strlen($out));
echo $out;
