<?php
/* NEXBISSA — lo que consta en la plataforma, igual que en el sistema de firma (Zoho Sign).
 * - nx_zoho_envios(): lista de envíos (estado y firmantes), en caché unos minutos.
 * - nx_zoho_acuerdo_de(): estado real en Zoho del acuerdo de una persona del equipo (D3, D7, O3…).
 * - nx_zoho_sincronizar(): pone el estado de los acuerdos del equipo y de los documentos de los proyectos como diga Zoho.
 * Lo firmado fuera de Zoho (papel, otro sistema) se registra a mano con su referencia OP2 y la sincronización lo respeta. */

const NX_ZS_CACHE_MIN = 10;
const NX_ZS_CACHE_V = 2;   // sube si cambia el formato de la caché     // minutos que vale la lista de envíos en caché
const NX_ZS_SYNC_MIN = 30;      // cada cuánto se sincroniza sola al abrir Administración
/* Acuerdo que debe constar firmado para incorporar, según el papel. D3 y D7 ya incluyen la confidencialidad (y prevalecen sobre el NDA-VE). */
const NX_ZS_ACUERDO = ['equipo' => ['D3'], 'juridico' => ['D7'], 'especialista' => ['O3']];
const NX_ZS_ESTADOS = ['completed' => 'firmado por todos', 'inprogress' => 'enviado, pendiente de firma', 'draft' => 'borrador sin enviar', 'declined' => 'rechazado',
  'recalled' => 'retirado', 'expired' => 'caducado', 'ninguno' => 'no está en el sistema de firma', 'error' => 'no se pudo consultar el sistema de firma'];

function nx_zs_disponible() { return is_file(__DIR__ . '/../config-zoho.php'); }

function nx_zs_get($path, array $data, $token) {
  $c = nx_config();
  $url = rtrim($c['sign_api_url'] ?? 'https://sign.zoho.eu/api/v1', '/') . $path . ($data ? '?data=' . rawurlencode(json_encode($data)) : '');
  $ch = curl_init($url);
  curl_setopt_array($ch, [CURLOPT_HTTPHEADER => ['Authorization: Zoho-oauthtoken ' . $token], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20]);
  $res = curl_exec($ch); curl_close($ch);
  $j = json_decode((string) $res, true);
  return is_array($j) ? $j : [];
}

/* Todos los envíos (hasta 500): [request_id => ['nombre','estado','fecha','firmantes' => [email => action_status]]]. null si no se pudo consultar. */
function nx_zoho_envios($forzar = false) {
  static $mem = null;
  if ($mem !== null && !$forzar) return $mem;
  $cache = nx_dir() . '/zoho-envios.json';
  if (!$forzar && is_file($cache) && filemtime($cache) > time() - 60 * NX_ZS_CACHE_MIN) { $j = json_decode((string) file_get_contents($cache), true); if (is_array($j) && ($j['_v'] ?? 0) === NX_ZS_CACHE_V) { unset($j['_v']); return $mem = $j; } }
  if (!nx_zs_disponible()) return null;
  require_once __DIR__ . '/../aprobacion.php';
  $token = nx_zoho_token(); if (!$token) return null;
  $out = [];
  for ($ini = 1; $ini <= 401; $ini += 100) {
    $r = nx_zs_get('/requests', ['page_context' => ['row_count' => 100, 'start_index' => $ini, 'sort_column' => 'created_time', 'sort_order' => 'DESC']], $token);
    if (($r['status'] ?? '') !== 'success') return $out ? $out : null;
    foreach ($r['requests'] ?? [] as $q) {
      // Solo la contraparte: no cuentan quienes firman por GO2RING o NEXBISSA (directores, contrafirma).
      $f = []; foreach ($q['actions'] ?? [] as $ac) if (!empty($ac['recipient_email']) && !preg_match('/GO2RING|NEXBISSA|director/i', (string) ($ac['role'] ?? ''))) $f[strtolower($ac['recipient_email'])] = $ac['action_status'] ?? '';
      $out[(string) $q['request_id']] = ['nombre' => (string) ($q['request_name'] ?? ''), 'estado' => (string) ($q['request_status'] ?? ''), 'fecha' => (int) (($q['modified_time'] ?? 0) / 1000), 'firmantes' => $f];
    }
    if (empty($r['page_context']['has_more_rows'])) break;
  }
  @file_put_contents($cache, json_encode($out + ['_v' => NX_ZS_CACHE_V], JSON_UNESCAPED_UNICODE), LOCK_EX);
  return $mem = $out;
}

