<?php
/* NEXBISSA · Reparto propuesto de cada proyecto para su Hoja de reparto (D6 v1.5) (v1.0 · 16/11/2026)
 * Administración asigna a cada persona su función y su porcentaje en el cuadro A (GO2RING, S.L.) y/o B (GO2RING, C.A.).
 * La parte de la entidad es lo que queda hasta el 100 %. Hasta 10 colaboradores por cuadro. Es solo una propuesta:
 * obliga la D6 firmada. Lo ven administración y las personas del reparto con acceso completo al proyecto. */

const NX_FUNCIONES = ['originador' => 'Originación del proyecto', 'interesado' => 'Originación del interesado', 'gestion' => 'Gestión y cierre',
  'especialista' => 'Especialista (porcentaje)', 'otra' => 'Otra función'];
const NX_REP_MAX = 10;
const NX_REP_MODELOS = ['1' => 'Modelo 1 · cobra GO2RING, S.L. (cuadro A)', '2' => 'Modelo 2 · cobra GO2RING, C.A. (cuadro B)', '3' => 'Modelo 3 · cobran las dos (cuadros A y B)'];

/* Cuadros que se usan según el modelo de la Ficha. */
function nx_rep_cuadros($modelo) { return $modelo === '2' ? ['B'] : ($modelo === '3' ? ['A', 'B'] : ['A']); }
function nx_rep_entidad($q) { return $q === 'B' ? 'GO2RING, C.A.' : 'GO2RING, S.L.'; }

/* Propuesta de partida a partir del reparto de referencia y de quién participa (si aún no se ha guardado ninguna). */
function nx_rep_inicial(array $p, $pid, array $a) {
  $ref = NX_REPARTO_REF; $parts = nx_participantes($p); $f = [];
  $act = function ($x) { return ($x['estado'] ?? '') !== 'cerrado' && ($x['estado'] ?? '') !== 'rechazado'; };
  $orig = array_keys(array_filter($parts, function ($x) use ($act) { return ($x['papel'] ?? '') === 'originador' && $act($x); }));
  $gest = array_keys(array_filter($parts, function ($x) use ($act) { return in_array($x['papel'] ?? '', ['responsable', 'especialista'], true) && ($x['cobro'] ?? '') === 'd6' && $act($x); }));
  $int = []; foreach ($a['intereses'] ?? [] as $i) if (($i['proyecto'] ?? '') === $pid && !empty($i['originador']) && in_array(nx_interes_norm($i['estado'] ?? ''), ['alta_aceptada', 'abierto'], true)) $int[$i['originador']] = true;
  $int = array_keys($int);
  foreach ($orig as $c) $f[] = ['c' => $c, 'f' => 'originador', 'A' => round($ref['originador'] / count($orig), 2), 'B' => 0];
  foreach ($int as $c) $f[] = ['c' => $c, 'f' => 'interesado', 'A' => round($ref['interesado'] / count($int), 2), 'B' => 0];
  foreach ($gest as $c) $f[] = ['c' => $c, 'f' => ($parts[$c]['papel'] ?? '') === 'especialista' ? 'especialista' : 'gestion', 'A' => round($ref['gestion'] / count($gest), 2), 'B' => 0];
  return ['modelo' => in_array($p['modelo'] ?? '', ['1', '2', '3'], true) ? $p['modelo'] : '1', 'base' => '', 'filas' => $f, 'guardado' => false];
}
function nx_rep_de(array $p, $pid, array $a) { return !empty($p['reparto']) ? $p['reparto'] + ['guardado' => true] : nx_rep_inicial($p, $pid, $a); }

