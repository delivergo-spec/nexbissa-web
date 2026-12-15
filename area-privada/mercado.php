<?php
/* NEXBISSA — Mercado: referencias de precio (solo administración). v1.0 · 15/12/2026
 * Muestra las series de privado/area/mercado.php, las actualiza (las públicas, solas cada 12 h) y permite registrar a mano las de pago. */
require __DIR__ . '/../privado/area/nucleo.php';
require __DIR__ . '/../privado/area/mercado.php';
$u = nx_exigir(true);
$err = ''; $ok = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!nx_csrf_ok()) { http_response_code(400); exit('400'); }
  $acc = nx_post('accion', 20);
  if ($acc === 'actualizar') {
    $fallos = [];
    foreach (NX_MERCADO as $k => $c) if ($c[1] === 'FRED' && ($e = nx_mercado_actualizar($k, true)) !== '') $fallos[] = $c[0] . ': ' . $e;
    nx_registro($u, 'referencias de mercado actualizadas');
    header('Location: mercado.php?ok=' . ($fallos ? '2' : '1'), true, 303); exit;
  }
  if ($acc === 'manual') {
    $v = str_replace(',', '.', str_replace([' ', '.'], '', nx_post('valor', 20)));
    if (nx_mercado_manual(nx_post('serie', 20), nx_post('fecha', 10), $v, nx_post('nota', 200), $u)) {
      nx_registro($u, 'referencia manual ' . nx_post('serie', 20) . ' ' . nx_post('fecha', 10));
      header('Location: mercado.php?ok=3', true, 303); exit;
    }
    $err = 'Revise la serie, la fecha y el valor (use coma para los decimales).';
  }
}
// Al abrir la página, las series públicas se renuevan si tienen más de 12 h.
$pend = array_filter(NX_MERCADO, function ($c, $k) { $s = nx_mercado_series()[$k] ?? []; return $c[1] === 'FRED' && (empty($s['intento']) || time() - strtotime($s['intento']) > NX_MERCADO_CADUCA); }, ARRAY_FILTER_USE_BOTH);
foreach (array_slice(array_keys($pend), 0, 6) as $k) nx_mercado_actualizar($k);
$S = nx_mercado_series();
$ok = ['1' => 'Series públicas actualizadas.', '2' => 'Actualizadas, con alguna serie que no respondió (ver tabla).', '3' => 'Valor registrado.'][$_GET['ok'] ?? ''] ?? '';
function mk_n($v, $d = 2) { return number_format((float) $v, $d, ',', '.'); }

