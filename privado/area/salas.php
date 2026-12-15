<?php
/* NEXBISSA — Sala de datos por proyecto (fase 1).
 * - Los PDF se convierten en páginas (imágenes) al subirlos; el original y las páginas se guardan CIFRADOS
 *   (sodium secretbox) en datos/docs/salas/<proyecto>/<documento>/ — fuera de la web y fuera de la copia diaria.
 * - El interesado nunca recibe el PDF: ve cada página con su marca de agua personal (nombre, empresa, correo, fecha y hora).
 * - Acceso: administración, titular, equipo con acceso completo y contrapartes presentadas (introducción abierta)
 *   con permiso expreso (nivel 1 o 2 y fecha de caducidad), concedido por administración con la autorización del titular.
 * - Cada documento y página vista queda registrada. Preparado para mover el almacenamiento a S3 más adelante. */
const NX_SALA_SECC = ['1' => 'Legal y societario', '2' => 'Técnico', '3' => 'Económico', '4' => 'Comercial y mercado', '5' => 'Otros'];
const NX_SALA_NIV = [1 => 'Reservada (pitch deck, resumen ampliado)', 2 => 'Confidencial (estudios, cifras, planos)'];
const NX_ENV_MAX_DIAS = 30;
const NX_ENV_SESION = 1800; // sin acuerdo: cada sesión de lectura dura 30 minutos y pide código nuevo
const NX_ENV_MAX_DIAS_SIN = 7; const NX_ENV_MAX_AP_SIN = 5;
const NX_SALA_MAX_MB = 60;
const NX_SALA_MAX_PAG = 150;
const NX_SALA_PAG_HORA = 300; // límite anti-descarga masiva para interesados
const NX_SALA_REGLAS = [
  'Accedo a esta sala de datos a título confidencial, dentro del acuerdo de confidencialidad y no elusión que he firmado y del acta de introducción de NEXBISSA.',
  'Usaré la información solo para valorar esta operación. No la copiaré, fotografiaré, grabaré ni compartiré con terceros sin autorización escrita.',
  'No contactaré con el titular ni con terceros relacionados con el proyecto al margen de NEXBISSA. La protección de la introducción dura 24 meses.',
  'Cada página lleva una marca de agua con mi identidad y la fecha y hora, y cada acceso queda registrado.',
  'El contenido lo aporta el titular, que responde de él. NEXBISSA organiza y da acceso a la información: no la certifica ni la valida. Esto no es una oferta de inversión ni de valores.',
];
function nx_sala_huella() { return hash('sha256', implode("\n", NX_SALA_REGLAS)); }
function nx_salas() { return nx_leer('salas', []) + ['proyectos' => []]; }
function nx_sala($pid) { $s = nx_salas(); return ($s['proyectos'][$pid] ?? []) + ['docs' => [], 'permisos' => [], 'accesos' => []]; }
function nx_sala_base() { $d = nx_dir() . '/docs/salas'; if (!is_dir($d)) @mkdir($d, 0750, true); return $d; }
function nx_sala_clave() {
  $f = nx_sala_base() . '/.clave';
  if (!is_file($f)) { $k = random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES); file_put_contents($f, base64_encode($k), LOCK_EX); @chmod($f, 0600); }
  return base64_decode(trim((string) file_get_contents($f)));
}
function nx_sala_cifrar($bin) { $n = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES); return 'NXS1' . $n . sodium_crypto_secretbox($bin, $n, nx_sala_clave()); }
function nx_sala_descifrar($c) {
  if (substr($c, 0, 4) !== 'NXS1') return false;
  $nb = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
  return sodium_crypto_secretbox_open(substr($c, 4 + $nb), substr($c, 4, $nb), nx_sala_clave());
}
function nx_sala_ruta($pid, $did, $arch = '') {
  if (!preg_match('/^NXB-\d{4}-\d{3}$/', $pid) || !preg_match('/^D[0-9a-f]{10}$/', $did)) return null;
  $d = nx_sala_base() . '/' . $pid . '/' . $did; return $arch === '' ? $d : $d . '/' . $arch;
}
function nx_sala_leer($pid, $did, $arch) { $r = nx_sala_ruta($pid, $did, $arch); return ($r && is_file($r)) ? nx_sala_descifrar((string) file_get_contents($r)) : false; }

