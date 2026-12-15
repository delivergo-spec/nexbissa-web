<?php
/* NEXBISSA — escaparate del área privada (OP1, fases C bis y C ter; documento 24).
 * Solo fichas anónimas de Proyectos NEXBISSA que cumplen todas las condiciones (nx_es_oportunidad).
 * «Me interesa» abre un formulario de 5 preguntas. Enviarlo no da acceso a nada: NEXBISSA responde SIGUE o NO SIGUE
 * en 3 días hábiles, pide la prueba de capacidad y, si procede, la aceptación del titular (Alta) antes de cualquier presentación. */
require __DIR__ . '/../privado/area/nucleo.php';
$u = nx_exigir();
if (isset($_GET['lang'])) $_SESSION['nx_lang'] = nx_lang();
$admin = nx_es_admin($u);
$a = nx_area();
if (!$admin && !nx_es_partner($u, $a)) { header('Location: panel.php', true, 303); exit; }
$activo = $admin || nx_partner_activo($u, $a);
$msg = ''; $err = []; $v = [];
$PLAZOS = array_keys(t('plazos'));
$RANGOS = array_keys(t('rangos'));

$form = (string) ($_GET['interes'] ?? $_POST['id'] ?? '');
if ($form !== '' && (empty($a['proyectos'][$form]) || !nx_es_oportunidad($a['proyectos'][$form]) || $admin || !$activo)) $form = '';
foreach ($a['intereses'] as $i) if ($form !== '' && $i['email'] === $u && $i['proyecto'] === $form) $form = '';

if ($form !== '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  foreach (['nombre' => 120, 'empresa' => 160, 'pais' => 80, 'cargo' => 120, 'decide' => 10, 'mandante' => 200, 'capacidad' => 1200,
            'plazo' => 10, 'volumen' => 4, 'email' => 190, 'telefono' => 40] as $k => $max) $v[$k] = nx_post($k, $max);
  $v['email'] = strtolower($v['email']);
  foreach (['nombre', 'empresa', 'pais', 'cargo', 'capacidad', 'telefono'] as $k) if ($v[$k] === '') $err[$k] = 1;
  if (!nx_email_ok($v['email'])) $err['email'] = 1;
  if (!in_array($v['decide'], ['yo', 'mandato'], true)) $err['decide'] = 1;
  if ($v['decide'] === 'mandato' && $v['mandante'] === '') $err['mandante'] = 1;
  if (!in_array($v['plazo'], $PLAZOS, true)) $err['plazo'] = 1;
  if (!in_array($v['volumen'], $RANGOS, true)) $err['volumen'] = 1;
  foreach (['mi_veraz', 'mi_sin_acceso', 'mi_privacidad'] as $d) if (nx_post($d) !== '1') $err[$d] = 1;
  if (!nx_csrf_ok()) $msg = t('sesion_fin');
  elseif ($err) $msg = t('reg_falta');
  else {
    $us = $a['usuarios'][$u] ?? [];
    $iid = nx_modificar('area', function (&$a) use ($form, $u, $v, $us) {
      $a += ['intereses' => []];
      foreach ($a['intereses'] as $i) if ($i['email'] === $u && $i['proyecto'] === $form) return null;
      $iid = 'INT-' . strtoupper(bin2hex(random_bytes(4)));
      $a['intereses'][$iid] = ['proyecto' => $form, 'email' => $u, 'entidad' => $v['empresa'], 'fecha' => date('c'), 'lang' => nx_lang(),
        'estado' => 'recibido', 'respuestas' => $v, 'originador' => $us['originador'] ?? '', 'historial' => [[date('c'), 'recibido', $u, '']]];
      return $iid;
    });
    if ($iid) {
      nx_registro($u, "me interesa $form ($iid)");
      $mand = $v['decide'] === 'mandato' ? 'Actúa con mandato de: ' . $v['mandante'] : 'Decide él/ella';
      nx_avisar("NEXBISSA · «Me interesa» en $form · {$v['empresa']}",
        "Nueva manifestación de interés (OP1, CT1) en $form.\n\n{$v['nombre']} · {$v['cargo']} · {$v['empresa']} ({$v['pais']})\n{$v['email']} · {$v['telefono']}\n$mand\n"
        . 'Plazo: ' . (t('plazos')[$v['plazo']] ?? '') . ' · Volumen: ' . (t('rangos')[$v['volumen']] ?? '') . "\n\nCapacidad:\n{$v['capacidad']}\n\n"
        . 'Responder SIGUE o NO SIGUE en 3 días hábiles: ' . nx_base() . '/admin.php?p=' . rawurlencode($form) . "#interesados\n");
      nx_evento($form, 'nuevo interesado', "Nuevo interesado en $form ($iid" . ($v['pais'] ? ", {$v['pais']}" : '') . '). Administración responde SIGUE o NO SIGUE en 3 días hábiles; quien lleva el proyecto lo ve en «Interesados».', $u,
        ['hito' => true, 'admin' => false, 'anon' => "Hay un nuevo interesado en el proyecto $form" . ($v['pais'] ? " ({$v['pais']})" : '') . '. Administración lo atiende en 3 días hábiles.',
         'titular' => ['es' => "Una empresa ha mostrado interés en su proyecto $form. La verificamos antes de pedirle a usted que acepte o no su Alta; hasta entonces no conoce su identidad.", 'pt' => "Uma empresa demonstrou interesse no seu projeto $form. Nós a verificamos antes de pedir que você aceite ou não o seu Alta; até lá, ela não conhece a sua identidade.", 'en' => "A company has shown interest in your project $form. We verify it before asking you to accept or decline its admission; until then it does not know your identity."]]);
      nx_mail($v['email'], sprintf(t('mi_mail_asunto'), $form), sprintf(t('mi_mail'), $v['nombre'], $form));
      $msg = sprintf(t('mi_ok'), $form);
    }
    $form = ''; $a = nx_area();
  }
} elseif ($form !== '') {
  $us = $a['usuarios'][$u] ?? [];
  $v = ['nombre' => $us['nombre'] ?? '', 'empresa' => $us['empresa'] ?? '', 'pais' => $us['pais'] ?? '', 'cargo' => $us['cargo'] ?? '', 'email' => $u];
}

