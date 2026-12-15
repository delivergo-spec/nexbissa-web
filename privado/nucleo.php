<?php
require_once __DIR__ . '/ip-real.php'; // IP real tras Cloudflare
/* NEXBISSA — núcleo del área privada.
 * Sin base de datos: los datos viven en privado/datos/ (carpeta cerrada al navegador), en JSON,
 * con bloqueo de archivo y escritura atómica. Los documentos NO se guardan aquí: el expediente
 * enlaza a Zoho (firma y data room). La forma de los datos sigue el modelo común NEXBISSA–INVSTIA
 * (ids PRY-, etapas = project.stage de INVSTIA), para que más adelante se lean de la API de INVSTIA. */

const NX_ETAPAS = ['IDEA', 'SCREENING', 'VALIDATION', 'INVESTMENT_CASE', 'READY', 'FUNDED', 'EXECUTION', 'COMPLETED'];
const NX_SECTORES = [
  'PETROLEO_GAS' => 'Petróleo y gas', 'ENERGIA_RENOVABLE' => 'Energía renovable', 'MINERIA_METALES' => 'Minería y metales',
  'INDUSTRIA_MANUFACTURA' => 'Industria y manufactura', 'INFRAESTRUCTURA_CONSTRUCCION' => 'Infraestructura y construcción',
  'TRANSPORTE_LOGISTICA' => 'Transporte y logística', 'AGROINDUSTRIA_ALIMENTACION' => 'Agroindustria y alimentación',
  'INMOBILIARIO' => 'Inmobiliario', 'TECNOLOGIA_SOFTWARE' => 'Tecnología y software', 'TELECOMUNICACIONES' => 'Telecomunicaciones',
  'SALUD' => 'Salud', 'SERVICIOS_FINANCIEROS' => 'Servicios financieros', 'COMERCIO_DISTRIBUCION' => 'Comercio y distribución',
  'TURISMO_HOSTELERIA' => 'Turismo y hostelería', 'AGUA_SANEAMIENTO' => 'Agua y saneamiento',
  'RESIDUOS_ECONOMIA_CIRCULAR' => 'Residuos y economía circular', 'EDUCACION' => 'Educación', 'OTROS' => 'Otros',
];
const NX_SECTORES_EN = ['PETROLEO_GAS' => 'Oil & gas', 'ENERGIA_RENOVABLE' => 'Renewable energy', 'MINERIA_METALES' => 'Mining & metals', 'INDUSTRIA_MANUFACTURA' => 'Industry & manufacturing', 'INFRAESTRUCTURA_CONSTRUCCION' => 'Infrastructure & construction', 'TRANSPORTE_LOGISTICA' => 'Transport & logistics', 'AGROINDUSTRIA_ALIMENTACION' => 'Agribusiness & food', 'INMOBILIARIO' => 'Real estate', 'TECNOLOGIA_SOFTWARE' => 'Technology & software', 'TELECOMUNICACIONES' => 'Telecommunications', 'SALUD' => 'Health', 'SERVICIOS_FINANCIEROS' => 'Financial services', 'COMERCIO_DISTRIBUCION' => 'Trade & distribution', 'TURISMO_HOSTELERIA' => 'Tourism & hospitality', 'AGUA_SANEAMIENTO' => 'Water & sanitation', 'RESIDUOS_ECONOMIA_CIRCULAR' => 'Waste & circular economy', 'EDUCACION' => 'Education', 'OTROS' => 'Other'];
const NX_SECTORES_PT = ['PETROLEO_GAS' => 'Petróleo e gás', 'ENERGIA_RENOVABLE' => 'Energia renovável', 'MINERIA_METALES' => 'Mineração e metais', 'INDUSTRIA_MANUFACTURA' => 'Indústria e manufatura', 'INFRAESTRUCTURA_CONSTRUCCION' => 'Infraestrutura e construção', 'TRANSPORTE_LOGISTICA' => 'Transporte e logística', 'AGROINDUSTRIA_ALIMENTACION' => 'Agroindústria e alimentação', 'INMOBILIARIO' => 'Imobiliário', 'TECNOLOGIA_SOFTWARE' => 'Tecnologia e software', 'TELECOMUNICACIONES' => 'Telecomunicações', 'SALUD' => 'Saúde', 'SERVICIOS_FINANCIEROS' => 'Serviços financeiros', 'COMERCIO_DISTRIBUCION' => 'Comércio e distribuição', 'TURISMO_HOSTELERIA' => 'Turismo e hotelaria', 'AGUA_SANEAMIENTO' => 'Água e saneamento', 'RESIDUOS_ECONOMIA_CIRCULAR' => 'Resíduos e economia circular', 'EDUCACION' => 'Educação', 'OTROS' => 'Outros'];

