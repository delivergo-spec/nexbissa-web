<?php
/* NEXBISSA — abre la sesión con el enlace del correo.
 * El enlace (GET) solo muestra un botón; el token se consume al pulsarlo (POST). Así los antivirus de
 * correo que abren los enlaces de forma automática no lo gastan. */
require __DIR__ . '/../privado/area/nucleo.php';
nx_sesion();
$token = $_SERVER['REQUEST_METHOD'] === 'POST' ? nx_post('t', 64) : (string) ($_GET['t'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (nx_csrf_ok() && nx_usar_enlace($token)) { header('Location: panel.php', true, 303); exit; }
  header('Location: ./?mal=1&lang=' . nx_lang(), true, 303); exit;
}
if (!preg_match('/^[a-f0-9]{64}$/', $token)) { header('Location: ./?mal=1&lang=' . nx_lang(), true, 303); exit; }
nx_cabecera(t('confirmar_titulo'));
?>
<section class="hero"><div class="wrap ap-hero">
<div class="stack" style="gap:20px;max-width:640px">
<p class="eyebrow" style="color:#8FB3D9"><?= e(t('eyebrow')) ?></p>
<h1 class="premise"><?= e(t('confirmar_titulo')) ?></h1>
<p class="lead" style="color:#C9D6E5"><?= e(t('confirmar_texto')) ?></p>
<form method="post" action="entrar.php?lang=<?= e(nx_lang()) ?>">
<?= nx_csrf_campo() ?><input type="hidden" name="t" value="<?= e($token) ?>">
<button class="btn btn--senal" type="submit"><?= e(t('entrar')) ?></button>
</form>
</div>
</div></section>
<?php nx_pie();