nx_cabecera('Mercado', $u);
?>
<style>
.op-tbl{width:100%;border-collapse:collapse;font-size:14px}.op-tbl th,.op-tbl td{text-align:left;padding:7px 6px;border-bottom:1px solid #E3EEF8;vertical-align:top}
.op-muted{color:#7F93A8;font-size:13px}.mk-up{color:#2E6B45}.mk-dn{color:#8A1F1F}
.op-chip{font-size:11px;font-weight:600;letter-spacing:.04em;text-transform:uppercase;padding:2px 7px;border-radius:2px;white-space:nowrap}
.op-chip.auto{background:#E3EEF8;color:#2D5F93}.op-chip.manual{background:#F2F4F7;color:#5A6B7D}.op-chip.err{background:#FBE7E7;color:#8A1F1F}
</style>
<section class="section section--hormigon ap-top"><div class="wrap stack" style="gap:28px">
<div class="stack" style="gap:8px"><p class="eyebrow">Solo administradores</p><h1 class="h-section">Mercado</h1>
<p class="ap-text">Precios de referencia para valorar ofertas y demandas con un criterio objetivo. Las series públicas (EIA y FMI, publicadas en FRED) se descargan solas; las de pago o sin acceso automático (ICE, Platts, Argus, LME, Methanex) se registran a mano con su fuente. Cada operación usa una de estas series en <a href="operaciones.php">Operaciones</a>.</p></div>
<?php if ($ok): ?><p class="alert" role="status"><?= e($ok) ?></p><?php endif; ?>
<?php if ($err): ?><p class="alert alert--stop" role="alert"><?= e($err) ?></p><?php endif; ?>

<div style="overflow-x:auto"><table class="op-tbl"><thead><tr><th>Producto</th><th>Referencia</th><th>Último dato</th><th>Frente a hace 30 días</th><th>Fuente</th><th>Origen</th></tr></thead><tbody>
<?php foreach (NX_MERCADO as $k => $c): $s = $S[$k] ?? []; $ul = nx_mercado_valor($k);
  $hace = $ul ? nx_mercado_valor($k, date('Y-m-d', strtotime($ul['hasta'] . ' -30 days'))) : null;
  $var = ($ul && $hace && $hace['valor'] > 0) ? ($ul['valor'] / $hace['valor'] - 1) * 100 : null; ?>
  <tr><td><?= e($c[6]) ?></td><td><?= e($c[0]) ?><?php if (!empty($c[7])): ?><br><span class="op-muted">También en <?= e($c[7][0]) ?> (<?= e($c[7][2]) ?>)</span><?php endif; ?></td>
  <td><?php if ($ul): ?><b><?= mk_n($ul['valor'], $c[3] === 'USD/gal' ? 3 : 2) ?></b> <?= e($c[3]) ?><?= !empty($c[7]) ? '<br><span class="op-muted">≈ ' . mk_n($ul['valor'] * $c[7][1]) . ' ' . e($c[7][0]) . '</span>' : '' ?><br><span class="op-muted"><?= e(nx_fecha($ul['hasta'])) ?><?= $c[4] === 'm' ? ' (mes)' : '' ?></span><?php else: ?>—<?php endif; ?></td>
  <td><?= $var === null ? '—' : '<span class="' . ($var >= 0 ? 'mk-up' : 'mk-dn') . '">' . ($var >= 0 ? '+' : '') . mk_n($var, 1) . ' %</span>' ?></td>
  <td class="op-muted"><?= e($c[5]) ?><?= $c[1] === 'FRED' ? '<br>Serie ' . e($c[2]) : '' ?></td>
  <td><?php if ($c[1] === 'FRED'): ?><span class="op-chip <?= !empty($s['err']) ? 'err' : 'auto' ?>"><?= !empty($s['err']) ? 'Error' : 'Automática' ?></span><?= !empty($s['act']) ? '<br><span class="op-muted">' . e(date('d/m H:i', strtotime($s['act']))) . '</span>' : '' ?><?= !empty($s['err']) ? '<br><span class="op-muted">' . e($s['err']) . '</span>' : '' ?>
  <?php else: ?><span class="op-chip manual">Manual</span><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<p class="op-muted">Las series diarias de la EIA llegan con unos días de retraso; las del FMI son medias mensuales. Sirven para detectar ofertas fuera de mercado o sospechosas. Para fijar el precio de un contrato manda la referencia pactada en él (normalmente Platts o Argus).</p>
<form method="post" action="mercado.php"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="actualizar"><button class="btn btn--small" type="submit">Actualizar ahora las series públicas</button></form>

<h2 class="h-sub" style="font-size:20px">Registrar un valor a mano</h2>
<p class="op-muted">Para ICE, Platts, Argus, LME o Methanex: copie el valor de la fuente oficial e indique de dónde sale.</p>
<form class="form" method="post" action="mercado.php" style="max-width:900px"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="manual">
  <div class="fields"><div class="field"><label>Serie</label><select name="serie"><?php foreach (NX_MERCADO as $k => $c): if ($c[1] !== 'manual') continue; ?><option value="<?= e($k) ?>"><?= e($c[0] . ' · ' . $c[3]) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label>Fecha</label><input type="date" name="fecha" value="<?= e(date('Y-m-d')) ?>" required></div>
  <div class="field"><label>Valor</label><input name="valor" maxlength="20" required placeholder="745,25"></div></div>
  <div class="field"><label>Fuente y nota</label><input name="nota" maxlength="200" placeholder="Ej.: cierre ICE del día, captura guardada en el expediente"></div>
  <div class="form-actions"><button class="btn btn--dark" type="submit">Registrar</button></div></form>
</div></section>
<?php nx_pie();