$mis = [];
foreach ($a['intereses'] as $i) if ($i['email'] === $u) $mis[$i['proyecto']] = $i['estado'];
$perfil = $a['usuarios'][$u]['interes'] ?? ['sectores' => [], 'rangos' => []];
$encajan = []; $otras = [];
foreach ($a['proyectos'] as $id => $p) {
  if (!nx_es_oportunidad($p)) continue;
  $sec = in_array($p['sector'] ?? '', $perfil['sectores'] ?? [], true);
  $ran = empty($perfil['rangos']) || empty($p['rango']) || in_array($p['rango'], $perfil['rangos'], true);
  if ($sec && $ran) $encajan[$id] = $p; else $otras[$id] = $p;
}

function ficha_esc($id, $p) {
  $busca = array_map(function ($k) { return t('participaciones')[$k] ?? $k; }, $p['busca'] ?? []);
  echo '<span class="ap-meta">' . e($id) . ' · ' . e(nx_sector($p['sector'] ?? 'OTROS')) . ' · ' . e($p['pais'] ?? '') . '</span>';
  echo '<strong class="ap-card-t">' . e($p['titulo_anonimo']) . '</strong>';
  if (!empty($p['resumen_anonimo'])) echo '<p class="ap-text small">' . nl2br(e($p['resumen_anonimo'])) . '</p>';
  echo '<dl class="ap-dl">';
  if (!empty($p['rango'])) echo '<dt>' . e(t('tamano')) . '</dt><dd>' . e(t('rangos')[$p['rango']] ?? '') . '</dd>';
  if ($busca) echo '<dt>' . e(t('busca')) . '</dt><dd>' . e(implode(' · ', $busca)) . '</dd>';
  if (!empty($p['fase_escaparate'])) echo '<dt>' . e(t('fase_esc')) . '</dt><dd>' . e(t('fases_esc')[$p['fase_escaparate']] ?? '') . '</dd>';
  echo '</dl><p class="small ap-aviso">' . e(t('aviso_ficha')) . '</p>';
}
function tarjeta($id, $p, $estado, $admin) {
  echo '<article class="ap-card ap-opo">';
  ficha_esc($id, $p);
  $g = nx_interes_grupo($estado);
  if ($admin) echo '<p class="small">Vista previa de administrador.</p>';
  elseif ($g === 'abierto') echo '<a class="btn btn--dark btn--small" href="proyecto.php?id=' . e(rawurlencode($id)) . '">' . e(t('interes_abierto')) . '</a>';
  elseif ($g) {
    echo '<p class="alert small">' . e(t('mi_estado')[$g]) . '</p>';
    if ($g === 'verificacion') { global $u, $a; $us = $a['usuarios'][$u] ?? []; echo '<p class="ap-citas">' . nx_citas_botones('interesado', ['nombre' => $us['nombre'] ?? '', 'email' => $u, 'empresa' => $us['empresa'] ?? '', 'ref' => $id], array_merge(array_keys(array_filter(nx_participantes($p), function ($x) { return in_array($x['papel'] ?? '', ['responsable', 'socio'], true) && ($x['estado'] ?? '') === 'activo'; })), [$us['originador'] ?? '']), t('cita_interesado'), $a) . '</p>'; }
  }
  else echo '<a class="btn btn--dark btn--small" href="oportunidades.php?interes=' . e(rawurlencode($id)) . '#formulario">' . e(t('me_interesa')) . '</a>';
  echo '</article>';
}
function campo($n, $label, $v, $err, $tipo = 'text', $auto = '') {
  return '<div class="field' . (isset($err[$n]) ? ' ap-err' : '') . '"><label for="' . $n . '">' . e($label) . '</label><input id="' . $n . '" name="' . $n . '" type="' . $tipo . '" value="' . e($v[$n] ?? '') . '" required' . ($auto ? ' autocomplete="' . $auto . '"' : '') . '></div>';
}

