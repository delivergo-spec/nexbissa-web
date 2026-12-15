<?php
/* NEXBISSA — enlaces de aprobación firmados (sin base de datos).
 * El enlace lleva los datos mínimos de la solicitud y una firma HMAC: nadie puede fabricarlo ni alterarlo
 * sin la clave de config-zoho.php. */

function nx_config() {
  static $c = null;
  if ($c === null) {
    $c = require __DIR__ . '/config-zoho.php';
    // Plantilla vigente (Acuerdo Marco NEXBISSA v1.3.1 + Anexo C, GO2RING, S.L.). Solo sustituye los valores que no estén vacíos.
    if (is_file(__DIR__ . '/config-plantilla.php')) {
      $p = require __DIR__ . '/config-plantilla.php';
      foreach ($p as $k => $v) { if ($v !== '') $c[$k] = $v; }
    }
  }
  return $c;
}
function nx_b64e($s) { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function nx_b64d($s) { return base64_decode(strtr($s, '-_', '+/')); }

/* Devuelve el enlace de aprobación o '' si la integración no está configurada. */
function nx_enlace_aprobacion($base_url, array $datos) {
  $c = nx_config();
  if (strlen($c['clave_aprobacion']) < 32) return '';
  $datos['exp'] = time() + 86400 * (int) $c['dias_validez'];
  $payload = nx_b64e(json_encode($datos, JSON_UNESCAPED_UNICODE));
  $firma = nx_b64e(hash_hmac('sha256', $payload, $c['clave_aprobacion'], true));
  return rtrim($base_url, '/') . '/aprobar.php?s=' . $payload . '.' . $firma;
}

/* Valida un enlace y devuelve sus datos, o null si es falso o ha caducado. */
function nx_leer_aprobacion($s) {
  $c = nx_config();
  if (strlen($c['clave_aprobacion']) < 32 || !is_string($s) || strpos($s, '.') === false) return null;
  list($payload, $firma) = explode('.', $s, 2);
  $esperada = nx_b64e(hash_hmac('sha256', $payload, $c['clave_aprobacion'], true));
  if (!hash_equals($esperada, $firma)) return null;
  $datos = json_decode(nx_b64d($payload), true);
  if (!is_array($datos) || empty($datos['exp']) || $datos['exp'] < time()) return null;
  return $datos;
}

/* Pide un token de acceso a Zoho con el refresh token. */
function nx_zoho_token() {
  $c = nx_config();
  $r = nx_http('POST', $c['accounts_url'] . '/oauth/v2/token', [
    'grant_type' => 'refresh_token', 'client_id' => $c['client_id'],
    'client_secret' => $c['client_secret'], 'refresh_token' => $c['refresh_token'],
  ]);
  return isset($r['access_token']) ? $r['access_token'] : null;
}

/* Crea y envía los Acuerdos de acceso desde la plantilla, ya rellenos. */
function nx_enviar_acuerdos(array $d) {
  $c = nx_config();
  foreach (['client_id','client_secret','refresh_token','plantilla_id','accion_contraparte','accion_nexbissa','firmante_nexbissa_email'] as $k) {
    if (empty($c[$k])) return ['ok' => false, 'error' => 'Falta configurar: ' . $k];
  }
  $token = nx_zoho_token();
  if (!$token) return ['ok' => false, 'error' => 'Zoho no ha dado un token de acceso. Revise las credenciales.'];
  $texto = [];
  if (!empty($c['campo_pais']) && !empty($d['pais'])) $texto[$c['campo_pais']] = $d['pais'];
  $data = ['templates' => [
    'request_name' => 'Acuerdo Marco NEXBISSA (GO2RING, S.L.) — ' . $d['entidad'],
    'field_data' => ['field_text_data' => (object) $texto],
    'actions' => [
      ['action_id' => $c['accion_contraparte'], 'action_type' => 'SIGN', 'recipient_name' => $d['nombre'],
       'recipient_email' => $d['email'], 'verify_recipient' => true, 'verification_type' => 'EMAIL', 'private_notes' => ''],
      ['action_id' => $c['accion_nexbissa'], 'action_type' => 'SIGN', 'recipient_name' => $c['firmante_nexbissa_nombre'],
       'recipient_email' => $c['firmante_nexbissa_email'], 'verify_recipient' => true, 'verification_type' => 'EMAIL', 'private_notes' => ''],
    ],
    'notes' => 'Tras su aprobación, le enviamos el Acuerdo Marco NEXBISSA con GO2RING, S.L., que opera con la marca NEXBISSA, para firma electrónica. Firmarlo no genera honorarios: estos solo se pactan en una Ficha de Operación. Recibirá un código de verificación en este correo.',
  ]];
  $r = nx_http('POST', $c['sign_api_url'] . '/templates/' . rawurlencode($c['plantilla_id']) . '/createdocument',
               ['data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'is_quicksend' => 'true'],
               ['Authorization: Zoho-oauthtoken ' . $token]);
  if (isset($r['status']) && $r['status'] === 'success') {
    return ['ok' => true, 'request_id' => $r['requests']['request_id'] ?? ''];
  }
  return ['ok' => false, 'error' => 'Zoho rechazó el envío: ' . ($r['message'] ?? 'respuesta inesperada')];
}

function nx_http($metodo, $url, array $campos, array $cabeceras = []) {
  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_CUSTOMREQUEST => $metodo, CURLOPT_POSTFIELDS => http_build_query($campos),
    CURLOPT_HTTPHEADER => $cabeceras, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25,
  ]);
  $res = curl_exec($ch);
  curl_close($ch);
  $j = json_decode((string) $res, true);
  return is_array($j) ? $j : [];
}

