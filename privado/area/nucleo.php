<?php
require_once __DIR__ . '/../ip-real.php'; // IP real tras Cloudflare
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
  'SOLICITUD' => 'Solicitud de registro', 'NDA' => 'Acuerdo Marco (o NDA) firmado', 'FICHA' => 'Ficha de encargo (Anexo A)', 'AUTORIZACION' => 'Carta de autorización para presentar (02b)', 'AUT_PROV' => 'Autorización provisional del titular (mensaje, 15 días)',
  'CONTRATO' => 'Contrato de servicios', 'DIFUSION' => 'Difusión autorizada en la Ficha',
  'INVSTIA' => 'Autorización INVSTIA en la Ficha', 'ALTA' => 'Acta de Alta (aceptación del titular)',
  'NDA_IN' => 'NDA de reconocimiento de introducción (NDA-IN)', 'REVISION' => 'Revisión de especialista', 'CIERRE' => 'Documento de cierre', 'OTRO' => 'Otro',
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
function nx_area() { return nx_leer('area', []) + ['usuarios' => [], 'proyectos' => [], 'solicitudes' => [], 'intereses' => [], 'contador' => [], 'equipo' => []]; }
/* Referencia del expediente, la misma que usa la hoja «Expedientes»: NXB-AAAA-NNN. */
function nx_nueva_ref(array &$a) {
  $y = date('Y');
  $a += ['contador' => []];
  $n = max((int) ($a['contador'][$y] ?? 0), $y === '2026' ? (int) nx_cfg('ultimo_numero_2026') : 0) + 1;
  while (isset($a['proyectos'][sprintf('NXB-%s-%03d', $y, $n)])) $n++;
  $a['contador'][$y] = $n;
  return sprintf('NXB-%s-%03d', $y, $n);
}
/* Aviso interno a NEXBISSA: pasa por el centro de alertas (alertas.php), que lo registra, lo clasifica y lo envía por correo. */
function nx_avisar($asunto, $cuerpo) {
  [$nivel, $area] = nx_alerta_clasificar($asunto);
  return nx_alerta($nivel, $area, $asunto, $cuerpo);
}
function nx_mail($para, $asunto, $cuerpo) {
  if (nx_sin_correo($para)) return false; // persona sin correo: se le comunica por su canal (teléfono, en persona, papel)
  $c = nx_cfg();
  $cab = 'From: ' . $c['nombre_remitente'] . ' <' . $c['remitente'] . ">\r\nReply-To: " . $c['contacto'] . "\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n";
  return @mail($para, '=?UTF-8?B?' . base64_encode($asunto) . '?=', $cuerpo, $cab, '-f' . $c['remitente']);
}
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
function t($k) {
  static $T = null;
  if ($T === null) {
    $T = require __DIR__ . '/textos.php';
    if (is_file(__DIR__ . '/textos-onboarding.php')) $T = array_replace_recursive($T, require __DIR__ . '/textos-onboarding.php');
    if (is_file(__DIR__ . '/textos-recorrido.php')) $T = array_replace_recursive($T, require __DIR__ . '/textos-recorrido.php');
  }
  return $T[nx_lang()][$k] ?? $T['es'][$k] ?? $k;
}
function nx_sector($k) {
  $m = nx_lang() === 'en' ? NX_SECTORES_EN : (nx_lang() === 'pt' ? NX_SECTORES_PT : NX_SECTORES);
  return $m[$k] ?? $k;
}

/* ── Sesión ── */
function nx_sesion() {
  if (session_status() === PHP_SESSION_ACTIVE) return;
  session_name('NXAREA');
  $ruta = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/';
  if (PHP_VERSION_ID >= 70300) session_set_cookie_params(['lifetime' => 0, 'path' => $ruta, 'secure' => nx_https(), 'httponly' => true, 'samesite' => 'Lax']);
  else session_set_cookie_params(0, $ruta . '; samesite=Lax', '', nx_https(), true);
  ini_set('session.use_strict_mode', '1');
  ini_set('session.use_only_cookies', '1');
  session_start();
}
function nx_cabeceras() {
  header('X-Robots-Tag: noindex, nofollow');
  header('Cache-Control: private, no-store');
  header('X-Content-Type-Options: nosniff');
  header('Referrer-Policy: no-referrer');
  header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; font-src 'self'; script-src 'self' https://challenges.cloudflare.com; frame-src https://challenges.cloudflare.com; connect-src 'self' https://challenges.cloudflare.com; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
}
/* Devuelve el correo del usuario con sesión válida o null. */
function nx_usuario() {
  nx_sesion();
  if (empty($_SESSION['nx_email']) && !nx_recordar_usar()) return null;
  $ahora = time();
  if ($ahora - ($_SESSION['nx_ultimo'] ?? 0) > 60 * nx_cfg('minutos_inactividad') || $ahora - ($_SESSION['nx_inicio'] ?? 0) > 3600 * nx_cfg('horas_maximas')) {
    nx_cerrar(); return null;
  }
  $email = $_SESSION['nx_email'];
  // Si el administrador da de baja al usuario, la sesión deja de valer en el siguiente clic.
  if (!nx_es_admin($email)) {
    $a = nx_area();
    if (empty($a['usuarios'][$email]) || empty($a['usuarios'][$email]['activo'])) { nx_cerrar(); return null; }
  }  if (function_exists('nx_es_demo') && nx_es_demo($email) && nx_demo_control()) { nx_cerrar(); return null; } // demostración caducada o abierta en otro dispositivo
  if (function_exists('nx_es_demo') && nx_es_demo($email) && !in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), ['demo.php', 'salir.php'], true)) { $_SESSION['nx_ultimo'] = $ahora; header('Location: demo.php', true, 303); exit; } // el usuario de demostración solo ve la presentación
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
  nx_recordar_borrar();
  $_SESSION = [];
  if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], '', $p['secure'], true);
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
    $d['pet'] = array_values(array_filter($d['pet'] ?? [], function ($p) use ($ahora) { return $p['t'] > $ahora - 3600; }));
    $d['tok'] = array_filter($d['tok'] ?? [], function ($x) use ($ahora) { return $x['exp'] > $ahora; });
    $porCorreo = count(array_filter($d['pet'], function ($p) use ($email, $ahora) { return $p['e'] === hash('sha256', $email) && $p['t'] > $ahora - 900; }));
    $porIp = count(array_filter($d['pet'], function ($p) use ($ip) { return $p['ip'] === $ip; }));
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
  nx_abrir_sesion($email, 'enlace');
  if (function_exists('nx_2fa_confiar') && !nx_2fa_exento($email)) nx_2fa_confiar($email); // el enlace ya prueba que tiene el correo
  return true;
}
function nx_abrir_sesion($email, $via) {
  nx_sesion();
  session_regenerate_id(true);
  $_SESSION = ['nx_email' => $email, 'nx_inicio' => time(), 'nx_ultimo' => time(), 'nx_lang' => nx_lang(), 'nx_via' => $via, 'nx_via_t' => time()];
  nx_registro($email, 'entra en el área privada (' . $via . ')');
}
function nx_alta_activa($email) {
  if (nx_es_admin($email)) return true;
  if (function_exists('nx_es_demo') && nx_es_demo($email) && nx_demo_caducado()) return false; // demostración caducada
  $a = nx_area();
  return !empty($a['usuarios'][$email]) && !empty($a['usuarios'][$email]['activo']);
}

