<?php
/* NEXBISSA — descarga del escaneo de un documento firmado en papel (privado/area/escaneos.php).
 * Solo administración, el equipo con acceso completo al proyecto y su titular. Cada descarga queda en el registro. */
require __DIR__ . '/../privado/area/nucleo.php';
$u = nx_exigir();
$id = (string) ($_GET['id'] ?? ''); $n = (int) ($_GET['n'] ?? -1);
$a = nx_area(); $p = $a['proyectos'][$id] ?? null; $d = $p['documentos'][$n] ?? null;
$ok = $p && $d && !empty($d['escaneo']) && (nx_es_admin($u) || nx_rol_en($u, $id, $a) === 'promotor' || (nx_proyectos_equipo($u, $a)[$id] ?? '') === 'completo');
$ruta = $ok ? nx_esc_ruta($d['escaneo']) : null;
if (!$ruta) { http_response_code(404); nx_cabeceras(); exit('No encontrado o sin permiso.'); }
nx_registro($u, "descarga el escaneo de $id #$n");
nx_cabeceras();
header('Content-Type: ' . $d['escaneo']['m']);
header('Content-Length: ' . filesize($ruta));
header('Content-Disposition: inline; filename="' . preg_replace('/[^A-Za-z0-9.\-]/', '_', $id . '-' . ($d['tipo'] ?? 'DOC') . '-' . $n . '.' . pathinfo($ruta, PATHINFO_EXTENSION)) . '"');
readfile($ruta);
