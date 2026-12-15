<?php
/* NEXBISSA — Cinta de cotizaciones de la web pública. v1.0 · 15/12/2026
 * Solo series públicas descargadas solas (EIA y FMI vía FRED). Nunca las de pago (ICE, Platts, Argus, LME, Methanex): su licencia no permite publicarlas. */
require __DIR__ . '/privado/area/nucleo.php';
require __DIR__ . '/privado/area/mercado.php';
const NX_CINTA = ['brent', 'wti', 'dubai', 'ulsd_nyh', 'henry_hub', 'gas_europa', 'cobre', 'estano', 'aluminio', 'hierro'];
$S = nx_mercado_series(); $n = 0;
foreach (NX_CINTA as $k) {
  $s = $S[$k] ?? [];
  if ($n < 2 && (empty($s['intento']) || time() - strtotime($s['intento']) > NX_MERCADO_CADUCA)) { nx_mercado_actualizar($k); $n++; }
}
$out = ['items' => [], 'fuente' => 'EIA · FMI (FRED)'];
foreach (NX_CINTA as $k) {
  $c = NX_MERCADO[$k]; $u = nx_mercado_valor($k);
  if (!$u) continue;
  $h = nx_mercado_valor($k, date('Y-m-d', strtotime($u['hasta'] . ' -30 days')));
  $out['items'][] = ['k' => $k, 'v' => round($u['valor'], $c[3] === 'USD/gal' ? 3 : 2), 'u' => $c[3], 'f' => $u['hasta'], 'm' => $c[4] === 'm',
    'var' => ($h && $h['valor'] > 0) ? round(($u['valor'] / $h['valor'] - 1) * 100, 1) : null];
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=1800');
header('X-Content-Type-Options: nosniff');
echo json_encode($out, JSON_UNESCAPED_UNICODE);