/* Tipos de documento del expediente y la etapa NEXBISSA (E1–E6) que acreditan al estar firmados. */
const NX_TIPOS_DOC = [
  'SOLICITUD' => 'E1 · Solicitud de acceso', 'NDA' => 'E2 · Acuerdo Marco o NDA', 'FICHA' => 'E3 · Ficha del proyecto',
  'CONTRATO' => 'E4 · Contrato de servicios', 'DIFUSION' => 'E5 · Autorización de difusión',
  'INVSTIA' => 'E6 · Consentimiento INVSTIA', 'REVISION' => 'Revisión de especialista', 'CIERRE' => 'Documento de cierre', 'OTRO' => 'Otro',
];

/* Puertas de cada etapa (sección 4 bis del modelo de datos).
 * 'docs' se comprueban solos con los documentos del expediente; 'confirmar' los confirma el administrador. */
const NX_PUERTAS = [
  'IDEA' => ['docs' => [], 'confirmar' => []],
  'SCREENING' => ['docs' => ['NDA', 'FICHA'], 'confirmar' => []],
  'VALIDATION' => ['docs' => ['NDA', 'FICHA', 'CONTRATO'], 'confirmar' => []],
  'INVESTMENT_CASE' => ['docs' => ['NDA', 'FICHA', 'CONTRATO'], 'confirmar' => [
    'Los datos clave constan al menos como documentados (no solo declarados).',
    'Ninguna revisión técnica está en rojo.',
    'Si hay revisión regulatoria de bloqueo (HARD_GATE), está resuelta.']],
  'READY' => ['docs' => ['NDA', 'FICHA', 'CONTRATO', 'REVISION'], 'confirmar' => [
    'Las revisiones las firma el especialista de cada disciplina (verde, o ámbar explicado), no NEXBISSA.',
    'La decisión de pasar a Estructurado queda registrada con autor y fecha.']],
  'FUNDED' => ['docs' => ['NDA', 'FICHA', 'CONTRATO', 'CIERRE'], 'confirmar' => ['El cierre está firmado por las partes (contrato, acuerdo o prueba de pago).']],
  'EXECUTION' => ['docs' => ['NDA', 'FICHA', 'CONTRATO'], 'confirmar' => ['El inicio de la ejecución está documentado.']],
  'COMPLETED' => ['docs' => ['NDA', 'FICHA', 'CONTRATO'], 'confirmar' => ['El fin está documentado.']],
];

function nx_cfg($k = null) {
  static $c = null;
  if ($c === null) $c = require __DIR__ . '/config-area.php';
  return $k === null ? $c : ($c[$k] ?? null);
}
function nx_dir() {
  $d = dirname(__DIR__) . '/datos';
  if (!is_dir($d)) { @mkdir($d, 0700, true); }
  if (!is_file($d . '/.htaccess')) @file_put_contents($d . '/.htaccess', "Require all denied\n");
  return $d;
}

