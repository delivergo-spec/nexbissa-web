<?php
/* NEXBISSA — El titular (sin cuenta en la plataforma) autoriza o rechaza con un clic un envío de su documentación.
 * Enlace de un solo uso enviado a su correo; queda registrado quién, cuándo y desde qué red. */
require __DIR__ . '/../privado/area/nucleo.php';
nx_sesion();
$t = (string) ($_GET['t'] ?? $_POST['t'] ?? '');
$pinta = function ($html) { nx_cabecera('Autorización del titular'); echo '<section class="section section--hormigon ap-top"><div class="wrap stack" style="gap:20px;max-width:760px">' . $html . '</div></section>'; nx_pie(); exit; };
$ix = preg_match('/^[A-Za-z0-9_-]{30,60}$/', $t) ? (nx_salas()['decisiones'][hash('sha256', $t)] ?? null) : null;
$v = $ix ? (nx_sala($ix[0])['envios'][$ix[1]] ?? null) : null;
if (!$v || ($v['dec_h'] ?? '') !== hash('sha256', $t)) $pinta('<p class="alert alert--stop">Este enlace no es válido o ya se ha usado.</p>');
[$pid, $eid] = $ix;
if ($v['estado'] !== 'pendiente') $pinta('<p class="alert">Esta petición ya está resuelta (' . e($v['estado'] === 'rechazado' ? 'rechazada' : ($v['estado'] === 'revocado' ? 'anulada' : 'autorizada')) . '). Gracias.</p>');
if (strtotime($v['dec_exp']) < time()) $pinta('<p class="alert alert--stop">Este enlace ha caducado. Si quiere autorizarlo, pídanos uno nuevo.</p>');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && nx_csrf_ok()) {
  $si = nx_post('decision', 5) === 'si'; $quien = $v['dec_a']; $ev = 'clic en el enlace enviado a ' . $quien . ' el ' . nx_sala_ahora() . ' (red ' . substr(nx_red_h(), 0, 10) . ')';
  nx_modificar('salas', function (&$s) use ($pid, $eid, $si, $quien, $ev, $t) {
    $e = &$s['proyectos'][$pid]['envios'][$eid];
    $e['estado'] = $si ? 'autorizado' : 'rechazado'; $e[$si ? 'autorizado_por' : 'rechazado_por'] = 'titular (' . $quien . ') por correo'; $e[$si ? 'autorizado' : 'rechazado'] = date('c'); $e['evidencia'] = $ev;
    unset($s['decisiones'][hash('sha256', $t)]); $e['dec_h'] = '';
  });
  nx_sala_anotar($pid, $quien, '', 0, 'el titular ' . ($si ? 'AUTORIZA' : 'RECHAZA') . " por correo el envío $eid a " . $v['email'] . " ($ev)");
  nx_registro($quien, "titular de $pid " . ($si ? 'autoriza' : 'rechaza') . " el envío $eid por correo");
  if ($si) nx_env_enviar($pid, $eid, $quien);
  nx_avisar("NEXBISSA · $pid · el titular " . ($si ? 'AUTORIZA' : 'RECHAZA') . " el envío a {$v['nombre']}", "El titular ($quien) ha " . ($si ? 'autorizado' : 'rechazado') . " por correo el envío de documentación de $pid a {$v['nombre']} ({$v['empresa']}) <{$v['email']}>." . ($si ? ' El enlace protegido ya se ha enviado.' : ' No se ha enviado nada.') . "\n\n" . nx_base() . '/sala.php?id=' . rawurlencode($pid) . "#envios\n");
  $pinta($si ? '<p class="alert">Gracias. Lo ha autorizado: acabamos de enviar el acceso protegido a ' . e($v['nombre']) . '. Le avisaremos cada vez que lo abra. Si cambia de opinión, escríbanos y lo cortamos al instante.</p>' : '<p class="alert">Entendido: lo ha rechazado y no se ha enviado nada.</p>');
}
$docs = nx_sala($pid)['docs']; $l = '';
foreach ($v['docs'] as $d) if (isset($docs[$d])) $l .= '<li>' . e($docs[$d]['titulo']) . '</li>';
$nomP = nx_area()['proyectos'][$pid]['nombre'] ?? $pid;
$f = function ($dec, $txt, $cls) use ($t) { return '<form method="post" action="decision.php" style="display:inline">' . nx_csrf_campo() . '<input type="hidden" name="t" value="' . e($t) . '"><input type="hidden" name="decision" value="' . $dec . '"><button class="btn ' . $cls . '">' . $txt . '</button></form> '; };
$pinta('<div class="stack" style="gap:6px"><p class="eyebrow">NEXBISSA · ' . e($pid) . '</p><h1 class="h-section">¿Autoriza que mostremos esta documentación?</h1></div>'
  . '<div class="dossier"><div class="stack" style="gap:8px;padding:16px 20px"><p><b>Proyecto:</b> ' . e($nomP) . '</p><p><b>Documentos:</b></p><ul>' . $l . '</ul>'
  . '<p><b>A:</b> ' . e($v['nombre']) . ' · ' . e($v['empresa']) . '</p><p><b>Motivo:</b> ' . e($v['motivo']) . '</p>' . (!empty($v['referido']) ? '<p><b>Referido por:</b> ' . e($v['referido']) . '</p>' : '')
  . '<p class="small">Lo verá solo en pantalla, con su nombre, empresa, fecha y hora en cada página, sin poder descargarlo ni imprimirlo, durante ' . (int) $v['dias'] . ' días' . (($v['tipo'] ?? '') === 'enlace' ? ' y como máximo ' . (int) $v['max'] . ' aperturas, después de verificar su correo y aceptar un compromiso de confidencialidad y no elusión' : '') . '. Le avisaremos de cada apertura y puede pedirnos cortarlo en cualquier momento.</p>'
  . '<div>' . $f('si', 'Autorizo', 'btn--dark') . $f('no', 'Rechazo', '') . '</div><p class="small">Queda constancia de su respuesta, con la fecha y la hora.</p></div></div>');
