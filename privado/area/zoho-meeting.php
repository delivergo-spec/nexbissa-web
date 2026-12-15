<?php
/* NEXBISSA — Integración con Zoho Meeting: la plataforma crea, cambia y borra la sala de cada reunión confirmada.
 * Las tentativas no crean nada. Credenciales: el client_id/secret del cliente propio de Zoho (config-zoho.php) y un
 * refresh token propio de Zoho Meeting, que administración genera y pega en Reuniones; se guarda en datos/zoho-meeting.json.
 * Si la API no está disponible, se usa la sala fija de administración (si está configurada). */

const NX_ZM_SCOPES = 'ZohoMeeting.meeting.ALL,ZohoMeeting.manageOrg.READ';

function nx_zm_cfg() { return nx_leer('zoho-meeting', []); }
function nx_zm_zoho() { require_once __DIR__ . '/../aprobacion.php'; return nx_config(); }
function nx_zm_base() { $c = nx_zm_zoho(); $acc = rtrim($c['accounts_url'] ?? 'https://accounts.zoho.eu', '/'); return str_replace('://accounts.', '://meeting.', $acc) . '/api/v2'; }
function nx_zm_activa() { $m = nx_zm_cfg(); return !empty($m['refresh_token']) && !empty($m['zsoid']) && !empty($m['zuid']); }

/* Petición HTTP con cuerpo JSON. Devuelve [código, array|null, texto]. */
function nx_zm_http($metodo, $url, $token, $cuerpo = null, $form = null) {
  $ch = curl_init($url);
  $h = ['Accept: application/json'];
  if ($token) $h[] = 'Authorization: Zoho-oauthtoken ' . $token;
  $op = [CURLOPT_CUSTOMREQUEST => $metodo, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25];
  if ($form !== null) { $op[CURLOPT_POSTFIELDS] = http_build_query($form); }
  elseif ($cuerpo !== null) { $op[CURLOPT_POSTFIELDS] = json_encode($cuerpo, JSON_UNESCAPED_UNICODE); $h[] = 'Content-Type: application/json;charset=UTF-8'; }
  $op[CURLOPT_HTTPHEADER] = $h;
  curl_setopt_array($ch, $op);
  $res = (string) curl_exec($ch); $cod = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  $j = json_decode($res, true);
  return [$cod, is_array($j) ? $j : null, $res];
}

/* Busca una clave en una respuesta anidada. */
function nx_zm_buscar($a, array $claves) {
  if (!is_array($a)) return null;
  foreach ($claves as $k) if (isset($a[$k]) && !is_array($a[$k]) && $a[$k] !== '') return (string) $a[$k];
  foreach ($a as $v) if (is_array($v) && ($r = nx_zm_buscar($v, $claves)) !== null) return $r;
  return null;
}

function nx_zm_token() {
  $m = nx_zm_cfg();
  if (!empty($m['access_token']) && ($m['access_exp'] ?? 0) > time() + 60) return $m['access_token'];
  if (empty($m['refresh_token'])) return null;
  $c = nx_zm_zoho();
  [, $j] = nx_zm_http('POST', rtrim($c['accounts_url'], '/') . '/oauth/v2/token', null, null,
    ['grant_type' => 'refresh_token', 'client_id' => $c['client_id'], 'client_secret' => $c['client_secret'], 'refresh_token' => $m['refresh_token']]);
  if (empty($j['access_token'])) return null;
  nx_modificar('zoho-meeting', function (&$x) use ($j) { $x['access_token'] = $j['access_token']; $x['access_exp'] = time() + (int) ($j['expires_in'] ?? 3600); });
  return $j['access_token'];
}