/* Deja en borrador, en el sistema de firma, el Acuerdo Marco (si se pide), la Ficha de encargo (Anexo A) y la Carta de autorización (02b).
 * La identificación del titular (NIF/RIF, domicilio, razón social, «firma como») la rellena él al firmar; aquí solo van su nombre y correo
 * del titular, con sus datos ya puestos. No se envía nada: administración completa el honorario y las condiciones y envía.
 * Devuelve ['ok' => bool, 'ficha' => id, 'carta' => id, 'error' => texto]. */
const NX_ZOHO_FICHA = ['plantilla' => '120757000000058802', 'accion' => '120757000000058944'];
const NX_ZOHO_CARTA = ['plantilla' => '120757000000075417', 'accion' => '120757000000075455'];
/* Paquete del titular (Modelo 1): Marco + referencias + Ficha + Carta 02b + Hoja 02c en un solo envío.
 * Orden: 1 NEXBISSA rellena y firma Ficha y Carta · 2 titular rellena y firma todo · 3 NEXBISSA contrafirma el Marco. */
const NX_ZOHO_PAQUETE = ['plantilla' => '120757000000075691', 'accion' => '120757000000075923'];
/* Modelo 2 (contrata GO2RING, C.A.): sobre único 1 NEXBISSA · 2 titular · 3 Luis (contrafirma el Marco por la S.L. y firma como director 1 de la C.A.) · 4 director 2; y la carta 02b-CA suelta. */
const NX_ZOHO_PAQUETE_CA = ['plantilla' => '120757000000079177', 'accion' => '120757000000079415'];
const NX_ZOHO_CARTA_CA = ['plantilla' => '120757000000079479', 'accion' => '120757000000079515'];
/* NDA-IN-CA v1.0 (reconocimiento de introducción, parte GO2RING, C.A.), plantilla …83067: acción de la contraparte.
 * Firman: 1 NEXBISSA · director 1 (pone la oportunidad), 2 contraparte, 3 director 2. El NDA-IN de la S.L. (…58029) queda solo para casos concretos. */
