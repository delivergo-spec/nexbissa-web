<?php
/* NEXBISSA — perfil de interés del partner: decide qué oportunidades aparecen primero. */
require __DIR__ . '/../privado/area/nucleo.php';
$u = nx_exigir();
if (isset($_GET['lang'])) $_SESSION['nx_lang'] = nx_lang();
if (!nx_es_partner($u)) { header('Location: panel.php', true, 303); exit; }
$msg = '';
$lista = function ($k, $ok) { $v = isset($_POST[$k]) && is_array($_POST[$k]) ? array_map('strval', $_POST[$k]) : []; return array_values(array_intersect($ok, $v)); };
if ($_SERVER['REQUEST_METHOD'] === 'POST' && nx_csrf_ok()) {
  $i = ['sectores' => $lista('sectores', array_keys(NX_SECTORES)), 'paises' => nx_post('paises', 300),
        'rangos' => $lista('rangos', array_keys(t('rangos'))), 'participaciones' => $lista('participaciones', array_keys(t('participaciones')))];
  nx_modificar('area', function (&$a) use ($u, $i) { if (isset($a['usuarios'][$u])) $a['usuarios'][$u]['interes'] = $i; });
  nx_registro($u, 'actualiza su perfil de interés');
  $msg = t('perfil_guardado');
}
$a = nx_area();
$i = ($a['usuarios'][$u]['interes'] ?? []) + ['sectores' => [], 'paises' => '', 'rangos' => [], 'participaciones' => []];
$sec = []; foreach (array_keys(NX_SECTORES) as $k) $sec[$k] = nx_sector($k);
function grupo($n, $op, $sel, $leg) {
  $h = '<fieldset class="ap-group"><legend class="label">' . e($leg) . '</legend><div class="checks">';
  foreach ($op as $k => $l) $h .= '<label class="check"><input type="checkbox" name="' . $n . '[]" value="' . e($k) . '"' . (in_array($k, $sel, true) ? ' checked' : '') . '> <span>' . e($l) . '</span></label>';
  return $h . '</div></fieldset>';
}
nx_cabecera(t('perfil_interes'), $u);
?>
<section class="section section--hormigon ap-top"><div class="wrap stack" style="gap:28px;max-width:900px">
<div class="stack" style="gap:8px"><p class="eyebrow"><?= e($a['usuarios'][$u]['empresa'] ?? '') ?></p><h1 class="h-section"><?= e(t('perfil_interes')) ?></h1></div>
<?php if ($msg): ?><p class="alert" role="status"><?= e($msg) ?></p><?php endif; ?>
<form class="form" method="post" action="perfil.php">
<?= nx_csrf_campo() ?>
<?= grupo('sectores', $sec, $i['sectores'], t('sectores_interes')) ?>
<div class="field"><label for="paises"><?= e(t('paises_interes')) ?></label><input id="paises" name="paises" value="<?= e($i['paises']) ?>"></div>
<?= grupo('rangos', t('rangos'), $i['rangos'], t('rango')) ?>
<?= grupo('participaciones', t('participaciones'), $i['participaciones'], t('participacion')) ?>
<div class="form-actions"><button class="btn btn--dark" type="submit"><?= e(t('guardar')) ?></button></div>
</form>
</div></section>
<?php nx_pie();