/* ── Clave personal ──
 * La primera entrada es siempre con el enlace del correo (así se comprueba que el correo es suyo). Después cada
 * usuario puede crear su clave en «Mi cuenta» y entrar con correo y clave. El enlace queda para recuperar el acceso.
 * Las claves se guardan con password_hash en claves.json, aparte del resto de datos. */
function nx_tiene_clave($email) { $c = nx_leer('claves', []); return !empty($c[strtolower($email)]['h']); }
function nx_clave_valida($pass, $email) {
  if (!is_string($pass) || strlen($pass) < 10 || strlen($pass) > 200) return false;
  if (stripos($pass, explode('@', $email)[0]) !== false) return false;
  return preg_match('/[A-Za-z]/', $pass) && preg_match('/[0-9]/', $pass);
}
function nx_guardar_clave($email, $pass) {
  $email = strtolower($email);
  nx_modificar('claves', function (&$c) use ($email, $pass) { $c[$email] = ['h' => password_hash($pass, PASSWORD_DEFAULT), 'f' => date('c')]; });
  // Cambiar la clave cierra los «recordarme» de otros dispositivos.
  nx_modificar('tokens', function (&$d) use ($email) { $d['rec'] = array_filter($d['rec'] ?? [], function ($r) use ($email) { return $r['e'] !== $email; }); $d['disp'] = array_filter($d['disp'] ?? [], function ($r) use ($email) { return $r['e'] !== $email; }); });
  nx_registro($email, 'crea o cambia su clave');
}
/* Devuelve 'ok', 'mal' o 'limite'. Mismo mensaje si el correo no existe, no tiene clave o la clave es incorrecta. */
function nx_login_clave($email, $pass, $recordar) {
  $email = strtolower($email); $ip = nx_ip(); $ahora = time(); $he = hash('sha256', $email);
  $limitado = nx_modificar('tokens', function (&$d) use ($he, $ip, $ahora) {
    $d['fal'] = array_values(array_filter($d['fal'] ?? [], function ($f) use ($ahora) { return $f['t'] > $ahora - 3600; }));
    $pc = count(array_filter($d['fal'], function ($f) use ($he, $ahora) { return $f['e'] === $he && $f['t'] > $ahora - 900; }));
    $pi = count(array_filter($d['fal'], function ($f) use ($ip) { return $f['ip'] === $ip; }));
    return $pc >= 5 || $pi >= 20;
  });
  if ($limitado) return 'limite';
  $c = nx_leer('claves', []);
  $h = $c[$email]['h'] ?? password_hash('x' . bin2hex(random_bytes(8)), PASSWORD_DEFAULT); // mismo tiempo de respuesta
  $ok = password_verify($pass, $h) && !empty($c[$email]['h']) && nx_alta_activa($email);
  if (!$ok) {
    nx_modificar('tokens', function (&$d) use ($he, $ip, $ahora) { $d['fal'][] = ['t' => $ahora, 'e' => $he, 'ip' => $ip]; });
    nx_registro($email, 'clave incorrecta o sin acceso');
    return 'mal';
  }
  if (password_needs_rehash($h, PASSWORD_DEFAULT)) nx_guardar_clave($email, $pass);
  if (function_exists('nx_2fa_pedir') && !nx_2fa_exento($email) && !nx_2fa_confiable($email)) { nx_2fa_pedir($email, $recordar); return 'codigo'; } // doble verificación: dispositivo nuevo
  nx_abrir_sesion($email, 'clave');
  if ($recordar) nx_recordar_crear($email);
  return 'ok';
}

