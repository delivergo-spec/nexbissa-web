<?php
/* NEXBISSA — de la Introducción al cobro, plazos y copias de seguridad.
 * Operación de cada proyecto ($p['operacion']):
 *   estado        negociacion · cerrada · caida
 *   fecha_cierre, valor, moneda, descripcion, entidad (GO2RING, S.L. o C.A.)
 *   honorarios[]  [parte, concepto, importe, vence]          lo que debe pagar cada parte según su Ficha (sin IVA)
 *   cobros[]      [id, fecha, parte, importe, factura]       cobros conciliados (sin IVA)
 *   costes[]      [concepto, importe, doc]                   costes de terceros aprobados (D6, cl. 3.2), p. ej. O3 de importe fijo
 *   reparto       [codigo|entidad => %]                       porcentajes de la Hoja de reparto (D6) firmada
 *   liquidado     [cobroId][codigo] => fecha                  pagos a cada persona del equipo (D6, cl. 5.2: 10 días hábiles)
 * La base de cada cobro es el importe cobrado menos los costes aprobados todavía no descontados (se descuentan de los
 * primeros cobros). Cada persona recibe su porcentaje de la base de cada cobro: no hay anticipos ni importes estimados. */

const NX_OP_ESTADOS = ['negociacion' => 'En negociación', 'cerrada' => 'Cerrada (Operación Cubierta firmada)', 'caida' => 'No se cerró'];
const NX_PROTECCION_MESES = 24;   // Acuerdo Marco, cl. 9.3; NDA-IN, cl. 4; D3 y D7, cl. 3
const NX_FICHA_MESES = 6;         // Ficha de encargo, apartado 6: duración por defecto, renovable

function nx_op(array $p) {
  return ($p['operacion'] ?? []) + ['estado' => '', 'fecha_cierre' => '', 'valor' => '', 'moneda' => 'EUR', 'descripcion' => '', 'entidad' => 'GO2RING, S.L.',
    'honorarios' => [], 'cobros' => [], 'costes' => [], 'reparto' => [], 'liquidado' => []];
}
function nx_dinero($n, $mon = 'EUR') { return number_format((float) $n, 2, ',', '.') . ' ' . $mon; }
/* Fecha de cada Introducción del proyecto (interesados en estado «abierto»). */
function nx_introducciones($id, array $a) {
  $r = [];
  foreach ($a['intereses'] as $iid => $i) {
    if ($i['proyecto'] !== $id || nx_interes_norm($i['estado']) !== 'abierto') continue;
    $f = '';
    foreach ($i['historial'] ?? [] as $h) if (($h[1] ?? '') === 'abierto') $f = substr($h[0], 0, 10);
    $r[$iid] = ['entidad' => $i['entidad'], 'fecha' => $f ?: substr($i['fecha'], 0, 10)];
  }
  return $r;
}
function nx_mas_meses($ymd, $m) { return $ymd ? date('Y-m-d', strtotime($ymd . " +$m months")) : ''; }

/* Cálculo de una operación: honorario esperado, cobrado, base y lo que corresponde a cada persona por cobro. */
function nx_op_calculo(array $p) {
  $o = nx_op($p);
  $esperado = array_sum(array_map(function ($h) { return (float) $h['importe']; }, $o['honorarios']));
  $cobrado = 0; $costes = array_sum(array_map(function ($c) { return (float) $c['importe']; }, $o['costes'])); $quedan = $costes;
  $porCobro = [];
  $cobros = $o['cobros']; usort($cobros, function ($x, $y) { return strcmp($x['fecha'], $y['fecha']); });
  foreach ($cobros as $c) {
    $imp = (float) $c['importe']; $cobrado += $imp;
    $ded = min($quedan, $imp); $quedan -= $ded; $base = $imp - $ded;
    $lin = [];
    foreach ($o['reparto'] as $k => $pct) $lin[$k] = round($base * $pct / 100, 2);
    $porCobro[$c['id']] = ['cobro' => $c, 'deducido' => $ded, 'base' => $base, 'lineas' => $lin];
  }
  $pctTotal = array_sum($o['reparto']);
  return ['op' => $o, 'esperado' => $esperado, 'cobrado' => $cobrado, 'pendiente' => max(0, $esperado - $cobrado), 'costes' => $costes,
    'costes_pend' => $quedan, 'porCobro' => $porCobro, 'pct_total' => $pctTotal];
}
/* Lo que corresponde a una persona (código de equipo) en un proyecto: devengado, pagado y pendiente de pagar. */
function nx_op_persona(array $p, $cod) {
  $k = nx_op_calculo($p); $o = $k['op']; $dev = 0; $pag = 0;
  foreach ($k['porCobro'] as $cid => $x) { $v = $x['lineas'][$cod] ?? 0; $dev += $v; if (!empty($o['liquidado'][$cid][$cod])) $pag += $v; }
  return ['pct' => $o['reparto'][$cod] ?? 0, 'devengado' => $dev, 'pagado' => $pag, 'pendiente' => $dev - $pag, 'moneda' => $o['moneda']];
}

