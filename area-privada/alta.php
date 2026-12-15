<?php
/* NEXBISSA — alta exprés por invitación (privado/area/invitaciones.php).
 * GET muestra el formulario sin gastar el enlace (los antivirus del correo abren los enlaces solos);
 * el enlace se consume al enviar el formulario (POST). Al completar, la persona entra en su área privada. */
require __DIR__ . '/../privado/area/nucleo.php';
nx_sesion();
$token = $_SERVER['REQUEST_METHOD'] === 'POST' ? nx_post('i', 64) : (string) ($_GET['i'] ?? '');
[$iid, $v] = nx_inv_por_token($token);
if ($v && empty($_GET['lang']) && empty($_POST['lang'])) nx_lang($v['lang'] ?? 'es');
$l = nx_lang();
$t = function ($k) use ($l) { return nx_inv_tx($k, $l); };
$error = '';
$a = nx_area();
$prev = $v ? ($a['usuarios'][nx_inv_usuario($v)] ?? ($a['usuarios'][strtolower($v['email'])] ?? [])) : [];
$f = ['nombre' => $prev['nombre'] ?? ($v['nombre'] ?? ''), 'empresa' => $prev['empresa'] ?? '', 'cargo' => $prev['cargo'] ?? '', 'pais' => $prev['pais'] ?? '', 'telefono' => $prev['telefono'] ?? '', 'obs' => '', 'como' => 'titular'];
if ($v && $_SERVER['REQUEST_METHOD'] === 'POST') {
  foreach (['nombre' => 160, 'empresa' => 160, 'cargo' => 120, 'pais' => 80, 'telefono' => 40, 'obs' => 600] as $k => $max) $f[$k] = nx_post($k, $max);
  if ($v['tipo'] === 'titular') $f['como'] = nx_post('como', 20) === 'representante' ? 'representante' : 'titular'; else unset($f['como']);
  $marcadas = isset($_POST['d']) && is_array($_POST['d']) ? $_POST['d'] : [];
  $decl = nx_inv_decl($v['tipo'], $v['rol'] ?? '');
  if (!nx_csrf_ok()) $error = $t('invalido');
  elseif ($f['nombre'] === '' || $f['empresa'] === '' || $f['pais'] === '' || $f['telefono'] === '' || count(array_intersect($decl, $marcadas)) < count($decl)) $error = $t('falta');
  else {
    $texto = implode("\n", array_map($t, $decl));
    nx_inv_completar($iid, $f, $texto);
    if ($v['tipo'] === 'equipo') { header('Location: alta.php?hecho=' . (nx_inv_sub($v) === 'socio' ? 's' : '1') . '&lang=' . $l, true, 303); exit; }
    nx_abrir_sesion(nx_inv_usuario($v), 'invitación');
    $_SESSION['nx_lang'] = $l;
    header('Location: panel.php?alta=' . (nx_inv_sub($v) === 'socio' ? 's' : '1'), true, 303); exit;
  }
}
nx_cabecera($v ? $t('t_titulo') : 'NEXBISSA');
if (!$v && isset($_GET['hecho'])): /* Equipo, fase 1: sin acceso hasta la incorporación. */ ?>
<section class="section"><div class="wrap stack" style="max-width:760px"><p class="alert" role="status"><?= e($t($_GET['hecho'] === 's' ? 'hecho_pre_socio' : 'hecho_pre')) ?></p></div></section>
<?php nx_pie(); exit; endif;
if (!$v): ?>
<section class="section"><div class="wrap stack"><p class="alert alert--stop"><?= e($t('invalido')) ?></p><p><a href="./?lang=<?= e($l) ?>">NEXBISSA →</a></p></div></section>
<?php nx_pie(); exit; endif;
$p = !empty($v['proyecto']) ? ($a['proyectos'][$v['proyecto']] ?? null) : null;
$verProy = $p ? ($v['tipo'] === 'titular' ? ($p['nombre'] ?? $v['proyecto']) : (($p['titulo_anonimo'] ?? '') ?: nx_sector($p['sector'] ?? 'OTROS'))) : '';
?>
<section class="section section--hormigon ap-top"><div class="wrap stack" style="gap:28px;max-width:860px">
<div class="stack" style="gap:10px">
<p class="eyebrow">NEXBISSA Global Partners</p>
<h1 class="h-section"><?= e($t('t_titulo')) ?></h1>
<p class="ap-text"><?= e($t('t_intro')) ?></p>
<p class="small"><?= e($t('invita')) ?>: <b><?= e(nx_inv_quien($v['por'], $a)) ?></b><?php if ($p): ?> · <?= e($t('proyecto')) ?>: <b><?= e($v['proyecto'] . ' · ' . $verProy) ?></b><?php endif; ?></p>
</div>
<?php if ($error): ?><p class="alert alert--stop" role="alert"><?= e($error) ?></p><?php endif; ?>
<form class="form" method="post" action="alta.php?lang=<?= e($l) ?>">
<?= nx_csrf_campo() ?><input type="hidden" name="i" value="<?= e($token) ?>"><input type="hidden" name="lang" value="<?= e($l) ?>">
<fieldset><legend><?= e($t('t_datos')) ?></legend>
<div class="fields">
<div class="field"><label for="nombre"><?= e($t('nombre')) ?></label><input id="nombre" name="nombre" value="<?= e($f['nombre']) ?>" required autocomplete="name"></div>
<div class="field"><label for="correo"><?= e($t('correo')) ?></label><input id="correo" value="<?= e(nx_inv_usuario($v)) ?>" disabled><?php if (!empty($v['email_nx'])): ?><span class="hint"><?= e($l === 'pt' ? 'Seu usuário NEXBISSA. Os contratos vão para ' : ($l === 'en' ? 'Your NEXBISSA user. Contracts go to ' : 'Su usuario de NEXBISSA. Los contratos van a ')) . e($v['email']) ?></span><?php endif; ?></div>
<div class="field"><label for="empresa"><?= e($t('empresa')) ?></label><input id="empresa" name="empresa" value="<?= e($f['empresa']) ?>" required autocomplete="organization"></div>
<div class="field"><label for="cargo"><?= e($t('cargo')) ?></label><input id="cargo" name="cargo" value="<?= e($f['cargo']) ?>" autocomplete="organization-title"></div>
<div class="field"><label for="pais"><?= e($t('pais')) ?></label><input id="pais" name="pais" value="<?= e($f['pais']) ?>" required autocomplete="country-name"></div>
<div class="field"><label for="telefono"><?= e($t('telefono')) ?></label><input id="telefono" name="telefono" value="<?= e($f['telefono']) ?>" required autocomplete="tel" inputmode="tel"></div>
</div>
<?php if ($v['tipo'] === 'titular'): ?><div class="field"><label for="como"><?= e($t('como')) ?></label><select id="como" name="como"><option value="titular"<?= ($f['como'] ?? '') !== 'representante' ? ' selected' : '' ?>><?= e($t('como_d')) ?></option><option value="representante"<?= ($f['como'] ?? '') === 'representante' ? ' selected' : '' ?>><?= e($t('como_r')) ?></option></select></div><?php endif; ?>
<div class="field"><label for="obs"><?= e($t('obs')) ?></label><textarea id="obs" name="obs" style="min-height:70px"><?= e($f['obs']) ?></textarea><span class="hint"><?= e($t('obs_h')) ?></span></div>
</fieldset>
<fieldset><legend><?= e($t('t_decl')) ?></legend>
<p class="small"><?= e(nx_inv_sub($v) === 'socio' ? $t('t_decl_i_socio') : $t('t_decl_i')) ?></p>
<div class="ap-decl">
<?php foreach (nx_inv_decl($v['tipo'], $v['rol'] ?? '') as $k): $marc = isset($_POST['d']) && is_array($_POST['d']) && in_array($k, $_POST['d'], true); ?>
<label class="check small"><input type="checkbox" name="d[]" value="<?= e($k) ?>"<?= $marc ? ' checked' : '' ?> required> <span><?= e($t($k)) ?><?php if ($k === 'd_priv'): ?> <a href="<?= e(nx_inv_privacidad_url($l)) ?>" target="_blank" rel="noopener"><?= e($t('privacidad')) ?> ↗</a><?php endif; ?></span></label>
<?php endforeach; ?>
</div>
</fieldset>
<div class="form-actions"><button class="btn btn--dark" type="submit"><?= e($t('boton')) ?></button></div>
</form>
</div></section>
<?php nx_pie();
