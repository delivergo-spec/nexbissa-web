<?php
/* NEXBISSA — Selecciones privadas (solo administración).
 * Crea enlaces privados con código por destinatario (cartera/s.php?k=…) y edita la «ficha privada» ES/PT/EN de cada proyecto.
 * Datos: privado/datos/selecciones.json (nx_modificar con bloqueo). Los códigos solo se guardan cifrados y se muestran una vez.
 * v1.0 · 15/12/2026 */
require __DIR__ . '/../privado/area/nucleo.php';
$u = nx_exigir(true);
const SEL_LANGS = ['es' => 'Español', 'pt' => 'Português', 'en' => 'English'];
const SEL_EST = ['r' => 'recibido', 'p' => 'pendiente', 'c' => 'en curso'];

function sel_id($n = 12) { $a = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'; $s = ''; for ($i = 0; $i < $n; $i++) $s .= $a[random_int(0, strlen($a) - 1)]; return $s; }
function sel_codigo() { $a = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; $p = []; for ($g = 0; $g < 3; $g++) { $s = ''; for ($i = 0; $i < 4; $i++) $s .= $a[random_int(0, strlen($a) - 1)]; $p[] = $s; } return implode('-', $p); }
function sel_lineas($s) { return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $s)), 'strlen')); }
function sel_pares($s, $est = false) {
  $out = [];
  foreach (sel_lineas($s) as $l) {
    $p = array_map('trim', explode('|', $l, 2));
    if ($est) { $k = strtolower($p[1] ?? 'p'); $k = ['recibido' => 'r', 'pendiente' => 'p', 'en curso' => 'c', 'encurso' => 'c', 'r' => 'r', 'p' => 'p', 'c' => 'c'][$k] ?? 'p'; $out[] = [$p[0], $k]; }
    else $out[] = [$p[0], $p[1] ?? ''];
  }
  return $out;
}
function sel_txt_pares($arr, $est = false) { return implode("\n", array_map(function ($r) use ($est) { return $r[0] . ' | ' . ($est ? SEL_EST[$r[1]] ?? 'pendiente' : $r[1]); }, $arr ?: [])); }
function sel_url($id) { return 'https://' . ($_SERVER['HTTP_HOST'] ?? 'nexbissa.com') . '/cartera/s.php?k=' . rawurlencode($id); }