/* Comprueba el reparto: devuelve [totales por cuadro (colaboradores), parte de la entidad, avisos, errores]. */
function nx_rep_revisar(array $r, array $p, array $a) {
  $cu = nx_rep_cuadros($r['modelo'] ?? '1'); $tot = ['A' => 0, 'B' => 0]; $n = ['A' => 0, 'B' => 0]; $err = []; $av = [];
  foreach ($r['filas'] as $x) foreach (['A', 'B'] as $q) { $v = (float) ($x[$q] ?? 0); if ($v > 0) { $tot[$q] += $v; $n[$q]++; if (!in_array($q, $cu, true)) $err[] = 'Hay porcentajes en el cuadro ' . $q . ', que este modelo no usa.'; } }
  foreach (['A', 'B'] as $q) {
    if ($tot[$q] > 100.0001) $err[] = "El cuadro $q supera el 100 % (colaboradores: " . nx_rep_pct($tot[$q]) . ' %).';
    if ($n[$q] > NX_REP_MAX) $err[] = "El cuadro $q tiene {$n[$q]} colaboradores; la D6 admite " . NX_REP_MAX . '.';
  }
  $ent = ['A' => round(100 - $tot['A'], 2), 'B' => round(100 - $tot['B'], 2)];
  $en = []; foreach ($r['filas'] as $x) if (((float) ($x['A'] ?? 0)) + ((float) ($x['B'] ?? 0)) > 0) $en[$x['c']] = true;
  foreach (nx_participantes($p) as $c => $x) if (($x['cobro'] ?? '') === 'd6' && !in_array($x['estado'] ?? '', ['cerrado', 'rechazado'], true) && empty($en[$c]))
    $av[] = ($a['equipo'][$c]['nombre'] ?? $c) . ' cobra por la D6 en este proyecto pero no tiene porcentaje en el reparto.';
  foreach ($r['filas'] as $x) { $o = $a['equipo'][$x['c']] ?? null; if ($o && ($o['rol'] ?? '') !== 'socio' && ($o['acuerdo'] ?? '') !== 'firmado' && ((float) ($x['A'] ?? 0)) + ((float) ($x['B'] ?? 0)) > 0)
    $av[] = $o['nombre'] . ': su acuerdo (D3 o D7) aún no consta firmado.'; }
  foreach ($cu as $q) if ($ent[$q] < 0) $ent[$q] = 0;
  return [$tot, $ent, array_values(array_unique($av)), array_values(array_unique($err))];
}
function nx_rep_pct($v) { return rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ','); }
function nx_rep_eur($base, $pct) { return $base > 0 ? number_format($base * $pct / 100, 2, ',', '.') : ''; }
function nx_rep_acuerdo($o) { return ($o['rol'] ?? '') === 'juridico' ? 'D7' : (($o['rol'] ?? '') === 'socio' ? 'socio' : 'D3'); }

/* Texto con los datos para rellenar la D6 v1.5. */
function nx_rep_texto_d6(array $r, $pid, array $a) {
  [$tot, $ent] = nx_rep_revisar($r, $a['proyectos'][$pid] ?? [], $a);
  $t = "Hoja de reparto (D6 v1.5) · operación $pid · " . (NX_REP_MODELOS[$r['modelo'] ?? '1'] ?? '') . "\n";
  foreach (nx_rep_cuadros($r['modelo'] ?? '1') as $q) {
    $t .= "\nCuadro $q · " . nx_rep_entidad($q) . "\n— " . nx_rep_entidad($q) . ' · parte de la entidad · ' . nx_rep_pct($ent[$q]) . " %\n"; $i = 0;
    foreach ($r['filas'] as $x) { $v = (float) ($x[$q] ?? 0); if ($v <= 0) continue; $o = $a['equipo'][$x['c']] ?? ['nombre' => $x['c']];
      $t .= ++$i . '. ' . $o['nombre'] . ' (' . nx_rep_acuerdo($o) . ') · ' . (NX_FUNCIONES[$x['f']] ?? $x['f']) . (($x['d'] ?? '') !== '' ? ': ' . $x['d'] : '') . ' · ' . nx_rep_pct($v) . " %\n"; }
    $t .= "Total: 100 %\n";
    if ((float) ($r['base'] ?? 0) > 0) $t .= 'Importe estimado de la base (orientativo): ' . number_format((float) $r['base'], 2, ',', '.') . "\n";
  }
  return $t;
}
/* ¿Puede esta persona ver el reparto del proyecto? Administración, o quien figura en él con acceso completo. */
function nx_rep_puede_ver($email, $pid, array $a) {
  if (nx_es_admin($email)) return true;
  $p = $a['proyectos'][$pid] ?? null; $c = nx_codigo_de($email, $a);
  if (!$p || !$c || empty($p['reparto']['filas'])) return false;
  if ((nx_proyectos_equipo($email, $a)[$pid] ?? '') !== 'completo') return false;
  foreach ($p['reparto']['filas'] as $x) if ($x['c'] === $c) return true;
  return false;
}