const NX_ZOHO_NDAIN = ['plantilla' => '120757000000083067', 'accion' => '120757000000083126'];
/* Crea un borrador desde una plantilla para un destinatario. Devuelve el id o ['error' => texto]. */
function nx_zoho_borrador(array $tp, $nombre, $destNombre, $email) {
  $c = nx_config(); $token = nx_zoho_token();
  if (!$token) return ['error' => 'el sistema de firma no ha dado acceso'];
  $data = ['templates' => ['request_name' => $nombre, 'actions' => [['action_id' => $tp['accion'], 'action_type' => 'SIGN', 'recipient_name' => $destNombre,
    'recipient_email' => $email, 'verify_recipient' => true, 'verification_type' => 'EMAIL', 'private_notes' => '']]]];
  $r = nx_http('POST', $c['sign_api_url'] . '/templates/' . rawurlencode($tp['plantilla']) . '/createdocument',
    ['data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'is_quicksend' => 'false'], ['Authorization: Zoho-oauthtoken ' . $token]);
  return (($r['status'] ?? '') === 'success') ? (string) ($r['requests']['request_id'] ?? '') : ['error' => $r['message'] ?? 'respuesta inesperada'];
}
/* Borradores para un interesado antes de la Introducción: NDA-IN (con la oportunidad ya puesta) y, si también paga, su Ficha de encargo.
 * No se envía nada. $d: nombre, email, entidad, ref, oportunidad, ficha (bool). Devuelve ['nda' => id, 'ficha' => id, 'error' => texto]. */
function nx_borradores_interesado(array $d) {
  $out = ['nda' => '', 'ficha' => '', 'error' => ''];
  $n = nx_zoho_borrador(NX_ZOHO_NDAIN, 'NDA-IN · ' . $d['ref'] . ' · ' . $d['entidad'], $d['nombre'], $d['email']);
  if (is_array($n)) $out['error'] = 'NDA-IN: ' . $n['error'];
  else { $out['nda'] = $n; $f = nx_rellenar_borrador($n, ['Oportunidad' => $d['ref'] . ' · ' . $d['oportunidad']]); if (!$f['ok']) $out['error'] = 'NDA-IN creado, pero ' . $f['error']; }
  if (!empty($d['ficha'])) {
    $f = nx_zoho_borrador(NX_ZOHO_FICHA, 'Ficha de encargo (interesado) · ' . $d['ref'] . ' · ' . $d['entidad'], $d['nombre'], $d['email']);
    if (is_array($f)) $out['error'] .= ($out['error'] ? '; ' : '') . 'Ficha: ' . $f['error'];
    else { $out['ficha'] = $f; nx_rellenar_borrador($f, ['CodigoFecha' => $d['ref'] . ' · ' . date('d/m/Y'), 'Oportunidad' => $d['oportunidad']]); }
  }
  return $out;
}
function nx_borradores_titular(array $d) {
  $c = nx_config();
  foreach (['client_id', 'client_secret', 'refresh_token'] as $k) if (empty($c[$k])) return ['ok' => false, 'error' => 'Falta configurar: ' . $k];
  $token = nx_zoho_token();
  if (!$token) return ['ok' => false, 'error' => 'el sistema de firma no ha dado acceso'];
  $out = ['ok' => true, 'paquete' => '', 'marco' => '', 'ficha' => '', 'carta' => '', 'error' => ''];
  $docs = [];
  if (!empty($d['paquete'])) {
    $docs['paquete'] = [$d['paquete_tpl'] ?? NX_ZOHO_PAQUETE, 'Documentos para firmar · ' . $d['ref'] . ' · ' . $d['entidad'], []];
  } else {
  if (!empty($d['marco']) && !empty($c['plantilla_id']) && !empty($c['accion_contraparte']))
    $docs['marco'] = [['plantilla' => $c['plantilla_id'], 'accion' => $c['accion_contraparte']], 'Acuerdo Marco NEXBISSA (GO2RING, S.L.) — ' . $d['entidad'],
      !empty($c['campo_pais']) ? [$c['campo_pais'] => $d['pais'] ?? ''] : []];
  $docs += [
    'ficha' => [NX_ZOHO_FICHA, 'Ficha de encargo · ' . $d['ref'] . ' · ' . $d['entidad'], [
      'CodigoFecha' => $d['ref'] . ' · ' . date('d/m/Y'), 'Oportunidad' => $d['oportunidad'], 'Exclusividad' => 'No']],
    'carta' => [$d['carta_tpl'] ?? NX_ZOHO_CARTA, 'Carta de autorización 02b · ' . $d['ref'] . ' · ' . $d['entidad'], [
      'Proyecto' => $d['proyecto_carta'], 'Ubicacion' => $d['ubicacion'],
      'Inversores' => 'Los que NEXBISSA le presente y el Titular acepte por escrito', 'Plazo' => '6 meses desde la firma, renovables con la Ficha']],
  ];
  }
  foreach ($docs as $k => [$tp, $nombre, $campos]) {
    $data = ['templates' => [
      'request_name' => $nombre,
      'actions' => [['action_id' => $tp['accion'], 'action_type' => 'SIGN', 'recipient_name' => $d['nombre'], 'recipient_email' => $d['email'],
        'verify_recipient' => true, 'verification_type' => 'EMAIL', 'private_notes' => '']],
    ]];
    $r = nx_http('POST', $c['sign_api_url'] . '/templates/' . rawurlencode($tp['plantilla']) . '/createdocument',
                 ['data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'is_quicksend' => 'false'],
                 ['Authorization: Zoho-oauthtoken ' . $token]);
    if (isset($r['status']) && $r['status'] === 'success') $out[$k] = $r['requests']['request_id'] ?? 'ok';
    else { $out['ok'] = false; $out['error'] .= ($out['error'] ? '; ' : '') . $k . ': ' . ($r['message'] ?? 'respuesta inesperada'); }
  }
  return $out;
}

/* Rellena en un borrador los campos de NEXBISSA (por su etiqueta) y, si se pide, lo envía.
 * Los campos se reescriben con su posición y formato; solo cambia el valor por defecto. Devuelve ['ok','enviado','error']. */
function nx_rellenar_borrador($reqId, array $vals, $enviar = false) {
  $c = nx_config(); $token = nx_zoho_token();
  if (!$token) return ['ok' => false, 'enviado' => false, 'error' => 'el sistema de firma no ha dado acceso'];
  $H = ['Authorization: Zoho-oauthtoken ' . $token]; $url = $c['sign_api_url'] . '/requests/' . rawurlencode($reqId);
  $g = nx_http('GET', $url, [], $H);
  $t = $g['requests'] ?? null;
  if (!$t || ($t['request_status'] ?? '') !== 'draft') return ['ok' => false, 'enviado' => false, 'error' => 'no se encontró el borrador'];
  $keep = ['field_id', 'field_name', 'field_label', 'field_type_name', 'document_id', 'is_mandatory', 'x_coord', 'y_coord', 'abs_width', 'abs_height', 'page_no', 'default_value', 'text_property', 'name_format', 'date_format', 'is_read_only', 'description_tooltip'];
  $grp = ['textfield' => 'text_fields', 'image' => 'image_fields', 'datefield' => 'date_fields', 'checkbox' => 'check_boxes', 'dropdown' => 'dropdown_fields', 'radiogroup' => 'radio_groups'];
  $acts = []; $puestos = 0;
  foreach ($t['actions'] as $ac) {
    $o = []; foreach (['action_id', 'action_type', 'recipient_name', 'recipient_email', 'signing_order', 'verify_recipient', 'verification_type'] as $k) if (isset($ac[$k])) $o[$k] = $ac[$k];
    $F = []; $esNx = stripos($ac['role'] ?? '', 'NEXBISSA') !== false;
    foreach ($ac['fields'] ?? [] as $f) {
      $x = []; foreach ($keep as $k) if (array_key_exists($k, $f)) $x[$k] = $f[$k];
      if ($esNx && isset($vals[$f['field_label'] ?? '']) && ($f['field_category'] ?? '') === 'textfield') { $x['default_value'] = $vals[$f['field_label']]; $puestos++; }
      $F[$grp[$f['field_category'] ?? 'textfield'] ?? 'text_fields'][] = $x;
    }
    $o['fields'] = $F; $acts[] = $o;
  }
  $r = nx_http('PUT', $url, ['data' => json_encode(['requests' => ['actions' => $acts]], JSON_UNESCAPED_UNICODE)], $H);
  if (($r['status'] ?? '') !== 'success') return ['ok' => false, 'enviado' => false, 'error' => 'no se pudieron rellenar los campos: ' . ($r['message'] ?? 'respuesta inesperada')];
  if (!$enviar) return ['ok' => true, 'enviado' => false, 'error' => '', 'puestos' => $puestos];
  $s = nx_http('POST', $url . '/submit', [], $H);
  if (($s['status'] ?? '') !== 'success') return ['ok' => true, 'enviado' => false, 'error' => 'el borrador está completo, pero no se pudo enviar: ' . ($s['message'] ?? 'respuesta inesperada'), 'puestos' => $puestos];
  return ['ok' => true, 'enviado' => true, 'error' => '', 'puestos' => $puestos];
}
