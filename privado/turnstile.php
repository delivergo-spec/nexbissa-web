<?php
/* NEXBISSA — Cloudflare Turnstile: casilla anti-robots en los formularios (no depende de los DNS).
 * Clave pública aquí; la secreta, en config-turnstile.php (no se publica).
 * Si Cloudflare no responde, se deja pasar (registrado), para no bloquear a personas reales;
 * los demás controles (CSRF, trampa, límite de intentos, código 2FA) siguen activos. */

const NX_TS_SITEKEY = '0x4AAAAAAGZz_kpQn82UESML';

function nx_ts_secreto(): string {
  static $s = null;
  if ($s === null) { $f = __DIR__ . '/config-turnstile.php'; $c = is_file($f) ? (include $f) : []; $s = is_array($c) ? (string) ($c['secreto'] ?? '') : ''; }
  return $s;
}

function nx_ts_activo(): bool { return nx_ts_secreto() !== ''; }

/* Bloque HTML para dentro del <form>. $lang: es | en | pt */
function nx_ts_widget(string $lang = 'es'): string {
  if (!nx_ts_activo()) return '';
  static $script = false;
  $l = ['es' => 'es', 'en' => 'en', 'pt' => 'pt-br'][$lang] ?? 'es';
  $h = '';
  if (!$script) { $h .= '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>'; $script = true; }
  return $h . '<div class="cf-turnstile" data-sitekey="' . NX_TS_SITEKEY . '" data-language="' . $l . '" data-theme="light" data-size="flexible" style="margin:4px 0 12px"></div>';
}

/* Llama a Cloudflare. Devuelve el JSON decodificado, o false si Cloudflare no responde (red caída). */
function nx_ts_llamar(string $tok) {
  $datos = http_build_query(['secret' => nx_ts_secreto(), 'response' => $tok, 'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '']);
  $res = false;
  if (function_exists('curl_init')) {
    $c = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
    curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $datos, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 5]);
    $res = curl_exec($c); $cod = (int) curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c);
    if ($res !== false && $cod >= 500) $res = false; // Cloudflare con errores internos: se trata como caído
  } else {
    $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => "Content-Type: application/x-www-form-urlencoded\r\n", 'content' => $datos, 'timeout' => 8]]);
    $res = @file_get_contents('https://challenges.cloudflare.com/turnstile/v0/siteverify', false, $ctx);
  }
  if ($res === false || $res === '') return false;
  $j = json_decode($res, true);
  return is_array($j) ? $j : false;
}

/* true si la verificación es correcta (o si Turnstile no está configurado / Cloudflare no responde).
 * Si la casilla no llegó a cargarse (formulario sin respuesta de Turnstile), se comprueba si Cloudflare
 * está caído: si lo está, se deja pasar (registrado) para no bloquear el acceso; si funciona, se rechaza. */
function nx_ts_ok(): bool {
  if (!nx_ts_activo()) return true;
  $tok = isset($_POST['cf-turnstile-response']) && is_string($_POST['cf-turnstile-response']) ? $_POST['cf-turnstile-response'] : '';
  if (strlen($tok) > 2048) return false;
  if ($tok === '') {
    if (nx_ts_llamar('sin-respuesta') === false) { error_log('NEXBISSA Turnstile: la casilla no cargó y Cloudflare no responde; se deja pasar'); return true; }
    return false;
  }
  $j = nx_ts_llamar($tok);
  if ($j === false) { error_log('NEXBISSA Turnstile: sin respuesta de Cloudflare, se deja pasar'); return true; }
  return !empty($j['success']);
}

function nx_ts_txt(string $lang = 'es'): string {
  return [
    'es' => 'No hemos podido comprobar que no eres un robot. Marca la casilla de verificación y vuelve a intentarlo.',
    'en' => 'We could not verify that you are not a robot. Please complete the verification box and try again.',
    'pt' => 'Não foi possível verificar que você não é um robô. Conclua a verificação e tente novamente.',
  ][$lang] ?? 'No hemos podido comprobar que no eres un robot. Marca la casilla de verificación y vuelve a intentarlo.';
}
