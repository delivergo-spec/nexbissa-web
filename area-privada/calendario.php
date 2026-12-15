<?php
/* NEXBISSA — Calendario de reuniones (mes y semana) y suscripción privada al calendario personal. */
require __DIR__ . '/../privado/area/nucleo.php';
$u = strtolower(nx_exigir());
if (isset($_GET['lang'])) $_SESSION['nx_lang'] = nx_lang();
$admin = nx_es_admin($u);
if (nx_zm_activa()) nx_zm_traer('sistema');
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && nx_csrf_ok() && nx_post('accion', 20) === 'nuevo_enlace') {
  nx_cal_token($u, true); nx_registro($u, 'regenera su enlace de suscripción al calendario');
  $_SESSION['nx_aviso_r'] = 'Enlace de suscripción renovado. El anterior ya no funciona: vuelva a añadir el nuevo en su calendario.'; header('Location: calendario.php#suscribir'); exit;
}
$esEq = $admin || nx_codigo_de($u, nx_area());
if ($_SERVER['REQUEST_METHOD'] === 'POST' && nx_csrf_ok() && $esEq && in_array(nx_post('accion', 20), ['agenda_nueva', 'agenda_borrar'], true)) {
  $acc = nx_post('accion', 20); $aA = nx_area();
  if ($acc === 'agenda_borrar') { $id = nx_post('id', 20); $x = $aA['agenda'][$id] ?? null;
    if ($x && ($admin || strtolower($x['por']) === $u)) { nx_modificar('area', function (&$y) use ($id) { unset($y['agenda'][$id]); }); nx_registro($u, "borra de la agenda $id"); $_SESSION['nx_aviso_r'] = 'Eliminado del calendario.'; } }
  else {
    $cl = $admin && nx_post('clase') === 'actividad' ? 'actividad' : 'ocupado'; $td = nx_post('todo_dia') === '1';
    $ini = nx_post('inicio', 16); $fin = nx_post('fin', 16); $tit = nx_post('titulo', 120);
    if ($td) { $ini = substr($ini, 0, 10) . 'T00:00'; $fin = substr($fin ?: $ini, 0, 10) . 'T23:59'; }
    $d0 = preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $ini) ? nx_reu_dt($ini) : null; $d1 = preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $fin) ? nx_reu_dt($fin) : null;
    if (!$d0 || !$d1 || $d1 <= $d0) $_SESSION['nx_aviso_r'] = 'Revise las fechas: el final debe ser posterior al inicio.';
    elseif ($cl === 'actividad' && $tit === '') $_SESSION['nx_aviso_r'] = 'Indique el nombre de la actividad.';
    else {
      $part = []; if ($cl === 'actividad') foreach ((array) ($_POST['part'] ?? []) as $c) if (isset($aA['equipo'][$c])) $part[] = strtolower($aA['equipo'][$c]['email']);
      $id = 'A-' . strtoupper(bin2hex(random_bytes(4)));
      $reg = ['clase' => $cl, 'titulo' => $tit, 'inicio' => $ini, 'fin' => $fin, 'todo_dia' => $td, 'para' => $cl === 'ocupado' ? $u : '', 'por' => $u, 'creada' => date('c'), 'bloquea' => $cl === 'actividad' && nx_post('bloquea') === '1', 'participantes' => $part];
      nx_modificar('area', function (&$y) use ($id, $reg) { $y['agenda'][$id] = $reg; });
      nx_registro($u, ($cl === 'actividad' ? 'añade actividad de empresa' : 'marca ocupado') . " $id ({$ini} – {$fin})");
      $_SESSION['nx_aviso_r'] = $cl === 'actividad' ? 'Actividad añadida al calendario de la empresa.' : 'Marcado como ocupado. Los demás solo verán que no está disponible, nunca el motivo.';
    }
  }
  header('Location: calendario.php?m=' . substr(nx_post('inicio', 16) ?: date('Y-m'), 0, 7) . '#agenda'); exit;
}
if (!empty($_SESSION['nx_aviso_r'])) { $msg = $_SESSION['nx_aviso_r']; unset($_SESSION['nx_aviso_r']); }
$lang = nx_lang();
$T = ['es' => ['cal' => 'Calendario', 'mes' => 'Mes', 'semana' => 'Semana', 'hoy' => 'Hoy', 'solape' => 'Coincide con otra reunión de un mismo asistente', 'sus' => 'Suscribirse desde Google Calendar, Outlook o iPhone', 'sus_t' => 'Añada este enlace una sola vez como «calendario por URL» o «suscripción». Las reuniones nuevas, cambiadas o canceladas aparecerán solas (se actualiza cada hora aprox.). No lleva el enlace de las salas: para entrar, use siempre su área privada. Es personal: no lo comparta.', 'nuevo' => 'Anular y crear un enlace nuevo', 'dias' => ['L', 'M', 'X', 'J', 'V', 'S', 'D'], 'nada' => 'Sin reuniones este mes.', 'leyenda' => 'Tipos'],
  'pt' => ['cal' => 'Calendário', 'mes' => 'Mês', 'semana' => 'Semana', 'hoy' => 'Hoje', 'solape' => 'Coincide com outra reunião de um mesmo participante', 'sus' => 'Assinar no Google Agenda, Outlook ou iPhone', 'sus_t' => 'Adicione este link uma única vez como «agenda por URL» ou «assinatura». As reuniões novas, alteradas ou canceladas aparecerão sozinhas (atualiza a cada hora aprox.). Não inclui o link das salas: para entrar, use sempre a sua área privada. É pessoal: não o compartilhe.', 'nuevo' => 'Anular e criar um link novo', 'dias' => ['S', 'T', 'Q', 'Q', 'S', 'S', 'D'], 'nada' => 'Sem reuniões neste mês.', 'leyenda' => 'Tipos'],
  'en' => ['cal' => 'Calendar', 'mes' => 'Month', 'semana' => 'Week', 'hoy' => 'Today', 'solape' => 'Overlaps another meeting of the same attendee', 'sus' => 'Subscribe from Google Calendar, Outlook or iPhone', 'sus_t' => 'Add this link once as a "calendar from URL" or "subscription". New, changed or cancelled meetings will appear automatically (updated roughly every hour). It does not include room links: always join from your private area. It is personal: do not share it.', 'nuevo' => 'Revoke and create a new link', 'dias' => ['M', 'T', 'W', 'T', 'F', 'S', 'S'], 'nada' => 'No meetings this month.', 'leyenda' => 'Types']][$lang];
