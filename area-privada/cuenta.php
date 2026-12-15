<?php
/* NEXBISSA — Mi cuenta: crear o cambiar la clave personal.
 * Para cambiar una clave existente hay que dar la actual, salvo si se acaba de entrar con el enlace del correo
 * (15 minutos): así se recupera una clave olvidada sin ayuda. */
require __DIR__ . '/../privado/area/nucleo.php';
$u = nx_exigir();
if (isset($_GET['lang'])) $_SESSION['nx_lang'] = nx_lang();
$tiene = nx_tiene_clave($u);
$recienEnlace = ($_SESSION['nx_via'] ?? '') === 'enlace' && time() - ($_SESSION['nx_via_t'] ?? 0) < 900;
$pideActual = $tiene && !$recienEnlace;
$msg = ''; $tipo = 'alert';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && nx_csrf_ok()) {
  $p = function ($k) { return isset($_POST[$k]) && is_string($_POST[$k]) ? $_POST[$k] : ''; };
  $c = nx_leer('claves', []);
  if ($pideActual && !password_verify($p('actual'), $c[strtolower($u)]['h'] ?? '')) { $msg = t('clave_actual_mal'); $tipo = 'alert alert--stop'; nx_registro($u, 'clave actual incorrecta al cambiarla'); }
  elseif ($p('nueva') !== $p('repetir')) { $msg = t('clave_no_coincide'); $tipo = 'alert alert--stop'; }
  elseif (!nx_clave_valida($p('nueva'), $u)) { $msg = t('clave_debil'); $tipo = 'alert alert--stop'; }
  else {
    nx_guardar_clave($u, $p('nueva'));
    nx_mail($u, t('mail_clave_asunto'), sprintf(t('mail_clave'), nx_cfg('contacto')));
    $_SESSION['nx_via'] = 'clave';
    $tiene = true; $pideActual = true;
    $msg = t('clave_guardada');
  }
}
nx_cabecera(t('mi_cuenta'), $u);
?>
<section class="section section--hormigon ap-top"><div class="wrap stack" style="gap:28px;max-width:760px">
<div class="stack" style="gap:8px"><p class="eyebrow"><?= e($u) ?></p><h1 class="h-section"><?= e(t('mi_cuenta')) ?></h1></div>
<p class="ap-text"><?= e(t('cuenta_intro')) ?></p>
<?php if ($msg): ?><p class="<?= $tipo ?>" role="status"><?= e($msg) ?></p><?php elseif ($tiene): ?><p class="small"><?= e(t('tiene_clave')) ?></p><?php endif; ?>
<form class="form" method="post" action="cuenta.php">
<?= nx_csrf_campo() ?>
<input type="email" name="usuario" value="<?= e($u) ?>" autocomplete="username" hidden>
<fieldset><legend><?= e(t($tiene ? 'cambiar_clave' : 'crear_clave')) ?></legend>
<?php if ($pideActual): ?><div class="field"><label for="actual"><?= e(t('clave_actual')) ?></label><input id="actual" name="actual" type="password" autocomplete="current-password" required></div><?php endif; ?>
<div class="fields">
<div class="field"><label for="nueva"><?= e(t('clave_nueva')) ?></label><input id="nueva" name="nueva" type="password" autocomplete="new-password" minlength="10" required></div>
<div class="field"><label for="repetir"><?= e(t('clave_repetir')) ?></label><input id="repetir" name="repetir" type="password" autocomplete="new-password" minlength="10" required></div>
</div>
<p class="small"><?= e(t('clave_reglas')) ?></p>
</fieldset>
<div class="form-actions"><button class="btn btn--dark" type="submit"><?= e(t($tiene ? 'cambiar_clave' : 'crear_clave')) ?></button></div>
</form>
</div></section>
<?php nx_pie();