/* Plazos que vigilar: fin de la protección tras cada Introducción, caducidad de la Ficha de encargo,
 * honorarios vencidos sin cobrar y pagos a colaboradores pendientes. Cada fila: [proyecto, texto, fecha, nivel]. */
function nx_plazos(array $a) {
  $hoy = date('Y-m-d'); $r = [];
  foreach ($a['proyectos'] as $id => $p) {
    $o = nx_op($p);
    foreach (nx_introducciones($id, $a) as $iid => $x) {
      $fin = nx_mas_meses($x['fecha'], NX_PROTECCION_MESES);
      if ($fin && $fin <= date('Y-m-d', strtotime('+90 days'))) $r[] = [$id, "Termina la protección de 24 meses desde la Introducción frente a {$x['entidad']} ($iid, NDA-IN). Revise si hay negociaciones abiertas y déjelo anotado.", $fin, $fin < $hoy ? 'vencido' : 'aviso'];
    }
    if (($o['estado'] ?? '') !== 'cerrada') foreach ($p['documentos'] ?? [] as $d) if (($d['tipo'] ?? '') === 'FICHA' && ($d['estado'] ?? '') === 'firmado' && $d['fecha']) {
      $fin = nx_mas_meses($d['fecha'], NX_FICHA_MESES);
      if ($fin <= date('Y-m-d', strtotime('+30 days'))) $r[] = [$id, 'La Ficha de encargo llega a su duración por defecto (6 meses). Se renueva sola salvo preaviso de 30 días: confirme con el titular si sigue.', $fin, $fin < $hoy ? 'vencido' : 'aviso'];
    }
    $k = nx_op_calculo($p);
    foreach ($o['honorarios'] as $h) if (!empty($h['vence']) && $h['vence'] < $hoy && $k['pendiente'] > 0.009) { $r[] = [$id, "Honorario de {$h['parte']} vencido: quedan " . nx_dinero($k['pendiente'], $o['moneda']) . ' por cobrar de la operación.', $h['vence'], 'vencido']; break; }
    foreach ($k['porCobro'] as $cid => $x) foreach ($x['lineas'] as $cod => $v) {
      if ($cod === 'entidad' || $v <= 0 || !empty($o['liquidado'][$cid][$cod])) continue;
      $lim = substr(nx_habiles($x['cobro']['fecha'], 10), 0, 10);
      $r[] = [$id, 'Pagar a ' . ($a['equipo'][$cod]['nombre'] ?? $cod) . ' su parte del cobro del ' . nx_fecha($x['cobro']['fecha']) . ': ' . nx_dinero($v, $o['moneda']) . ' (cuando presente su factura).', $lim, $lim < $hoy ? 'vencido' : 'aviso'];
    }
  }
  usort($r, function ($x, $y) { return strcmp($x[2], $y[2]); });
  return $r;
}

/* ── Copias de seguridad ──
 * Una copia al día, la primera vez que administración abre su página: todos los datos del área privada (proyectos,
 * usuarios, solicitudes, intereses, firmas en pantalla y registro) en un solo archivo comprimido dentro de
 * privado/datos/copias. Se guardan las 30 últimas. Además, administración puede descargar una copia completa para
 * guardarla fuera del servidor. Contienen datos personales: se guardan cifradas o en un lugar de acceso restringido. */
function nx_copia_paquete() {
  $dir = nx_dir(); $files = [];
  $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
  foreach ($it as $f) {
    $rel = substr($f->getPathname(), strlen($dir) + 1);
    if (strpos($rel, 'copias') === 0 || strpos($rel, 'docs') === 0 || substr($rel, -5) === '.lock' || !$f->isFile()) continue; // los escaneos van en su propia descarga (admin.php?copia=escaneos)
    $files[str_replace('\\', '/', $rel)] = base64_encode(file_get_contents($f->getPathname()));
  }
  ksort($files);
  return gzencode(json_encode(['nexbissa_copia' => 1, 'fecha' => date('c'), 'archivos' => $files], JSON_UNESCAPED_SLASHES), 9);
}
function nx_copia_diaria() {
  $d = nx_dir() . '/copias';
  if (!is_dir($d)) @mkdir($d, 0750, true);
  $f = $d . '/' . date('Y-m-d') . '.json.gz';
  if (is_file($f)) return;
  @file_put_contents($f, nx_copia_paquete(), LOCK_EX);
  $todas = glob($d . '/*.json.gz'); sort($todas);
  foreach (array_slice($todas, 0, max(0, count($todas) - 30)) as $vieja) @unlink($vieja);
}
function nx_copias_info() {
  $todas = glob(nx_dir() . '/copias/*.json.gz') ?: []; rsort($todas);
  return ['n' => count($todas), 'ultima' => $todas ? basename($todas[0], '.json.gz') : '', 'bytes' => $todas ? filesize($todas[0]) : 0];
}
