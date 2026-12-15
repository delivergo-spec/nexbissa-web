<?php
/* NEXBISSA — Una página de la sala de datos, con marca de agua personal. Nunca se sirve el PDF original. */
require __DIR__ . '/../privado/area/nucleo.php';
$u = strtolower(nx_exigir());
$pid = (string) ($_GET['id'] ?? ''); $did = (string) ($_GET['d'] ?? ''); $pg = (int) ($_GET['p'] ?? 0);
$acc = nx_sala_acceso($u, $pid);
$no = function ($c, $t) { http_response_code($c); nx_cabeceras(); header('Content-Type: text/plain; charset=utf-8'); exit($t); };
if (!$acc) $no(404, 'No encontrado.');
$admin = $acc['modo'] === 'admin';
if (!$admin && $acc['modo'] !== 'titular' && ($_SESSION['nx_sala_ok'][$pid] ?? '') !== nx_sala_huella()) $no(403, 'Acepte antes las reglas de la sala.');
$docs = $admin ? nx_sala($pid)['docs'] : nx_sala_docs_visibles($pid, $acc['nivel'], $acc['modo'] === 'compartido' ? $acc['docs'] : null);
$doc = $docs[$did] ?? null;
if (!$doc || $pg < 1 || $pg > (int) $doc['paginas']) $no(404, 'No encontrado.');
if (!$admin && $acc['modo'] !== 'titular') {
  $rit = nx_sala_ritmo('s' . $pid);
  if ($rit === 'alerta') {
    nx_sala_anotar($pid, $u, $did, $pg, 'ALERTA: demasiadas páginas en muy poco tiempo; acceso en pausa 15 minutos');
    $tx = "{$acc['nombre']} <$u> ha pasado más de 40 páginas en 2 minutos en la sala de $pid (posible intento de capturarlo todo). Se ha pausado su acceso 15 minutos.\n\n" . nx_base() . '/sala.php?id=' . rawurlencode($pid) . "#registro\n";
    nx_avisar("NEXBISSA · $pid · ALERTA de lectura anómala", $tx); nx_sala_avisar_titulares($pid, "NEXBISSA · $pid · Alerta de seguridad en su sala", $tx);
  }
  if ($rit !== 'ok') $no(429, 'Por seguridad, el acceso está en pausa unos minutos.');
}
if (!$admin) {
  $h = (int) floor(time() / 3600); $rl = $_SESSION['nx_sala_rl'] ?? [0, 0];
  if ($rl[0] !== $h) $rl = [$h, 0];
  if (++$rl[1] > NX_SALA_PAG_HORA) { $_SESSION['nx_sala_rl'] = $rl; $no(429, 'Ha alcanzado el máximo de páginas por hora. Vuelva a intentarlo más tarde.'); }
  $_SESSION['nx_sala_rl'] = $rl;
}
$jpg = nx_sala_leer($pid, $did, 'p' . $pg . '.bin');
if ($jpg === false) $no(404, 'No encontrado.');
try { $out = nx_sala_marcar($jpg, $acc['nombre'], $acc['empresa'], $u, nx_sala_rastro($u, $pid)); } catch (Throwable $e) { $no(500, 'No se pudo preparar la página.'); }
if (!$admin) nx_sala_anotar($pid, $u, $did, $pg, 've');
nx_cabeceras();
header('Content-Type: image/jpeg');
header('Content-Disposition: inline; filename="pagina.jpg"');
header('Content-Length: ' . strlen($out));
echo $out;