/* Quién puede entrar y con qué nivel. Devuelve null o ['modo','nivel','iid','nombre','empresa']. */
function nx_sala_acceso($u, $pid, $a = null) {
  $u = strtolower((string) $u); $a = $a ?: nx_area();
  if (!isset($a['proyectos'][$pid]) || (function_exists('nx_es_demo') && nx_es_demo($u))) return null;
  $us = $a['usuarios'][$u] ?? [];
  $base = ['nombre' => $us['nombre'] ?? $u, 'empresa' => $us['empresa'] ?? '', 'iid' => ''];
  if (nx_es_admin($u)) return ['modo' => 'admin', 'nivel' => 2] + $base;
  if (in_array($pid, $us['proyectos'] ?? [], true)) return ['modo' => 'titular', 'nivel' => 2] + $base;
  if ((nx_proyectos_equipo($u, $a)[$pid] ?? '') === 'completo') return ['modo' => 'equipo', 'nivel' => 2] + $base;
  $s = nx_sala($pid);
  foreach ($a['intereses'] ?? [] as $iid => $i) {
    if (strtolower($i['email'] ?? '') !== $u || ($i['proyecto'] ?? '') !== $pid || nx_interes_norm($i['estado'] ?? '') !== 'abierto') continue;
    $pm = $s['permisos'][$iid] ?? null;
    if ($pm && (int) $pm['nivel'] > 0 && strtotime($pm['hasta']) > time()) return ['modo' => 'interesado', 'nivel' => (int) $pm['nivel'], 'iid' => $iid, 'empresa' => $i['entidad'] ?? $base['empresa']] + $base;
  }
  /* Con acuerdo: documentación compartida en su área (envío de tipo «cuenta»). */
  if (!empty($us['activo'])) {
    $docs = [];
    foreach ($s['envios'] ?? [] as $v) if (($v['tipo'] ?? '') === 'cuenta' && strtolower($v['email']) === $u && nx_env_vigente($v)) $docs = array_merge($docs, $v['docs']);
    if ($docs) return ['modo' => 'compartido', 'nivel' => 1, 'docs' => array_values(array_unique($docs))] + $base;
  }
  return null;
}
function nx_sala_docs_visibles($pid, $nivel, $solo = null) {
  return array_filter(nx_sala($pid)['docs'], function ($d, $k) use ($nivel, $solo) { return !empty($d['activo']) && (int) $d['nivel'] <= $nivel && ($solo === null || in_array($k, $solo, true)); }, ARRAY_FILTER_USE_BOTH);
}
/* Registro encadenado: cada movimiento lleva la huella del anterior. Si alguien cambiase o borrase una entrada,
 * la cadena dejaría de cuadrar; y el resumen diario por correo guarda la última huella fuera del servidor. */
