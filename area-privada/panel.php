<?php
/* NEXBISSA — inicio del área privada: proyectos que presenta, proyectos presentados a usted y acceso a oportunidades. */
require __DIR__ . '/../privado/area/nucleo.php';
$u = nx_exigir();
if (isset($_GET['lang'])) $_SESSION['nx_lang'] = nx_lang();
nx_recordatorios_semanales(); // una vez al día: recuerda lo que falta en cada proyecto (avisos.php)
nx_inv_seguimiento(); // una vez al día: recordatorios y caducidad de las invitaciones
$a = nx_area();
$admin = nx_es_admin($u);
$novs = nx_novedades_de($u, $a, 12); $novVisto = $a['usuarios'][$u]['nov_visto'] ?? ($_SESSION['nx_nov_visto'] ?? '');
$nombre = $admin ? 'Luis' : ($a['usuarios'][$u]['nombre'] ?? $u);
$orden = function ($x, $y) { return strcmp(isset($y['actualizado']) ? $y['actualizado'] : '', isset($x['actualizado']) ? $x['actualizado'] : ''); };
if ($admin) { $propios = $a['proyectos']; $presentados = []; }
else {
  $propios = array_intersect_key($a['proyectos'], array_flip($a['usuarios'][$u]['proyectos'] ?? []));
  $presentados = array_intersect_key($a['proyectos'], array_flip(nx_presentados_a($u, $a)));
}
uasort($propios, $orden); uasort($presentados, $orden);
$partner = !$admin && nx_es_partner($u, $a);

function tarjetas($lista, $admin) {
  echo '<div class="ap-grid">';
  foreach ($lista as $id => $p) {
    $et = $p['etapa'] ?? 'IDEA'; $pos = array_search($et, NX_ETAPAS, true);
    echo '<a class="ap-card" href="proyecto.php?id=' . e(rawurlencode($id)) . '">';
    echo '<span class="ap-meta">' . e($id) . ' · ' . e(nx_sector($p['sector'] ?? 'OTROS')) . ' · ' . e($p['pais'] ?? '') . '</span>';
    echo '<strong class="ap-card-t">' . e($p['nombre'] ?? $id) . '</strong>';
    echo '<span class="ap-stage"><span class="state ' . ($pos >= 2 ? 'state--ok' : 'state--wait') . '">' . e(t('etapas')[$et]) . '</span>';
    if ($admin) echo ' <span class="small">' . e($et) . ' · ' . e(nx_etapa_nexbissa($p)) . '</span>';
    echo '</span><span class="ap-bar" aria-hidden="true">';
    foreach (NX_ETAPAS as $i => $x) echo '<i class="' . ($i <= $pos ? 'on' : '') . '"></i>';
    echo '</span><span class="small">' . e(sprintf(t('actualizado'), nx_fecha($p['actualizado'] ?? ''))) . '</span></a>';
  }
  echo '</div>';
}
nx_cabecera(t('mis_proyectos'), $u);
?>
<section class="section section--hormigon ap-top"><div class="wrap stack" style="gap:32px">
<div class="stack" style="gap:8px">
<p class="eyebrow"><?= e(sprintf(t('hola'), $nombre)) ?></p>
<h1 class="h-section"><?= e(t('mis_proyectos')) ?></h1>
</div>
<?php if (isset($_GET['alta'])): ?><p class="alert" role="status"><?= e(nx_inv_tx(($_GET['alta'] ?? '') === 's' ? 'hecho_socio' : 'hecho', nx_lang())) ?></p><?php endif; ?>
<div class="ap-box" id="novedades">
<h2 class="ap-h"><?= e(nx_tx('novedades')) ?><?php $nN = count(array_filter($novs, function ($n) use ($novVisto) { return $n['t'] > $novVisto; })); if ($nN): ?> <span class="ap-badge"><?= e(sprintf(nx_tx('nuevas'), $nN)) ?></span><?php endif; ?></h2>
<?php if (!$novs): ?><p class="small"><?= e(nx_tx('sin_nov')) ?></p><?php else: ?><ul class="ap-nov">
<?php foreach ($novs as $n): ?><li class="<?= $n['t'] > $novVisto ? 'nueva' : '' ?><?= $n['h'] ? ' hito' : '' ?>"><span class="small"><?= e(date('d/m/Y H:i', strtotime($n['t']))) ?> · <a href="<?= $admin ? 'admin.php?p=' : 'proyecto.php?id=' ?><?= e(rawurlencode($n['p'])) ?>"><?= e($n['p']) ?></a> · <?= e($n['s']) ?></span><span><?= nl2br(e(mb_strimwidth($n['x'], 0, 400, '…'))) ?></span></li><?php endforeach; ?>
</ul><?php endif; ?>
</div>
<?php /* NEXBISSA 07/11/2026: añadir más proyectos o búsquedas desde la cuenta */ $nxL = nx_lang(); $nxB = ['es' => ['Presentar otro proyecto', 'Añadir otra búsqueda de oportunidades'], 'en' => ['Submit another project', 'Add another opportunity search'], 'pt' => ['Apresentar outro projeto', 'Adicionar outra busca de oportunidades']]; $nxB = $nxB[$nxL] ?? $nxB['es']; ?>
<p class="actions" style="gap:10px"><a class="btn btn--dark btn--small" href="registro.php?puerta=presentar&amp;lang=<?= e($nxL) ?>"><?= e($nxB[0]) ?> →</a> <a class="btn btn--small" style="border:1px solid var(--grafito);color:var(--grafito)" href="registro.php?puerta=valorar&amp;lang=<?= e($nxL) ?>"><?= e($nxB[1]) ?> →</a></p>
<?php $miCod = $admin ? '' : nx_codigo_de($u, $a); if ($miCod): $mp = nx_proyectos_equipo($u, $a); $inv = []; $mt = [];
foreach ($mp as $pid => $niv) { $pp = $a['proyectos'][$pid]; $pt = nx_participantes($pp)[$miCod] ?? null;
  if (($pt['estado'] ?? '') === 'invitado') $inv[$pid] = $pt;
  foreach ($pp['tareas'] ?? [] as $tid => $t) if ($t['responsable'] === $miCod && empty($t['hecha'])) $mt[] = $t + ['pid' => $pid]; }
