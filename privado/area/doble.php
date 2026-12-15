<?php
/* NEXBISSA — Doble verificación al entrar con clave desde un dispositivo nuevo: además de la clave, un código de 6 cifras
 * que llega al correo del usuario. El dispositivo verificado queda como «de confianza» durante NX_2FA_DIAS (cookie NXDISP).
 * Cambiar la clave retira los dispositivos de confianza. Exentos: usuario de demostración y personas sin correo real. */
const NX_2FA_DIAS = 60;
const NX_2FA_T = [
  'es' => ['asunto' => 'NEXBISSA · Su código de acceso: %s', 'cuerpo' => "Su código para entrar en el área privada de NEXBISSA desde un dispositivo nuevo es:\n\n%s\n\nCaduca en 10 minutos. Si no ha intentado entrar usted, cambie su clave cuanto antes y avísenos.\n\nNEXBISSA\n",
    'enviado' => 'Por seguridad, al entrar desde un dispositivo nuevo le pedimos un código. Se lo hemos enviado a %s.', 'mal' => 'El código no es correcto o ha caducado.', 'limite' => 'Demasiados intentos. Vuelva a entrar con su clave para recibir un código nuevo.',
    'titulo' => 'Código de acceso', 'campo' => 'Código de 6 cifras', 'boton' => 'Entrar', 'otra' => 'Volver a empezar'],
  'en' => ['asunto' => 'NEXBISSA · Your access code: %s', 'cuerpo' => "Your code to sign in to the NEXBISSA private area from a new device is:\n\n%s\n\nIt expires in 10 minutes. If this wasn't you, change your password as soon as possible and let us know.\n\nNEXBISSA\n",
    'enviado' => 'For your security, signing in from a new device requires a code. We have sent it to %s.', 'mal' => 'The code is not correct or has expired.', 'limite' => 'Too many attempts. Sign in again with your password to receive a new code.',
    'titulo' => 'Access code', 'campo' => '6-digit code', 'boton' => 'Sign in', 'otra' => 'Start again'],
  'pt' => ['asunto' => 'NEXBISSA · Seu código de acesso: %s', 'cuerpo' => "Seu código para entrar na área privada da NEXBISSA a partir de um novo dispositivo é:\n\n%s\n\nExpira em 10 minutos. Se não foi você, altere sua senha o quanto antes e nos avise.\n\nNEXBISSA\n",
    'enviado' => 'Por segurança, ao entrar a partir de um novo dispositivo pedimos um código. Enviamos para %s.', 'mal' => 'O código não está correto ou expirou.', 'limite' => 'Tentativas demais. Entre novamente com sua senha para receber um novo código.',
    'titulo' => 'Código de acesso', 'campo' => 'Código de 6 dígitos', 'boton' => 'Entrar', 'otra' => 'Recomeçar'],
];
function nx_2fa_t($k) { $l = nx_lang(); $l = isset(NX_2FA_T[$l]) ? $l : 'es'; return NX_2FA_T[$l][$k]; }
function nx_2fa_exento($email) { return (function_exists('nx_es_demo') && nx_es_demo($email)) || nx_sin_correo($email); }
function nx_2fa_confiable($email) {
  $c = $_COOKIE['NXDISP'] ?? '';
  if (!is_string($c) || !preg_match('/^[a-f0-9]{64}$/', $c)) return false;
  $x = nx_leer('tokens', [])['disp'][hash('sha256', $c)] ?? null;
  return $x && $x['e'] === strtolower($email) && $x['exp'] > time();
}
function nx_2fa_confiar($email) {
  $v = bin2hex(random_bytes(32)); $exp = time() + NX_2FA_DIAS * 86400; $email = strtolower($email);
  nx_modificar('tokens', function (&$d) use ($v, $email, $exp) {
    $d['disp'] = array_filter($d['disp'] ?? [], function ($r) { return $r['exp'] > time(); });
    $d['disp'][hash('sha256', $v)] = ['e' => $email, 'exp' => $exp, 'f' => date('c')];
  });
  nx_set_cookie('NXDISP', $v, $exp);
}
function nx_2fa_mascara($em) { [$l, $d] = explode('@', $em) + ['', '']; return mb_substr($l, 0, 1) . str_repeat('•', max(2, mb_strlen($l) - 1)) . '@' . $d; }
function nx_2fa_pedir($email, $recordar) {
  nx_sesion(); $cod = (string) random_int(100000, 999999);
  $_SESSION['nx_2fa'] = ['e' => strtolower($email), 'r' => (bool) $recordar, 'h' => hash('sha256', $cod . '|' . $email), 'exp' => time() + 600, 'n' => 0];
  nx_mail($email, sprintf(nx_2fa_t('asunto'), $cod), sprintf(nx_2fa_t('cuerpo'), $cod));
  nx_registro($email, 'clave correcta desde un dispositivo nuevo: se le envía un código');
}
function nx_2fa_pendiente() { nx_sesion(); $p = $_SESSION['nx_2fa'] ?? null; return ($p && $p['exp'] > time()) ? $p : null; }
function nx_2fa_verificar($cod) {
  $p = nx_2fa_pendiente(); if (!$p) return 'limite';
  $cod = preg_replace('/\D/', '', (string) $cod);
  if (!hash_equals($p['h'], hash('sha256', $cod . '|' . $p['e']))) {
    $_SESSION['nx_2fa']['n']++;
    nx_registro($p['e'], 'código de acceso incorrecto');
    if ($_SESSION['nx_2fa']['n'] === 3) {
      nx_mail($p['e'], 'NEXBISSA · Aviso de seguridad', "Alguien ha escrito correctamente su clave del área privada de NEXBISSA, pero ha fallado 3 veces el código enviado a su correo.\n\nSi no ha sido usted, cambie su clave cuanto antes desde «Mi cuenta» y avísenos.\n\nNEXBISSA\n");
      nx_avisar('NEXBISSA · ALERTA: códigos de acceso fallidos', $p['e'] . " ha introducido bien la clave pero ha fallado 3 veces el código de verificación. Se le ha avisado por correo.\n");
    }
    if ($_SESSION['nx_2fa']['n'] >= 5) { unset($_SESSION['nx_2fa']); return 'limite'; }
    return 'mal';
  }
  unset($_SESSION['nx_2fa']);
  nx_abrir_sesion($p['e'], 'clave + código');
  if ($p['r']) nx_recordar_crear($p['e']);
  nx_2fa_confiar($p['e']);
  return 'ok';
}
