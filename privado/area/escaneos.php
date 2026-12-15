<?php
/* NEXBISSA · Escaneos de documentos firmados en papel (v1.0 · 16/11/2026)
 * Lo firmado en papel se registra con su escaneo o foto (PDF, JPG o PNG, hasta 10 MB): sin escaneo no se puede
 * registrar ni marcar «firmado». El archivo se guarda en privado/datos/docs (cerrado a internet) con su huella SHA-256
 * y solo lo descargan administración, el equipo con acceso completo al proyecto y su titular (area-privada/doc.php).
 * El original en papel sigue guardado donde se indica y el registro OP2 no cambia. No se aceptan documentos de identidad. */

const NX_ESC_MAX = 10485760; // 10 MB
const NX_ESC_TIPOS = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
function nx_esc_dir() { $d = nx_dir() . '/docs'; if (!is_dir($d)) @mkdir($d, 0750, true); return $d; }

/* Guarda un archivo subido ($_FILES[campo]). Devuelve [true, datos] o [false, error] o [null, null] si no se subió nada. */
function nx_esc_subir($campo, $quien) {
  $f = $_FILES[$campo] ?? null;
  if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [null, null];
  if ($f['error'] !== UPLOAD_ERR_OK) return [false, in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 'El archivo supera el tamaño permitido (10 MB).' : 'No se pudo recibir el archivo. Vuelva a intentarlo.'];
  if (!is_uploaded_file($f['tmp_name'])) return [false, 'Archivo no válido.'];
  if ($f['size'] > NX_ESC_MAX) return [false, 'El archivo supera 10 MB. Escanéelo con menos resolución o en PDF.'];
  $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
  if (!isset(NX_ESC_TIPOS[$mime])) return [false, 'Solo se admiten PDF, JPG o PNG.'];
  $hash = hash_file('sha256', $f['tmp_name']);
  $rel = date('Y') . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '.' . NX_ESC_TIPOS[$mime];
  $dest = nx_esc_dir() . '/' . $rel;
  if (!is_dir(dirname($dest))) @mkdir(dirname($dest), 0750, true);
  if (!move_uploaded_file($f['tmp_name'], $dest)) return [false, 'No se pudo guardar el archivo en el servidor.'];
  @chmod($dest, 0640);
  $nombre = preg_replace('/[^\w.\- ()áéíóúñÁÉÍÓÚÑçÇãõâêô]/u', '_', mb_substr((string) $f['name'], 0, 120));
  return [true, ['f' => $rel, 'h' => $hash, 'm' => $mime, 's' => (int) $f['size'], 'n' => $nombre, 'fecha' => date('c'), 'por' => $quien]];
}
function nx_esc_ruta(array $e) {
  $rel = $e['f'] ?? '';
  if (!preg_match('~^\d{4}/[\w.-]+\.(pdf|jpg|png)$~', $rel)) return null;
  $r = nx_esc_dir() . '/' . $rel;
  return is_file($r) ? $r : null;
}
/* Enlace de descarga (solo lo sirve doc.php tras comprobar permisos). */
function nx_esc_url($id, $n) { return 'doc.php?id=' . rawurlencode($id) . '&n=' . (int) $n; }
function nx_esc_tam($b) { return $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.') . ' MB' : max(1, round($b / 1024)) . ' KB'; }
/* ¿Necesita escaneo este documento? Papel o copia escaneada, recibido o firmado. */
function nx_esc_necesita(array $d) { return in_array($d['forma'] ?? '', ['papel', 'escaneado'], true) && in_array($d['estado'] ?? '', ['firmado', 'recibido'], true); }
function nx_esc_tamano_total() { $t = 0; $d = nx_esc_dir(); if (is_dir($d)) foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS)) as $f) if ($f->isFile()) $t += $f->getSize(); return $t; }
