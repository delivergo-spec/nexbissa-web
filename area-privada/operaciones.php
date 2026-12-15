<?php
/* NEXBISSA — Operaciones (solo administración). v1.2 · 15/12/2026
 * Amplía cada expediente, sin tocar lo existente, con: naturaleza (inversión, operación comercial, alianza), subtipo, origen (demanda/oferta),
 * necesidades, ficha de commodity con estado de verificación y fuente por dato, entregas hijas (volumen, valor, honorario devengado/cobrado)
 * y un panel que separa el valor de las operaciones de los ingresos de NEXBISSA.
 * Datos: claves nuevas dentro de cada proyecto de area.json (nx_modificar). Lo que no tiene naturaleza se lee como «inversión». */
require __DIR__ . '/../privado/area/nucleo.php';
require __DIR__ . '/../privado/area/mercado.php';
$u = nx_exigir(true);

const OP_NAT = ['inversion' => 'Inversión', 'comercial' => 'Operación comercial', 'alianza' => 'Alianza estratégica'];
const OP_SUB = [
  'inversion' => ['adquisicion' => 'Adquisición', 'inversion' => 'Inversión o capital', 'financiacion' => 'Financiación'],
  'comercial' => ['puntual' => 'Compraventa puntual', 'recurrente' => 'Suministro recurrente', 'distribucion' => 'Distribución', 'servicios' => 'Contratación de servicios'],
  'alianza' => ['jv' => 'Joint venture', 'representacion' => 'Representación comercial', 'expansion' => 'Expansión o mercado', 'tecnologia' => 'Transferencia tecnológica'],
];
const OP_ORIGEN = ['demanda' => 'Demanda (hay comprador)', 'oferta' => 'Oferta (hay producto o vendedor)', 'proyecto' => 'Proyecto (busca capital o socio)'];
const OP_NEC = ['capital' => 'Capital', 'comprador' => 'Comprador', 'proveedor' => 'Proveedor', 'trader' => 'Trader', 'operador' => 'Operador técnico',
  'fin_comercial' => 'Financiación comercial', 'transporte' => 'Transporte', 'almacenamiento' => 'Almacenamiento', 'distribucion' => 'Distribución',
  'socio' => 'Socio estratégico', 'tecnico' => 'Conocimiento técnico', 'mercado' => 'Acceso a mercado'];
const OP_EST = ['pendiente' => 'Pendiente', 'declarado' => 'Declarado', 'documentado' => 'Documentado', 'verificado' => 'Verificado', 'contradictorio' => 'Contradictorio', 'caducado' => 'Caducado'];
const OP_CAMPOS = ['producto' => 'Producto', 'especificacion' => 'Especificación o norma', 'calidad' => 'Calidad o pureza', 'cantidad' => 'Cantidad por entrega',
  'unidad' => 'Unidad (t, m³, bbl)', 'tolerancia' => 'Tolerancia', 'frecuencia' => 'Frecuencia y duración', 'pais_origen' => 'País de origen',
  'productor' => 'Productor o titular del producto', 'puerto_carga' => 'Puerto o terminal de carga', 'puerto_descarga' => 'Puerto o terminal de entrega',
  'incoterm' => 'Incoterm y versión', 'precio' => 'Precio o fórmula (índice ± diferencial)', 'moneda' => 'Moneda', 'pago' => 'Forma de pago',
  'inspeccion' => 'Inspección y certificados', 'permisos' => 'Permisos y habilitaciones', 'restricciones' => 'Restricciones y sanciones', 'validez' => 'Validez de la oferta o demanda'];
const OP_ENT_EST = ['prevista' => 'Prevista', 'contratada' => 'Contratada', 'entregada' => 'Entregada', 'devengado' => 'Honorario devengado', 'cobrado' => 'Honorario cobrado', 'incidencia' => 'Incidencia'];

function op_num($s) { $s = str_replace([' ', '.'], '', (string) $s); $s = str_replace(',', '.', $s); return is_numeric($s) ? (float) $s : 0.0; }
function op_fmt($n) { return number_format((float) $n, 0, ',', '.'); }
function op_nat($p) { return $p['naturaleza'] ?? 'inversion'; }
/* Solicitud de ofertas: cada cotización se lleva a la misma base (precio + ajuste de flete/Incoterm + ajuste de calidad) y se compara con la referencia.
 * Si la operación nace de una demanda (busca proveedor), mejor = más barato; si nace de una oferta (busca comprador), mejor = más caro. */
function op_eval(array $p, array $q) {
  $r = $p['rfq'] ?? []; $ref = op_num($r['ref_precio'] ?? ''); $base = op_num($q['precio']) + op_num($q['aj_flete']) + op_num($q['aj_calidad']);
  if ($ref <= 0 || op_num($q['precio']) <= 0) return ['base' => $base, 'dif' => null, 'pct' => null, 'sem' => 'sin_ref'];
  $compra = ($p['origen_op'] ?? 'demanda') !== 'oferta';
  $dif = $base - $ref; $ventaja = $compra ? -$dif : $dif; $pct = $ventaja / $ref * 100;
  $um = (float) ($r['umbral_m'] ?? 1) ?: 1; $us = (float) ($r['umbral_s'] ?? 8) ?: 8;
  $sem = $pct > $us ? 'sospechoso' : ($pct > 0 ? 'competitivo' : ($pct >= -$um ? 'mercado' : 'fuera'));
  return ['base' => $base, 'dif' => $dif, 'pct' => $pct, 'sem' => $sem];
}
const OP_SEM = ['competitivo' => ['Competitivo', 'verificado'], 'mercado' => ['En mercado', 'documentado'], 'fuera' => ['Fuera de mercado', 'caducado'], 'sospechoso' => ['Sospechoso: demasiado bueno', 'contradictorio'], 'sin_ref' => ['Sin referencia', 'pendiente']];