$COL = ['general' => '#4A86C5', 'interna' => '#697586', 'titular' => '#183D4A', 'interesado' => '#C6A875', 'introduccion' => '#2E7D5B'];
$TIP = ['general' => 'General', 'interna' => 'Interna', 'titular' => 'Titular', 'interesado' => 'Interesado (anónima)', 'introduccion' => 'Titular + interesado'];

$a = nx_area(); $mias = nx_reu_de($u, $a); $sol = nx_cal_solapes($mias);
$vista = ($_GET['v'] ?? '') === 'semana' ? 'semana' : 'mes';
$hoy = new DateTimeImmutable('today', nx_reu_tz());
if ($vista === 'mes') { $m = preg_match('/^\d{4}-\d{2}$/', $_GET['m'] ?? '') ? $_GET['m'] : $hoy->format('Y-m'); $ini = new DateTimeImmutable("$m-01", nx_reu_tz()); $ini = $ini->modify('-' . ((int) $ini->format('N') - 1) . ' days');
  $finMes = (new DateTimeImmutable("$m-01", nx_reu_tz()))->modify('last day of this month'); $fin = $finMes->modify('+' . (7 - (int) $finMes->format('N')) . ' days'); $prev = (new DateTimeImmutable("$m-01"))->modify('-1 month')->format('Y-m'); $next = (new DateTimeImmutable("$m-01"))->modify('+1 month')->format('Y-m'); }