/* Conecta con el código de un solo uso generado en la consola de Zoho (Self Client). Devuelve [ok, mensaje]. */
function nx_zm_conectar($code, $quien) {
  $c = nx_zm_zoho();
  if (empty($c['client_id']) || empty($c['client_secret'])) return [false, 'Falta el cliente de Zoho en la configuración.'];
  [, $j] = nx_zm_http('POST', rtrim($c['accounts_url'], '/') . '/oauth/v2/token', null, null,
    ['grant_type' => 'authorization_code', 'client_id' => $c['client_id'], 'client_secret' => $c['client_secret'], 'code' => $code]);
  if (empty($j['refresh_token'])) return [false, 'Zoho no ha aceptado el código (' . ($j['error'] ?? 'sin respuesta') . '). Genere uno nuevo: caduca a los pocos minutos y solo vale una vez.'];
  [$cod, $u, $txt] = nx_zm_http('GET', nx_zm_base() . '/user.json', $j['access_token']);
  $zsoid = nx_zm_buscar($u, ['zsoid']); $zuid = nx_zm_buscar($u, ['zuid', 'userId', 'user_id']);
  nx_modificar('zoho-meeting', function (&$x) use ($j, $zsoid, $zuid, $quien, $cod, $txt) {
    $x['refresh_token'] = $j['refresh_token']; $x['access_token'] = $j['access_token']; $x['access_exp'] = time() + (int) ($j['expires_in'] ?? 3600);
    $x['zsoid'] = $zsoid; $x['zuid'] = $zuid; $x['conectado'] = date('c'); $x['por'] = $quien;
    $x['ultimo_error'] = ($zsoid && $zuid) ? '' : 'user.json HTTP ' . $cod . ': ' . mb_substr($txt, 0, 300);
  });
  nx_registro($quien, 'conecta Zoho Meeting' . ($zsoid ? '' : ' (sin datos de organización)'));
  if (!$zsoid || !$zuid) return [false, 'Conectado, pero Zoho Meeting no ha devuelto los datos de la organización (HTTP ' . $cod . '). Puede que el plan no permita la API: use la sala fija.'];
  return [true, 'Zoho Meeting conectado. Las reuniones confirmadas tendrán su sala automáticamente.'];
}

function nx_zm_cuerpo(array $r, $titulo) {
  $d = nx_reu_dt($r['inicio']);
  return ['session' => ['topic' => mb_substr('NEXBISSA · ' . $titulo, 0, 100), 'agenda' => 'Reunión confidencial de NEXBISSA. Entre siempre desde su área privada.',
    'presenter' => (string) nx_zm_cfg()['zuid'], 'startTime' => $d->format('M d, Y h:i A'), 'duration' => (int) $r['duracion'] * 60000, 'timezone' => NX_REU_ZONA]];
}

/* Crea o actualiza la sala de una reunión programada. No toca salas pegadas a mano. Devuelve mensaje ('' si nada que hacer). */
function nx_zm_sincronizar($rid, $quien = 'sistema') {
  $a = nx_area(); $r = $a['reuniones'][$rid] ?? null;
  if (!$r || $r['estado'] !== 'programada') return '';
  if (($r['sala'] ?? '') !== '' && empty($r['zm_key']) && empty($r['zm_fija'])) return ''; // sala manual
  $m = nx_zm_cfg(); $set = []; $msg = '';
  if (nx_zm_activa() && ($tk = nx_zm_token())) {
    $titulo = nx_reu_titulo($r, ['clase' => 'equipo', 'abierto' => true], $a);
    $base = nx_zm_base() . '/' . rawurlencode($m['zsoid']) . '/sessions';
    if (!empty($r['zm_key'])) [$cod, $j, $txt] = nx_zm_http('PUT', $base . '/' . rawurlencode($r['zm_key']) . '.json', $tk, nx_zm_cuerpo($r, $titulo));
    else [$cod, $j, $txt] = nx_zm_http('POST', $base . '.json', $tk, nx_zm_cuerpo($r, $titulo));
    $key = nx_zm_buscar($j, ['meetingKey']); $join = nx_zm_buscar($j, ['joinLink']); $start = nx_zm_buscar($j, ['startLink']);
    if ($cod >= 200 && $cod < 300 && ($key || !empty($r['zm_key']))) {
      $set = ['zm_key' => $key ?: $r['zm_key'], 'zm_fija' => false, 'zm_error' => ''];
      if ($join) $set['sala'] = $join; if ($start) $set['zm_start'] = $start;
      $msg = empty($r['zm_key']) ? 'Sala de Zoho Meeting creada.' : 'Sala de Zoho Meeting actualizada.';
    } else {
      $set = ['zm_error' => 'HTTP ' . $cod . ': ' . mb_substr($txt, 0, 300)];
      nx_modificar('zoho-meeting', function (&$x) use ($set) { $x['ultimo_error'] = date('c') . ' ' . $set['zm_error']; });
      $msg = 'No se pudo crear la sala en Zoho Meeting (' . 'HTTP ' . $cod . ').';
    }
  }
  if (empty($set['zm_key']) && empty($r['zm_key']) && ($r['sala'] ?? '') === '' && !empty($m['sala_fija'])) { $set['sala'] = $m['sala_fija']; $set['zm_fija'] = true; $msg .= ($msg ? ' ' : '') . 'Se usa la sala fija.'; }
  if ($set) { nx_modificar('area', function (&$x) use ($rid, $set) { foreach ($set as $k => $v) $x['reuniones'][$rid][$k] = $v; }); nx_registro($quien, "Zoho Meeting $rid: " . ($msg ?: 'sin cambios')); }
  return $msg;
}