$a = nx_area();
$P = $a['proyectos'];
$EQ = $a['equipo'] ?? [];
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && nx_csrf_ok()) {
  $acc = nx_post('accion', 30);
  $pid = nx_post('pid', 20);
  if ($acc === 'nueva') {
    $nat = isset(OP_NAT[nx_post('naturaleza', 20)]) ? nx_post('naturaleza', 20) : 'comercial';
    $sec = nx_post('sector', 40);
    $nombre = nx_post('nombre', 160);
    if ($nombre === '' || !isset(NX_SECTORES[$sec])) { $err = 'Indique un nombre y un sector.'; }
    else {
      $ref = nx_modificar('area', function (&$d) use ($nat, $sec, $nombre, $u) {
        $ref = nx_nueva_ref($d);
        $orig = nx_post('originador', 20);
        $d['proyectos'][$ref] = ['nombre' => $nombre, 'promotor' => 'Por confirmar', 'sector' => $sec, 'pais' => nx_post('pais', 60) ?: 'Por confirmar',
          'resumen' => nx_post('resumen', 3000), 'pasos' => "Verificar identidad y sanciones de la contraparte\nObtener los datos pendientes de la ficha\nFirmar NDA-IN y acuerdo de honorarios con quien paga\nObtener autorización para presentar en anónimo",
          'responsable' => '', 'titulo_anonimo' => '', 'resumen_anonimo' => '', 'rango' => '', 'busca' => [], 'publicar' => false, 'fase_escaparate' => '',
          'originador' => isset($d['equipo'][$orig]) ? $orig : '', 'equipo_proyecto' => [], 'etapa' => 'IDEA', 'documentos' => [],
          'historial' => [['fecha' => date('Y-m-d'), 'de' => '', 'a' => 'IDEA', 'motivo' => 'Alta del expediente desde Operaciones (' . (OP_NAT[$nat]) . ')', 'ref' => '', 'por' => $u]],
          'actualizado' => date('Y-m-d'), 'naturaleza' => $nat, 'subtipo' => '', 'origen_op' => '', 'necesidades' => [], 'commodity' => [], 'entregas' => []];
        return $ref;
      }, []);
      nx_registro($u, 'operación creada ' . $ref);
      header('Location: operaciones.php?p=' . rawurlencode($ref) . '&ok=1', true, 303); exit;
    }
  }
  if ($acc === 'guardar' && isset($P[$pid])) {
    nx_modificar('area', function (&$d) use ($pid, $u) {
      if (!isset($d['proyectos'][$pid])) return;
      $p = &$d['proyectos'][$pid];
      $nat = isset(OP_NAT[nx_post('naturaleza', 20)]) ? nx_post('naturaleza', 20) : ($p['naturaleza'] ?? 'inversion');
      $p['naturaleza'] = $nat;
      $p['subtipo'] = isset(OP_SUB[$nat][nx_post('subtipo', 20)]) ? nx_post('subtipo', 20) : '';
      $p['origen_op'] = isset(OP_ORIGEN[nx_post('origen_op', 20)]) ? nx_post('origen_op', 20) : '';
      $p['necesidades'] = array_values(array_intersect(array_keys(OP_NEC), (array) ($_POST['necesidades'] ?? [])));
      $p['honorario_previsto'] = nx_post('honorario_previsto', 300);
      $c = $p['commodity'] ?? [];
      foreach (OP_CAMPOS as $k => $lab) {
        $v = nx_post("c_{$k}_v", 300); $e = nx_post("c_{$k}_e", 20); $f = nx_post("c_{$k}_f", 200);
        $e = isset(OP_EST[$e]) ? $e : 'pendiente';
        if ($v === '' && $f === '' && $e === 'pendiente') { unset($c[$k]); continue; }
        $prev = $c[$k] ?? [];
        $cambia = ($prev['v'] ?? '') !== $v || ($prev['e'] ?? '') !== $e || ($prev['f'] ?? '') !== $f;
        $c[$k] = ['v' => $v, 'e' => $e, 'f' => $f, 'd' => $cambia ? date('Y-m-d') : ($prev['d'] ?? date('Y-m-d')), 'por' => $cambia ? $u : ($prev['por'] ?? $u)];
      }
      $p['commodity'] = $c;
      $p['actualizado'] = date('Y-m-d');
    }, []);
    nx_registro($u, 'operación actualizada ' . $pid);
    header('Location: operaciones.php?p=' . rawurlencode($pid) . '&ok=2', true, 303); exit;
  }
  if ($acc === 'rfq' && isset($P[$pid])) {
    $R = ['ref_nombre' => nx_post('ref_nombre', 80), 'ref_precio' => nx_post('ref_precio', 30),
      'ref_fecha' => preg_match('/^\d{4}-\d{2}-\d{2}$/', nx_post('ref_fecha', 10)) ? nx_post('ref_fecha', 10) : '', 'ref_fuente' => nx_post('ref_fuente', 200),
      'unidad' => nx_post('unidad', 20) ?: 'USD/bbl', 'volumen' => nx_post('volumen', 30), 'hon_unidad' => nx_post('hon_unidad', 30),
      'umbral_m' => nx_post('umbral_m', 6) ?: '1', 'umbral_s' => nx_post('umbral_s', 6) ?: '8', 'estado' => nx_post('rfq_estado', 20) ?: 'abierta',
      'ref_serie' => isset(NX_MERCADO[nx_post('ref_serie', 20)]) ? nx_post('ref_serie', 20) : '', 'ref_dias' => in_array(nx_post('ref_dias', 3), ['1', '5', '10', '20'], true) ? nx_post('ref_dias', 3) : '5'];
    $avisoRef = '';
    if ($R['ref_serie'] !== '') {
      // La referencia se calcula sola: promedio de las últimas N observaciones hasta la fecha indicada (o las más recientes).
      $c = NX_MERCADO[$R['ref_serie']]; nx_mercado_actualizar($R['ref_serie']);
      $v = nx_mercado_valor($R['ref_serie'], $R['ref_fecha'], $c[4] === 'm' ? 1 : (int) $R['ref_dias']);
      if ($v) {
        $f = 1.0; $un = $c[3];
        if (!empty($c[7]) && $R['unidad'] === $c[7][0]) { $f = $c[7][1]; $un = $c[7][0]; }
        if ($R['unidad'] !== $un) $R['unidad'] = $un;
        $R['ref_precio'] = number_format($v['valor'] * $f, 2, ',', '.');
        $R['ref_nombre'] = $c[0];
        $R['ref_fuente'] = $c[5] . ($c[1] === 'FRED' ? ' (serie ' . $c[2] . ')' : ', registro manual') . ' · ' . ($v['n'] > 1 ? 'promedio de ' . $v['n'] . ' datos del ' . nx_fecha($v['desde']) . ' al ' . nx_fecha($v['hasta']) : 'dato del ' . nx_fecha($v['hasta'])) . ($f !== 1.0 ? ' · ' . $c[7][2] : '');
        if ($R['ref_fecha'] === '') $R['ref_fecha'] = $v['hasta'];
      } else $avisoRef = '&aviso=1';
    }
    nx_modificar('area', function (&$d) use ($pid, $R) {
      if (!isset($d['proyectos'][$pid])) return;
      $d['proyectos'][$pid]['rfq'] = $R;
      $d['proyectos'][$pid]['actualizado'] = date('Y-m-d');
    }, []);
    header('Location: operaciones.php?p=' . rawurlencode($pid) . '&ok=4' . $avisoRef . '#ofertas', true, 303); exit;
  }
  if ($acc === 'cotizacion' && isset($P[$pid])) {
    nx_modificar('area', function (&$d) use ($pid, $u) {
      if (!isset($d['proyectos'][$pid])) return;
      $i = nx_post('i', 6);
      if (nx_post('borrar', 1) === '1' && ctype_digit($i)) { array_splice($d['proyectos'][$pid]['cotizaciones'], (int) $i, 1); return; }
      $q = ['contraparte' => nx_post('q_contraparte', 120), 'verificada' => nx_post('q_verificada', 1) === '1', 'precio' => nx_post('q_precio', 30), 'formula' => nx_post('q_formula', 200),
        'incoterm' => nx_post('q_incoterm', 60), 'aj_flete' => nx_post('q_aj_flete', 30), 'aj_calidad' => nx_post('q_aj_calidad', 30), 'volumen' => nx_post('q_volumen', 30),
        'validez' => preg_match('/^\d{4}-\d{2}-\d{2}$/', nx_post('q_validez', 10)) ? nx_post('q_validez', 10) : '', 'nota' => nx_post('q_nota', 300), 'fecha' => date('c'), 'por' => $u];
      if ($i !== '' && ctype_digit($i) && isset($d['proyectos'][$pid]['cotizaciones'][(int) $i])) $d['proyectos'][$pid]['cotizaciones'][(int) $i] = $q;
      else $d['proyectos'][$pid]['cotizaciones'][] = $q;
      $d['proyectos'][$pid]['actualizado'] = date('Y-m-d');
    }, []);
    nx_registro($u, 'cotización registrada en ' . $pid);
    header('Location: operaciones.php?p=' . rawurlencode($pid) . '&ok=5#ofertas', true, 303); exit;
  }
  if ($acc === 'entrega' && isset($P[$pid])) {
    nx_modificar('area', function (&$d) use ($pid, $u) {
      if (!isset($d['proyectos'][$pid])) return;
      $i = nx_post('i', 6);
      $e = ['ref' => nx_post('e_ref', 60), 'fecha' => preg_match('/^\d{4}-\d{2}-\d{2}$/', nx_post('e_fecha', 10)) ? nx_post('e_fecha', 10) : '',
        'volumen' => nx_post('e_volumen', 40), 'unidad' => nx_post('e_unidad', 20), 'valor' => nx_post('e_valor', 40), 'honorario' => nx_post('e_honorario', 40),
        'estado' => isset(OP_ENT_EST[nx_post('e_estado', 20)]) ? nx_post('e_estado', 20) : 'prevista', 'nota' => nx_post('e_nota', 300), 'por' => $u, 'fecha_reg' => date('c')];
      if ($i !== '' && ctype_digit($i) && isset($d['proyectos'][$pid]['entregas'][(int) $i])) $d['proyectos'][$pid]['entregas'][(int) $i] = $e;
      else $d['proyectos'][$pid]['entregas'][] = $e;
      $d['proyectos'][$pid]['actualizado'] = date('Y-m-d');
    }, []);
    nx_registro($u, 'entrega registrada en ' . $pid);
    header('Location: operaciones.php?p=' . rawurlencode($pid) . '&ok=3#entregas', true, 303); exit;
  }
}