/* ── «Mantener la sesión iniciada en este dispositivo» (30 días) ── */
function nx_cookie_ruta() { return rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/'; }
function nx_set_cookie($n, $v, $exp) {
  if (PHP_VERSION_ID >= 70300) setcookie($n, $v, ['expires' => $exp, 'path' => nx_cookie_ruta(), 'secure' => nx_https(), 'httponly' => true, 'samesite' => 'Lax']);
  else setcookie($n, $v, $exp, nx_cookie_ruta() . '; samesite=Lax', '', nx_https(), true);
}
function nx_recordar_crear($email) {
  $sel = bin2hex(random_bytes(9)); $val = bin2hex(random_bytes(32)); $exp = time() + 30 * 86400;
  nx_modificar('tokens', function (&$d) use ($sel, $val, $email, $exp) {
    $d['rec'] = array_filter($d['rec'] ?? [], function ($r) { return $r['exp'] > time(); });
    $d['rec'][$sel] = ['e' => $email, 'h' => hash('sha256', $val), 'exp' => $exp];
  });
  nx_set_cookie('NXREC', $sel . ':' . $val, $exp);
}
function nx_recordar_usar() {
  $c = $_COOKIE['NXREC'] ?? '';
  if (!is_string($c) || !preg_match('/^([a-f0-9]{18}):([a-f0-9]{64})$/', $c, $m)) return false;
  $email = nx_modificar('tokens', function (&$d) use ($m) {
    $r = $d['rec'][$m[1]] ?? null;
    unset($d['rec'][$m[1]]); // un solo uso: se renueva en cada entrada
    return ($r && $r['exp'] > time() && hash_equals($r['h'], hash('sha256', $m[2]))) ? $r['e'] : null;
  });
  if (!$email || !nx_alta_activa($email)) { nx_set_cookie('NXREC', '', time() - 3600); return false; }
  nx_abrir_sesion($email, 'recordado');
  nx_recordar_crear($email);
  return true;
}
function nx_recordar_borrar() {
  $c = $_COOKIE['NXREC'] ?? '';
  if (is_string($c) && preg_match('/^([a-f0-9]{18}):/', $c, $m)) nx_modificar('tokens', function (&$d) use ($m) { unset($d['rec'][$m[1]]); });
  if (isset($_COOKIE['NXREC'])) nx_set_cookie('NXREC', '', time() - 3600);
}

/* ── Proyectos ── */
function nx_proyectos_de($email) {
  $a = nx_area();
  if (nx_es_admin($email)) return $a['proyectos'];
  $ids = array_merge($a['usuarios'][$email]['proyectos'] ?? [], nx_presentados_a($email, $a), array_keys(nx_proyectos_equipo($email, $a)));
  return array_intersect_key($a['proyectos'], array_flip($ids));
}
/* Proyectos abiertos a una contraparte (T8 firmada para ella). */
function nx_presentados_a($email, $a = null) {
  $a = $a ?: nx_area();
  $ids = [];
  foreach ($a['intereses'] as $i) if ($i['email'] === $email && $i['estado'] === 'abierto') $ids[] = $i['proyecto'];
  return $ids;
}
/* Papel del usuario en un proyecto: admin, promotor, contraparte o null. */
function nx_rol_en($email, $id, $a = null) {
  if (nx_es_admin($email)) return 'admin';
  $a = $a ?: nx_area();
  if (in_array($id, $a['usuarios'][$email]['proyectos'] ?? [], true)) return 'promotor';
  if (in_array($id, nx_presentados_a($email, $a), true)) return 'contraparte';
  if (isset(nx_proyectos_equipo($email, $a)[$id])) return 'equipo';
  return null;
}
function nx_es_partner($email, $a = null) {
  $a = $a ?: nx_area();
  return in_array('partner', $a['usuarios'][$email]['roles'] ?? [], true);
}
/* Un partner ve oportunidades solo con el NDA de contraparte firmado. */
function nx_partner_activo($email, $a = null) {
  $a = $a ?: nx_area();
  return nx_es_partner($email, $a) && ($a['usuarios'][$email]['nda_partner'] ?? '') === 'firmado';
}
/* Un proyecto sale en el escaparate solo si es Proyecto NEXBISSA (OP1, CB1), tiene la ficha anónima completa,
 * está marcado «Mostrar» y el texto anónimo no usa lenguaje prohibido (OP1, CB4). */
function nx_es_oportunidad(array $p) {
  return nx_es_proyecto_nexbissa($p) && !empty($p['titulo_anonimo']) && !empty($p['publicar']) && nx_anonimo_aprobado($p)
    && !nx_palabras_prohibidas(($p['titulo_anonimo'] ?? '') . ' ' . ($p['resumen_anonimo'] ?? ''));
}
/* Huella del texto anónimo: si NEXBISSA lo cambia después de que el titular lo apruebe, la aprobación deja de valer
 * (Acuerdo Marco, cl. 4.4: el resumen anónimo consta aprobado por el Pagador). */
function nx_hash_anonimo(array $p) {
  $b = $p['busca'] ?? []; sort($b);
  return hash('sha256', json_encode([trim($p['titulo_anonimo'] ?? ''), trim($p['resumen_anonimo'] ?? ''), $p['rango'] ?? '', $b, $p['fase_escaparate'] ?? ''], JSON_UNESCAPED_UNICODE));
}
function nx_anonimo_aprobado(array $p) {
  return !empty($p['titulo_anonimo']) && ($p['anonimo_ok']['hash'] ?? '') === nx_hash_anonimo($p);
}
function nx_docs_firmados(array $p) {
  $f = [];
  foreach ($p['documentos'] ?? [] as $d) if (($d['estado'] ?? '') === 'firmado') $f[$d['tipo']] = true;
  return $f;
}
/* ── Recorrido NEXBISSA (Acuerdo Marco, Ficha de encargo y OP1 v1.6) ──
 * El estado se deduce de los documentos firmados y del filtro interno: nadie lo marca a mano.
 *   REGISTRADO  solicitud aprobada, expediente abierto
 *   MARCO       Acuerdo Marco firmado por el titular; falta la Ficha de encargo
 *   FILTRO      Ficha de encargo firmada; falta el filtro interno (CB2)
 *   PROYECTO    Proyecto NEXBISSA: Marco + Ficha con difusión + filtro SIGUE (CB1)
 *   ESCAPARATE  publicado en el área privada para usuarios aprobados
 *   DESCARTADO  el filtro interno decidió no seguir */
const NX_RECORRIDO = ['REGISTRADO', 'MARCO', 'FILTRO', 'PROYECTO', 'ESCAPARATE'];
function nx_etapa_nexbissa(array $p) {
  $f = nx_docs_firmados($p);
  $fil = $p['filtro']['decision'] ?? '';
  if ($fil === 'DESCARTADO') return 'DESCARTADO';
  if (empty($f['NDA'])) return 'REGISTRADO';
  if (empty($f['FICHA']) || empty($f['AUTORIZACION'])) return 'MARCO';
  if ($fil !== 'SIGUE') return 'FILTRO';
  if (nx_es_oportunidad($p)) return 'ESCAPARATE';
  return 'PROYECTO';
}
/* CB1: es Proyecto NEXBISSA con Acuerdo Marco, Ficha con difusión autorizada y filtro SIGUE con dos personas. */
function nx_es_proyecto_nexbissa(array $p) {
  $f = nx_docs_firmados($p);
  $fil = $p['filtro'] ?? [];
  return !empty($f['NDA']) && !empty($f['FICHA']) && !empty($f['AUTORIZACION']) && !empty($f['DIFUSION'])
    && ($fil['decision'] ?? '') === 'SIGUE' && count(array_filter($fil['comite'] ?? [])) >= 2;
}
/* Qué falta para el escaparate, en frases para el administrador. */
function nx_falta_escaparate(array $p) {
  $f = nx_docs_firmados($p); $fil = $p['filtro'] ?? []; $x = [];
  if (empty($f['NDA'])) $x[] = 'Acuerdo Marco firmado por el titular';
  if (empty($f['FICHA'])) $x[] = 'Ficha de encargo firmada';
  if (empty($f['AUTORIZACION'])) $x[] = 'Carta de autorización para presentar (02b) firmada por el titular';
  if (empty($f['DIFUSION'])) $x[] = 'difusión autorizada en la Ficha (documento «Difusión autorizada» en firmado)';
  if (($fil['decision'] ?? '') !== 'SIGUE') $x[] = 'filtro interno con decisión SIGUE';
  elseif (count(array_filter($fil['comite'] ?? [])) < 2) $x[] = 'visto bueno de dos personas del comité de filtro';
  if (empty($p['titulo_anonimo'])) $x[] = 'título anónimo';
  elseif (!nx_anonimo_aprobado($p)) $x[] = 'aprobación del texto anónimo por el titular (la hace él desde su expediente)';
  if ($w = nx_palabras_prohibidas(($p['titulo_anonimo'] ?? '') . ' ' . ($p['resumen_anonimo'] ?? ''))) $x[] = 'quitar del texto anónimo: ' . implode(', ', $w);
  return $x;
}
/* OP1, CB4: palabras que no pueden aparecer en la ficha de escaparate (ES, PT y EN). */
function nx_palabras_prohibidas($texto) {
  $pat = ['rentabilidad', 'rentabilidade', 'inter[eé]s(es)?', 'juros?', 'retorno', 'returns?', 'yield', 'dividend[a-z]*', 'garantiz[a-z]*', 'garantid[a-z]*',
          'guarantee[a-z]*', 'invierta', 'invertir', 'invista', 'investir', 'invest', 'roi', 'irr'];
  $h = [];
  foreach ($pat as $r) if (preg_match('~\b(' . $r . ')\b~iu', $texto, $m)) $h[] = mb_strtolower($m[1]);
  return array_values(array_unique($h));
}

/* ── Interesados (OP1, fase C ter) ──
 * recibido → sigue (pide capacidad y compromiso) → capacidad_ok → alta_pedida (al titular) → alta_aceptada → abierto (Introducción)
 * Salidas: no_sigue, alta_rechazada, cerrado. Los estados antiguos (solicitado, t8_pedida) se leen como recibido y alta_pedida. */
const NX_INTERES_ESTADOS = ['recibido' => '1 · Recibido · responder en 3 días hábiles', 'sigue' => '2 · SIGUE · esperando prueba de capacidad y compromiso',
  'capacidad_ok' => '3 · Capacidad acreditada', 'alta_pedida' => '4 · Alta pedida al titular', 'alta_aceptada' => '5 · Alta ACEPTADA por el titular',
  'abierto' => '6 · Introducción hecha · expediente abierto', 'no_sigue' => 'NO SIGUE', 'alta_rechazada' => 'Alta RECHAZADA por el titular', 'cerrado' => 'Cerrado'];
function nx_interes_norm($e) { return ['solicitado' => 'recibido', 't8_pedida' => 'alta_pedida'][$e] ?? $e; }
function nx_interes_grupo($e) {
  $e = nx_interes_norm($e);
  if ($e === '') return '';
  if ($e === 'recibido') return 'recibido';
  if ($e === 'abierto') return 'abierto';
  if (in_array($e, ['no_sigue', 'alta_rechazada', 'cerrado'], true)) return 'cerrado';
  return 'verificacion';
}
/* Suma días hábiles (lunes a viernes) a una fecha. */
function nx_habiles($iso, $n) { $t = strtotime($iso); while ($n > 0) { $t += 86400; if (date('N', $t) < 6) $n--; } return date('c', $t); }

/* ── Citas con el equipo (reservas en nexbissa.com/reunion/, que redirige a la página de reservas) ──
 * Plan gratuito: un solo tipo de reunión («Reunión con NEXBISSA») y el campo «Motivo» decide de qué va.
 * Cuando el plan crezca, basta con cambiar aquí la URL de cada tipo por la de su propio Event Type.
 * Los enlaces abren la página de reservas con nombre, correo, empresa, referencia y motivo ya rellenos. */
const NX_CITAS = [
  'primera' => ['', 'Dudas o darme de alta'],
  'titular' => ['', 'Mi proyecto registrado'],
  'interesado' => ['', 'Una oportunidad del área privada'],
];
function nx_cita_url($tipo, array $d = []) {
  $q = ['Motivo=' . rawurlencode(NX_CITAS[$tipo][1])];
  foreach (['Name' => 'nombre', 'Email' => 'email', 'Contact Number' => 'telefono', 'Empresa' => 'empresa', 'Referencia NEXBISSA' => 'ref'] as $k => $c) if (!empty($d[$c])) $q[] = rawurlencode($k) . '=' . rawurlencode($d[$c]);
  return (NX_CITAS[$tipo][0] ?: dirname(nx_base()) . '/reunion/') . '?' . implode('&', $q);
}
function nx_cita_boton($tipo, array $d, $texto, $url = null) {
  return '<a class="btn btn--small ap-cita" href="' . e($url ?: nx_cita_url($tipo, $d)) . '" target="_blank" rel="noopener noreferrer">' . e($texto) . ' ↗</a>';
}
/* Botones de cita de un proyecto o de una invitación: primero el del equipo (primer hueco disponible de quien atienda
 * ese tipo de reunión) y después uno por cada persona asignada que tenga su propia agenda. Así cada proyecto
 * puede tener su equipo sin tocar el sistema de reservas: basta con asignar personas en Administración. */
function nx_citas_botones($tipo, array $d, array $codigos, $texto, $a = null) {
  $a = $a ?: nx_area();
  $h = nx_cita_boton($tipo, $d, $texto);
  $q = parse_url(nx_cita_url($tipo, $d), PHP_URL_QUERY);
  foreach (array_unique(array_filter($codigos)) as $c) {
    $o = $a['equipo'][$c] ?? null;
    if (!$o || empty($o['activo']) || empty($o['agenda'])) continue;
    $url = dirname(nx_base()) . '/reunion/?con=' . rawurlencode($c) . ($q ? '&' . $q : '');
    $h .= ' ' . nx_cita_boton($tipo, $d, sprintf(t('cita_con'), $o['nombre']), $url);
  }
  return $h;
}

/* ── Participación del equipo en cada proyecto ──
 * Cada persona del equipo participa en un proyecto con un papel y una forma de cobro. Lo que ve depende de ello:
 * sin el documento que fija cómo cobra en ese proyecto (D3 + R1, D6, O3 o coste aprobado) solo ve la ficha anónima y su tarea.
 * Papeles: originador del proyecto (sale solo del código de invitación), responsable, socio, especialista interno o externo.
 * El originador de cada interesado ve solo a ese interesado. */
const NX_PAPELES = ['originador' => 'Originador del proyecto', 'responsable' => 'Responsable del expediente', 'socio' => 'Socio (comité de filtro)',
  'especialista' => 'Especialista interno', 'externo' => 'Especialista externo'];
const NX_COBROS = ['d6' => 'Porcentaje en la Hoja de reparto (D6)', 'coste' => 'Importe fijo · orden O3 (coste aprobado)', 'entidad' => 'Parte de la entidad (sin cobro propio)'];
const NX_DOC_PAPEL = ['originador' => 'D3 firmado y aportación aceptada en el R1', 'responsable' => 'D3 firmado o cargo en GO2RING', 'socio' => 'Cargo o socio de GO2RING con confidencialidad',
  'especialista' => 'O3 firmada (importe fijo) o D6 firmada (porcentaje)', 'externo' => 'NDA y O3 firmados'];
/* Reparto de referencia sobre la base distribuible (D6, cláusula 3): solo propone, la D6 de cada operación decide. */
const NX_REPARTO_REF = ['entidad' => 30, 'originador' => 25, 'interesado' => 25, 'gestion' => 20];
function nx_codigo_de($email, $a = null) {
  $a = $a ?: nx_area();
  $c = $a['usuarios'][strtolower($email)]['codigo'] ?? '';
  return ($c && !empty($a['equipo'][$c]['activo'])) ? $c : '';
}
/* Participantes del proyecto: los guardados más el originador del código de invitación. */
function nx_participantes(array $p) {
  $x = $p['participantes'] ?? [];
  if (!empty($p['originador']) && !isset($x[$p['originador']])) $x[$p['originador']] = ['papel' => 'originador', 'cobro' => 'd6', 'estado' => 'activo', 'doc_ok' => '', 'tarea' => ''];
  return $x;
}
/* Proyectos en los que participa una persona del equipo, con su nivel: completo o anonimo. Incluye los proyectos
 * donde trajo a un interesado (solo verá ese interesado). */
function nx_proyectos_equipo($email, $a = null) {
  $a = $a ?: nx_area();
  $c = nx_codigo_de($email, $a);
  if (!$c) return [];
  $r = [];
  foreach ($a['proyectos'] as $id => $p) {
    $pt = nx_participantes($p)[$c] ?? null;
    // Ve el proyecto completo solo con su acuerdo firmado (según Zoho, o fuera de Zoho con OP2) o si es socio; si no, la versión anónima.
    $acu = in_array($a['equipo'][$c]['acuerdo'] ?? 'pendiente', ['firmado', 'no_aplica'], true);
    if ($pt && in_array($pt['estado'] ?? 'activo', ['activo', 'invitado'], true)) $r[$id] = (($pt['estado'] ?? '') === 'activo' && !empty($pt['doc_ok']) && $acu) ? 'completo' : 'anonimo';
  }
  foreach ($a['intereses'] as $i) if (($i['originador'] ?? '') === $c && !isset($r[$i['proyecto']])) $r[$i['proyecto']] = 'interesado';
  return $r;
}
/* Interesados que puede ver una persona del equipo en un proyecto. */
function nx_intereses_visibles($email, $id, $a = null) {
  $a = $a ?: nx_area();
  $c = nx_codigo_de($email, $a);
  $p = $a['proyectos'][$id] ?? [];
  $pt = nx_participantes($p)[$c] ?? null;
  $todos = $pt && ($pt['estado'] ?? '') === 'activo' && !empty($pt['doc_ok']) && in_array($pt['papel'], ['responsable', 'socio'], true)
    && in_array($a['equipo'][$c]['acuerdo'] ?? 'pendiente', ['firmado', 'no_aplica'], true);
  return array_filter($a['intereses'], function ($i) use ($id, $c, $todos) { return $i['proyecto'] === $id && ($todos || ($i['originador'] ?? '') === $c); });
}
/* Avisa a los participantes activos de un proyecto (y a administración), salvo a quien hizo el cambio, y lo deja en Novedades.
 * Quien no tiene firmado cómo cobra recibe el aviso sin el detalle (avisos.php, nx_evento). */
function nx_avisar_proyecto($id, $asunto, $texto, $quien, $soloCompletos = true) {
  nx_evento($id, $asunto, $texto, $quien, $soloCompletos ? [] : ['anon' => $texto]);
}

/* ── Equipo y códigos de originador (registro R2) ──
 * Cada persona del equipo que trae proyectos o interesados tiene un código. Su enlace de invitación lleva ?o=CÓDIGO;
 * el código viaja con la solicitud y queda en el expediente: así consta quién originó cada proyecto (Ficha, fila «Originador»). */
const NX_ROLES_EQUIPO = ['colaborador' => 'Partner NEXBISSA · colaborador comercial (D3)', 'juridico' => 'Profesional jurídico que aporta negocio (D7; D5 si presta servicios)', 'socio' => 'Socio o administración', 'externo' => 'Especialista externo (NDA + O3)', 'otro' => 'Otro'];
function nx_codigo_ok($c) { return is_string($c) && preg_match('/^OR-[A-Z2-9]{4}$/', $c); }
function nx_nuevo_codigo(array $a) {
  $abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
  do { $c = 'OR-'; for ($i = 0; $i < 4; $i++) $c .= $abc[random_int(0, strlen($abc) - 1)]; } while (isset($a['equipo'][$c]));
  return $c;
}
/* Devuelve la ficha del originador si el código existe y está activo. */
function nx_originador($c, $a = null) {
  if (!nx_codigo_ok($c)) return null;
  $a = $a ?: nx_area();
  $o = $a['equipo'][$c] ?? null;
  return ($o && !empty($o['activo'])) ? $o : null;
}
/* Guarda en la sesión el código que trae el enlace de invitación (?o=OR-XXXX). */
function nx_capturar_invitacion() {
  nx_sesion();
  $c = strtoupper(trim((string) ($_GET['o'] ?? '')));
  if ($c !== '' && nx_originador($c)) $_SESSION['nx_orig'] = $c;
  return $_SESSION['nx_orig'] ?? '';
}

/* ── Papel y en persona ──
 * No todos los clientes usan la plataforma. Una persona del equipo puede darles de alta en persona (alta asistida), recoger
 * documentos firmados en papel y registrar aprobaciones recibidas por teléfono o por escrito. Todo queda en el mismo
 * expediente: el papel firmado vale desde que se firma, y se registra con el modelo OP2 en 5 días hábiles (copia en Zoho Sign).
 * Quien no tiene correo recibe una dirección interna «@sin-correo.invalid»: no entra ni recibe correos hasta que pasa a digital. */
const NX_CANALES = ['web' => 'En la web', 'presencial' => 'En persona', 'telefono' => 'Por teléfono', 'papel' => 'Formulario en papel', 'mensajeria' => 'WhatsApp o mensajería', 'otro' => 'Otro'];
const NX_FORMAS = ['zoho' => 'Firma electrónica', 'papel' => 'Papel (original)', 'escaneado' => 'Copia escaneada o foto', 'pantalla' => 'Firma en pantalla (NEXBISSA)', 'otro' => 'Otro sistema de firma'];
function nx_sin_correo($e) { return substr(strtolower((string) $e), -19) === '@sin-correo.invalid'; }
function nx_correo_interno() { return 'p-' . bin2hex(random_bytes(5)) . '@sin-correo.invalid'; }
function nx_es_fisico(array $d) { return in_array($d['forma'] ?? 'zoho', ['papel', 'escaneado', 'pantalla', 'otro'], true); }
/* Usuarios que se gestionan fuera de la plataforma: sin correo o sin acceso digital todavía. */
function nx_fuera_plataforma(array $us, $email) { return nx_sin_correo($email) || (isset($us['digital']) && !$us['digital']); }
/* Lo que falta para que lo físico quede reflejado en lo digital. Cada elemento: [proyecto, texto, vence (Y-m-d o ''), ancla]. */
function nx_pendientes_fisico(array $a) {
  $r = [];
  foreach ($a['proyectos'] as $id => $p) foreach ($p['documentos'] ?? [] as $n => $d) {
    if (!nx_es_fisico($d)) continue;
    $t = $d['titulo'] ?: (NX_TIPOS_DOC[$d['tipo']] ?? $d['tipo']);
    if (($d['estado'] ?? '') === 'recibido' && !empty($d['entregado_por'])) $r[] = [$id, "Validar «{$t}», entregado en papel por " . ($a['equipo'][$d['entregado_por']]['nombre'] ?? $d['entregado_por']), '', 'documentos'];
    if (in_array($d['estado'] ?? '', ['firmado', 'recibido'], true) && empty($d['op2'])) $r[] = [$id, "Registrar en OP2 (copia en el sistema de firma): «{$t}»", $d['fecha'] ? substr(nx_habiles($d['fecha'], 5), 0, 10) : '', 'documentos'];
    if (($d['forma'] ?? '') === 'papel' && empty($d['original'])) $r[] = [$id, "Indicar dónde se guarda el original de «{$t}»", '', 'documentos'];
    if (nx_esc_necesita($d) && empty($d['escaneo'])) $r[] = [$id, "Subir el escaneo de «{$t}»", '', 'documentos'];
  }
  foreach ($a['solicitudes'] as $sid => $s) if (($s['estado'] ?? '') === 'pendiente' && !empty($s['presencial'])) $r[] = ['', ((($s['presencial']['modo'] ?? '') === 'pantalla' && empty($s['presencial']['firma'])) ? "Falta la firma en pantalla del alta $sid de " : "Aprobar el alta presencial $sid de ") . ($s['datos']['entidad'] ?? ''), '', 'solicitudes'];
  return $r;
}

/* ── Guía del equipo y ayudas breves de cada pantalla (textos-ayuda.php) ── */
function nx_ayuda() { static $A = null; if ($A === null) $A = is_file(__DIR__ . '/textos-ayuda.php') ? require __DIR__ . '/textos-ayuda.php' : []; return $A; }
/* Botón «?» que despliega una explicación breve y enlaza a la sección de la guía. */
function nx_q($k) {
  $q = nx_ayuda()['q'][$k] ?? null; if (!$q) return '';
  return '<span class="ap-q"><button type="button" aria-label="Qué es esto">?</button><span role="note">' . e($q[0]) . ' <a href="ayuda.php#' . e($q[1]) . '">Ver la guía →</a></span></span>';
}
/* Papeles que tiene una persona del equipo en sus proyectos (para destacar su parte de la guía). */
function nx_mis_papeles($email, $a = null) {
  $a = $a ?: nx_area(); $c = nx_codigo_de($email, $a); if (!$c) return [];
  $r = [];
  foreach ($a['proyectos'] as $p) { $pt = nx_participantes($p)[$c] ?? null; if ($pt && !in_array($pt['estado'] ?? 'activo', ['cerrado', 'rechazado'], true)) $r[$pt['papel']] = true; }
  foreach ($a['intereses'] as $i) if (($i['originador'] ?? '') === $c) $r['originador'] = true;
  if (!$r && ($a['equipo'][$c]['rol'] ?? '') === 'colaborador') $r['originador'] = true;
  return array_keys($r);
}

/* Correo de bienvenida a una persona nueva del equipo. */
function nx_bienvenida_equipo($nombre, $email, $cod) {
  $b = nx_base();
  return "Hola $nombre:\n\n"
    . "Ya forma parte del equipo NEXBISSA. Su código es $cod.\n\n"
    . "1. Entre al área privada con este correo ($email): $b/\n"
    . "   La primera vez recibirá un enlace de acceso; después puede crear una contraseña en «Mi cuenta».\n\n"
    . "2. Lea «Cómo funciona» (unos 10 minutos): qué ve, qué firma y cómo cobra cada papel, y por qué pasos va un proyecto.\n"
    . "   $b/ayuda.php\n\n"
    . "3. Sus enlaces de invitación (así consta que usted trajo a esa persona):\n"
    . "   · Para titulares de proyectos: $b/registro.php?puerta=presentar&o=$cod\n"
    . "   · Para interesados: $b/registro.php?puerta=valorar&o=$cod\n\n"
    . "Recuerde: solo verá los proyectos en los que participe y, hasta que conste firmado el documento que fija cómo cobra en cada uno, solo su ficha anónima. "
    . "La información de los proyectos es confidencial y no se contacta con titulares ni interesados al margen de NEXBISSA.\n\n"
    . "Dudas: access@nexbissa.com\n\nNEXBISSA\n";
}

/* Qué falta para entrar en una etapa: lista de documentos que no constan firmados. */
function nx_faltan(array $p, $etapa) {
  $f = nx_docs_firmados($p);
  return array_values(array_filter(NX_PUERTAS[$etapa]['docs'], function ($t) use ($f) { return empty($f[$t]); }));
}

require_once __DIR__ . '/operacion.php';
require_once __DIR__ . '/avisos.php';
require_once __DIR__ . '/alertas.php';
require_once __DIR__ . '/invitaciones.php';
require_once __DIR__ . '/escaneos.php';
require_once __DIR__ . '/reparto.php';
require_once __DIR__ . '/zoho-sync.php';
require_once __DIR__ . '/reuniones.php';
require_once __DIR__ . '/zoho-meeting.php';
require_once __DIR__ . '/reuniones-docs.php';
require_once __DIR__ . '/demo.php';
require_once __DIR__ . '/salas.php';
require_once __DIR__ . '/doble.php';
require_once __DIR__ . '/autorizacion.php';

/* ── Plantilla ── */
function nx_cabecera($titulo, $usuario = null) {
  nx_cabeceras();
  $l = nx_lang();
  $html = ['es' => 'es', 'en' => 'en', 'pt' => 'pt-BR'][$l];
  $acceso = ['es' => '../es/acceso.html', 'en' => '../en/access.html', 'pt' => '../pt-br/acesso.html'][$l];
  echo '<!doctype html><html lang="' . $html . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
  echo '<meta name="robots" content="noindex, nofollow"><title>' . e($titulo) . ' — NEXBISSA</title>';
  echo '<link rel="icon" href="../assets/favicon.svg" type="image/svg+xml"><link rel="stylesheet" href="../assets/styles.css"><link rel="stylesheet" href="area.css?v=20261217a"><script src="area.js?v=20261216a" defer></script><script src="../assets/chat.js?v=20261106b" defer></script></head><body>';
  echo '<header class="header"><div class="wrap"><a class="brand" href="' . ($usuario ? 'panel.php' : $acceso) . '" aria-label="NEXBISSA">';
  echo '<svg width="34" height="34" viewBox="0 0 100 100" aria-hidden="true"><polygon points="18,82 31,82 43,18 30,18" fill="#FFFFFF"/><polygon points="30,18 44,18 66,82 52,82" fill="#FFFFFF"/><polygon points="56,82 69,82 81,18 68,18" fill="#4A86C5"/></svg>';
  echo '<span class="brand-name">NEXBISSA</span></a><div class="header-actions">';
  $nov = '';
  if ($usuario && !(function_exists('nx_es_demo') && nx_es_demo($usuario))) { $nn = nx_novedades_nuevas($usuario); $nov = '<a href="panel.php#novedades">' . e(nx_tx('novedades')) . ($nn ? ' <span class="ap-badge">' . $nn . '</span>' : '') . '</a>'; }
  if ($usuario && function_exists('nx_es_demo') && nx_es_demo($usuario)) echo '<nav class="nav"><a href="demo.php">Demostración</a></nav>';
  elseif ($usuario && nx_es_admin($usuario)) {
    // Menú de administración: lo diario a la vista; el resto en «Más» (desplegable sin JavaScript, compatible con la CSP).
    $aqui = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $ln = function ($href, $txt) use ($aqui) { return '<a href="' . $href . '"' . ($aqui === $href ? ' aria-current="page"' : '') . '>' . $txt . '</a>'; };
    $na = nx_alerta_abiertas(); $nu = (int) $na['urgente'] + (int) $na['importante'];
    $alertas = '<a href="alertas.php"' . ($aqui === 'alertas.php' ? ' aria-current="page"' : '') . '>Alertas' . ($nu ? ' <span class="ap-badge' . ($na['urgente'] ? ' ap-badge--urg' : '') . '">' . $nu . '</span>' : '') . '</a>';
    $mas = ['mercado.php' => 'Mercado', 'admin.php' => 'Administración', 'ayuda.php' => 'Cómo funciona', 'cuenta.php' => 'Mi cuenta'];
    echo '<nav class="nav nav--admin">' . $ln('panel.php', 'Proyectos') . $ln('operaciones.php', 'Operaciones') . $ln('oportunidades.php', 'Oportunidades') . $ln('reuniones.php', 'Reuniones') . $ln('selecciones.php', 'Selecciones') . $nov . $alertas
      . '<details class="nav-mas"><summary' . (isset($mas[$aqui]) ? ' class="is-actual"' : '') . '>Más</summary><div class="nav-mas__lista">';
    foreach ($mas as $h => $t) echo $ln($h, $t);
    echo '</div></details></nav>';
  }
  elseif ($usuario && nx_codigo_de($usuario)) echo '<nav class="nav"><a href="panel.php">Mis proyectos y tareas</a>' . (nx_es_partner($usuario) ? '<a href="oportunidades.php">' . e(t('oportunidades')) . '</a>' : '') . '<a href="reuniones.php">Reuniones</a><a href="ayuda.php">Cómo funciona</a>' . $nov . '<a href="cuenta.php">' . e(t('mi_cuenta')) . '</a></nav>';
  elseif ($usuario && nx_es_partner($usuario)) echo '<nav class="nav"><a href="panel.php">' . e(t('mis_proyectos')) . '</a><a href="oportunidades.php">' . e(t('oportunidades')) . '</a>' . (nx_reu_de($usuario) ? '<a href="reuniones.php">' . e(nx_reu_t('reuniones')) . '</a>' : '') . '<a href="perfil.php">' . e(t('perfil_interes')) . '</a>' . $nov . '<a href="cuenta.php">' . e(t('mi_cuenta')) . '</a></nav>';
  elseif ($usuario) echo '<nav class="nav"><a href="panel.php">' . e(t('mis_proyectos')) . '</a>' . (nx_reu_de($usuario) ? '<a href="reuniones.php">' . e(nx_reu_t('reuniones')) . '</a>' : '') . $nov . '<a href="cuenta.php">' . e(t('mi_cuenta')) . '</a></nav>';
  if (!$usuario || !nx_es_admin($usuario)) {
    $qs = $_GET; unset($qs['lang']);
    $q = basename($_SERVER['SCRIPT_NAME']) . '?' . ($qs ? http_build_query($qs) . '&' : '');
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