$a = nx_area();
$P = $a['proyectos'];
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && nx_csrf_ok()) {
  $acc = nx_post('accion', 40);
  $id = nx_post('id', 40);
  if ($acc === 'crear_sel') {
    $nid = sel_id();
    $proy = array_values(array_intersect((array) ($_POST['proyectos'] ?? []), array_keys($P)));
    nx_modificar('selecciones', function (&$d) use ($nid, $proy, $u) {
      $d['sel'][$nid] = ['nombre' => nx_post('nombre', 120) ?: 'Selección', 'nota' => nx_post('nota', 400), 'creada' => date('c'), 'por' => $u,
        'caduca' => preg_match('/^\d{4}-\d{2}-\d{2}$/', nx_post('caduca', 10)) ? nx_post('caduca', 10) : date('Y-m-d', strtotime('+45 days')),
        'lang' => isset(SEL_LANGS[nx_post('lang', 2)]) ? nx_post('lang', 2) : 'en', 'proyectos' => $proy, 'activa' => true, 'dest' => []];
    }, ['fichas' => [], 'sel' => [], 'log' => []]);
    nx_registro($u, 'selección privada creada ' . $nid);
    header('Location: selecciones.php?s=' . rawurlencode($nid) . '&ok=creada', true, 303); exit;
  }
  if ($acc === 'guardar_sel' && $id !== '') {
    $proy = array_values(array_intersect((array) ($_POST['proyectos'] ?? []), array_keys($P)));
    nx_modificar('selecciones', function (&$d) use ($id, $proy) {
      if (!isset($d['sel'][$id])) return;
      $s = &$d['sel'][$id];
      $s['nombre'] = nx_post('nombre', 120) ?: $s['nombre'];
      $s['nota'] = nx_post('nota', 400);
      if (preg_match('/^\d{4}-\d{2}-\d{2}$/', nx_post('caduca', 10))) $s['caduca'] = nx_post('caduca', 10);
      if (isset(SEL_LANGS[nx_post('lang', 2)])) $s['lang'] = nx_post('lang', 2);
      $s['proyectos'] = $proy;
      $s['activa'] = !empty($_POST['activa']);
    }, ['fichas' => [], 'sel' => [], 'log' => []]);
    header('Location: selecciones.php?s=' . rawurlencode($id) . '&ok=guardada', true, 303); exit;
  }
  if (($acc === 'add_dest' || $acc === 'nuevo_codigo') && $id !== '') {
    $cod = sel_codigo(); $did = $acc === 'add_dest' ? sel_id(8) : nx_post('did', 20); $nom = nx_post('dnombre', 120);
    $ok = nx_modificar('selecciones', function (&$d) use ($id, $did, $cod, $nom, $acc) {
      if (!isset($d['sel'][$id])) return false;
      if ($acc === 'add_dest') $d['sel'][$id]['dest'][$did] = ['nombre' => $nom ?: 'Destinatario', 'creado' => date('c'), 'activo' => true, 'accesos' => 0, 'ultimo' => ''];
      elseif (!isset($d['sel'][$id]['dest'][$did])) return false;
      $d['sel'][$id]['dest'][$did]['hash'] = password_hash($cod, PASSWORD_DEFAULT);
      $d['sel'][$id]['dest'][$did]['activo'] = true;
      return true;
    }, ['fichas' => [], 'sel' => [], 'log' => []]);
    if ($ok) { $_SESSION['sel_codigo'] = [$id, $did, $cod]; nx_registro($u, 'código de selección emitido ' . $id . '/' . $did); }
    header('Location: selecciones.php?s=' . rawurlencode($id), true, 303); exit;
  }
  if ($acc === 'estado_dest' && $id !== '') {
    $did = nx_post('did', 20);
    nx_modificar('selecciones', function (&$d) use ($id, $did) { if (isset($d['sel'][$id]['dest'][$did])) $d['sel'][$id]['dest'][$did]['activo'] = !$d['sel'][$id]['dest'][$did]['activo']; }, ['fichas' => [], 'sel' => [], 'log' => []]);
    header('Location: selecciones.php?s=' . rawurlencode($id), true, 303); exit;
  }
  if ($acc === 'guardar_ficha') {
    $pid = nx_post('pid', 20);
    if (isset($P[$pid])) {
      $f = ['prep' => !empty($_POST['prep']), 'auto' => !empty($_POST['auto']), 'actualizada' => date('c')];
      foreach (array_keys(SEL_LANGS) as $l) {
        $f[$l] = ['sector' => nx_post("sector_$l", 120), 'tit' => nx_post("tit_$l", 200), 'hl' => sel_lineas(nx_post("hl_$l", 3000)),
          'cf' => sel_pares(nx_post("cf_$l", 2000)), 'st' => sel_pares(nx_post("st_$l", 2000), true), 'busca' => nx_post("busca_$l", 200), 'sig' => nx_post("sig_$l", 300)];
      }
      nx_modificar('selecciones', function (&$d) use ($pid, $f) { $d['fichas'][$pid] = $f; }, ['fichas' => [], 'sel' => [], 'log' => []]);
      nx_registro($u, 'ficha privada guardada ' . $pid);
      header('Location: selecciones.php?ficha=' . rawurlencode($pid) . '&ok=ficha', true, 303); exit;
    }
  }
}

$D = nx_leer('selecciones', ['fichas' => [], 'sel' => [], 'log' => []]) + ['fichas' => [], 'sel' => [], 'log' => []];
$vs = isset($_GET['s']) ? (string) $_GET['s'] : '';
$vf = isset($_GET['ficha']) ? (string) $_GET['ficha'] : '';
$okMsg = ['creada' => 'Selección creada. Añada ahora a quién se la envía: cada destinatario recibe su propio código.', 'guardada' => 'Cambios guardados.', 'ficha' => 'Ficha privada guardada. Se actualiza en todas las selecciones que incluyen el proyecto.'][$_GET['ok'] ?? ''] ?? '';
$codigo = $_SESSION['sel_codigo'] ?? null; unset($_SESSION['sel_codigo']);