function nx_sala_h(array $e) { return hash('sha256', ($e['hp'] ?? '') . '|' . json_encode([$e['f'], $e['u'], $e['d'], $e['p'], $e['q'], $e['ip']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); }
function nx_sala_anotar($pid, $u, $did, $pag, $que) {
  nx_modificar('salas', function (&$s) use ($pid, $u, $did, $pag, $que) {
    $e = ['f' => date('c'), 'u' => (string) $u, 'd' => (string) $did, 'p' => (int) $pag, 'q' => (string) $que, 'ip' => nx_ip(), 'hp' => (string) ($s['proyectos'][$pid]['cadena'] ?? '')];
    $e['h'] = nx_sala_h($e);
    $s['proyectos'][$pid]['accesos'][] = $e; $s['proyectos'][$pid]['cadena'] = $e['h'];
    if (count($s['proyectos'][$pid]['accesos']) > 3000) $s['proyectos'][$pid]['accesos'] = array_slice($s['proyectos'][$pid]['accesos'], -3000);
  });
}
function nx_sala_integro($pid) {
  $sl = nx_sala($pid); $prev = null; $n = 0;
  foreach ($sl['accesos'] as $e) {
    if (!isset($e['h'])) { $prev = null; continue; }
    if (nx_sala_h($e) !== $e['h'] || ($prev !== null && ($e['hp'] ?? '') !== $prev)) return [false, $n];
    $prev = $e['h']; $n++;
  }
  if ($prev !== null && ($sl['cadena'] ?? '') !== $prev) return [false, $n];
  return [true, $n];
}
/* Ritmo de lectura: más de 40 páginas en 2 minutos parece una captura masiva → alerta y pausa de 15 minutos. */
function nx_sala_ritmo($clave) {
  $k = 'nx_ritmo_' . $clave; $r = $_SESSION[$k] ?? ['t' => [], 'b' => 0]; $ahora = time();
  if ($r['b'] > $ahora) return 'bloqueo';
  $r['t'] = array_values(array_filter($r['t'], fn($t) => $t > $ahora - 120)); $r['t'][] = $ahora;
  $res = 'ok'; if (count($r['t']) > 40) { $r['b'] = $ahora + 900; $r['t'] = []; $res = 'alerta'; }
  $_SESSION[$k] = $r; return $res;
}
/* Red desde la que se abre (huella del prefijo de la IP), para avisar si un enlace se abre desde otra red u otro lugar. */
function nx_red_h() {
  $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
  $pre = strpos($ip, ':') !== false ? implode(':', array_slice(explode(':', $ip), 0, 4)) : implode('.', array_slice(explode('.', $ip), 0, 2));
  return hash('sha256', $pre . '|nxred');
}
/* Huella corta para rastrear una filtración hasta la persona y la sesión. */
function nx_sala_rastro($u, $pid) { return strtoupper(substr(hash('sha256', $u . '|' . $pid . '|' . session_id()), 0, 8)); }
function nx_sala_ahora() { return (new DateTime('now', new DateTimeZone('Europe/Madrid')))->format('d/m/Y H:i'); }
function nx_sala_fuente() { return __DIR__ . '/DejaVuSans.ttf'; }

/* Convierte un PDF subido en páginas cifradas. Devuelve [doc, error]. */
function nx_sala_subir($pid, array $f, $titulo, $secc, $nivel, $u, $reemplaza = '') {
  if (($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) return [null, 'No se ha recibido el archivo.'];
  if ($f['size'] > NX_SALA_MAX_MB * 1048576) return [null, 'El archivo supera ' . NX_SALA_MAX_MB . ' MB: divídalo en partes.'];
  $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
  if ($mime !== 'application/pdf') return [null, 'Solo se admiten documentos PDF.'];
  $bin = file_get_contents($f['tmp_name']);
  $did = 'D' . bin2hex(random_bytes(5)); $dir = nx_sala_ruta($pid, $did);
  if (!@mkdir($dir, 0750, true)) return [null, 'No se pudo crear la carpeta del documento.'];
  @set_time_limit(230);
  try {
    $ping = new Imagick(); $ping->pingImage($f['tmp_name']); $n = $ping->getNumberImages(); $ping->clear();
    if ($n < 1) throw new Exception('PDF sin páginas');
    if ($n > NX_SALA_MAX_PAG) throw new Exception('tiene ' . $n . ' páginas; el máximo es ' . NX_SALA_MAX_PAG . ': divídalo en partes');
    for ($i = 0; $i < $n; $i++) {
      $im = new Imagick(); $im->setResolution(120, 120); $im->readImage($f['tmp_name'] . '[' . $i . ']');
      $im->setImageBackgroundColor('white'); $im = $im->mergeImageLayers(Imagick::LAYERMETHOD_FLATTEN);
      if ($im->getImageWidth() > 1400) $im->resizeImage(1400, 0, Imagick::FILTER_LANCZOS, 1);
      $im->setImageFormat('jpeg'); $im->setImageCompressionQuality(82); $im->stripImage();
      file_put_contents($dir . '/p' . ($i + 1) . '.bin', nx_sala_cifrar($im->getImageBlob())); $im->clear();
    }
  } catch (Throwable $e) { foreach (glob($dir . '/*') as $x) @unlink($x); @rmdir($dir); return [null, 'No se pudo procesar el PDF: ' . $e->getMessage() . '.']; }
  file_put_contents($dir . '/original.bin', nx_sala_cifrar($bin));
  $doc = ['titulo' => $titulo, 'seccion' => $secc, 'nivel' => $nivel, 'paginas' => $n, 'bytes' => strlen($bin), 'sha256' => hash('sha256', $bin),
    'nombre' => preg_replace('/[^\w.\- ]/u', '_', (string) $f['name']), 'subido' => date('c'), 'por' => $u, 'activo' => true, 'version' => 1, 'sustituye' => ''];
  nx_modificar('salas', function (&$s) use ($pid, $did, &$doc, $reemplaza) {
    if ($reemplaza !== '' && isset($s['proyectos'][$pid]['docs'][$reemplaza])) {
      $old = &$s['proyectos'][$pid]['docs'][$reemplaza];
      $doc['version'] = (int) ($old['version'] ?? 1) + 1; $doc['sustituye'] = $reemplaza; $old['activo'] = false; $old['sustituido_por'] = $did;
    }
    $s['proyectos'][$pid]['docs'][$did] = $doc;
  });
  return [$doc + ['id' => $did], ''];
}

/* Página con marca de agua personal: diagonal repetida + franja inferior con la identidad completa. */
function nx_sala_marcar($jpg, $nombre, $empresa, $email, $rastro) {
  $txt = trim($nombre . ($empresa ? ' · ' . $empresa : '')) . ' · ' . $email . ' · ' . nx_sala_ahora() . ' · ' . $rastro;
  $im = new Imagick(); $im->readImageBlob($jpg);
  $w = $im->getImageWidth(); $h = $im->getImageHeight();
  $d = new ImagickDraw(); $d->setFont(nx_sala_fuente()); $d->setFillColor(new ImagickPixel('rgba(18,34,56,0.13)')); $d->setFontSize(max(13, (int) ($w / 60)));
  for ($y = 90; $y < $h + $w / 2; $y += 190) for ($x = -$w / 2; $x < $w; $x += (int) ($w * 0.62)) $im->annotateImage($d, $x, $y, -24, $txt);
  $im->setImageBackgroundColor('white'); $im->spliceImage(0, 38, 0, $h);
  $d2 = new ImagickDraw(); $d2->setFont(nx_sala_fuente()); $d2->setFillColor(new ImagickPixel('#122238')); $d2->setFontSize(max(11, (int) ($w / 95)));
  $im->annotateImage($d2, 14, $h + 25, 0, 'CONFIDENCIAL · Sala de datos NEXBISSA · ' . $txt);
  $im->setImageFormat('jpeg'); $im->setImageCompressionQuality(80); $im->stripImage();
  $out = $im->getImageBlob(); $im->clear(); return $out;
}

/* ── Titulares del proyecto (dueños de la documentación) ── */
function nx_sala_titulares($pid, $a = null) {
  $a = $a ?: nx_area(); $r = [];
  foreach ($a['usuarios'] as $em => $us) if (in_array($pid, $us['proyectos'] ?? [], true) && !empty($us['activo'])) $r[] = $em;
  return $r;
}
function nx_sala_avisar_titulares($pid, $asunto, $cuerpo) { foreach (nx_sala_titulares($pid) as $em) nx_mail($em, $asunto, $cuerpo); }

/* ── Envío protegido: un enlace (no el archivo) para ver documentos «Reservados» de la biblioteca.
 *    Lo autoriza el titular; el destinatario verifica su correo con un código y acepta un compromiso;
 *    ve las páginas con su identidad; cada apertura queda registrada y avisa. ── */
const NX_ENV_COMPROMISO = [
  'Recibo esta documentación a título confidencial y solo para valorar una posible relación con el proyecto.',
  'No la copiaré, fotografiaré, grabaré ni compartiré con terceros, ni la usaré con otro fin, sin autorización escrita.',
  'No contactaré con el titular del proyecto ni con terceros relacionados con él al margen de NEXBISSA.',
  'Cada página lleva mi nombre, empresa, correo, fecha y hora, y cada acceso queda registrado como prueba.',
  'El contenido lo aporta el titular. NEXBISSA no lo certifica ni lo valida, y esto no es una oferta de inversión ni de valores.',
];
function nx_env_huella() { return hash('sha256', implode("\n", NX_ENV_COMPROMISO)); }
function nx_env_url($tok) { return nx_base() . '/ver.php?t=' . rawurlencode($tok); }
function nx_env_token($env) { return isset($env['tok_c']) ? (string) nx_sala_descifrar(base64_decode($env['tok_c'])) : ''; }
function nx_env_buscar($tok) {
  if (!is_string($tok) || !preg_match('/^[A-Za-z0-9_-]{30,60}$/', $tok)) return null;
  $h = hash('sha256', $tok); $s = nx_salas(); $ix = $s['tokens'][$h] ?? null;
  if (!$ix) return null; $env = $s['proyectos'][$ix[0]]['envios'][$ix[1]] ?? null;
  return $env ? [$ix[0], $ix[1], $env] : null;
}
function nx_env_vigente(array $env) { return ($env['estado'] ?? '') === 'enviado' && strtotime($env['hasta']) > time(); }
function nx_env_mascara($em) { [$l, $d] = explode('@', $em) + ['', '']; return mb_substr($l, 0, 1) . str_repeat('•', max(2, mb_strlen($l) - 1)) . '@' . $d; }
/* Activa el envío: crea el enlace y manda el correo al destinatario. */
function nx_env_enviar($pid, $eid, $u) {
  $e0 = nx_sala($pid)['envios'][$eid] ?? [];
  if (($e0['tipo'] ?? '') === 'cuenta') {
    nx_modificar('salas', function (&$s) use ($pid, $eid, $u) { $e = &$s['proyectos'][$pid]['envios'][$eid]; $e['estado'] = 'enviado'; $e['enviado'] = date('c'); $e['hasta'] = date('c', time() + 86400 * (int) $e['dias']); $e['autorizado_por'] = $e['autorizado_por'] ?? $u; $e['autorizado'] = $e['autorizado'] ?? date('c'); });
    $docs = nx_sala($pid)['docs']; $lista = ''; foreach ($e0['docs'] as $d) if (isset($docs[$d])) $lista .= '- ' . $docs[$d]['titulo'] . "\n";
    nx_mail($e0['email'], "NEXBISSA · Documentación compartida · $pid", "Hola, {$e0['nombre']}:\n\nTiene en su área privada de NEXBISSA documentación confidencial del proyecto $pid, compartida con la autorización de su titular:\n\n$lista\nEntre con su usuario y clave habituales:\n" . nx_base() . '/sala.php?id=' . rawurlencode($pid) . "\n\nSe ve en pantalla, con su identidad en cada página, y está disponible durante {$e0['dias']} días.\n\nNEXBISSA\n");
    nx_sala_anotar($pid, $e0['email'], '', 0, 'compartido en su área con ' . $e0['email'] . ' (con acuerdo)');
    return '';
  }
  $tok = rtrim(strtr(base64_encode(random_bytes(30)), '+/', '-_'), '=');
  $env = null;
  nx_modificar('salas', function (&$s) use ($pid, $eid, $tok, $u, &$env) {
    $e = &$s['proyectos'][$pid]['envios'][$eid];
    $e['estado'] = 'enviado'; $e['enviado'] = date('c'); $e['hasta'] = date('c', time() + 86400 * (int) $e['dias']);
    $e['tok_c'] = base64_encode(nx_sala_cifrar($tok)); $e['autorizado_por'] = $e['autorizado_por'] ?? $u; $e['autorizado'] = $e['autorizado'] ?? date('c');
    $s['tokens'][hash('sha256', $tok)] = [$pid, $eid]; $env = $e;
  });
  $docs = nx_sala($pid)['docs']; $lista = '';
  foreach ($env['docs'] as $d) if (isset($docs[$d])) $lista .= '- ' . $docs[$d]['titulo'] . "\n";
  $hasta = (new DateTime($env['hasta']))->setTimezone(new DateTimeZone('Europe/Madrid'))->format('d/m/Y');
  $c = "Hola, {$env['nombre']}:\n\nNEXBISSA le comparte documentación confidencial del proyecto $pid, con la autorización de su titular:\n\n$lista\nPara verla, abra este enlace. Le enviaremos un código a este correo y le pediremos que acepte un compromiso de confidencialidad. Los documentos se ven en pantalla, con su identidad en cada página, y no se pueden descargar.\n\n" . nx_env_url($tok) . "\n\nEl enlace es personal: vale hasta el $hasta y para {$env['max']} aperturas.\n\nSi no esperaba este mensaje, puede ignorarlo.\n\nNEXBISSA\n";
  nx_mail($env['email'], "NEXBISSA · Documentación confidencial · $pid", $c);
  nx_sala_anotar($pid, $env['email'], '', 0, 'envío protegido enviado a ' . $env['email'] . ' (' . $env['empresa'] . ')');
  return $tok;
}

/* ── Permiso expreso del titular: la Carta de autorización para presentar (02b) firmada ampara mostrar su
 *    documentación a interesados bajo confidencialidad. Sin ella, cada envío lo autoriza el titular (un clic en su área)
 *    o administración registra la autorización obtenida fuera, con su evidencia. Siempre queda trazabilidad. ── */
function nx_sala_amparo(array $p) {
  if (!function_exists('nx_aut_estado') || nx_aut_estado($p)[0] !== 'firmada') return '';
  $f = '';
  foreach ($p['documentos'] ?? [] as $d) if (($d['tipo'] ?? '') === 'AUTORIZACION' && ($d['estado'] ?? '') === 'firmado' && ($d['fecha'] ?? '') > $f) $f = $d['fecha'];
  return 'Carta de autorización firmada' . ($f ? ' el ' . nx_fecha($f) : '');
}

/* ── ¿El destinatario tiene acuerdo con NEXBISSA? (cuenta activa + acuerdo firmado: equipo con su documento firmado,
 *    partner activo, titular de un proyecto o interesado con la introducción abierta). ── */
function nx_sala_con_acuerdo($email, $a = null) {
  $email = strtolower($email); $a = $a ?: nx_area(); $us = $a['usuarios'][$email] ?? null;
  if (!$us || empty($us['activo']) || (function_exists('nx_es_demo') && nx_es_demo($email))) return '';
  $c = nx_codigo_de($email, $a);
  if ($c && in_array($a['equipo'][$c]['acuerdo'] ?? '', ['firmado', 'no_aplica'], true)) return 'equipo de NEXBISSA con acuerdo firmado';
  if (function_exists('nx_partner_activo') && nx_partner_activo($email, $a)) return 'partner con acuerdo firmado';
  if (!empty($us['proyectos'])) return 'titular con Acuerdo Marco';
  foreach ($a['intereses'] ?? [] as $i) if (strtolower($i['email'] ?? '') === $email && nx_interes_norm($i['estado'] ?? '') === 'abierto') return 'interesado con NDA y acta de introducción';
  return '';
}
function nx_correo_personal($email) { return (bool) preg_match('/@(gmail|googlemail|hotmail|outlook|live|msn|yahoo|ymail|icloud|me|aol|proton|protonmail|gmx|yandex|mail|zoho|terra|uol|bol|ig)\.[a-z.]+$/i', $email); }

/* ── Resumen diario (una vez al día, al final de cualquier visita): accesos que caducan en 3 días y sello del registro. ── */
function nx_sala_diario() {
  $hoy = date('Y-m-d');
  if ((nx_leer('salas', [])['diario'] ?? '') === $hoy) return;
  $go = nx_modificar('salas', function (&$s) use ($hoy) { if (($s['diario'] ?? '') === $hoy) return false; $s['diario'] = $hoy; return true; });
  if (!$go) return;
  $s = nx_salas(); $a = nx_area(); $lin = []; $sello = []; $lim = time() + 3 * 86400;
  foreach ($s['proyectos'] as $pid => $p) {
    foreach ($p['envios'] ?? [] as $v) if (nx_env_vigente($v) && strtotime($v['hasta']) < $lim) $lin[] = "$pid · " . (($v['tipo'] ?? '') === 'cuenta' ? 'acceso en su área' : 'enlace blindado') . " de {$v['nombre']} ({$v['email']}) caduca el " . nx_fecha($v['hasta']);
    foreach ($p['permisos'] ?? [] as $iid => $pm) if ((int) $pm['nivel'] > 0 && strtotime($pm['hasta']) > time() && strtotime($pm['hasta']) < $lim) $lin[] = "$pid · acceso a la sala de " . ($a['intereses'][$iid]['entidad'] ?? $iid) . ' caduca el ' . nx_fecha($pm['hasta']);
    if (!empty($p['cadena'])) $sello[] = "$pid · " . count($p['accesos'] ?? []) . ' movimientos · última huella ' . $p['cadena'];
  }
  if (!$lin && !$sello) return;
  nx_avisar('NEXBISSA · Salas de datos · resumen del ' . date('d/m/Y'),
    ($lin ? "Accesos que caducan en los próximos 3 días (renuévelos en la sala si siguen negociando):\n- " . implode("\n- ", $lin) . "\n\n" : "Ningún acceso caduca en los próximos 3 días.\n\n")
    . ($sello ? "Sello del registro de cada sala (guarde este correo: si alguien alterase el registro, ya no coincidiría con estas huellas):\n- " . implode("\n- ", $sello) . "\n" : ''));
}
register_shutdown_function(function () { try { if (function_exists('nx_avisar') && function_exists('nx_dir')) nx_sala_diario(); } catch (Throwable $e) { } });

/* ── Autorización del titular por correo (cuando no usa la plataforma): enlace de un solo uso con «Autorizo / Rechazo». ── */
/* Solo el correo del titular que consta en la ficha del proyecto (Administración); nunca uno escrito a mano aquí. */
function nx_sala_titular_email($pid, $a = null) {
  $a = $a ?: nx_area(); $em = strtolower((string) ($a['proyectos'][$pid]['titular_contacto']['email'] ?? ''));
  return nx_email_ok($em) && !nx_sin_correo($em) ? $em : '';
}
function nx_env_pedir_titular($pid, $eid) {
  $to = nx_sala_titular_email($pid); if (!$to || !nx_email_ok($to)) return '';
  $tok = rtrim(strtr(base64_encode(random_bytes(30)), '+/', '-_'), '='); $h = hash('sha256', $tok);
  nx_modificar('salas', function (&$s) use ($pid, $eid, $h, $to) {
    $e = &$s['proyectos'][$pid]['envios'][$eid];
    if (!empty($e['dec_h'])) unset($s['decisiones'][$e['dec_h']]);
    $e['dec_h'] = $h; $e['dec_exp'] = date('c', time() + 7 * 86400); $e['dec_a'] = $to; $e['dec_env'] = date('c');
    $s['decisiones'][$h] = [$pid, $eid];
  });
  $v = nx_sala($pid)['envios'][$eid]; $docs = nx_sala($pid)['docs']; $l = '';
  foreach ($v['docs'] as $d) if (isset($docs[$d])) $l .= '- ' . $docs[$d]['titulo'] . "\n";
  $nomP = nx_area()['proyectos'][$pid]['nombre'] ?? $pid;
  nx_mail($to, "NEXBISSA · $pid · ¿Autoriza que mostremos esta documentación?", "Hola:\n\nNEXBISSA le pide autorización para mostrar documentación de su proyecto «$nomP» ($pid):\n\n$l\nA: {$v['nombre']} ({$v['empresa']})\nMotivo: {$v['motivo']}\n" . (!empty($v['referido']) ? "Referido por: {$v['referido']}\n" : '') . "\nLo verá solo en pantalla, con su identidad en cada página y sin poder descargarlo, durante {$v['dias']} días" . (($v['tipo'] ?? '') === 'enlace' ? " y como máximo {$v['max']} aperturas" : '') . ". Le avisaremos de cada apertura.\n\nPara autorizarlo o rechazarlo, abra este enlace (válido 7 días):\n" . nx_base() . '/decision.php?t=' . rawurlencode($tok) . "\n\nNo se envía nada hasta que usted lo autorice.\n\nNEXBISSA\n");
  nx_sala_anotar($pid, $to, '', 0, "se pide autorización al titular por correo para el envío $eid a " . $v['email']);
  return $to;
}