nx_cabecera(t('oportunidades'), $u);
?>
<section class="section section--hormigon ap-top"><div class="wrap stack" style="gap:28px">
<?php if ($form !== ''): $p = $a['proyectos'][$form]; ?>
<p><a href="oportunidades.php">← <?= e(t('oportunidades')) ?></a></p>
<div class="stack" style="gap:10px;max-width:820px">
<p class="eyebrow"><?= e(t('me_interesa')) ?> · <?= e($form) ?></p>
<h1 class="h-section"><?= e($p['titulo_anonimo']) ?></h1>
<p class="ap-text"><?= e(t('mi_intro')) ?></p>
</div>
<?php if ($msg): ?><p class="alert alert--stop" role="alert"><?= e($msg) ?></p><?php endif; ?>
<form class="form" id="formulario" method="post" action="oportunidades.php?interes=<?= e(rawurlencode($form)) ?>" novalidate>
<?= nx_csrf_campo() ?><input type="hidden" name="id" value="<?= e($form) ?>">
<fieldset><legend>1 · <?= e(t('mi_p')[1]) ?></legend><div class="fields">
<?= campo('nombre', t('nombre'), $v, $err, 'text', 'name') ?><?= campo('cargo', t('cargo'), $v, $err, 'text', 'organization-title') ?>
<?= campo('empresa', t('entidad'), $v, $err, 'text', 'organization') ?><?= campo('pais', t('pais_entidad'), $v, $err, 'text', 'country-name') ?>
<?= campo('email', t('email_corp'), $v, $err, 'email', 'email') ?><?= campo('telefono', t('telefono'), $v, $err, 'tel', 'tel') ?>
</div></fieldset>
<fieldset><legend>2 · <?= e(t('mi_p')[2]) ?></legend>
<div class="checks<?= isset($err['decide']) ? ' ap-err' : '' ?>">
<label class="check"><input type="radio" name="decide" value="yo"<?= ($v['decide'] ?? '') === 'yo' ? ' checked' : '' ?> required> <span><?= e(t('mi_decido')) ?></span></label>
<label class="check"><input type="radio" name="decide" value="mandato"<?= ($v['decide'] ?? '') === 'mandato' ? ' checked' : '' ?>> <span><?= e(t('mi_mandato')) ?></span></label>
</div>
<div class="field<?= isset($err['mandante']) ? ' ap-err' : '' ?>"><label for="mandante"><?= e(t('mi_mandante')) ?></label><input id="mandante" name="mandante" value="<?= e($v['mandante'] ?? '') ?>"></div>
</fieldset>
<fieldset><legend>3 · <?= e(t('mi_p')[3]) ?></legend>
<div class="field<?= isset($err['capacidad']) ? ' ap-err' : '' ?>"><textarea aria-label="<?= e(t('mi_p')[3]) ?>" id="capacidad" name="capacidad" maxlength="1200" required><?= e($v['capacidad'] ?? '') ?></textarea><span class="hint"><?= e(t('mi_capacidad_hint')) ?></span></div>
</fieldset>
<fieldset><legend>4 · <?= e(t('mi_p')[4]) ?></legend><div class="checks<?= isset($err['plazo']) ? ' ap-err' : '' ?>">
<?php foreach (t('plazos') as $k => $l): ?><label class="check"><input type="radio" name="plazo" value="<?= e($k) ?>"<?= ($v['plazo'] ?? '') === $k ? ' checked' : '' ?> required> <span><?= e($l) ?></span></label><?php endforeach; ?>
</div></fieldset>
<fieldset><legend>5 · <?= e(t('mi_p')[5]) ?></legend><div class="checks<?= isset($err['volumen']) ? ' ap-err' : '' ?>">
<?php foreach (t('rangos') as $k => $l): ?><label class="check"><input type="radio" name="volumen" value="<?= e($k) ?>"<?= ($v['volumen'] ?? '') === $k ? ' checked' : '' ?> required> <span><?= e($l) ?></span></label><?php endforeach; ?>
</div></fieldset>
<fieldset><legend><?= e(t('declaraciones')) ?></legend>
<?php foreach (['mi_veraz', 'mi_sin_acceso', 'mi_privacidad'] as $d): ?>
<label class="check<?= isset($err[$d]) ? ' ap-err' : '' ?>"><input type="checkbox" name="<?= $d ?>" value="1" required> <span><?= e(t($d)) ?><?= $d === 'mi_privacidad' ? ' <a href="' . e(t('privacidad_url')) . '" target="_blank" rel="noopener">' . e(t('ver_privacidad')) . '</a>' : '' ?></span></label>
<?php endforeach; ?>
<p class="small"><?= e(t('mi_no_docs')) ?></p>
</fieldset>
<div class="form-actions"><button class="btn btn--dark" type="submit"><?= e(t('mi_enviar')) ?></button></div>
</form>
<?php else: ?>
<div class="stack" style="gap:10px;max-width:820px">
<p class="eyebrow"><?= e(t('eyebrow')) ?></p>
<h1 class="h-section"><?= e(t('oportunidades')) ?></h1>
<p class="ap-text"><?= e(t('opo_intro')) ?></p>
</div>
<?php if ($msg): ?><p class="alert" role="status"><?= e($msg) ?></p><?php endif; ?>
<?php if (!$activo): ?>
<p class="alert"><?= e(t('partner_pendiente')) ?></p>
<?php elseif (!$encajan && !$otras): ?>
<p class="alert"><?= e(t('opo_ninguna')) ?></p>
<?php else: ?>
<?php if ($encajan): ?><h2 class="ap-h"><?= e(t('encajan')) ?></h2><div class="ap-grid"><?php foreach ($encajan as $id => $p) tarjeta($id, $p, $mis[$id] ?? '', $admin); ?></div><?php endif; ?>
<?php if ($otras): ?><h2 class="ap-h"><?= e(t('otras')) ?></h2><div class="ap-grid"><?php foreach ($otras as $id => $p) tarjeta($id, $p, $mis[$id] ?? '', $admin); ?></div><?php endif; ?>
<p class="small"><?= e(t('opo_aviso')) ?></p>
<?php endif; ?>
<?php endif; ?>
</div></section>
<?php nx_pie();
