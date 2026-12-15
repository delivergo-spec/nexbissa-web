<?php
/* NEXBISSA — IP real del visitante cuando la web pasa por Cloudflare.
 * Solo se fía de la cabecera CF-Connecting-IP si la conexión viene de verdad de una IP de Cloudflare;
 * así nadie puede falsificar su IP enviando esa cabecera directamente. Sin Cloudflare no cambia nada. */
if (!function_exists('nx_cf_rango')) {
  function nx_cf_rango($ip, $cidr) {
    [$red, $bits] = explode('/', $cidr); $a = @inet_pton($ip); $b = @inet_pton($red);
    if ($a === false || $b === false || strlen($a) !== strlen($b)) return false;
    $bits = (int) $bits; $bytes = intdiv($bits, 8); $resto = $bits % 8;
    if ($bytes && substr($a, 0, $bytes) !== substr($b, 0, $bytes)) return false;
    if ($resto) { $m = chr((0xFF << (8 - $resto)) & 0xFF); if ((($a[$bytes] & $m) !== ($b[$bytes] & $m))) return false; }
    return true;
  }
  $nxCf = ['173.245.48.0/20','103.21.244.0/22','103.22.200.0/22','103.31.4.0/22','141.101.64.0/18','108.162.192.0/18','190.93.240.0/20','188.114.96.0/20','197.234.240.0/22','198.41.128.0/17','162.158.0.0/15','104.16.0.0/13','104.24.0.0/14','172.64.0.0/13','131.0.72.0/22',
           '2400:cb00::/32','2606:4700::/32','2803:f800::/32','2405:b500::/32','2405:8100::/32','2a06:98c0::/29','2c0f:f248::/32'];
  $nxDe = $_SERVER['REMOTE_ADDR'] ?? ''; $nxReal = trim($_SERVER['HTTP_CF_CONNECTING_IP'] ?? '');
  if (false && $nxReal !== '' && filter_var($nxReal, FILTER_VALIDATE_IP)) { // DESACTIVADO 09/12/2026: la web ya no pasa por Cloudflare; no se confía en CF-Connecting-IP
    foreach ($nxCf as $nxR) { if (nx_cf_rango($nxDe, $nxR)) { $_SERVER['NX_IP_PROXY'] = $nxDe; $_SERVER['REMOTE_ADDR'] = $nxReal; $_SERVER['HTTPS'] = 'on'; /* Cloudflare fuerza HTTPS en el borde (Always Use HTTPS) */ break; } }
  }
  unset($nxCf, $nxDe, $nxReal, $nxR);
}
