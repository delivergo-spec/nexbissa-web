<?php
/* NEXBISSA — Referencias de mercado. v1.0 · 15/12/2026
 * Series públicas que el servidor trae solo (FRED, que publica los datos de la EIA y del FMI) y series de pago o sin API
 * (ICE, Platts, Argus, LME, Methanex) que se registran a mano con su fuente. Todo queda en datos/mercado.json con fecha y origen.
 * Uso: nx_mercado_actualizar($k), nx_mercado_valor($k, 'AAAA-MM-DD', $n) → promedio de las $n últimas observaciones hasta esa fecha. */

/* clave => [nombre, origen (FRED|manual), serie, unidad, frecuencia d/m, fuente, producto, conversión opcional [unidad, factor, nota]] */
const NX_MERCADO = [
  'brent'      => ['Brent spot (Europa)', 'FRED', 'DCOILBRENTEU', 'USD/bbl', 'd', 'EIA vía FRED', 'Crudo'],
  'wti'        => ['WTI spot (Cushing)', 'FRED', 'DCOILWTICO', 'USD/bbl', 'd', 'EIA vía FRED', 'Crudo'],
  'dubai'      => ['Dubai (media mensual)', 'FRED', 'POILDUBUSDM', 'USD/bbl', 'm', 'FMI vía FRED', 'Crudo'],
  'merey'      => ['Merey 16 / crudo pesado (diferencial)', 'manual', '', 'USD/bbl', 'd', 'Argus o Platts (pago)', 'Crudo'],
  'ulsd_nyh'   => ['Diésel ULSD New York Harbor', 'FRED', 'DDFUELNYH', 'USD/gal', 'd', 'EIA vía FRED', 'Diésel', ['USD/t', 312.5, 'densidad 0,845 kg/l: 1 t ≈ 312,5 gal']],
  'gasoil_ice' => ['ICE Low Sulphur Gasoil (cierre)', 'manual', '', 'USD/t', 'd', 'ICE Futures Europe', 'Diésel'],
  'ulsd_nwe'   => ['Platts ULSD 10 ppm CIF NWE', 'manual', '', 'USD/t', 'd', 'S&P Global Platts (pago)', 'Diésel'],
  'metanol'    => ['Metanol, precio publicado Europa', 'manual', '', 'EUR/t', 'm', 'Methanex (web, mensual)', 'Petroquímicos'],
  'henry_hub'  => ['Gas natural Henry Hub', 'FRED', 'DHHNGSP', 'USD/MMBtu', 'd', 'EIA vía FRED', 'Gas'],
  'gas_europa' => ['Gas natural Europa (TTF, media mensual)', 'FRED', 'PNGASEUUSDM', 'USD/MMBtu', 'm', 'FMI vía FRED', 'Gas'],
  'cobre'      => ['Cobre (media mensual)', 'FRED', 'PCOPPUSDM', 'USD/t', 'm', 'FMI vía FRED', 'Metales'],
  'estano'     => ['Estaño (media mensual)', 'FRED', 'PTINUSDM', 'USD/t', 'm', 'FMI vía FRED', 'Metales'],
  'aluminio'   => ['Aluminio (media mensual)', 'FRED', 'PALUMUSDM', 'USD/t', 'm', 'FMI vía FRED', 'Metales'],
  'hierro'     => ['Mineral de hierro (media mensual)', 'FRED', 'PIORECRUSDM', 'USD/t', 'm', 'FMI vía FRED', 'Metales'],
  'chatarra'   => ['Chatarra HMS 80:20 (LME)', 'manual', '', 'USD/t', 'd', 'LME (cierre)', 'Metales'],
];
const NX_MERCADO_CADUCA = 43200; // 12 h entre descargas automáticas

function nx_mercado_series() { return nx_leer('mercado', ['series' => []])['series'] ?? []; }

function nx_mercado_actualizar($k, $forzar = false) {
  $c = NX_MERCADO[$k] ?? null;
  if (!$c || $c[1] !== 'FRED' || !function_exists('curl_init')) return '';
  $s = nx_mercado_series()[$k] ?? [];
  if (!$forzar && !empty($s['act']) && time() - strtotime($s['act']) < NX_MERCADO_CADUCA) return '';
  $url = 'https://fred.stlouisfed.org/graph/fredgraph.csv?id=' . rawurlencode($c[2]) . '&cosd=' . date('Y-m-d', strtotime('-800 days'));
  $ch = curl_init($url);
  curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_FOLLOWLOCATION => true, CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
    CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; NEXBISSA-mercado/1.0; +https://nexbissa.com)', CURLOPT_HTTPHEADER => ['Accept: text/csv,text/plain,*/*']]);
  $csv = curl_exec($ch); $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); $cerr = curl_error($ch); curl_close($ch);
  $obs = []; $err = '';
  if ($csv === false || $code !== 200) $err = 'No se pudo descargar (HTTP ' . $code . ($cerr !== '' ? ', ' . substr($cerr, 0, 120) : '') . ')';
  else foreach (preg_split('/\r?\n/', $csv) as $l) {
    $p = str_getcsv($l);
    if (count($p) >= 2 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $p[0]) && is_numeric($p[1])) $obs[$p[0]] = (float) $p[1];
  }
  if (!$err && !$obs) $err = 'Respuesta sin datos';
  nx_modificar('mercado', function (&$d) use ($k, $obs, $err) {
    $prev = $d['series'][$k] ?? [];
    $d['series'][$k] = ['obs' => $obs ?: ($prev['obs'] ?? []), 'act' => $err ? ($prev['act'] ?? '') : date('c'), 'err' => $err, 'intento' => date('c'), 'manual' => $prev['manual'] ?? []];
  }, ['series' => []]);
  return $err;
}

function nx_mercado_manual($k, $fecha, $valor, $nota, $u) {
  if (!isset(NX_MERCADO[$k]) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) || !is_numeric($valor)) return false;
  nx_modificar('mercado', function (&$d) use ($k, $fecha, $valor, $nota, $u) {
    $d['series'][$k]['obs'][$fecha] = (float) $valor;
    $d['series'][$k]['manual'][$fecha] = ['nota' => $nota, 'por' => $u, 'cuando' => date('c')];
    ksort($d['series'][$k]['obs']);
  }, ['series' => []]);
  return true;
}

/* Promedio de las $n últimas observaciones con fecha <= $fecha (o las últimas disponibles). Devuelve null si no hay datos. */
function nx_mercado_valor($k, $fecha = '', $n = 1) {
  $obs = nx_mercado_series()[$k]['obs'] ?? [];
  if (!$obs) return null;
  ksort($obs);
  if ($fecha) $obs = array_filter($obs, fn($f) => $f <= $fecha, ARRAY_FILTER_USE_KEY);
  if (!$obs) return null;
  $sel = array_slice($obs, -max(1, (int) $n), null, true);
  $f = array_keys($sel);
  return ['valor' => array_sum($sel) / count($sel), 'desde' => $f[0], 'hasta' => end($f), 'n' => count($sel)];
}

function nx_mercado_ultimo($k) { return nx_mercado_valor($k); }