/* Borra la sala creada por la plataforma (al cancelar). */
function nx_zm_borrar($rid, $quien = 'sistema') {
  $a = nx_area(); $r = $a['reuniones'][$rid] ?? null;
  if (!$r || empty($r['zm_key']) || !nx_zm_activa() || !($tk = nx_zm_token())) return '';
  $m = nx_zm_cfg();
  [$cod] = nx_zm_http('DELETE', nx_zm_base() . '/' . rawurlencode($m['zsoid']) . '/sessions/' . rawurlencode($r['zm_key']) . '.json', $tk);
  nx_modificar('area', function (&$x) use ($rid) { unset($x['reuniones'][$rid]['zm_key'], $x['reuniones'][$rid]['zm_start']); });
  nx_registro($quien, "Zoho Meeting $rid: sala borrada (HTTP $cod)");
  return ($cod >= 200 && $cod < 300) ? 'Sala de Zoho Meeting borrada.' : '';
}

/* ── De Zoho Meeting a la plataforma ──
 * Lee las reuniones próximas de Zoho Meeting. Si una está enlazada con una reunión de la plataforma (por su clave o por el enlace
 * de la sala) y en Zoho se cambió la hora o la duración, la plataforma se actualiza (y avisa a los asistentes si ya estaba confirmada).
 * Las de Zoho sin enlazar se listan en Reuniones (administración) para traerlas como tentativas. Se consulta como mucho cada 5 minutos. */
const NX_ZM_SYNC_MIN = 1;

function nx_zm_dt_sesion(array $s) {
  foreach (['startTimeMillis', 'startTimeInMillis', 'startTimeMilliSec', 'startTimeMS'] as $k)
    if (isset($s[$k]) && is_numeric($s[$k])) return (new DateTimeImmutable('@' . (int) floor($s[$k] / 1000)))->setTimezone(nx_reu_tz());
  if (!empty($s['startTime'])) {
    try { $tz = new DateTimeZone($s['timezone'] ?? NX_REU_ZONA); } catch (Exception $e) { $tz = nx_reu_tz(); }
    try { return (new DateTimeImmutable((string) $s['startTime'], $tz))->setTimezone(nx_reu_tz()); } catch (Exception $e) { return null; }
  }
  return null;
}
function nx_zm_min_sesion(array $s) {
  $d = $s['duration'] ?? null;
  if (is_numeric($d)) { $m = $d > 1000 ? (int) round($d / 60000) : (int) $d; }
  elseif (($i = nx_zm_dt_sesion($s)) && !empty($s['endTime'])) { try { $f = new DateTimeImmutable((string) $s['endTime'], new DateTimeZone($s['timezone'] ?? NX_REU_ZONA)); $m = (int) round(($f->getTimestamp() - $i->getTimestamp()) / 60); } catch (Exception $e) { $m = 0; } }
  else $m = 0;
  if ($m <= 0) return 0;
  $best = 60; foreach (array_keys(NX_REU_DUR) as $k) if (abs($k - $m) < abs($best - $m)) $best = $k; // el plan gratuito admite hasta 60
  return $best;
}

/* Lista de sesiones próximas de Zoho Meeting, o null si no se puede leer. */
function nx_zm_listar() {
  if (!nx_zm_activa() || !($tk = nx_zm_token())) return null;
  $m = nx_zm_cfg();
  [$cod, $j, $txt] = nx_zm_http('GET', nx_zm_base() . '/' . rawurlencode($m['zsoid']) . '/sessions.json?listtype=upcoming&index=1&count=100', $tk);
  if ($cod < 200 || $cod >= 300 || !is_array($j)) { nx_modificar('zoho-meeting', function (&$x) use ($cod, $txt) { $x['ultimo_error'] = date('c') . ' listado HTTP ' . $cod . ': ' . mb_substr($txt, 0, 200); }); return null; }
  $lista = $j['session'] ?? $j['sessions'] ?? $j['meetings'] ?? [];
  if (isset($lista['meetingKey'])) $lista = [$lista];
  return array_values(array_filter((array) $lista, 'is_array'));
}