else { $w = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['d'] ?? '') ? new DateTimeImmutable($_GET['d'], nx_reu_tz()) : $hoy; $ini = $w->modify('-' . ((int) $w->format('N') - 1) . ' days'); $fin = $ini->modify('+6 days'); $prev = $ini->modify('-7 days')->format('Y-m-d'); $next = $ini->modify('+7 days')->format('Y-m-d'); $m = $ini->format('Y-m'); }
$porDia = [];
$verCanc = ($_GET['canc'] ?? '') === '1'; $nCanc = 0; // las canceladas se ocultan salvo que se pidan; el registro no se borra
foreach ($mias as $rid => $r) { if (($r['estado'] ?? '') === 'cancelada' && !$verCanc) { $d0 = nx_reu_dt($r['inicio']); if ($d0 >= $ini && $d0 < $fin->modify('+1 day')) $nCanc++; continue; } $d = nx_reu_dt($r['inicio']); if ($d >= $ini && $d < $fin->modify('+1 day')) $porDia[$d->format('Y-m-d')][$rid] = $r; }
$ag = nx_cal_agenda_de($u, $a); $agDia = [];
foreach ($ag as $id => $x) { $d = nx_reu_dt($x['inicio'])->setTime(0, 0); $df = nx_cal_fin($x);
  for (; $d <= $df && $d <= $fin; $d = $d->modify('+1 day')) if ($d >= $ini) $agDia[$d->format('Y-m-d')][$id] = $x; }
$nomDe = function ($em) use ($a) { foreach ($a['equipo'] as $o) if (strtolower($o['email'] ?? '') === strtolower($em)) return $o['nombre'] ?? $em; return $a['usuarios'][$em]['nombre'] ?? $em; };
$asist = function (array $r) use ($u) { foreach ($r['asistentes'] as $x) if ($x['email'] === $u) return $x; return ['clase' => 'equipo', 'abierto' => true]; };
$item = function ($rid, $r) use ($asist, $a, $sol, $COL, $T) {
  $c = $r['estado'] === 'cancelada' ? '#9AA3AE' : ($COL[$r['tipo']] ?? '#697586');
  $tent = $r['estado'] === 'tentativa';
  return '<a class="cal-ev" href="reuniones.php?r=' . e(rawurlencode($rid)) . '" style="border-left-color:' . $c . ($r['estado'] === 'cancelada' ? ';text-decoration:line-through' : '') . ($tent ? ';border-left-style:dashed;font-style:italic;opacity:.85' : '') . '" title="' . e(nx_reu_cuando($r) . ($tent ? ' · tentativa, sin avisar' : '')) . '">' . ($tent ? '<span>(T) </span>' : '')
    . (isset($sol[$rid]) ? '<span title="' . e($T['solape']) . '">⚠ </span>' : '') . '<b>' . e(nx_reu_dt($r['inicio'])->format('H:i')) . '</b> ' . e(nx_reu_titulo($r, $asist($r), $a)) . '</a>';
};