/* Código del documento por el nombre del envío: «D3 · …», «NXB-2026-001 · NDA-ES v1.7 · …». */
function nx_zs_codigo($nombre) {
  $N = strtoupper($nombre);
  if (strpos($N, 'ACUERDO MARCO') !== false) return 'MARCO';
  if (strpos($N, 'FICHA DE ENCARGO') !== false || strpos($N, 'FICHA DE OPERACI') !== false) return 'FICHA';
  return preg_match('/(?<![A-Z0-9])(D[1-7]|O[1-3]|NDA-(?:VE|ES|IN))(?![0-9])/', strtoupper($nombre), $m) ? $m[1] : '';
}

/* Estado en Zoho de los documentos $codigos firmados por cualquiera de $emails.
 * Devuelve ['estado' => completed|inprogress|draft|declined|recalled|expired|ninguno|error, 'id', 'doc', 'nombre', 'fecha']. */
function nx_zoho_acuerdo_de(array $emails, array $codigos, $contiene = '') {
  $env = nx_zoho_envios();
  if ($env === null) return ['estado' => 'error', 'id' => '', 'doc' => '', 'nombre' => '', 'fecha' => 0];
  $emails = array_filter(array_map('strtolower', $emails));
  $rango = ['completed' => 6, 'inprogress' => 5, 'draft' => 4, 'expired' => 3, 'declined' => 2, 'recalled' => 1];
  $mejor = ['estado' => 'ninguno', 'id' => '', 'doc' => '', 'nombre' => '', 'fecha' => 0]; $rm = 0;
  foreach ($env as $id => $q) {
    $cod = nx_zs_codigo($q['nombre']); if (!in_array($cod, $codigos, true)) continue;
    if (!array_intersect($emails, array_keys($q['firmantes']))) continue;
    if ($contiene !== '' && stripos($q['nombre'], $contiene) === false) continue;
    $r = $rango[$q['estado']] ?? 0;
    if ($r > $rm || ($r === $rm && $q['fecha'] > $mejor['fecha'])) { $rm = $r; $mejor = ['estado' => $q['estado'], 'id' => (string) $id, 'doc' => $cod, 'nombre' => $q['nombre'], 'fecha' => $q['fecha']]; }
  }
  return $mejor;
}

/* Lo que debe firmar una persona del equipo para incorporarse, según su invitación o su rol. [] si no firma (socio). */
function nx_zs_requisito_inv(array $v) { return NX_ZS_ACUERDO[nx_inv_sub($v)] ?? []; }
function nx_zs_requisito_rol($rol) {
  if ($rol === 'socio') return [];
  if ($rol === 'juridico') return NX_ZS_ACUERDO['juridico'];
  if ($rol === 'externo') return NX_ZS_ACUERDO['especialista'];
  return NX_ZS_ACUERDO['equipo'];
}
function nx_zs_acuerdo_plataforma($estadoZoho) { return ['completed' => 'firmado', 'inprogress' => 'enviado'][$estadoZoho] ?? 'pendiente'; }

