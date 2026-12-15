<?php
/* NEXBISSA — Página de un invitado externo a una reunión general (sin cuenta), por su enlace personal.
 * Ve la agenda y el compromiso de confidencialidad; la sala solo aparece después de aceptarlo. */
require __DIR__ . '/../privado/area/nucleo.php';
$tk = (string) ($_GET['k'] ?? ($_POST['k'] ?? ''));
[$rid, $ix] = nx_reu_por_token($tk);
$a = nx_area(); $r = $rid ? $a['reuniones'][$rid] : null; $as = $r ? $r['asistentes'][$ix] : null;
if ($as && !isset($_GET['lang'])) nx_lang($as['lang'] ?? 'es');
$lang = nx_lang(); $cm = NX_REU_COMPROMISO[$lang] ?? NX_REU_COMPROMISO['es'];
$NO = ['es' => 'Este enlace ya no es válido. Si necesita entrar en la reunión, escriba a access@nexbissa.com.', 'pt' => 'Este link já não é válido. Se precisar entrar na reunião, escreva para access@nexbissa.com.', 'en' => 'This link is no longer valid. If you need to join the meeting, write to access@nexbissa.com.'];
if (!$r) { nx_cabecera('NEXBISSA'); echo '<section class="section ap-top"><div class="wrap"><p class="alert">' . e($NO[$lang]) . '</p></div></section>'; nx_pie(); exit; }

if (isset($_GET['ics'])) { header('Content-Type: text/calendar; charset=utf-8'); header('Content-Disposition: attachment; filename="NEXBISSA-' . $rid . '.ics"'); echo nx_reu_ics($rid, $r, $as); exit; }

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && nx_csrf_ok() && nx_post('accion', 20) === 'aceptar') {
  if (nx_post('acepto') !== '1') $err = $cm['falta'];
  else {
    $txt = nx_reu_compromiso_texto($r, $lang); $em = $as['email'];
    $reg = ['fecha' => date('c'), 'ip' => nx_ip(), 'hash' => hash('sha256', $txt), 'lang' => $lang, 'ua' => substr(hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 16), 'via' => 'enlace personal'];
    nx_modificar('area', function (&$x) use ($rid, $em, $reg) { $x['reuniones'][$rid]['aceptaciones'][$em] = $reg; });
    nx_registro($em, "invitado externo acepta el compromiso de confidencialidad de la reunión $rid (huella {$reg['hash']})");
    header('Location: reunion-invitado.php?k=' . rawurlencode($tk)); exit;
  }
}
$acept = $r['aceptaciones'][$as['email']] ?? null; $aceptOk = $acept && $acept['hash'] === hash('sha256', nx_reu_compromiso_texto($r, $acept['lang']));
$fin = nx_reu_dt($r['inicio'])->modify('+' . (int) $r['duracion'] . ' minutes'); $pasada = $fin < new DateTimeImmutable('now', nx_reu_tz());
$T = ['es' => ['hola' => 'Hola %s', 'org' => 'Le invita el equipo de NEXBISSA', 'asisten' => 'Asisten'], 'pt' => ['hola' => 'Olá, %s', 'org' => 'Convite da equipe NEXBISSA', 'asisten' => 'Participantes'], 'en' => ['hola' => 'Hello %s', 'org' => 'Invitation from the NEXBISSA team', 'asisten' => 'Attendees']][$lang];

nx_cabecera(nx_reu_t('reuniones'));
echo '<section class="section section--hormigon ap-top"><div class="wrap stack" style="gap:24px">';
if ($err) echo '<p class="alert" role="alert">' . e($err) . '</p>';
echo '<div class="stack" style="gap:8px"><p class="eyebrow">' . e($T['org']) . '</p><h1 class="h-section">' . e(nx_reu_titulo($r, $as, $a)) . '</h1><p>' . e(sprintf($T['hola'], $as['nombre'])) . ' · <b>' . e(nx_reu_cuando($r, $lang)) . '</b>'
  . ($r['estado'] === 'cancelada' ? ' · <span class="state state--off">' . e(nx_reu_t('cancelada')) . '</span>' : '') . '</p></div>';
echo (($r['proyecto'] ?? '') === '' ? '<p class="alert">' . e(nx_reu_txt_gen($r, $lang)) . '</p>' : (!empty($r['anonima']) ? '<p class="alert">' . e(NX_REU_ANON[$lang]) . '</p>' : '')) . '<p class="small">' . e(NX_REU_AVISO[$lang]) . '</p>';
if ($r['estado'] !== 'cancelada') {
  echo '<div class="dossier" id="compromiso"><p class="dossier-head"><strong>' . e($cm['titulo']) . '</strong></p><ul>';
  foreach (nx_reu_compromiso_puntos($r, $lang) as $pt) echo '<li>' . e($pt) . '</li>';
  echo '</ul>';
  if ($aceptOk) echo '<p class="small"><span class="state state--ok">' . e(sprintf($cm['ok'], nx_reu_dt($acept['fecha'])->setTimezone(nx_reu_tz())->format('d/m/Y H:i'))) . '</span></p>';
  elseif (!$pasada) echo '<form method="post" class="stack" style="gap:8px">' . nx_csrf_campo() . '<input type="hidden" name="accion" value="aceptar"><input type="hidden" name="k" value="' . e($tk) . '"><label class="check"><input type="checkbox" name="acepto" value="1" required> <span>' . e($cm['titulo']) . '</span></label><div><button class="btn btn--dark">' . e($cm['boton']) . '</button></div></form>';
  echo '</div><div class="ap-inline">';
  if (!$pasada) echo $aceptOk ? ($r['sala'] !== '' ? '<a class="btn btn--dark" href="' . e($r['sala']) . '" target="_blank" rel="noopener noreferrer">' . e(nx_reu_t('entrar')) . ' ↗</a>' : '<span class="small">' . e(nx_reu_t('sala_pronto')) . '</span>') : '<span class="small">' . e($cm['falta']) . '</span>';
  echo ' <a class="btn" href="reunion-invitado.php?k=' . e(rawurlencode($tk)) . '&amp;ics=1">' . e(nx_reu_t('ics')) . '</a></div>';
}
if ($r['agenda'] !== '') echo '<div class="dossier"><p class="dossier-head"><strong>' . e(nx_reu_t('agenda')) . '</strong></p><p style="white-space:pre-line">' . e($r['agenda']) . '</p></div>';
echo '<p><b>' . e($T['asisten']) . ':</b> ' . e(implode(', ', array_column($r['asistentes'], 'nombre'))) . '</p>';
echo '</div></section>';
nx_pie();
