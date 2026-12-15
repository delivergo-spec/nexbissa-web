<?php
/* NEXBISSA — área privada: entrada con correo y clave; el enlace de un solo uso por correo sirve para la primera
 * entrada y para recuperar el acceso. */
require __DIR__ . '/../privado/area/nucleo.php';
require_once __DIR__ . '/../privado/turnstile.php';
nx_sesion();
nx_capturar_invitacion();
if (isset($_GET['lang'])) $_SESSION['nx_lang'] = nx_lang();
if (nx_usuario()) { header('Location: panel.php', true, 303); exit; }

$msg = ''; $tipo = 'alert'; $email = ''; $modo = 'clave';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = strtolower(nx_post('email', 190));
  $modo = in_array(nx_post('modo', 10), ['enlace', 'codigo'], true) ? nx_post('modo', 10) : 'clave';
  if (!nx_csrf_ok()) { $msg = t('sesion_fin'); $tipo = 'alert alert--stop'; if ($modo === 'codigo') $modo = 'clave'; }
  elseif ($modo === 'codigo') { $r = nx_2fa_verificar(nx_post('codigo', 12)); if ($r === 'ok') { header('Location: panel.php', true, 303); exit; } $msg = nx_2fa_t($r); $tipo = 'alert alert--stop'; if ($r === 'limite') $modo = 'clave'; }
  elseif (nx_post('web') !== '') { $msg = $modo === 'enlace' ? sprintf(t('enviado'), nx_cfg('minutos_enlace')) : t('clave_mal'); } // trampa para robots
  elseif ($modo !== 'codigo' && !nx_ts_ok()) { $msg = nx_ts_txt(nx_lang()); $tipo = 'alert alert--stop'; }
  elseif (!nx_email_ok($email)) { $msg = t('correo_mal'); $tipo = 'alert alert--stop'; }
  elseif ($modo === 'clave') {
    $r = nx_login_clave($email, isset($_POST['clave']) && is_string($_POST['clave']) ? $_POST['clave'] : '', nx_post('recordar') === '1');
    if ($r === 'ok') { header('Location: panel.php', true, 303); exit; }
    if ($r === 'codigo') { $modo = 'codigo'; $msg = sprintf(nx_2fa_t('enviado'), nx_2fa_mascara($email)); $tipo = 'alert'; }
    else { $msg = t($r === 'limite' ? 'clave_limite' : 'clave_mal'); $tipo = 'alert alert--stop'; }
  } else {
    $r = nx_pedir_enlace($email);
    if ($r === 'limite') { $msg = t('demasiados'); $tipo = 'alert alert--stop'; }
    else { $msg = sprintf(t('enviado'), nx_cfg('minutos_enlace')); }
  }
} elseif (isset($_GET['fin'])) { $msg = t('sesion_fin'); }
elseif (isset($_GET['mal'])) { $msg = t('enlace_mal'); $tipo = 'alert alert--stop'; $modo = 'enlace'; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && function_exists('nx_2fa_pendiente')) { if (isset($_GET['otra'])) unset($_SESSION['nx_2fa']); elseif (nx_2fa_pendiente()) $modo = 'codigo'; }

nx_cabecera(t('titulo'));
?>
<section class="hero"><div class="wrap ap-hero">
<div class="stack" style="gap:20px;max-width:640px">
<p class="eyebrow" style="color:#8FB3D9"><?= e(t('eyebrow')) ?></p>
<h1 class="premise"><?= e(t('titulo')) ?></h1>
<p class="lead" style="color:#C9D6E5"><?= e(t('intro')) ?></p>
</div>
<div class="ap-login stack" style="gap:16px">
<?php if ($modo === 'codigo'): ?>
<form class="form" method="post" action="./" novalidate>
<?= nx_csrf_campo() ?><input type="hidden" name="modo" value="codigo">
<?php if ($msg): ?><p class="<?= $tipo ?>" role="status"><?= e($msg) ?></p><?php endif; ?>
<div class="field">
<label for="codigo"><?= e(nx_2fa_t('campo')) ?></label>
<input id="codigo" name="codigo" inputmode="numeric" autocomplete="one-time-code" maxlength="8" required autofocus>
</div>
<div class="form-actions"><button class="btn btn--dark" type="submit"><?= e(nx_2fa_t('boton')) ?></button></div>
<p class="small"><a href="./?otra=1"><?= e(nx_2fa_t('otra')) ?></a></p>
</form>
<?php else: ?>
<form class="form" method="post" action="./" novalidate>
<?= nx_csrf_campo() ?><input type="hidden" name="modo" value="clave">
<?php if ($msg && $modo === 'clave'): ?><p class="<?= $tipo ?>" role="status"><?= e($msg) ?></p><?php endif; ?>
<div class="field">
<label for="email"><?= e(t('correo')) ?></label>
<input id="email" name="email" type="email" autocomplete="username" required value="<?= e($email) ?>">
</div>
<div class="field">
<label for="clave"><?= e(t('clave')) ?></label>
<input id="clave" name="clave" type="password" autocomplete="current-password" required>
</div>
<label class="check"><input type="checkbox" name="recordar" value="1"> <span><?= e(t('recordarme')) ?></span></label>
<?= nx_ts_widget(nx_lang()) ?><div class="hp" aria-hidden="true"><label>Web <input name="web" tabindex="-1" autocomplete="off"></label></div>
<div class="form-actions"><button class="btn btn--dark" type="submit"><?= e(t('entrar_btn')) ?></button></div>
</form>
<details class="ap-enlace"<?= $modo === 'enlace' ? ' open' : '' ?>>
<summary><?= e(t('enlace_alt')) ?></summary>
<form method="post" action="./" class="stack" style="gap:12px" novalidate>
<?= nx_csrf_campo() ?><input type="hidden" name="modo" value="enlace">
<?php if ($msg && $modo === 'enlace'): ?><p class="<?= $tipo ?>" role="status"><?= e($msg) ?></p><?php endif; ?>
<div class="field"><label for="email2"><?= e(t('correo')) ?></label><input id="email2" name="email" type="email" autocomplete="email" required value="<?= $modo === 'enlace' ? e($email) : '' ?>"><span class="hint"><?= e(t('correo_hint')) ?></span></div>
<?= nx_ts_widget(nx_lang()) ?><div class="hp" aria-hidden="true"><label>Web <input name="web" tabindex="-1" autocomplete="off"></label></div>
<div><button class="btn btn--linea-oscura btn--small" type="submit"><?= e(t('pedir')) ?></button></div>
</form>
</details>
<?php endif; ?>
</div>
</div></section>
<section class="section section--hormigon"><div class="wrap stack" style="gap:24px">
<h2 class="h-section"><?= e(t('primera_vez')) ?></h2>
<div class="ap-doors">
<a class="ap-door" href="registro.php?puerta=valorar&amp;lang=<?= e(nx_lang()) ?>"><strong><?= e(t('puerta_valorar')) ?></strong><span><?= e(t('puerta_valorar_txt')) ?></span><em>→</em></a>
<a class="ap-door" href="registro.php?puerta=presentar&amp;lang=<?= e(nx_lang()) ?>"><strong><?= e(t('puerta_presentar')) ?></strong><span><?= e(t('puerta_presentar_txt')) ?></span><em>→</em></a>
</div>
</div></section>
<?php nx_pie();