usort($mt, function ($x, $y) { return strcmp($x['fecha'] ?: '9999', $y['fecha'] ?: '9999'); }); ?>
<div class="ap-box" id="equipo">
<h2 class="ap-h"><?= ($a['equipo'][$miCod]['rol'] ?? '') === 'colaborador' ? 'Partner NEXBISSA' : 'Equipo NEXBISSA' ?> · <?= e($a['equipo'][$miCod]['nombre'] ?? '') ?> (<?= e($miCod) ?>)</h2>
<?php $act = array_filter($mp, function ($n, $pid) use ($a, $miCod) { return (nx_participantes($a['proyectos'][$pid])[$miCod]['estado'] ?? '') === 'activo'; }, ARRAY_FILTER_USE_BOTH);
$pasos = [['Leer «Cómo funciona»: qué ve, qué firma y cómo cobra cada papel', !empty($a['usuarios'][$u]['guia']), 'ayuda.php'],
  ...(($a['equipo'][$miCod]['rol'] ?? '') === 'socio' ? [] : [[(($a['equipo'][$miCod]['rol'] ?? '') === 'colaborador' ? 'Firmar su acuerdo de Partner NEXBISSA' : 'Firmar su acuerdo de colaboración') . ' (le llega por correo para firma electrónica)', ($a['equipo'][$miCod]['acuerdo'] ?? '') === 'firmado', '']]),
  ['Crear su contraseña para entrar sin esperar el enlace por correo', nx_tiene_clave($u), 'cuenta.php'],
  ['Aceptar su primera invitación a un proyecto', (bool) $act, ''],
  ...(($a['equipo'][$miCod]['rol'] ?? '') === 'socio' ? [] : [['Tener firmado el documento de su forma de cobro en un proyecto (D3, O3 o D6)', in_array('completo', $mp, true), 'ayuda.php#papeles']])];