/* Sincroniza: acuerdos del equipo y documentos de proyectos con referencia de Zoho. Devuelve ['cambios' => [texto…], 'error' => '']. */
function nx_zoho_sincronizar($forzar = false, $quien = 'sistema') {
  $marca = nx_dir() . '/zoho-sync.txt';
  if (!$forzar && is_file($marca) && filemtime($marca) > time() - 60 * NX_ZS_SYNC_MIN) return ['cambios' => [], 'error' => '', 'omitido' => true];
  if (!nx_zs_disponible()) return ['cambios' => [], 'error' => 'El sistema de firma no está configurado en este servidor.'];
  $env = nx_zoho_envios($forzar);
  if ($env === null) return ['cambios' => [], 'error' => 'No se pudo consultar el sistema de firma. Inténtelo en unos minutos.'];
  @touch($marca);
  $a0 = nx_area(); $plan = [];
  foreach ($a0['equipo'] ?? [] as $c => $o) {
    $req = nx_zs_requisito_rol($o['rol'] ?? '');
    if (!$req || ($o['acuerdo'] ?? '') === 'no_aplica' || !empty($o['acuerdo_fuera'])) continue;
    $z = nx_zoho_acuerdo_de([$o['email'] ?? '', $o['email_personal'] ?? ''], $req);
    $nuevo = nx_zs_acuerdo_plataforma($z['estado']);
    $plan['eq'][$c] = [$nuevo, $z];
  }
  foreach ($a0['proyectos'] ?? [] as $pid => $p) foreach ($p['documentos'] ?? [] as $n => $d) {
    $rid = (string) (($d['ref_envio'] ?? '') ?: ($d['zoho'] ?? '')); if ($rid === '' || !isset($env[$rid])) continue;
    $plan['doc'][$pid][$n] = $env[$rid];
  }
  $cambios = [];
  nx_modificar('area', function (&$a) use ($plan, &$cambios) {
    foreach ($plan['eq'] ?? [] as $c => [$nuevo, $z]) {
      if (!isset($a['equipo'][$c])) continue;
      $o = &$a['equipo'][$c]; $antes = $o['acuerdo'] ?? 'pendiente';
      $o['acuerdo_zoho'] = ['estado' => $z['estado'], 'id' => $z['id'], 'doc' => $z['doc'], 'comprobado' => date('c')];
      if ($antes !== $nuevo) { $o['acuerdo'] = $nuevo; $o['acuerdo_fecha'] = date('c'); $cambios[] = ($o['nombre'] ?? $c) . " ($c): acuerdo «" . $antes . '» → «' . $nuevo . '» (Zoho: ' . (NX_ZS_ESTADOS[$z['estado']] ?? $z['estado']) . ($z['doc'] ? ', ' . $z['doc'] : '') . ')'; }
      unset($o);
    }
    foreach ($plan['doc'] ?? [] as $pid => $docs) foreach ($docs as $n => $q) {
      if (!isset($a['proyectos'][$pid]['documentos'][$n])) continue;
      $d = &$a['proyectos'][$pid]['documentos'][$n]; $antes = $d['estado'] ?? '';
      $d['zoho_estado'] = $q['estado']; $d['zoho_comprobado'] = date('c');
      if ($q['estado'] === 'completed' && $antes !== 'firmado') { $d['estado'] = 'firmado'; $d['fecha'] = date('Y-m-d', $q['fecha'] ?: time()); $d['validado'] = date('c'); $cambios[] = "$pid: «{$d['titulo']}» → firmado (Zoho)"; }
      elseif ($q['estado'] !== 'completed' && $antes === 'firmado' && ($d['forma'] ?? 'zoho') === 'zoho') { $d['estado'] = 'pendiente'; $cambios[] = "$pid: «{$d['titulo']}» → pendiente (en Zoho: " . (NX_ZS_ESTADOS[$q['estado']] ?? $q['estado']) . ')'; }
      unset($d);
    }
  });
  if ($cambios) nx_registro($quien, 'sincroniza con Zoho: ' . implode(' · ', $cambios));
  // Con las firmas al día, las personas pendientes de las reuniones que ya cumplen entran solas (reuniones.php).
  if (function_exists('nx_reu_revisar_pendientes')) foreach (nx_reu_revisar_pendientes($quien) as $t) $cambios[] = $t;
  return ['cambios' => $cambios, 'error' => ''];
}

