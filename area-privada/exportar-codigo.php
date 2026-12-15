<?php
/* NEXBISSA — Descarga del código de la web para el repositorio privado de GitHub (solo administración). v1.0 · 15/12/2026
 * Genera un ZIP con el código (PHP, HTML, CSS, JS, plantillas y textos) y DEJA FUERA todo lo sensible:
 * configuraciones con claves (config-*.php, .clave), datos (privado/datos: usuarios, proyectos, registros), documentos y salas,
 * copias de seguridad (bak-*), escaneos y archivos subidos. Se registra quién lo descarga. */
require __DIR__ . '/../privado/area/nucleo.php';
$u = nx_exigir(true);
if (!class_exists('ZipArchive')) { http_response_code(500); exit('ZipArchive no disponible en el servidor.'); }
$raiz = realpath(__DIR__ . '/..');
$excluir = function ($rel) {
  $r = str_replace('\\', '/', $rel);
  if (preg_match('#(^|/)(datos|docs|salas|copias|escaneos|subidas|uploads|tmp|cache|\.git)(/|$)#i', $r)) return true;
  if (preg_match('#(^|/)(config-[^/]*\.php|\.clave|[^/]*\.lock|[^/]*\.log|[^/]*\.json|[^/]*\.sqlite|bak-[^/]*|[^/]*\.bak|[^/]*\.zip|[^/]*\.tar(\.gz)?|\.env[^/]*)$#i', $r)) return true;
  if (!preg_match('#\.(php|html?|css|js|svg|txt|md|xml|ico|png|jpe?g|webp|woff2?|ttf|htaccess)$#i', $r) && basename($r) !== '.htaccess') return true;
  return false;
};
$tmp = tempnam(sys_get_temp_dir(), 'nxcode');
$z = new ZipArchive();
$z->open($tmp, ZipArchive::OVERWRITE);
$n = 0; $bytes = 0;
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
foreach ($it as $f) {
  if (!$f->isFile()) continue;
  $rel = ltrim(substr($f->getPathname(), strlen($raiz)), '/\\');
  if ($excluir($rel)) continue;
  if ($f->getSize() > 5 * 1024 * 1024) continue;
  $z->addFile($f->getPathname(), 'nexbissa-web/' . str_replace('\\', '/', $rel));
  $n++; $bytes += $f->getSize();
}
$z->addFromString('nexbissa-web/LEEME-EXPORTACION.txt', "Exportado el " . date('c') . " por $u\n$n archivos, $bytes bytes.\nExcluidos: configuraciones con claves, datos, documentos, salas, copias de seguridad, registros y archivos .json.\n");
$z->close();
nx_registro($u, "exporta el código para GitHub ($n archivos)");
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="nexbissa-web-' . date('Ymd-Hi') . '.zip"');
header('Content-Length: ' . filesize($tmp));
header('Cache-Control: no-store');
readfile($tmp);
@unlink($tmp);