$a = nx_area(); $P = $a['proyectos'];
$vp = isset($_GET['p']) ? (string) $_GET['p'] : '';
$okMsg = ['1' => 'Operación creada. Complete la ficha.', '2' => 'Cambios guardados.', '3' => 'Entrega guardada.', '4' => 'Referencia de mercado guardada.', '5' => 'Oferta guardada.'][$_GET['ok'] ?? ''] ?? '';

/* Panel */
$tot = ['n' => [], 'ver' => 0, 'pend' => 0, 'valor' => 0, 'hon_prev' => 0, 'hon_dev' => 0, 'hon_cob' => 0, 'rec' => 0];
foreach ($P as $id => $p) {
  $n = op_nat($p); $tot['n'][$n] = ($tot['n'][$n] ?? 0) + 1;
  if (($p['subtipo'] ?? '') === 'recurrente') $tot['rec']++;
  foreach (($p['commodity'] ?? []) as $c) { if ($c['e'] === 'verificado') $tot['ver']++; if (in_array($c['e'], ['pendiente', 'contradictorio', 'caducado'], true)) $tot['pend']++; }
  foreach (($p['entregas'] ?? []) as $e) {
    $tot['valor'] += op_num($e['valor']);
    if ($e['estado'] === 'cobrado') { $tot['hon_cob'] += op_num($e['honorario']); $tot['hon_dev'] += op_num($e['honorario']); }
    elseif ($e['estado'] === 'devengado') $tot['hon_dev'] += op_num($e['honorario']);
    else $tot['hon_prev'] += op_num($e['honorario']);
  }
}