/* Línea de estado para Administración. */
function nx_zs_txt(array $z) {
  $cls = ['completed' => 'state--ok', 'inprogress' => 'state--wait', 'draft' => 'state--wait'][$z['estado']] ?? 'state--off';
  return '<span class="state ' . $cls . '">Zoho: ' . e(NX_ZS_ESTADOS[$z['estado']] ?? $z['estado']) . '</span>' . (!empty($z['nombre']) ? ' <span class="small">' . e($z['nombre']) . '</span>' : '');
}
function nx_zs_linea_inv(array $v) {
  $req = nx_zs_requisito_inv($v); if (!$req) return '';
  $z = nx_zoho_acuerdo_de([$v['email'], $v['datos']['email'] ?? ''], $req);
  return '<span class="small">Su ' . e(implode('/', $req)) . ' (incluye la confidencialidad): </span>' . nx_zs_txt($z)
    . ($z['estado'] !== 'completed' ? '<br><span class="small">Se podrá incorporar cuando conste firmado por todos en Zoho.</span>' : '');
}
function nx_zs_linea_eq(array $o) {
  if (($o['acuerdo'] ?? '') === 'no_aplica') return '<br><span class="small">Acuerdo: no aplica (socio)</span>';
  if (!empty($o['acuerdo_fuera'])) return '<br><span class="state state--ok">Firmado fuera de Zoho</span> <span class="small">OP2: ' . e($o['acuerdo_fuera']['op2']) . '</span>';
  $req = nx_zs_requisito_rol($o['rol'] ?? ''); if (!$req) return '';
  $z = nx_zoho_acuerdo_de([$o['email'] ?? '', $o['email_personal'] ?? ''], $req);
  $plat = $o['acuerdo'] ?? 'pendiente';
  $dif = $z['estado'] !== 'error' && nx_zs_acuerdo_plataforma($z['estado']) !== $plat;
  return '<br><span class="small">' . e(implode('/', $req)) . ' · plataforma: <b>' . e($plat) . '</b> · </span>' . nx_zs_txt($z) . ($dif ? ' <b class="small">(no coincide: pulse «Comprobar firmas con Zoho»)</b>' : '');
}

/* ── Protección antes de revelar un proyecto a un interesado (Introducción, OP1 C7 y C7 bis) ──
 * Antes de revelarle la identidad del titular, en Zoho debe constar firmado por todos:
 *   - su compromiso: Acuerdo Marco o NDA-IN (confidencialidad, no elusión y reconocimiento de la introducción);
 *   - si también paga honorario: su propia Ficha de encargo de ese proyecto (el nombre del envío lleva el código del proyecto).
 * Lo firmado fuera de Zoho solo se acepta con su referencia OP2. */
function nx_zs_proteccion_interes(array $in, $paga) {
  $em = [$in['email'] ?? '', $in['respuestas']['email'] ?? ''];
  $r = ['compromiso' => nx_zoho_acuerdo_de($em, ['MARCO', 'NDA-IN'])];
  if ($paga) $r['ficha'] = nx_zoho_acuerdo_de($em, ['FICHA'], $in['proyecto'] ?? '');
  $falta = [];
  if ($r['compromiso']['estado'] !== 'completed') $falta[] = 'su Acuerdo Marco o NDA-IN (en Zoho: ' . (NX_ZS_ESTADOS[$r['compromiso']['estado']] ?? $r['compromiso']['estado']) . ')';
  if ($paga && $r['ficha']['estado'] !== 'completed') $falta[] = 'su Ficha de encargo de ' . ($in['proyecto'] ?? '') . ' (en Zoho: ' . (NX_ZS_ESTADOS[$r['ficha']['estado']] ?? $r['ficha']['estado']) . ')';
  return $r + ['falta' => $falta];
}
function nx_zs_linea_interes(array $in, $paga = null) {
  $paga = $paga ?? !empty($in['paga']);
  $r = nx_zs_proteccion_interes($in, true);
  return '<p class="small"><b>Protección antes de revelar</b> · Acuerdo Marco o NDA-IN: ' . nx_zs_txt($r['compromiso'])
    . '<br>Ficha de encargo del interesado (solo si también paga): ' . nx_zs_txt($r['ficha']) . '</p>';
}