function nx_zm_traer($quien = 'sistema', $forzar = false) {
  if (!nx_zm_activa()) return [];
  $m = nx_zm_cfg();
  if (!$forzar && (time() - (int) ($m['ultima_sync'] ?? 0)) < NX_ZM_SYNC_MIN * 60) return [];
  nx_modificar('zoho-meeting', function (&$x) { $x['ultima_sync'] = time(); });
  $ses = nx_zm_listar(); if ($ses === null) return [];
  $a = nx_area(); $cambios = []; $sin = []; $txt = [];
  foreach ($ses as $s) {
    $key = (string) ($s['meetingKey'] ?? ''); if ($key === '') continue;
    $join = (string) ($s['joinLink'] ?? ''); $dt = nx_zm_dt_sesion($s); if (!$dt) continue;
    $rid = '';
    foreach ($a['reuniones'] ?? [] as $k => $r) {
      if (in_array($r['estado'], ['cancelada', 'celebrada'], true)) continue;
      if ((string) ($r['zm_key'] ?? '') === $key || (($r['sala'] ?? '') !== '' && ($r['sala'] === $join || strpos($r['sala'], $key) !== false))) { $rid = $k; break; }
    }
    $ini = $dt->format('Y-m-d\TH:i'); $min = nx_zm_min_sesion($s);
    if ($rid === '') { $sin[$key] = ['topic' => (string) ($s['topic'] ?? ''), 'inicio' => $ini, 'duracion' => $min ?: 30, 'join' => $join, 'start' => (string) ($s['startLink'] ?? '')]; continue; }
    $r = $a['reuniones'][$rid]; $set = [];
    if (($r['zm_key'] ?? '') !== $key) $set['zm_key'] = $key;
    if ($r['inicio'] !== $ini) $set['inicio'] = $ini;
    if ($min && (int) $r['duracion'] !== $min) $set['duracion'] = $min;
    if ($set) $cambios[$rid] = $set;
  }
  if ($cambios) {
    nx_modificar('area', function (&$x) use ($cambios) { foreach ($cambios as $rid => $set) { foreach ($set as $k => $v) $x['reuniones'][$rid][$k] = $v; if (isset($set['inicio']) || isset($set['duracion'])) $x['reuniones'][$rid]['version'] = ($x['reuniones'][$rid]['version'] ?? 0) + 1; } });
    foreach ($cambios as $rid => $set) {
      if (!isset($set['inicio']) && !isset($set['duracion'])) continue;
      $txt[] = $rid . ' → ' . ($set['inicio'] ?? $a['reuniones'][$rid]['inicio']) . (isset($set['duracion']) ? ' (' . $set['duracion'] . ' min)' : '');
      if (($a['reuniones'][$rid]['estado'] ?? '') === 'programada') nx_reu_avisar($rid, 'cambio', $quien);
    }
    if ($txt) nx_registro($quien, 'Zoho Meeting → plataforma: cambio de hora en ' . implode(' · ', $txt));
  }
  nx_modificar('zoho-meeting', function (&$x) use ($sin) { $x['sin_enlazar'] = $sin; });
  return $txt;
}

/* Trae como tentativa (reunión general) una reunión creada directamente en Zoho Meeting. */
function nx_zm_importar($key, $quien) {
  $s = nx_zm_cfg()['sin_enlazar'][$key] ?? null; if (!$s) return '';
  $tit = trim(preg_replace('/^NEXBISSA\s*·\s*/u', '', $s['topic'])) ?: 'Reunión de Zoho Meeting';
  $id = 'R-' . strtoupper(bin2hex(random_bytes(4)));
  $reg = ['proyecto' => '', 'tipo' => 'general', 'titulo' => mb_substr($tit, 0, 120), 'inicio' => $s['inicio'], 'duracion' => $s['duracion'], 'sala' => $s['join'], 'agenda' => '', 'asistentes' => [], 'anonima' => false,
    'estado' => 'tentativa', 'por' => $quien, 'originador' => '', 'creada' => date('c'), 'version' => 0, 'acta' => null, 'serie' => '', 'serie_n' => '', 'zm_key' => (string) $key, 'zm_start' => $s['start']];
  nx_modificar('area', function (&$x) use ($id, $reg) { $x['reuniones'][$id] = $reg; });
  nx_modificar('zoho-meeting', function (&$x) use ($key) { unset($x['sin_enlazar'][$key]); });
  nx_registro($quien, "trae de Zoho Meeting la reunión $key como $id (tentativa)");
  return $id;
}