nx_cabecera('Selecciones privadas', $u);
?>
<style>
.sp-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:6px 16px}
.sp-grid label{display:flex;gap:8px;align-items:flex-start;font-size:14px}
.sp-tbl{width:100%;border-collapse:collapse;font-size:14px}.sp-tbl th,.sp-tbl td{text-align:left;padding:8px 6px;border-bottom:1px solid #E3EEF8;vertical-align:top}
.sp-code{font-family:ui-monospace,Menlo,monospace;font-size:22px;letter-spacing:.08em;background:#fff;border:1px dashed #4A86C5;padding:10px 14px;display:inline-block;user-select:all}
.sp-url{font-family:ui-monospace,Menlo,monospace;font-size:13px;word-break:break-all;user-select:all}
.sp-langs{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}.sp-langs textarea{min-height:110px}
.sp-muted{color:#7F93A8;font-size:13px}
@media (max-width:900px){.sp-langs{grid-template-columns:1fr}}
</style>
<section class="section section--hormigon ap-top"><div class="wrap stack" style="gap:28px">
<div class="stack" style="gap:8px"><p class="eyebrow">Solo administradores · <a href="admin.php">← Administración</a></p><h1 class="h-section">Selecciones privadas</h1>
<p class="ap-text">Enlaces privados con una selección de proyectos para un cliente concreto. Cada destinatario tiene su propio código; puede anularlo sin afectar a los demás. La página muestra «Preparado para: …» y registra cada acceso.</p></div>
<?php if ($okMsg): ?><p class="alert" role="status"><?= e($okMsg) ?></p><?php endif; ?>

<?php if ($vf !== '' && isset($P[$vf])):
  $f = $D['fichas'][$vf] ?? ['prep' => false, 'auto' => true];
  $pp = $P[$vf];
?>
  <p><a href="selecciones.php">← Todas las selecciones</a> · <a href="admin.php?p=<?= e(rawurlencode($vf)) ?>">Abrir el proyecto</a></p>
  <h2 class="h-sub">Ficha privada · <?= e($vf) ?> · <?= e($pp['nombre'] ?? '') ?></h2>
  <p class="small">Se escribe una vez y se usa en todas las selecciones. No ponga nombres, direcciones ni datos que identifiquen al titular sin su carta de autorización firmada. Cifras: una por línea, «Etiqueta | Valor». Estado: una por línea, «Texto | recibido, pendiente o en curso». Si marca «Añadir lo que falta», se suman solos los documentos pendientes del proyecto.</p>
  <form class="form" method="post" action="selecciones.php">
    <?= nx_csrf_campo() ?><input type="hidden" name="accion" value="guardar_ficha"><input type="hidden" name="pid" value="<?= e($vf) ?>">
    <p><label><input type="checkbox" name="prep" value="1"<?= !empty($f['prep']) ? ' checked' : '' ?>> Ficha en preparación (solo se muestra sector y título)</label>
    &nbsp; <label><input type="checkbox" name="auto" value="1"<?= ($f['auto'] ?? true) ? ' checked' : '' ?>> Añadir lo que falta del proyecto como pendiente</label></p>
    <div class="sp-langs">
    <?php foreach (SEL_LANGS as $l => $ln): $x = $f[$l] ?? []; ?>
      <fieldset><legend><?= e($ln) ?></legend>
        <div class="field"><label>Sector y zona</label><input name="sector_<?= $l ?>" value="<?= e($x['sector'] ?? '') ?>"></div>
        <div class="field"><label>Título</label><input name="tit_<?= $l ?>" value="<?= e($x['tit'] ?? '') ?>"></div>
        <div class="field"><label>Puntos clave (uno por línea)</label><textarea name="hl_<?= $l ?>"><?= e(implode("\n", $x['hl'] ?? [])) ?></textarea></div>
        <div class="field"><label>Cifras (Etiqueta | Valor)</label><textarea name="cf_<?= $l ?>"><?= e(sel_txt_pares($x['cf'] ?? [])) ?></textarea></div>
        <div class="field"><label>Estado de la información</label><textarea name="st_<?= $l ?>"><?= e(sel_txt_pares($x['st'] ?? [], true)) ?></textarea></div>
        <div class="field"><label>Se busca</label><input name="busca_<?= $l ?>" value="<?= e($x['busca'] ?? '') ?>"></div>
        <div class="field"><label>Siguiente paso</label><input name="sig_<?= $l ?>" value="<?= e($x['sig'] ?? '') ?>"></div>
      </fieldset>
    <?php endforeach; ?>
    </div>
    <div class="form-actions"><button class="btn btn--dark" type="submit">Guardar ficha privada</button></div>
  </form>

<?php elseif ($vs !== '' && isset($D['sel'][$vs])):
  $s = $D['sel'][$vs];
  $cad = ($s['caduca'] ?? '') !== '' && $s['caduca'] < date('Y-m-d');
  $logs = array_reverse(array_values(array_filter($D['log'], function ($r) use ($vs) { return ($r['sel'] ?? '') === $vs; })));
?>
  <p><a href="selecciones.php">← Todas las selecciones</a></p>
  <h2 class="h-sub"><?= e($s['nombre']) ?><?= !$s['activa'] ? ' · ANULADA' : ($cad ? ' · CADUCADA' : '') ?></h2>
  <p><b>Enlace:</b> <span class="sp-url"><?= e(sel_url($vs)) ?></span><br><span class="sp-muted">Para fijar el idioma, añada &amp;lang=en, &amp;lang=es o &amp;lang=pt al final.</span></p>
<?php $spTx = [
  'es' => "Le comparto una selección privada de oportunidades preparada por NEXBISSA:\n" . sel_url($vs) . "&lang=es\n\nLe envío el código de acceso por separado.",
  'pt' => "Compartilho uma seleção privada de oportunidades preparada pela NEXBISSA:\n" . sel_url($vs) . "&lang=pt\n\nEnvio o código de acesso separadamente.",
  'en' => "Please find a private selection of opportunities prepared by NEXBISSA:\n" . sel_url($vs) . "&lang=en\n\nI will send you the access code separately."][$s['lang'] ?? 'en'] ?? ''; ?>
  <div class="sp-share" style="display:flex;flex-wrap:wrap;gap:8px;align-items:flex-start">
  <a class="btn btn--small" href="https://wa.me/?text=<?= e(rawurlencode($spTx)) ?>" target="_blank" rel="noopener">Compartir por WhatsApp</a>
  <a class="btn btn--small" href="mailto:?subject=<?= e(rawurlencode('NEXBISSA · ' . $s['nombre'])) ?>&amp;body=<?= e(rawurlencode($spTx)) ?>">Por correo</a>
  <details><summary class="btn btn--small">Copiar mensaje</summary><textarea readonly rows="5" style="width:min(520px,90vw);margin-top:6px"><?= e($spTx) ?></textarea></details>
  </div><p class="sp-muted">El mensaje lleva solo el enlace, en el idioma por defecto de la selección. El código se envía aparte.</p>
  <?php if ($codigo && $codigo[0] === $vs): ?>
    <div class="alert" role="status"><p><b>Código para <?= e($s['dest'][$codigo[1]]['nombre'] ?? '') ?></b> (cópielo ahora: no se vuelve a mostrar)</p><p class="sp-code"><?= e($codigo[2]) ?></p><p class="small">Envíe el enlace y el código por canales separados.</p></div>
  <?php endif; ?>
  <h3 class="h-sub" style="font-size:20px">Destinatarios</h3>
  <?php if (empty($s['dest'])): ?><p class="small">Todavía no hay destinatarios. Añada al menos uno para obtener su código.</p><?php else: ?>
  <table class="sp-tbl"><thead><tr><th>Nombre</th><th>Estado</th><th>Accesos</th><th>Último acceso</th><th></th></tr></thead><tbody>
  <?php foreach ($s['dest'] as $did => $d): ?>
    <tr><td><?= e($d['nombre']) ?></td><td><?= !empty($d['activo']) ? 'activo' : 'anulado' ?></td><td><?= (int) ($d['accesos'] ?? 0) ?></td><td><?= e(nx_fecha($d['ultimo'] ?? '')) ?></td>
    <td><form method="post" action="selecciones.php" style="display:inline"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="nuevo_codigo"><input type="hidden" name="id" value="<?= e($vs) ?>"><input type="hidden" name="did" value="<?= e($did) ?>"><button class="btn btn--small" type="submit">Nuevo código</button></form>
    <form method="post" action="selecciones.php" style="display:inline"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="estado_dest"><input type="hidden" name="id" value="<?= e($vs) ?>"><input type="hidden" name="did" value="<?= e($did) ?>"><button class="btn btn--small" type="submit"><?= !empty($d['activo']) ? 'Anular' : 'Reactivar' ?></button></form></td></tr>
  <?php endforeach; ?></tbody></table><?php endif; ?>
  <form class="form" method="post" action="selecciones.php" style="max-width:520px"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="add_dest"><input type="hidden" name="id" value="<?= e($vs) ?>">
    <div class="field"><label for="dnombre">Añadir destinatario (nombre y, si quiere, empresa)</label><input id="dnombre" name="dnombre" required maxlength="120"></div>
    <div class="form-actions"><button class="btn btn--dark" type="submit">Añadir y generar código</button></div></form>

  <h3 class="h-sub" style="font-size:20px">Configuración</h3>
  <form class="form" method="post" action="selecciones.php"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="guardar_sel"><input type="hidden" name="id" value="<?= e($vs) ?>">
    <div class="fields"><div class="field"><label>Nombre (se muestra como «Preparado para»)</label><input name="nombre" value="<?= e($s['nombre']) ?>" maxlength="120"></div>
    <div class="field"><label>Caduca el</label><input type="date" name="caduca" value="<?= e($s['caduca'] ?? '') ?>"></div>
    <div class="field"><label>Idioma por defecto</label><select name="lang"><?php foreach (SEL_LANGS as $l => $ln): ?><option value="<?= $l ?>"<?= ($s['lang'] ?? 'en') === $l ? ' selected' : '' ?>><?= e($ln) ?></option><?php endforeach; ?></select></div></div>
    <div class="field"><label>Nota interna (no la ve el cliente)</label><input name="nota" value="<?= e($s['nota'] ?? '') ?>" maxlength="400"></div>
    <fieldset><legend>Proyectos incluidos (en este orden)</legend><div class="sp-grid">
    <?php foreach ($P as $pid => $pp): ?><label><input type="checkbox" name="proyectos[]" value="<?= e($pid) ?>"<?= in_array($pid, $s['proyectos'], true) ? ' checked' : '' ?>><span><?= e($pid) ?> · <?= e($pp['nombre'] ?? '') ?><?= isset($D['fichas'][$pid]) ? '' : ' <em class="sp-muted">(sin ficha privada)</em>' ?></span></label><?php endforeach; ?>
    </div></fieldset>
    <p><label><input type="checkbox" name="activa" value="1"<?= $s['activa'] ? ' checked' : '' ?>> Selección activa</label></p>
    <div class="form-actions"><button class="btn btn--dark" type="submit">Guardar cambios</button></div></form>

  <h3 class="h-sub" style="font-size:20px">Actividad</h3>
  <?php if (!$logs): ?><p class="small">Sin accesos todavía.</p><?php else: ?>
  <table class="sp-tbl"><thead><tr><th>Fecha</th><th>Quién</th><th>Qué</th></tr></thead><tbody>
  <?php foreach (array_slice($logs, 0, 100) as $r): ?><tr><td><?= e(date('d/m/Y H:i', strtotime($r['t']))) ?></td><td><?= e($s['dest'][$r['did']]['nombre'] ?? $r['did']) ?></td><td><?= $r['ev'] === 'interes' ? '<b>Pide más información</b> · ' . e($r['p'] ?? '') : 'Abre la selección' ?></td></tr><?php endforeach; ?>
  </tbody></table><?php endif; ?>

<?php else: ?>
  <h2 class="h-sub">Selecciones</h2>
  <?php if (!$D['sel']): ?><p class="small">Todavía no hay selecciones.</p><?php else: ?>
  <table class="sp-tbl"><thead><tr><th>Para</th><th>Proyectos</th><th>Destinatarios</th><th>Caduca</th><th>Pide info</th><th>Estado</th></tr></thead><tbody>
  <?php foreach (array_reverse($D['sel'], true) as $sid => $s):
    $nInt = count(array_filter($D['log'], function ($r) use ($sid) { return ($r['sel'] ?? '') === $sid && $r['ev'] === 'interes'; })); ?>
    <tr><td><a href="selecciones.php?s=<?= e(rawurlencode($sid)) ?>"><?= e($s['nombre']) ?></a></td><td><?= count($s['proyectos']) ?></td><td><?= count($s['dest']) ?></td><td><?= e($s['caduca'] ?? '') ?></td><td><?= $nInt ?: '—' ?></td>
    <td><?= !$s['activa'] ? 'anulada' : (($s['caduca'] ?? '') < date('Y-m-d') ? 'caducada' : 'activa') ?></td></tr>
  <?php endforeach; ?></tbody></table><?php endif; ?>

  <h3 class="h-sub" style="font-size:20px">Nueva selección</h3>
  <form class="form" method="post" action="selecciones.php"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="crear_sel">
    <div class="fields"><div class="field"><label for="nombre">Para quién (se muestra como «Preparado para»)</label><input id="nombre" name="nombre" required maxlength="120" placeholder="Ej.: Fox Paine · Miami"></div>
    <div class="field"><label>Caduca el</label><input type="date" name="caduca" value="<?= e(date('Y-m-d', strtotime('+45 days'))) ?>"></div>
    <div class="field"><label>Idioma por defecto</label><select name="lang"><?php foreach (SEL_LANGS as $l => $ln): ?><option value="<?= $l ?>"<?= $l === 'en' ? ' selected' : '' ?>><?= e($ln) ?></option><?php endforeach; ?></select></div></div>
    <div class="field"><label>Nota interna (no la ve el cliente)</label><input name="nota" maxlength="400" placeholder="Ej.: vía Jenny, reunión en Miami"></div>
    <fieldset><legend>Proyectos</legend><div class="sp-grid">
    <?php foreach ($P as $pid => $pp): ?><label><input type="checkbox" name="proyectos[]" value="<?= e($pid) ?>"><span><?= e($pid) ?> · <?= e($pp['nombre'] ?? '') ?><?= isset($D['fichas'][$pid]) ? '' : ' <em class="sp-muted">(sin ficha privada)</em>' ?></span></label><?php endforeach; ?>
    </div></fieldset>
    <div class="form-actions"><button class="btn btn--dark" type="submit">Crear selección</button></div></form>

  <h3 class="h-sub" style="font-size:20px">Fichas privadas por proyecto</h3>
  <table class="sp-tbl"><thead><tr><th>Proyecto</th><th>Ficha privada</th></tr></thead><tbody>
  <?php foreach ($P as $pid => $pp): $fx = $D['fichas'][$pid] ?? null; ?>
    <tr><td><?= e($pid) ?> · <?= e($pp['nombre'] ?? '') ?></td><td><a href="selecciones.php?ficha=<?= e(rawurlencode($pid)) ?>"><?= $fx ? (!empty($fx['prep']) ? 'En preparación · editar' : 'Editar') : 'Crear' ?></a></td></tr>
  <?php endforeach; ?></tbody></table>
<?php endif; ?>
</div></section>
<?php nx_pie();