if (count(array_filter(array_column($pasos, 1))) < count($pasos)): ?>
<div class="stack" style="gap:10px;padding-bottom:8px;border-bottom:1px solid var(--borde)">
<p class="small"><b>Primeros pasos</b></p>
<ul class="ap-start"><?php foreach ($pasos as $x): ?><li class="<?= $x[1] ? 'ok' : '' ?>"><?= ($x[2] && !$x[1]) ? '<a href="' . e($x[2]) . '">' . e($x[0]) . '</a>' : e($x[0]) ?></li><?php endforeach; ?></ul>
<p class="ap-citas"><a href="ayuda.php">Cómo funciona →</a></p>
</div>
<?php endif; ?>
<?php if ($inv): ?><p class="alert small"><?= count($inv) ?> invitación(es) para participar: <?php foreach ($inv as $pid => $pt): ?><a href="proyecto.php?id=<?= e(rawurlencode($pid)) ?>#seguimiento"><?= e($pid) ?></a> <?php endforeach; ?></p><?php endif; ?>
<p class="small"><b>Mis tareas pendientes</b></p>
<?php if (!$mt): ?><p class="small">No tiene tareas pendientes.</p><?php else: ?><ul class="ap-list"><?php foreach ($mt as $t): ?><li><a href="proyecto.php?id=<?= e(rawurlencode($t['pid'])) ?>#seguimiento"><?= e($t['pid']) ?></a> · <?= e($t['texto']) ?><?= $t['fecha'] ? ' · ' . e(nx_fecha($t['fecha'])) . ($t['fecha'] < date('Y-m-d') ? ' <span class="ap-vencido">vencida</span>' : '') : '' ?></li><?php endforeach; ?></ul><?php endif; ?>
<p class="small"><b>Proyectos en los que participo</b></p>
<?php if (!$mp): ?><p class="small">Todavía no participa en ningún proyecto. Su enlace de invitación está en el correo de bienvenida o se lo facilita administración.</p><?php else: ?><ul class="ap-list">
<?php foreach ($mp as $pid => $niv): $pp = $a['proyectos'][$pid]; ?><li><a href="proyecto.php?id=<?= e(rawurlencode($pid)) ?>"><?= e($pid) ?> · <?= e($niv === 'completo' ? ($pp['nombre'] ?? '') : (($pp['titulo_anonimo'] ?? '') ?: nx_sector($pp['sector'] ?? 'OTROS') . ' · ' . ($pp['pais'] ?? ''))) ?></a> <span class="small">· <?= e(['completo' => 'acceso completo', 'anonimo' => 'ficha anónima', 'interesado' => 'trajo a un interesado'][$niv]) ?></span></li><?php endforeach; ?>
</ul><?php endif; ?>
<p class="small"><b>¿Atiende a alguien que no usa la web?</b> <a href="alta-presencial.php">Registrar un alta presencial</a> · <a href="imprimir.php?doc=alta" target="_blank">formulario en papel ↗</a> · <a href="imprimir.php?doc=alta&amp;lang=pt" target="_blank">PT ↗</a></p>
<p class="small">Su enlace para invitar a titulares: <code><?= e(nx_base() . '/registro.php?puerta=presentar&o=' . $miCod) ?></code> · a interesados: <code><?= e(nx_base() . '/registro.php?puerta=valorar&o=' . $miCod) ?></code></p>
</div>
<?php endif; ?>
<?php if (!nx_tiene_clave($u)): ?><p class="alert"><a href="cuenta.php"><?= e(t('banner_clave')) ?></a></p><?php endif; ?>
<?php if ($admin): $pend = count(array_filter($a['solicitudes'], function ($s) { return $s['estado'] === 'pendiente'; }));
      $int = count(array_filter($a['intereses'], function ($i) { return in_array(nx_interes_norm($i['estado']), ['recibido', 'sigue', 'capacidad_ok', 'alta_aceptada'], true); })); ?>
<?php if ($pend || $int): ?><p class="alert"><a href="admin.php#solicitudes"><?= $pend ?> solicitud(es) de registro pendiente(s)</a> · <?= $int ?> interesado(s) con un paso pendiente de NEXBISSA.</p><?php endif; ?>
<?php endif; ?>

<?php if ($partner): ?>
<div class="ap-box ap-partner">
<h2 class="ap-h"><?= e(t('oportunidades')) ?></h2>
<?php if (nx_partner_activo($u, $a)): ?><p class="ap-text"><?= e(t('opo_intro')) ?></p><p><a class="btn btn--dark btn--small" href="oportunidades.php"><?= e(t('oportunidades')) ?> →</a> <a href="perfil.php"><?= e(t('perfil_interes')) ?></a></p>
<?php else: ?><p class="ap-text"><?= e(t('partner_pendiente')) ?></p><?php endif; ?>
</div>
<?php endif; ?>

<?php if ($propios): ?>
<?php if ($presentados || $partner): ?><h2 class="ap-h"><?= e(t('como_promotor')) ?></h2><?php endif; ?>
<?php tarjetas($propios, $admin); ?>
<?php endif; ?>
<?php if ($presentados): ?><h2 class="ap-h"><?= e(t('como_contraparte')) ?></h2><?php tarjetas($presentados, false); ?><?php endif; ?>
<?php if (!$propios && !$presentados && !$partner && empty($miCod)): ?>
<p class="alert"><?= e($admin ? 'Todavía no hay proyectos. Créelos en Administración o apruebe una solicitud.' : t('ninguno')) ?></p>
<?php endif; ?>
</div></section>
<?php nx_novedades_vistas($u); nx_pie();