nx_cabecera($T['cal'], $u);
?>
<style>
.cal{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:4px}.cal-h{font-size:12px;font-weight:600;text-align:center;opacity:.7}
.cal-d{min-height:92px;background:var(--blanco,#fff);border:1px solid rgba(18,34,56,.1);border-radius:6px;padding:4px;display:flex;flex-direction:column;gap:3px;min-width:0}
.cal-d.otro{opacity:.45}.cal-d.hoy{outline:2px solid #4A86C5}.cal-n{font-size:12px;font-weight:600}
.cal-ev{display:block;font-size:11.5px;line-height:1.25;padding:2px 4px;border-left:3px solid;border-radius:3px;background:rgba(18,34,56,.04);color:inherit;text-decoration:none;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.cal-ev:hover{background:rgba(18,34,56,.09)}.cal-sem .cal-d{min-height:220px}.cal-sem .cal-ev{white-space:normal}
.cal-ley span{display:inline-flex;align-items:center;gap:4px;margin-right:12px;font-size:12px}.cal-ley i{width:10px;height:10px;border-radius:2px;display:inline-block}
@media (max-width:700px){.cal{grid-template-columns:1fr}.cal-h{display:none}.cal-d{min-height:0}.cal-d:not(:has(.cal-ev)){display:none}.cal-d.otro{display:none}}
</style>
<section class="section section--hormigon ap-top"><div class="wrap stack" style="gap:20px">
<?php if ($msg): ?><p class="alert" role="status"><?= e($msg) ?></p><?php endif; ?>
<div class="stack" style="gap:8px"><h1 class="h-section"><?= e($T['cal']) ?></h1>
<p class="ap-inline"><a class="btn btn--small" href="calendario.php?<?= $vista === 'mes' ? 'm=' . e($prev) : 'v=semana&amp;d=' . e($prev) ?>">←</a>
<b style="min-width:12em;text-align:center"><?= $vista === 'mes' ? e((new IntlDateFormatterShim($lang))->mes($m)) : e($ini->format('d/m') . ' – ' . $fin->format('d/m/Y')) ?></b>
<a class="btn btn--small" href="calendario.php?<?= $vista === 'mes' ? 'm=' . e($next) : 'v=semana&amp;d=' . e($next) ?>">→</a>
<a class="btn btn--small" href="calendario.php<?= $vista === 'semana' ? '?v=semana' : '' ?>"><?= e($T['hoy']) ?></a>
<a class="btn btn--small<?= $vista === 'mes' ? ' btn--dark' : '' ?>" href="calendario.php?m=<?= e($m) ?>"><?= e($T['mes']) ?></a>
<a class="btn btn--small<?= $vista === 'semana' ? ' btn--dark' : '' ?>" href="calendario.php?v=semana"><?= e($T['semana']) ?></a>
<a class="btn btn--small" href="reuniones.php"><?= e(nx_reu_t('reuniones')) ?></a></p>
<p class="cal-ley small"><?php foreach ($TIP as $k => $t) echo '<span><i style="background:' . $COL[$k] . '"></i>' . e($t) . '</span>'; ?><span><i style="background:#7A5FA6"></i>Actividad de la empresa</span><span><i style="background:#B4543A"></i>Ocupado</span><span>⚠ <?= e($T['solape']) ?></span><span>(T) tentativa, sin avisar</span><?php $qC = $_GET; if ($verCanc) unset($qC['canc']); else $qC['canc'] = '1'; ?><span><a href="calendario.php?<?= e(http_build_query($qC)) ?>"><?= $verCanc ? 'Ocultar canceladas' : 'Ver canceladas' . ($nCanc ? ' (' . $nCanc . ')' : '') ?></a></span></p></div>
<div class="cal<?= $vista === 'semana' ? ' cal-sem' : '' ?>">
<?php foreach ($T['dias'] as $dd) echo '<div class="cal-h">' . e($dd) . '</div>';
for ($d = $ini; $d <= $fin; $d = $d->modify('+1 day')) { $k = $d->format('Y-m-d');
  echo '<div class="cal-d' . ($vista === 'mes' && $d->format('Y-m') !== $m ? ' otro' : '') . ($k === $hoy->format('Y-m-d') ? ' hoy' : '') . '"><span class="cal-n">' . e($vista === 'semana' ? $T['dias'][(int) $d->format('N') - 1] . ' ' . $d->format('d/m') : $d->format('j')) . '</span>';
  foreach ($agDia[$k] ?? [] as $id => $x) { $oc = $x['clase'] === 'ocupado';
    echo '<span class="cal-ev" style="border-left-color:' . ($oc ? '#B4543A' : '#7A5FA6') . ';background:' . ($oc ? 'rgba(180,84,58,.08)' : 'rgba(122,95,166,.10)') . '" title="' . e(($x['todo_dia'] ? 'Todo el día' : nx_reu_dt($x['inicio'])->format('d/m H:i') . '–' . nx_cal_fin($x)->format('d/m H:i'))) . '">'
      . ($x['todo_dia'] ? '' : '<b>' . e(nx_reu_dt($x['inicio'])->format('H:i')) . '</b> ') . e($oc ? (!empty($x['ajeno']) ? 'Ocupado · ' . $nomDe($x['para']) : 'Ocupado' . ($x['titulo'] !== '' ? ' · ' . $x['titulo'] : '')) : $x['titulo']) . '</span>'; }
  foreach ($porDia[$k] ?? [] as $rid => $r) echo $item($rid, $r);
  echo '</div>'; } ?>
</div>
<?php if (!$porDia): ?><p class="small"><?= e($T['nada']) ?></p><?php endif; ?>
<?php if ($esEq): $mis = array_filter($ag, function ($x) use ($u, $admin) { return empty($x['ajeno']) && ($admin || strtolower($x['por']) === $u); }); uasort($mis, function ($x, $y) { return strcmp($x['inicio'], $y['inicio']); }); ?>
<div class="dossier" id="agenda"><p class="dossier-head"><strong><?= $admin ? 'Añadir al calendario: actividad de la empresa u ocupado' : 'Marcar que estoy ocupado' ?></strong> <span class="small">· «Ocupado» es privado: los demás solo ven que no está disponible</span></p>
<form method="post" class="stack" style="gap:8px"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="agenda_nueva">
<div class="ap-inline"><?php if ($admin): ?><select name="clase" aria-label="Tipo"><option value="actividad">Actividad de la empresa (viaje, hito, plazo, evento)</option><option value="ocupado">Ocupado (solo yo)</option></select><?php endif; ?>
<input name="titulo" maxlength="120" placeholder="<?= $admin ? 'Nombre (p. ej. Viaje a Caracas)' : 'Motivo (opcional, solo lo ve usted)' ?>" aria-label="Nombre"></div>
<div class="ap-inline"><label class="small">Desde <input type="datetime-local" name="inicio" required></label><label class="small">Hasta <input type="datetime-local" name="fin" required></label><label class="check small"><input type="checkbox" name="todo_dia" value="1"> <span>Días completos</span></label></div>
<?php if ($admin): ?><div class="ap-inline small"><span>Participan (actividad):</span><?php foreach ($a['equipo'] as $c => $o) if (!empty($o['activo'])) echo '<label class="check"><input type="checkbox" name="part[]" value="' . e($c) . '"> <span>' . e($o['nombre'] ?? $c) . '</span></label>'; ?>
<label class="check"><input type="checkbox" name="bloquea" value="1"> <span>Les cuenta como ocupados (p. ej. un viaje)</span></label></div><?php endif; ?>
<div><button class="btn btn--small btn--dark">Añadir</button></div></form>
<?php if ($mis): ?><ul class="small"><?php foreach ($mis as $id => $x): ?><li><?= e(($x['clase'] === 'ocupado' ? 'Ocupado' . ($admin && strtolower($x['para']) !== $u ? ' · ' . $nomDe($x['para']) : '') : $x['titulo']) . ($x['clase'] === 'ocupado' && $x['titulo'] !== '' ? ' · ' . $x['titulo'] : '') . ' · ' . ($x['todo_dia'] ? substr($x['inicio'], 8, 2) . '/' . substr($x['inicio'], 5, 2) . '–' . substr($x['fin'], 8, 2) . '/' . substr($x['fin'], 5, 2) : nx_reu_dt($x['inicio'])->format('d/m H:i') . '–' . nx_cal_fin($x)->format('H:i'))) ?>
 <form method="post" class="ap-inline-form" style="display:inline"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="agenda_borrar"><input type="hidden" name="id" value="<?= e($id) ?>"><button class="btn btn--small">Quitar</button></form></li><?php endforeach; ?></ul><?php endif; ?>
</div>
<?php endif; ?>
<?php $tk = nx_cal_token($u); $url = nx_base() . '/calendario-ics.php?k=' . $tk; ?>
<div class="dossier" id="suscribir"><p class="dossier-head"><strong><?= e($T['sus']) ?></strong></p><p class="small"><?= e($T['sus_t']) ?></p>
<p class="ap-inline"><input readonly value="<?= e($url) ?>" aria-label="URL" style="flex:1;min-width:0" data-select> <a class="btn btn--small" href="<?= e(preg_replace('~^https?://~', 'webcal://', $url)) ?>">Apple / Outlook</a> <a class="btn btn--small" href="https://calendar.google.com/calendar/r?cid=<?= e(rawurlencode(preg_replace('~^https?://~', 'webcal://', $url))) ?>" target="_blank" rel="noopener">Google Calendar</a></p>
<form method="post"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="nuevo_enlace"><button class="btn btn--small"><?= e($T['nuevo']) ?></button></form></div>
</div></section>
<?php
nx_pie();
/* Nombre del mes sin depender de la extensión intl. */
class IntlDateFormatterShim { private $l; function __construct($l) { $this->l = $l; }
  function mes($ym) { $M = ['es' => ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'], 'pt' => ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'], 'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']];
    [$y, $mm] = explode('-', $ym); return ucfirst(($M[$this->l] ?? $M['es'])[(int) $mm - 1]) . ' ' . $y; } }
