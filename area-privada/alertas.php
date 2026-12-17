<?php
/* NEXBISSA — Alertas (solo administración). v1.0 · 17/12/2026
 * Todo lo que requiere atención: quién lo lleva y qué queda pendiente. Ver privado/area/alertas.php. */
require __DIR__ . '/../privado/area/nucleo.php';
$u = nx_exigir(true);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!nx_csrf_ok()) { http_response_code(400); exit('400'); }
  $acc = nx_post('accion', 20); $vuelta = nx_post('vuelta', 300);
  if (!preg_match('~^alertas\.php(\?[a-z0-9=&_\-]*)?$~i', $vuelta)) $vuelta = 'alertas.php';
  if ($acc === 'todas') {   // resolver de una vez todas las abiertas de un nivel (para la puesta en marcha o tras revisarlas)
    $niv = nx_post('nivel', 20);
    if (nx_post('confirmo', 5) === 'si' && isset(NX_AL_NIVELES[$niv])) {
      foreach (nx_leer('alertas', ['a' => []])['a'] as $x) if ($x['nivel'] === $niv && $x['estado'] !== 'resuelta') nx_alerta_estado($x['id'], 'resolver', $u, 'Resuelta en bloque');
    }
  } else {
    $id = nx_post('id', 30);
    nx_alerta_estado($id, $acc, $u, nx_post('nota', 300));
    $vuelta .= (strpos($vuelta, '?') === false ? '?' : '&') . 'a=' . rawurlencode($id) . '#' . rawurlencode($id);
  }
  header('Location: ' . $vuelta, true, 303); exit;
}

$ver = $_GET['ver'] ?? 'abiertas'; if (!in_array($ver, ['abiertas', 'mias', 'resueltas', 'todas'], true)) $ver = 'abiertas';
$area = $_GET['area'] ?? ''; if (!isset(NX_AL_AREAS[$area])) $area = '';
$nivel = $_GET['nivel'] ?? ''; if (!isset(NX_AL_NIVELES[$nivel])) $nivel = '';
$foco = (string) ($_GET['a'] ?? '');
$todas = array_reverse(nx_leer('alertas', ['a' => []])['a'] ?? [], true);
$orden = ['urgente' => 0, 'importante' => 1, 'info' => 2];
$lista = array_filter($todas, function ($x) use ($ver, $area, $nivel, $u, $foco) {
  if ($foco !== '' && $x['id'] === $foco) return true;
  if ($area !== '' && $x['area'] !== $area) return false;
  if ($nivel !== '' && $x['nivel'] !== $nivel) return false;
  if ($ver === 'abiertas') return $x['estado'] !== 'resuelta';
  if ($ver === 'mias') return $x['estado'] === 'atendiendo' && strcasecmp($x['quien'], $u) === 0;
  if ($ver === 'resueltas') return $x['estado'] === 'resuelta';
  return true;
});
if ($ver === 'abiertas') uasort($lista, function ($a, $b) use ($orden) { return [$orden[$a['nivel']], $b['ult']] <=> [$orden[$b['nivel']], $a['ult']]; });
$lista = array_slice($lista, 0, 300, true);
$n = nx_alerta_abiertas();
$q = function (array $cambia) use ($ver, $area, $nivel) { $p = array_filter(array_merge(['ver' => $ver, 'area' => $area, 'nivel' => $nivel], $cambia), 'strlen'); return 'alertas.php' . ($p ? '?' . http_build_query($p) : ''); };
$vuelta = $q([]);
$quienTxt = function ($e) { $a = nx_area(); return $a['usuarios'][strtolower($e)]['nombre'] ?? $e; };
function al_hora($iso) { return date('d/m H:i', strtotime($iso)); }

nx_cabecera('Alertas', $u);
?>
<section class="section section--hormigon ap-top"><div class="wrap stack" style="gap:22px">
<div class="stack" style="gap:8px"><p class="eyebrow">Solo administradores</p><h1 class="h-section">Alertas</h1>
<p class="ap-text">Todo lo que pasa en la plataforma y necesita atención. Las urgentes y las importantes llegan además por correo a <?= e(implode(' y ', nx_alerta_destinos([]))) ?>. Marque «La atiendo yo» para que el resto sepa quién la lleva y «Resuelta» cuando esté hecha.</p>
<p class="ap-text"><b><?= (int) $n['urgente'] ?></b> urgentes · <b><?= (int) $n['importante'] ?></b> importantes · <b><?= (int) $n['info'] ?></b> informativas abiertas</p></div>

<nav class="al-filtros" aria-label="Vista">
<?php foreach (['abiertas' => 'Abiertas', 'mias' => 'Las que llevo yo', 'resueltas' => 'Resueltas', 'todas' => 'Todas'] as $k => $t): ?><a href="<?= e($q(['ver' => $k])) ?>"<?= $ver === $k ? ' aria-current="page"' : '' ?>><?= e($t) ?></a><?php endforeach; ?>
</nav>
<nav class="al-filtros" aria-label="Nivel y área"><span class="op-muted">Nivel:</span>
<a href="<?= e($q(['nivel' => ''])) ?>"<?= $nivel === '' ? ' aria-current="page"' : '' ?>>Todos</a>
<?php foreach (NX_AL_NIVELES as $k => $t): ?><a href="<?= e($q(['nivel' => $k])) ?>"<?= $nivel === $k ? ' aria-current="page"' : '' ?>><?= e($t) ?></a><?php endforeach; ?>
<span class="op-muted" style="margin-left:10px">Área:</span>
<a href="<?= e($q(['area' => ''])) ?>"<?= $area === '' ? ' aria-current="page"' : '' ?>>Todas</a>
<?php foreach (NX_AL_AREAS as $k => $t): ?><a href="<?= e($q(['area' => $k])) ?>"<?= $area === $k ? ' aria-current="page"' : '' ?>><?= e($t) ?></a><?php endforeach; ?>
</nav>