/* ── Almacenamiento: leer y modificar un JSON con bloqueo exclusivo y escritura atómica ── */
function nx_leer($nombre, $vacio = []) {
  $f = nx_dir() . '/' . $nombre . '.json';
  if (!is_file($f)) return $vacio;
  $h = fopen($f, 'r'); flock($h, LOCK_SH);
  $j = json_decode(stream_get_contents($h), true);
  flock($h, LOCK_UN); fclose($h);
  return is_array($j) ? $j : $vacio;
}
function nx_modificar($nombre, callable $fn, $vacio = []) {
  $d = nx_dir();
  $lock = fopen($d . '/' . $nombre . '.lock', 'c');
  flock($lock, LOCK_EX);
  $f = $d . '/' . $nombre . '.json';
  $datos = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
  if (!is_array($datos)) $datos = $vacio;
  $res = $fn($datos);
  $tmp = $f . '.' . bin2hex(random_bytes(4)) . '.tmp';
  file_put_contents($tmp, json_encode($datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
  @chmod($tmp, 0600);
  rename($tmp, $f);
  flock($lock, LOCK_UN); fclose($lock);
  return $res;
}
function nx_area() { return nx_leer('area', ['usuarios' => [], 'proyectos' => [], 'siguiente' => 1]); }
function nx_registro($quien, $que) {
  $l = gmdate('Y-m-d\TH:i:s\Z') . "\t" . str_replace(["\t", "\n", "\r"], ' ', $quien) . "\t" . str_replace(["\t", "\n", "\r"], ' ', $que) . "\n";
  file_put_contents(nx_dir() . '/registro.log', $l, FILE_APPEND | LOCK_EX);
}

/* ── Utilidades ── */
function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function nx_post($k, $max = 2000) {
  $v = isset($_POST[$k]) && is_string($_POST[$k]) ? trim(str_replace("\0", '', $_POST[$k])) : '';
  return mb_substr($v, 0, $max);
}
function nx_email_ok($s) { return (bool) filter_var($s, FILTER_VALIDATE_EMAIL) && strlen($s) <= 190; }
function nx_url_ok($s) { return $s === '' || (preg_match('~^https://[^\s<>"]+$~i', $s) && filter_var($s, FILTER_VALIDATE_URL)); }
function nx_ip() { return hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|nx'); }
function nx_https() { return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'; }
function nx_base() {
  return (nx_https() ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
}
function nx_es_admin($email) { return in_array(strtolower($email), array_map('strtolower', nx_cfg('admins')), true); }
function nx_fecha($iso) { return $iso ? date('d/m/Y', strtotime($iso)) : '—'; }

/* ── Idioma ── */
function nx_lang($forzar = null) {
  static $l = null;
  if ($forzar !== null) $l = $forzar;
  if ($l !== null) return $l;
  $ok = ['es', 'en', 'pt'];
  if (isset($_GET['lang']) && in_array($_GET['lang'], $ok, true)) $l = $_GET['lang'];
  elseif (!empty($_SESSION['nx_lang']) && in_array($_SESSION['nx_lang'], $ok, true)) $l = $_SESSION['nx_lang'];
  else {
    $a = strtolower($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');
    $l = strpos($a, 'pt') === 0 ? 'pt' : (strpos($a, 'en') === 0 ? 'en' : 'es');
  }
  return $l;
}
function t($k) { static $T = null; if ($T === null) $T = require __DIR__ . '/textos.php'; return $T[nx_lang()][$k] ?? $T['es'][$k] ?? $k; }
function nx_sector($k) {
  $m = nx_lang() === 'en' ? NX_SECTORES_EN : (nx_lang() === 'pt' ? NX_SECTORES_PT : NX_SECTORES);
  return $m[$k] ?? $k;
}

/* ── Sesión ── */
function nx_sesion() {
  if (session_status() === PHP_SESSION_ACTIVE) return;
  session_name('NXAREA');
  session_set_cookie_params(['lifetime' => 0, 'path' => rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/', 'secure' => nx_https(), 'httponly' => true, 'samesite' => 'Lax']);
  ini_set('session.use_strict_mode', '1');
  ini_set('session.use_only_cookies', '1');
  session_start();
}
function nx_cabeceras() {
  header('X-Robots-Tag: noindex, nofollow');
  header('Cache-Control: private, no-store');
  header('X-Content-Type-Options: nosniff');
  header('Referrer-Policy: no-referrer');
  header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; font-src 'self'; script-src 'none'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
}
/* Devuelve el correo del usuario con sesión válida o null. */
function nx_usuario() {
  nx_sesion();
  if (empty($_SESSION['nx_email'])) return null;
  $ahora = time();
  if ($ahora - ($_SESSION['nx_ultimo'] ?? 0) > 60 * nx_cfg('minutos_inactividad') || $ahora - ($_SESSION['nx_inicio'] ?? 0) > 3600 * nx_cfg('horas_maximas')) {
    nx_cerrar(); return null;
  }
  $email = $_SESSION['nx_email'];
  // Si el administrador da de baja al usuario, la sesión deja de valer en el siguiente clic.
  if (!nx_es_admin($email)) {
    $a = nx_area();
    if (empty($a['usuarios'][$email]) || empty($a['usuarios'][$email]['activo'])) { nx_cerrar(); return null; }
  }
  $_SESSION['nx_ultimo'] = $ahora;
  return $email;
}
function nx_exigir($admin = false) {
  $u = nx_usuario();
  if (!$u) { header('Location: ./?fin=1', true, 303); exit; }
  if ($admin && !nx_es_admin($u)) { http_response_code(403); exit('403'); }
  return $u;
}
function nx_cerrar() {
  nx_sesion();
  $_SESSION = [];
  if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
  }
  session_destroy();
}
function nx_csrf() {
  nx_sesion();
  if (empty($_SESSION['nx_csrf'])) $_SESSION['nx_csrf'] = bin2hex(random_bytes(32));
  return $_SESSION['nx_csrf'];
}
function nx_csrf_campo() { return '<input type="hidden" name="csrf" value="' . e(nx_csrf()) . '">'; }
function nx_csrf_ok() {
  nx_sesion();
  return isset($_POST['csrf'], $_SESSION['nx_csrf']) && is_string($_POST['csrf']) && hash_equals($_SESSION['nx_csrf'], $_POST['csrf']);
}

/* ── Enlaces de acceso de un solo uso ── */
function nx_pedir_enlace($email) {
  $email = strtolower($email);
  $c = nx_cfg();
  $ahora = time();
  $ip = nx_ip();
  // Límite de peticiones (cuenta también las de correos no dados de alta, para no dar pistas).
  $limitado = nx_modificar('tokens', function (&$d) use ($email, $ip, $ahora, $c) {
    $d['pet'] = array_values(array_filter($d['pet'] ?? [], fn($p) => $p['t'] > $ahora - 3600));
    $d['tok'] = array_filter($d['tok'] ?? [], fn($x) => $x['exp'] > $ahora);
    $porCorreo = count(array_filter($d['pet'], fn($p) => $p['e'] === hash('sha256', $email) && $p['t'] > $ahora - 900));
    $porIp = count(array_filter($d['pet'], fn($p) => $p['ip'] === $ip));
    if ($porCorreo >= $c['max_por_correo'] || $porIp >= $c['max_por_ip']) return true;
    $d['pet'][] = ['t' => $ahora, 'e' => hash('sha256', $email), 'ip' => $ip];
    return false;
  });
  if ($limitado) return 'limite';
  $a = nx_area();
  $alta = nx_es_admin($email) || (!empty($a['usuarios'][$email]) && !empty($a['usuarios'][$email]['activo']));
  if (!$alta) { nx_registro($email, 'pide enlace sin estar dado de alta'); return 'ok'; }
  $token = bin2hex(random_bytes(32));
  nx_modificar('tokens', function (&$d) use ($token, $email, $ahora, $c) {
    $d['tok'][hash('sha256', $token)] = ['e' => $email, 'exp' => $ahora + 60 * $c['minutos_enlace']];
  });
  $lang = nx_lang();
  if (!nx_es_admin($email) && !empty($a['usuarios'][$email]['lang'])) $lang = $a['usuarios'][$email]['lang'];
  $antes = nx_lang();
  nx_lang($lang);
  $enlace = nx_base() . '/entrar.php?t=' . $token . '&lang=' . $lang;
  $cuerpo = sprintf(t('mail'), $c['minutos_enlace'], $enlace);
  $cab = 'From: ' . $c['nombre_remitente'] . ' <' . $c['remitente'] . ">\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n";
  $ok = @mail($email, '=?UTF-8?B?' . base64_encode(t('asunto')) . '?=', $cuerpo, $cab, '-f' . $c['remitente']);
  nx_lang($antes);
  nx_registro($email, $ok ? 'enlace enviado' : 'FALLO al enviar el enlace');
  return 'ok';
}
/* Consume el token (solo una vez) y abre la sesión. */
function nx_usar_enlace($token) {
  if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) return false;
  $h = hash('sha256', $token);
  $email = nx_modificar('tokens', function (&$d) use ($h) {
    $x = $d['tok'][$h] ?? null;
    unset($d['tok'][$h]);
    return ($x && $x['exp'] > time()) ? $x['e'] : null;
  });
  if (!$email) return false;
  nx_sesion();
  session_regenerate_id(true);
  $_SESSION = ['nx_email' => $email, 'nx_inicio' => time(), 'nx_ultimo' => time(), 'nx_lang' => nx_lang()];
  nx_registro($email, 'entra en el área privada');
  return true;
}

/* ── Proyectos ── */
function nx_proyectos_de($email) {
  $a = nx_area();
  if (nx_es_admin($email)) return $a['proyectos'];
  $ids = $a['usuarios'][$email]['proyectos'] ?? [];
  return array_intersect_key($a['proyectos'], array_flip($ids));
}
function nx_docs_firmados(array $p) {
  $f = [];
  foreach ($p['documentos'] ?? [] as $d) if (($d['estado'] ?? '') === 'firmado') $f[$d['tipo']] = true;
  return $f;
}
/* Etapa NEXBISSA (E1–E6) deducida de los documentos firmados: nadie la marca a mano. */
function nx_etapa_nexbissa(array $p) {
  $f = nx_docs_firmados($p);
  if (!empty($f['CONTRATO'])) return 'E4';
  if (!empty($f['FICHA'])) return 'E3';
  if (!empty($f['NDA'])) return 'E2';
  return 'E1';
}
/* Qué falta para entrar en una etapa: lista de documentos que no constan firmados. */
function nx_faltan(array $p, $etapa) {
  $f = nx_docs_firmados($p);
  return array_values(array_filter(NX_PUERTAS[$etapa]['docs'], fn($t) => empty($f[$t])));
}

/* ── Plantilla ── */
function nx_cabecera($titulo, $usuario = null) {
  nx_cabeceras();
  $l = nx_lang();
  $html = ['es' => 'es', 'en' => 'en', 'pt' => 'pt-BR'][$l];
  $acceso = ['es' => '../es/acceso.html', 'en' => '../en/access.html', 'pt' => '../pt-br/acesso.html'][$l];
  echo '<!doctype html><html lang="' . $html . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
  echo '<meta name="robots" content="noindex, nofollow"><title>' . e($titulo) . ' — NEXBISSA</title>';
  echo '<link rel="icon" href="../assets/favicon.svg" type="image/svg+xml"><link rel="stylesheet" href="../assets/styles.css"><link rel="stylesheet" href="area.css"></head><body>';
  echo '<header class="header"><div class="wrap"><a class="brand" href="' . ($usuario ? 'panel.php' : $acceso) . '" aria-label="NEXBISSA">';
  echo '<svg width="34" height="34" viewBox="0 0 100 100" aria-hidden="true"><polygon points="18,82 31,82 43,18 30,18" fill="#FFFFFF"/><polygon points="30,18 44,18 66,82 52,82" fill="#FFFFFF"/><polygon points="56,82 69,82 81,18 68,18" fill="#4A86C5"/></svg>';
  echo '<span class="brand-name">NEXBISSA</span></a><div class="header-actions">';
  if ($usuario && nx_es_admin($usuario)) echo '<nav class="nav"><a href="panel.php">Proyectos</a><a href="admin.php">Administración</a></nav>';
  if (!$usuario || !nx_es_admin($usuario)) {
    $q = basename($_SERVER['SCRIPT_NAME']) . (isset($_GET['id']) ? '?id=' . rawurlencode($_GET['id']) . '&' : '?');
    echo '<div class="lang">';
    foreach (['en' => 'EN', 'es' => 'ES', 'pt' => 'PT'] as $k => $v) {
      echo '<a href="' . e($q . 'lang=' . $k) . '"' . ($k === $l ? ' aria-current="page"' : '') . '>' . $v . '</a>' . ($k !== 'pt' ? '<span aria-hidden="true">|</span>' : '');
    }
    echo '</div>';
  }
  if ($usuario) echo '<form method="post" action="salir.php" class="salir">' . nx_csrf_campo() . '<button type="submit" class="btn btn--linea btn--small">' . e(t('salir')) . '</button></form>';
  echo '</div></div></header><main id="main">';
}
function nx_pie() {
  echo '</main><footer class="footer"><div class="wrap"><p class="legal">' . e(t('aviso')) . '</p></div></footer></body></html>';
}