nx_cabecera('Operaciones', $u);
?>
<style>
.op-kpi{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:8px}
.op-kpi div{background:#fff;border:1px solid #E3EEF8;padding:12px 14px}.op-kpi span{display:block;font-size:12px;color:#5A6B7D}.op-kpi b{display:block;font-size:20px;margin-top:2px}
.op-tbl{width:100%;border-collapse:collapse;font-size:14px}.op-tbl th,.op-tbl td{text-align:left;padding:7px 6px;border-bottom:1px solid #E3EEF8;vertical-align:top}
.op-tbl input,.op-tbl select{width:100%;box-sizing:border-box;font-size:13px;padding:5px 6px}
.op-chip{font-size:11px;font-weight:600;letter-spacing:.04em;text-transform:uppercase;padding:2px 7px;border-radius:2px;white-space:nowrap}
.op-chip.verificado{background:#E6F2EA;color:#2E6B45}.op-chip.documentado{background:#E3EEF8;color:#2D5F93}.op-chip.declarado{background:#F2F4F7;color:#5A6B7D}
.op-chip.pendiente{background:#FFF3CD;color:#5C4400}.op-chip.contradictorio,.op-chip.caducado{background:#FBE7E7;color:#8A1F1F}
.op-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:6px 16px}.op-grid label{display:flex;gap:8px;font-size:14px}
.op-muted{color:#7F93A8;font-size:13px}
</style>
<section class="section section--hormigon ap-top"><div class="wrap stack" style="gap:28px">
<div class="stack" style="gap:8px"><p class="eyebrow">Solo administradores</p><h1 class="h-section">Operaciones</h1>
<p class="ap-text">Cada expediente con su naturaleza, lo que necesita, la ficha de producto con el estado de cada dato y sus entregas. El valor de las operaciones no es facturación de NEXBISSA: los ingresos son solo los honorarios.</p></div>
<?php if ($okMsg): ?><p class="alert" role="status"><?= e($okMsg) ?></p><?php endif; ?>
<?php if ($err): ?><p class="alert alert--stop" role="alert"><?= e($err) ?></p><?php endif; ?>
<?php if (isset($_GET['aviso'])): ?><p class="alert alert--stop" role="alert">La serie elegida todavía no tiene datos para esa fecha. Regístrelos en <a href="mercado.php">Mercado</a> o indique el precio a mano.</p><?php endif; ?>

<?php if ($vp !== '' && isset($P[$vp])):
  $p = $P[$vp]; $nat = op_nat($p); $c = $p['commodity'] ?? []; $ents = $p['entregas'] ?? [];
?>
  <p><a href="operaciones.php">← Todas las operaciones</a> · <a href="admin.php?p=<?= e(rawurlencode($vp)) ?>">Abrir el expediente</a> · <a href="selecciones.php?ficha=<?= e(rawurlencode($vp)) ?>">Ficha privada</a> · <a href="mercado.php">Mercado</a></p>
  <h2 class="h-sub"><?= e($vp) ?> · <?= e($p['nombre'] ?? '') ?></h2>
  <p class="op-muted">Etapa <?= e($p['etapa'] ?? '') ?> · <?= e(nx_sector($p['sector'] ?? '')) ?> · <?= e($p['pais'] ?? '') ?> · originador <?= e($EQ[$p['originador'] ?? '']['nombre'] ?? 'por confirmar') ?></p>
  <form class="form" method="post" action="operaciones.php"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="guardar"><input type="hidden" name="pid" value="<?= e($vp) ?>">
    <div class="fields">
      <div class="field"><label>Naturaleza</label><select name="naturaleza"><?php foreach (OP_NAT as $k => $l): ?><option value="<?= $k ?>"<?= $nat === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Subtipo</label><select name="subtipo"><option value="">—</option><?php foreach (OP_SUB as $nk => $subs) foreach ($subs as $k => $l): ?><option value="<?= $k ?>"<?= ($p['subtipo'] ?? '') === $k ? ' selected' : '' ?>><?= e(OP_NAT[$nk] . ' · ' . $l) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Origen</label><select name="origen_op"><option value="">—</option><?php foreach (OP_ORIGEN as $k => $l): ?><option value="<?= $k ?>"<?= ($p['origen_op'] ?? '') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    </div>
    <fieldset><legend>Qué necesita</legend><div class="op-grid"><?php foreach (OP_NEC as $k => $l): ?><label><input type="checkbox" name="necesidades[]" value="<?= $k ?>"<?= in_array($k, $p['necesidades'] ?? [], true) ? ' checked' : '' ?>> <?= e($l) ?></label><?php endforeach; ?></div></fieldset>
    <div class="field"><label>Honorario previsto (acuerdo, base y quién paga)</label><input name="honorario_previsto" value="<?= e($p['honorario_previsto'] ?? '') ?>" maxlength="300" placeholder="Ej.: USD por tonelada entregada, lo paga el proveedor"></div>
    <fieldset><legend>Ficha de producto · cada dato con su estado y su fuente</legend>
    <p class="op-muted">Solo «Verificado» cuenta como comprobado. Lo que dice una contraparte es «Declarado» hasta que se compruebe; un documento recibido sin comprobar es «Documentado».</p>
    <div style="overflow-x:auto"><table class="op-tbl"><thead><tr><th style="width:22%">Dato</th><th>Valor</th><th style="width:15%">Estado</th><th style="width:24%">Fuente</th></tr></thead><tbody>
    <?php foreach (OP_CAMPOS as $k => $lab): $x = $c[$k] ?? ['v' => '', 'e' => 'pendiente', 'f' => '']; ?>
      <tr><td><?= e($lab) ?><?php if (!empty($x['d'])): ?><br><span class="op-muted"><?= e(nx_fecha($x['d'])) ?></span><?php endif; ?></td>
      <td><input name="c_<?= $k ?>_v" value="<?= e($x['v']) ?>" maxlength="300"></td>
      <td><select name="c_<?= $k ?>_e"><?php foreach (OP_EST as $ek => $el): ?><option value="<?= $ek ?>"<?= $x['e'] === $ek ? ' selected' : '' ?>><?= e($el) ?></option><?php endforeach; ?></select></td>
      <td><input name="c_<?= $k ?>_f" value="<?= e($x['f']) ?>" maxlength="200" placeholder="Quién lo dice o qué documento"></td></tr>
    <?php endforeach; ?></tbody></table></div></fieldset>
    <div class="form-actions"><button class="btn btn--dark" type="submit">Guardar</button></div>
  </form>

  <h3 class="h-sub" id="ofertas" style="font-size:20px">Solicitud de ofertas y comparación con el mercado</h3>
  <?php $r = $p['rfq'] ?? []; $qs = $p['cotizaciones'] ?? []; $compra = ($p['origen_op'] ?? 'demanda') !== 'oferta'; ?>
  <p class="op-muted">El mejor precio sale de la competencia entre contrapartes verificadas, no de una promesa. Cada oferta se lleva a la misma base (precio + ajuste por flete o Incoterm + ajuste por calidad) y se compara con la referencia del día. Esta operación busca <?= $compra ? 'proveedor: gana el precio más bajo' : 'comprador: gana el precio más alto' ?>.</p>
  <form class="form" method="post" action="operaciones.php#ofertas"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="rfq"><input type="hidden" name="pid" value="<?= e($vp) ?>">
    <div class="fields"><div class="field"><label>Serie de <a href="mercado.php">Mercado</a> (calcula el precio sola)</label><select name="ref_serie"><option value="">— A mano —</option><?php $g = ''; foreach (NX_MERCADO as $k => $c): if ($c[6] !== $g) { echo ($g !== '' ? '</optgroup>' : '') . '<optgroup label="' . e($c[6]) . '">'; $g = $c[6]; } ?><option value="<?= e($k) ?>"<?= ($r['ref_serie'] ?? '') === $k ? ' selected' : '' ?>><?= e($c[0] . ' · ' . $c[3] . (!empty($c[7]) ? ' o ' . $c[7][0] : '') . ($c[1] === 'manual' ? ' (manual)' : '')) ?></option><?php endforeach; ?></optgroup></select></div>
    <div class="field"><label>Promedio de</label><select name="ref_dias"><?php foreach (['1' => 'Último dato', '5' => '5 datos', '10' => '10 datos', '20' => '20 datos'] as $k => $l): ?><option value="<?= $k ?>"<?= ($r['ref_dias'] ?? '5') === (string) $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div></div>
    <p class="op-muted">Con una serie elegida, el precio, el nombre y la fuente se rellenan solos al guardar: promedio de los datos hasta la fecha indicada (vacía = los más recientes). Para el diésel en USD/t, escriba «USD/t» en Unidad y se convierte.</p>
    <div class="fields"><div class="field"><label>Referencia de mercado</label><input name="ref_nombre" value="<?= e($r['ref_nombre'] ?? '') ?>" maxlength="80" placeholder="Ej.: Brent ICE, Platts ULSD 10 ppm CIF NWE"></div>
    <div class="field"><label>Precio de referencia</label><input name="ref_precio" value="<?= e($r['ref_precio'] ?? '') ?>" maxlength="30" placeholder="90,18"></div>
    <div class="field"><label>Unidad</label><input name="unidad" value="<?= e($r['unidad'] ?? 'USD/bbl') ?>" maxlength="20"></div>
    <div class="field"><label>Fecha</label><input type="date" name="ref_fecha" value="<?= e($r['ref_fecha'] ?? '') ?>"></div></div>
    <div class="fields"><div class="field"><label>Fuente de la referencia</label><input name="ref_fuente" value="<?= e($r['ref_fuente'] ?? '') ?>" maxlength="200" placeholder="Enlace o publicación"></div>
    <div class="field"><label>Volumen total solicitado</label><input name="volumen" value="<?= e($r['volumen'] ?? '') ?>" maxlength="30" placeholder="1.000.000"></div>
    <div class="field"><label>Honorario NEXBISSA por unidad</label><input name="hon_unidad" value="<?= e($r['hon_unidad'] ?? '') ?>" maxlength="30" placeholder="Según acuerdo"></div></div>
    <div class="fields"><div class="field"><label>Margen «en mercado» (±%)</label><input name="umbral_m" value="<?= e($r['umbral_m'] ?? '1') ?>" maxlength="6"></div>
    <div class="field"><label>Ventaja que se marca como sospechosa (%)</label><input name="umbral_s" value="<?= e($r['umbral_s'] ?? '8') ?>" maxlength="6"></div>
    <div class="field"><label>Estado de la solicitud</label><select name="rfq_estado"><?php foreach (['abierta' => 'Abierta', 'cerrada' => 'Cerrada, comparando', 'adjudicada' => 'Adjudicada', 'desierta' => 'Desierta'] as $k => $l): ?><option value="<?= $k ?>"<?= ($r['estado'] ?? 'abierta') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div></div>
    <div class="form-actions"><button class="btn btn--small" type="submit">Guardar referencia</button></div></form>
  <?php if ($qs): $vol = op_num($r['volumen'] ?? ''); $hon = op_num($r['hon_unidad'] ?? '');
    $ord = array_keys($qs); usort($ord, function ($x, $y) use ($qs, $p, $compra) { $ex = op_eval($p, $qs[$x]); $ey = op_eval($p, $qs[$y]);
      $gx = ($ex['sem'] === 'sospechoso' ? 2 : 0) + (empty($qs[$x]['verificada']) ? 1 : 0); $gy = ($ey['sem'] === 'sospechoso' ? 2 : 0) + (empty($qs[$y]['verificada']) ? 1 : 0);
      if ($gx !== $gy) return $gx <=> $gy; return $compra ? $ex['base'] <=> $ey['base'] : $ey['base'] <=> $ex['base']; }); ?>
  <div style="overflow-x:auto"><table class="op-tbl"><thead><tr><th>Contraparte</th><th>Precio · fórmula</th><th>Incoterm</th><th>Ajustes</th><th>Precio en la misma base</th><th>Frente a la referencia</th><th>Resultado</th><th>Valor total</th><th></th></tr></thead><tbody>
  <?php foreach ($ord as $k): $q = $qs[$k]; $ev = op_eval($p, $q); $sm = OP_SEM[$ev['sem']]; ?>
    <tr><td><?= e($q['contraparte']) ?><br><span class="op-chip <?= $q['verificada'] ? 'verificado' : 'pendiente' ?>"><?= $q['verificada'] ? 'Verificada' : 'Sin verificar' ?></span></td>
    <td><?= e($q['precio']) ?><?= $q['formula'] !== '' ? '<br><span class="op-muted">' . e($q['formula']) . '</span>' : '' ?></td><td><?= e($q['incoterm']) ?></td>
    <td class="op-muted">flete <?= e($q['aj_flete'] ?: '0') ?> · calidad <?= e($q['aj_calidad'] ?: '0') ?></td>
    <td><b><?= e(number_format($ev['base'], 2, ',', '.')) ?></b> <span class="op-muted"><?= e($r['unidad'] ?? '') ?></span></td>
    <td><?= $ev['dif'] === null ? '—' : e(($ev['dif'] >= 0 ? '+' : '') . number_format($ev['dif'], 2, ',', '.') . ' · ' . number_format(abs($ev['pct']), 1, ',', '.') . ($ev['pct'] >= 0 ? ' % mejor' : ' % peor') . ' que la referencia') ?></td>
    <td><span class="op-chip <?= $sm[1] ?>"><?= e($sm[0]) ?></span><?= !$q['verificada'] ? '<br><span class="op-muted">No elegible hasta verificar</span>' : '' ?></td>
    <td><?= $vol > 0 ? e(op_fmt($vol * $ev['base'])) . ($hon > 0 ? '<br><span class="op-muted">honorario ' . e(op_fmt($vol * $hon)) . '</span>' : '') : '—' ?></td>
    <td><form method="post" action="operaciones.php#ofertas"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="cotizacion"><input type="hidden" name="pid" value="<?= e($vp) ?>"><input type="hidden" name="i" value="<?= (int) $k ?>"><input type="hidden" name="borrar" value="1"><button class="btn btn--small" type="submit">Quitar</button></form></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <p class="op-muted">Orden: primero las verificadas y razonables, de mejor a peor; al final las sin verificar y las sospechosas. «Sospechoso» = mejor que el mercado en más del umbral: típico de ofertas falsas; no se presenta sin prueba de producto. Los valores totales son el tamaño de la operación, no ingresos de NEXBISSA.</p>
  <?php else: ?><p class="small">Todavía no hay ofertas.</p><?php endif; ?>
  <form class="form" method="post" action="operaciones.php#ofertas" style="max-width:900px"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="cotizacion"><input type="hidden" name="pid" value="<?= e($vp) ?>">
    <div class="fields"><div class="field"><label>Contraparte (nombre interno)</label><input name="q_contraparte" maxlength="120" required></div>
    <div class="field"><label>Precio (<?= e($r['unidad'] ?? 'USD/bbl') ?>)</label><input name="q_precio" maxlength="30"></div>
    <div class="field"><label>Fórmula, si la hay</label><input name="q_formula" maxlength="200" placeholder="Brent − 2,50"></div>
    <div class="field"><label>Incoterm y puerto</label><input name="q_incoterm" maxlength="60" placeholder="FOB José · CIF Algeciras"></div></div>
    <div class="fields"><div class="field"><label>Ajuste flete / Incoterm (+/−)</label><input name="q_aj_flete" maxlength="30" placeholder="Ej.: +3,20 para pasar FOB a CIF"></div>
    <div class="field"><label>Ajuste por calidad (+/−)</label><input name="q_aj_calidad" maxlength="30"></div>
    <div class="field"><label>Volumen ofertado</label><input name="q_volumen" maxlength="30"></div>
    <div class="field"><label>Válida hasta</label><input type="date" name="q_validez"></div></div>
    <p><label><input type="checkbox" name="q_verificada" value="1"> Contraparte verificada (identidad, sanciones y prueba de producto o de demanda)</label></p>
    <div class="field"><label>Nota</label><input name="q_nota" maxlength="300"></div>
    <div class="form-actions"><button class="btn btn--dark" type="submit">Añadir oferta</button></div></form>

  <h3 class="h-sub" id="entregas" style="font-size:20px">Entregas</h3>
  <p class="op-muted">Un contrato de suministro es un solo expediente; cada pedido o cargamento es una entrega aquí.</p>
  <?php if ($ents): $sv = 0; $sh = 0; ?>
  <div style="overflow-x:auto"><table class="op-tbl"><thead><tr><th>Ref.</th><th>Fecha</th><th>Volumen</th><th>Valor de la operación</th><th>Honorario NEXBISSA</th><th>Estado</th><th>Nota</th></tr></thead><tbody>
  <?php foreach ($ents as $en): $sv += op_num($en['valor']); $sh += op_num($en['honorario']); ?>
    <tr><td><?= e($en['ref']) ?></td><td><?= e(nx_fecha($en['fecha'])) ?></td><td><?= e($en['volumen'] . ' ' . $en['unidad']) ?></td><td><?= e($en['valor']) ?></td><td><?= e($en['honorario']) ?></td><td><?= e(OP_ENT_EST[$en['estado']] ?? $en['estado']) ?></td><td><?= e($en['nota']) ?></td></tr>
  <?php endforeach; ?>
    <tr><td colspan="3"><b>Total</b></td><td><b><?= op_fmt($sv) ?></b></td><td><b><?= op_fmt($sh) ?></b></td><td colspan="2"></td></tr>
  </tbody></table></div>
  <?php else: ?><p class="small">Todavía no hay entregas.</p><?php endif; ?>
  <form class="form" method="post" action="operaciones.php#entregas" style="max-width:860px"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="entrega"><input type="hidden" name="pid" value="<?= e($vp) ?>">
    <div class="fields"><div class="field"><label>Referencia</label><input name="e_ref" maxlength="60" placeholder="Ej.: Entrega 1 · enero"></div><div class="field"><label>Fecha</label><input type="date" name="e_fecha"></div>
    <div class="field"><label>Volumen</label><input name="e_volumen" maxlength="40"></div><div class="field"><label>Unidad</label><input name="e_unidad" maxlength="20" placeholder="t, m³, bbl"></div></div>
    <div class="fields"><div class="field"><label>Valor de la operación (USD)</label><input name="e_valor" maxlength="40"></div><div class="field"><label>Honorario NEXBISSA (USD)</label><input name="e_honorario" maxlength="40"></div>
    <div class="field"><label>Estado</label><select name="e_estado"><?php foreach (OP_ENT_EST as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div></div>
    <div class="field"><label>Nota</label><input name="e_nota" maxlength="300"></div>
    <div class="form-actions"><button class="btn btn--dark" type="submit">Añadir entrega</button></div></form>

<?php else: ?>
  <div class="op-kpi">
    <div><span>Inversión</span><b><?= (int) ($tot['n']['inversion'] ?? 0) ?></b></div>
    <div><span>Operación comercial</span><b><?= (int) ($tot['n']['comercial'] ?? 0) ?></b></div>
    <div><span>Alianza estratégica</span><b><?= (int) ($tot['n']['alianza'] ?? 0) ?></b></div>
    <div><span>Suministros recurrentes</span><b><?= (int) $tot['rec'] ?></b></div>
    <div><span>Datos verificados / por resolver</span><b><?= (int) $tot['ver'] ?> / <?= (int) $tot['pend'] ?></b></div>
    <div><span>Valor de operaciones registradas (USD)</span><b><?= op_fmt($tot['valor']) ?></b></div>
    <div><span>Honorarios previstos (USD)</span><b><?= op_fmt($tot['hon_prev']) ?></b></div>
    <div><span>Honorarios devengados / cobrados (USD)</span><b><?= op_fmt($tot['hon_dev']) ?> / <?= op_fmt($tot['hon_cob']) ?></b></div>
  </div>
  <p class="op-muted">Los honorarios previstos no son ingresos garantizados: solo cuentan los cobrados.</p>

  <p class="op-muted">Precios de referencia para comparar ofertas: <a href="mercado.php">Mercado</a>.</p>
  <h2 class="h-sub">Expedientes</h2>
  <div style="overflow-x:auto"><table class="op-tbl"><thead><tr><th>Código</th><th>Nombre</th><th>Naturaleza</th><th>Origen</th><th>Necesita</th><th>Datos</th><th>Entregas</th></tr></thead><tbody>
  <?php foreach ($P as $id => $p): $cc = $p['commodity'] ?? []; $nv = count(array_filter($cc, function ($x) { return $x['e'] === 'verificado'; })); ?>
    <tr><td><a href="operaciones.php?p=<?= e(rawurlencode($id)) ?>"><?= e($id) ?></a></td><td><?= e($p['nombre'] ?? '') ?></td><td><?= e(OP_NAT[op_nat($p)]) ?><?= !empty($p['subtipo']) ? '<br><span class="op-muted">' . e(OP_SUB[op_nat($p)][$p['subtipo']] ?? '') . '</span>' : '' ?></td>
    <td><?= e(explode(' (', OP_ORIGEN[$p['origen_op'] ?? ''] ?? '—')[0]) ?></td><td><?= e(implode(', ', array_map(function ($k) { return OP_NEC[$k] ?? $k; }, $p['necesidades'] ?? []))) ?: '—' ?></td>
    <td><?= $cc ? $nv . ' de ' . count($cc) . ' verificados' : '—' ?></td><td><?= count($p['entregas'] ?? []) ?: '—' ?></td></tr>
  <?php endforeach; ?></tbody></table></div>

  <h3 class="h-sub" style="font-size:20px">Nueva operación</h3>
  <form class="form" method="post" action="operaciones.php"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="nueva">
    <div class="fields"><div class="field"><label>Nombre interno</label><input name="nombre" required maxlength="160" placeholder="Ej.: Demanda de diésel EN590 · España"></div>
    <div class="field"><label>Naturaleza</label><select name="naturaleza"><?php foreach (OP_NAT as $k => $l): ?><option value="<?= $k ?>"<?= $k === 'comercial' ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div></div>
    <div class="fields"><div class="field"><label>Sector</label><select name="sector" required><option value="">—</option><?php foreach (NX_SECTORES as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>País</label><input name="pais" maxlength="60"></div>
    <div class="field"><label>Originador (equipo)</label><select name="originador"><option value="">Por confirmar</option><?php foreach ($EQ as $k => $o): ?><option value="<?= e($k) ?>"><?= e($o['nombre'] ?? $k) ?></option><?php endforeach; ?></select></div></div>
    <div class="field"><label>Resumen interno</label><textarea name="resumen" rows="3" maxlength="3000"></textarea></div>
    <div class="form-actions"><button class="btn btn--dark" type="submit">Crear operación</button></div></form>
<?php endif; ?>
</div></section>
<?php nx_pie();