<?php if (!$lista): ?><p class="alert" role="status">No hay alertas en esta vista.</p><?php endif; ?>
<div class="al-lista">
<?php foreach ($lista as $x): ?>
  <article class="al al--<?= e($x['nivel']) ?><?= $x['estado'] === 'resuelta' ? ' al--resuelta' : '' ?>" id="<?= e($x['id']) ?>">
    <div class="al__cab"><span class="al-chip al-chip--<?= e($x['nivel']) ?>"><?= e(NX_AL_NIVELES[$x['nivel']]) ?></span>
      <span><?= e(NX_AL_AREAS[$x['area']] ?? $x['area']) ?></span><span><?= e(al_hora($x['f'])) ?><?= ($x['veces'] ?? 1) > 1 ? ' · repetida ' . (int) $x['veces'] . ' veces, la última ' . e(al_hora($x['ult'])) : '' ?></span>
      <?php if ($x['proyecto'] !== ''): ?><a href="admin.php?p=<?= e(rawurlencode($x['proyecto'])) ?>"><?= e($x['proyecto']) ?></a><?php endif; ?>
      <span class="al-chip al-chip--estado"><?= e(NX_AL_ESTADOS[$x['estado']]) ?><?= $x['quien'] !== '' ? ' · ' . e($quienTxt($x['quien'])) : '' ?></span>
      <?php if (($x['correo'] ?? '') === 'fallo'): ?><span class="al-chip al-chip--urgente">El correo no salió</span><?php endif; ?>
      <span><?= e($x['id']) ?></span></div>
    <div class="al__tit"><?= e($x['titulo']) ?></div>
    <?php if ($x['texto'] !== ''): ?><details<?= $foco === $x['id'] ? ' open' : '' ?>><summary class="op-muted">Ver detalle</summary><pre class="al__txt"><?= e($x['texto']) ?></pre></details><?php endif; ?>
    <?php if ($x['nota'] !== ''): ?><p class="op-muted">Nota: <?= e($x['nota']) ?></p><?php endif; ?>
    <div class="al__acc">
      <?php if ($x['enlace'] !== '' && preg_match('~^(/|https://)~', $x['enlace'])): ?><a href="<?= e($x['enlace']) ?>">Abrir</a><?php endif; ?>
      <?php if ($x['estado'] === 'pendiente'): ?><form method="post" action="alertas.php"><?= nx_csrf_campo() ?><input type="hidden" name="id" value="<?= e($x['id']) ?>"><input type="hidden" name="vuelta" value="<?= e($vuelta) ?>"><input type="hidden" name="accion" value="atender"><button class="al-btn" type="submit">La atiendo yo</button></form><?php endif; ?>
      <?php if ($x['estado'] !== 'resuelta'): ?><form method="post" action="alertas.php"><?= nx_csrf_campo() ?><input type="hidden" name="id" value="<?= e($x['id']) ?>"><input type="hidden" name="vuelta" value="<?= e($vuelta) ?>"><input type="hidden" name="accion" value="resolver"><input type="text" name="nota" maxlength="300" placeholder="Nota (opcional)" aria-label="Nota"><button class="al-btn al-btn--ok" type="submit">Resuelta</button></form>
      <?php else: ?><form method="post" action="alertas.php"><?= nx_csrf_campo() ?><input type="hidden" name="id" value="<?= e($x['id']) ?>"><input type="hidden" name="vuelta" value="<?= e($vuelta) ?>"><input type="hidden" name="accion" value="reabrir"><button class="al-btn" type="submit">Reabrir</button></form><?php endif; ?>
    </div>
  </article>
<?php endforeach; ?>
</div>

<?php if ($ver === 'abiertas' && array_sum($n) > 0): ?>
<details><summary class="op-muted">Resolver en bloque</summary>
<form class="form" method="post" action="alertas.php" style="max-width:640px;margin-top:10px"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="todas"><input type="hidden" name="vuelta" value="alertas.php">
<div class="field"><label>Marcar como resueltas todas las abiertas de nivel</label><select name="nivel"><?php foreach (NX_AL_NIVELES as $k => $t): ?><option value="<?= e($k) ?>"<?= $k === 'info' ? ' selected' : '' ?>><?= e($t) ?> (<?= (int) $n[$k] ?>)</option><?php endforeach; ?></select></div>
<label class="op-muted"><input type="checkbox" name="confirmo" value="si" required> Las he revisado</label>
<div class="form-actions"><button class="al-btn" type="submit">Resolver en bloque</button></div></form></details>
<?php endif; ?>
<p class="op-muted">Las alertas resueltas se borran a los <?= NX_AL_PURGA ?> días. Si una alerta igual se repite antes de 30 minutos, se cuenta en la misma y no se reenvía el correo.</p>
</div></section>
<?php nx_pie();
