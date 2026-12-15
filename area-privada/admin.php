<?php
const NX_NAT_OP = ['activos' => 'Compraventa de activos (inmuebles o terrenos)', 'jv' => 'Empresa conjunta o socio en el desarrollo', 'acciones' => 'Compraventa de acciones o participaciones', 'otra' => 'Otra (se describe en la Ficha)'];
/* NEXBISSA — administración del área privada (solo administradores, en español).
 * Proyectos, documentos, usuarios y cambios de etapa con sus puertas. Todo cambio queda en privado/datos/registro.log. */
require __DIR__ . '/../privado/area/nucleo.php';

/* Equipo: al verificar el alta, el acuerdo se crea y se envía solo desde Zoho (D3 partner, D7 jurídico). 15/12/2026 */
function nx_inv_auto_acuerdo(array $v) {
  $sub = nx_inv_sub($v);
  $T = [
    'equipo' => ['plantilla' => '120757000000090058', 'accion' => '120757000000090094', 'c' => 'D3', 'n' => 'D3 - Acuerdo de colaboración comercial - Partner NEXBISSA v3.4 (GO2RING, C.A.)'],
    'juridico' => ['plantilla' => '120757000000090001', 'accion' => '120757000000090037', 'c' => 'D7', 'n' => 'D7 - Colaboración comercial de profesional jurídico v1.6 (GO2RING, C.A.)'],
  ];
  if (!isset($T[$sub])) return ['error' => '', 'res' => '', 'req' => ''];
  $t = $T[$sub];
  if (!is_file(__DIR__ . '/../privado/config-zoho.php')) return ['error' => 'El sistema de firma no está configurado: envíe el ' . $t['c'] . ' a mano y marque que lo ha enviado.', 'res' => '', 'req' => ''];
  require_once __DIR__ . '/../privado/aprobacion.php';
  if (function_exists('nx_zoho_acuerdo_de')) {
    $z = nx_zoho_acuerdo_de([$v['email'], $v['datos']['email'] ?? ''], [$t['c']]);
    if (in_array($z['estado'] ?? '', ['completed', 'inprogress', 'draft'], true)) return ['error' => '', 'res' => ' Su ' . $t['c'] . ' ya estaba en el sistema de firma (' . ($z['estado'] === 'draft' ? 'borrador: envíelo desde allí' : ($z['estado'] === 'completed' ? 'firmado' : 'enviado')) . ').', 'req' => (string) ($z['id'] ?? '')];
  }
  $nombre = trim((string) ($v['datos']['nombre'] ?? '')) ?: $v['email'];
  $r = nx_zoho_borrador($t, $t['n'] . ' - ' . $nombre, $nombre, $v['email']);
  if (is_array($r) || $r === '') return ['error' => 'No se pudo crear el ' . $t['c'] . ' en el sistema de firma (' . (is_array($r) ? ($r['error'] ?? '') : 'sin respuesta') . '). Envíelo a mano y marque que lo ha enviado.', 'res' => '', 'req' => ''];
  $s = nx_rellenar_borrador($r, [], true);
  if (empty($s['enviado'])) return ['error' => '', 'res' => ' Su ' . $t['c'] . ' quedó como borrador en el sistema de firma (' . ($s['error'] ?? '') . '): revíselo y envíelo desde allí.', 'req' => $r];
  return ['error' => '', 'res' => ' Su ' . $t['c'] . ' se ha enviado para firma electrónica a ' . $v['email'] . '.', 'req' => $r];
}
$_GET['lang'] = 'es';
$u = nx_exigir(true);
nx_copia_diaria(); // una copia de seguridad al día (privado/datos/copias)
nx_recordatorios_semanales(); // una vez al día: recuerda lo que falta en cada proyecto (avisos.php)
nx_inv_seguimiento(); // una vez al día: recordatorios y caducidad de las invitaciones (invitaciones.php)
$nxRefrescar = isset($_GET['refrescar']); // botón «Actualizar»: vuelve a leer Zoho en el momento
$nxSync = nx_zoho_sincronizar($nxRefrescar, $u); // cada 30 min: estado de acuerdos y documentos igual que en Zoho (zoho-sync.php)
if (($_GET['copia'] ?? '') === 'escaneos' && class_exists('ZipArchive')) {
  // Escaneos de lo firmado en papel, en un .zip aparte (no entran en la copia diaria por su tamaño).
  $tmp = tempnam(sys_get_temp_dir(), 'nxz'); $z = new ZipArchive(); $z->open($tmp, ZipArchive::OVERWRITE); $dd = nx_esc_dir();
  foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dd, FilesystemIterator::SKIP_DOTS)) as $f) if ($f->isFile() && $f->getFilename() !== '.htaccess') $z->addFile($f->getPathname(), substr($f->getPathname(), strlen($dd) + 1));
  $z->close(); nx_registro($u, 'descarga los escaneos');
  header('Content-Type: application/zip'); header('Content-Disposition: attachment; filename="nexbissa-escaneos-' . date('Y-m-d') . '.zip"'); header('Content-Length: ' . filesize($tmp)); header('Cache-Control: private, no-store');
  readfile($tmp); @unlink($tmp); exit;
}
if (($_GET['copia'] ?? '') === 'descargar') {
  nx_registro($u, 'descarga la copia de seguridad completa');
  header('Content-Type: application/gzip'); header('Content-Disposition: attachment; filename="nexbissa-copia-' . date('Y-m-d-His') . '.json.gz"'); header('Cache-Control: private, no-store');
  echo nx_copia_paquete(); exit;
}

$aviso = ''; $error = '';
$volver = function ($q = '', $msg = '') {
  if ($msg !== '') $_SESSION['nx_aviso'] = $msg;
  header('Location: admin.php' . ($q !== '' ? '?' . $q : ''), true, 303); exit;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!nx_csrf_ok()) { $error = 'La sesión ha caducado o el formulario no es válido. Vuelva a intentarlo.'; }
  else {
    $acc = nx_post('accion', 40);
    $id = nx_post('id', 20);
    $hoy = date('Y-m-d');

    if ($acc === 'nuevo_proyecto' || $acc === 'guardar_proyecto') {
      $datos = [
        'nombre' => nx_post('nombre', 160), 'promotor' => nx_post('promotor', 160),
        'sector' => array_key_exists(nx_post('sector'), NX_SECTORES) ? nx_post('sector') : 'OTROS',
        'pais' => nx_post('pais', 80), 'resumen' => nx_post('resumen', 4000),
        'pasos' => nx_post('pasos', 3000), 'responsable' => nx_post('responsable', 160),
      ];
      if ($acc === 'guardar_proyecto') {
        $datos += [
          'titulo_anonimo' => nx_post('titulo_anonimo', 120), 'resumen_anonimo' => nx_post('resumen_anonimo', 600),
          'rango' => array_key_exists(nx_post('rango'), t('rangos')) ? nx_post('rango') : '',
          'busca' => isset($_POST['busca']) && is_array($_POST['busca']) ? array_values(array_intersect(array_keys(t('participaciones')), $_POST['busca'])) : [],
          'publicar' => nx_post('publicar') === '1',
          'fase_escaparate' => in_array(nx_post('fase_escaparate'), ['IDEA', 'DESARROLLO', 'OPERATIVO'], true) ? nx_post('fase_escaparate') : '',
          'originador' => nx_codigo_ok(nx_post('originador', 7)) ? nx_post('originador', 7) : '',
          'equipo_proyecto' => isset($_POST['equipo_proyecto']) && is_array($_POST['equipo_proyecto']) ? array_values(array_filter($_POST['equipo_proyecto'], 'nx_codigo_ok')) : [],
        ];
      }
      $refManual = strtoupper(nx_post('ref_manual', 20));
      $hashAntes = isset(nx_area()['proyectos'][$id]) ? nx_hash_anonimo(nx_area()['proyectos'][$id]) : '';
      if ($datos['nombre'] === '') { $error = 'El proyecto necesita un nombre.'; }
      elseif ($refManual !== '' && !preg_match('/^NXB-\d{4}-\d{3}$/', $refManual)) { $error = 'La referencia debe tener la forma NXB-2026-001.'; }
      else {
        $nuevo = nx_modificar('area', function (&$a) use ($acc, $id, $datos, $hoy, $u, $refManual) {
          $a += ['usuarios' => [], 'proyectos' => [], 'contador' => []];
          if ($acc === 'nuevo_proyecto') {
            if ($refManual !== '' && isset($a['proyectos'][$refManual])) return null;
            $id = $refManual !== '' ? $refManual : nx_nueva_ref($a);
            $a['proyectos'][$id] = $datos + ['etapa' => 'IDEA', 'documentos' => [], 'historial' => [
              ['fecha' => $hoy, 'de' => '', 'a' => 'IDEA', 'motivo' => 'Alta del expediente', 'ref' => '', 'por' => $u]]];
          } elseif (isset($a['proyectos'][$id])) {
            $a['proyectos'][$id] = $datos + $a['proyectos'][$id];
          } else return null;
          $a['proyectos'][$id]['actualizado'] = $hoy;
          return $id;
        });
        if ($nuevo && $acc === 'guardar_proyecto') {
          $pN = nx_area()['proyectos'][$nuevo] ?? [];
          $anonCambia = !empty($pN['titulo_anonimo']) && nx_hash_anonimo($pN) !== ($hashAntes ?? '');
          nx_evento($nuevo, 'ficha actualizada', "Se han actualizado los datos de $nuevo" . ($anonCambia ? ', incluido el texto de la ficha anónima.' : '.'), $u,
            ['anon' => "Se han actualizado los datos del proyecto $nuevo.", 'titular' => $anonCambia ? ['es' => "Hemos preparado el texto de la ficha anónima de su proyecto $nuevo. Revíselo y apruébelo desde su expediente: nadie lo verá antes.", 'pt' => "Preparamos o texto da ficha anônima do seu projeto $nuevo. Revise e aprove no seu expediente: ninguém o verá antes.", 'en' => "We have prepared the anonymous listing text for your project $nuevo. Please review and approve it in your project file: nobody will see it before then."] : '']);
        }
        if ($nuevo) { nx_registro($u, ($acc === 'nuevo_proyecto' ? 'crea ' : 'edita ') . $nuevo); $volver('p=' . rawurlencode($nuevo), 'Proyecto guardado.'); }
        $error = 'No se encontró el proyecto o la referencia ya existe.';
      }
    }

    elseif ($acc === 'etapa') {
      $a = nx_area();
      $p = $a['proyectos'][$id] ?? null;
      $nueva = nx_post('etapa', 20);
      $motivo = nx_post('motivo', 600);
      $ref = nx_post('ref', 300);
      if (!$p || !in_array($nueva, NX_ETAPAS, true)) { $error = 'Etapa no válida.'; }
      elseif ($nueva === $p['etapa']) { $error = 'El proyecto ya está en esa etapa.'; }
      elseif ($motivo === '') { $error = 'Escriba el motivo del cambio: queda en el historial.'; }
      else {
        $avanza = array_search($nueva, NX_ETAPAS, true) > array_search($p['etapa'], NX_ETAPAS, true);
        $faltan = $avanza ? nx_faltan($p, $nueva) : [];
        $conf = isset($_POST['conf']) && is_array($_POST['conf']) ? $_POST['conf'] : [];
        $confirmados = count(array_unique(array_filter($conf, function ($v) use ($nueva) { return is_string($v) && strpos($v, $nueva) === 0 && ctype_digit(substr($v, strlen($nueva))); })));
        if ($faltan) { $error = 'No se puede pasar a ' . $nueva . ': faltan firmados ' . implode(', ', array_map(function ($t) { return NX_TIPOS_DOC[$t]; }, $faltan)) . '.'; }
        elseif ($avanza && $confirmados < count(NX_PUERTAS[$nueva]['confirmar'])) { $error = 'Para pasar a ' . $nueva . ' hay que confirmar todas las condiciones de la puerta.'; }
        elseif ($avanza && NX_PUERTAS[$nueva]['confirmar'] && $ref === '') { $error = 'Indique el documento que lo acredita (título o enlace).'; }
        else {
          nx_modificar('area', function (&$a) use ($id, $nueva, $motivo, $ref, $u) {
            $de = $a['proyectos'][$id]['etapa'];
            $a['proyectos'][$id]['etapa'] = $nueva;
            $a['proyectos'][$id]['actualizado'] = date('Y-m-d');
            $a['proyectos'][$id]['historial'][] = ['fecha' => date('Y-m-d'), 'de' => $de, 'a' => $nueva, 'motivo' => $motivo, 'ref' => $ref, 'por' => $u];
          });
          nx_registro($u, "etapa $id: {$p['etapa']} -> $nueva · $motivo");
          nx_evento($id, 'cambio de etapa', "$id pasa de {$p['etapa']} a $nueva.\nMotivo: $motivo", $u, ['hito' => true, 'anon' => "El proyecto $id pasa a la etapa $nueva.",
            'titular' => ['es' => "Su proyecto $id ha pasado a la etapa: " . (nx_t_l('etapas', 'es')[$nueva] ?? $nueva) . '.', 'pt' => "Seu projeto $id passou para a etapa: " . (nx_t_l('etapas', 'pt')[$nueva] ?? $nueva) . '.', 'en' => "Your project $id has moved to the stage: " . (nx_t_l('etapas', 'en')[$nueva] ?? $nueva) . '.']]);
          $volver('p=' . rawurlencode($id), 'Etapa cambiada a ' . $nueva . '.');
        }
      }
    }

    elseif ($acc === 'doc_nuevo' || $acc === 'doc_guardar') {
      $d = [
        'tipo' => array_key_exists(nx_post('tipo'), NX_TIPOS_DOC) ? nx_post('tipo') : 'OTRO',
        'titulo' => nx_post('titulo', 200), 'estado' => in_array(nx_post('estado'), ['firmado', 'pendiente', 'no_emitido', 'recibido'], true) ? nx_post('estado') : 'no_emitido',
        'fecha' => preg_match('/^\d{4}-\d{2}-\d{2}$/', nx_post('fecha')) ? nx_post('fecha') : '',
        'version' => nx_post('version', 20), 'enlace' => nx_post('enlace', 600),
        'contrapartes' => nx_post('contrapartes') === '1',
        'forma' => array_key_exists(nx_post('forma'), NX_FORMAS) ? nx_post('forma') : 'zoho', 'original' => nx_post('original', 200), 'op2' => nx_post('op2', 300),
      ];
      if ($d['titulo'] === '') $d['titulo'] = NX_TIPOS_DOC[$d['tipo']];
      [$escOk, $esc] = nx_esc_subir('escaneo', $u);
      $prevEsc = $acc === 'doc_guardar' ? (nx_area()['proyectos'][$id]['documentos'][(int) nx_post('n', 4)]['escaneo'] ?? null) : null;
      if ($escOk === true) $d['escaneo'] = $esc;
      if ($escOk === false) { $error = $esc; }
      elseif (nx_esc_necesita($d) && $escOk !== true && !$prevEsc) { $error = 'Lo firmado en papel necesita su escaneo o foto (PDF, JPG o PNG): súbalo en el mismo formulario.'; }
      elseif (!nx_url_ok($d['enlace'])) { $error = 'El enlace debe empezar por https://'; }
      elseif (nx_es_fisico($d) && $d['estado'] === 'firmado' && $d['forma'] === 'papel' && $d['original'] === '') { $error = 'Indique dónde se guarda el original en papel.'; }
      else {
        $n = (int) nx_post('n', 4);
        $ok = nx_modificar('area', function (&$a) use ($acc, $id, $d, $n) {
          if (!isset($a['proyectos'][$id])) return false;
          if ($acc === 'doc_nuevo') $a['proyectos'][$id]['documentos'][] = $d;
          elseif (isset($a['proyectos'][$id]['documentos'][$n])) {
            $prev = $a['proyectos'][$id]['documentos'][$n];
            if (($d['estado'] === 'firmado') && !empty($prev['entregado_por'])) $d['validado'] = date('c');
            $a['proyectos'][$id]['documentos'][$n] = $d + array_intersect_key($prev, ['entregado_por' => 1, 'entregado' => 1, 'acuse' => 1, 'nota' => 1, 'validado' => 1, 'escaneo' => 1, 'ref_envio' => 1, 'zoho' => 1, 'zoho_estado' => 1, 'zoho_comprobado' => 1]);
          }
          else return false;
          $a['proyectos'][$id]['actualizado'] = date('Y-m-d');
          return true;
        });
        if ($ok) {
          nx_registro($u, "documento $id: {$d['tipo']} {$d['estado']} · {$d['titulo']}");
          $firm = $d['estado'] === 'firmado';
          nx_evento($id, $firm ? 'documento firmado' : 'documento actualizado', ($firm ? 'Consta firmado' : 'Documento ' . str_replace('_', ' ', $d['estado'])) . " en $id: {$d['titulo']} (" . NX_TIPOS_DOC[$d['tipo']] . ').', $u,
            ['hito' => $firm, 'anon' => "Hay un documento " . ($firm ? 'firmado' : 'nuevo o actualizado') . " en el proyecto $id (" . NX_TIPOS_DOC[$d['tipo']] . ').',
             'titular' => $firm && empty($d['contrapartes']) ? ['es' => "Consta firmado en su proyecto $id: {$d['titulo']}.", 'pt' => "Consta assinado no seu projeto $id: {$d['titulo']}.", 'en' => "Recorded as signed in your project $id: {$d['titulo']}."] : '']);
          $volver('p=' . rawurlencode($id), 'Documento guardado.'); }
        $error = 'No se pudo guardar el documento.';
      }
    }

    elseif ($acc === 'doc_borrar') {
      $n = (int) nx_post('n', 4);
      nx_modificar('area', function (&$a) use ($id, $n) {
        if (isset($a['proyectos'][$id]['documentos'][$n])) {
          array_splice($a['proyectos'][$id]['documentos'], $n, 1);
          $a['proyectos'][$id]['actualizado'] = date('Y-m-d');
        }
      });
      nx_registro($u, "quita documento $n de $id");
      $volver('p=' . rawurlencode($id), 'Documento quitado del expediente (el original sigue en Zoho).');
    }

    elseif ($acc === 'usuario') {
      $email = strtolower(nx_post('email', 190));
      if (!nx_email_ok($email)) { $error = 'Correo no válido.'; }
      elseif (nx_es_admin($email)) { $error = 'Ese correo es de administrador: ya ve todo.'; }
      else {
        $proy = isset($_POST['proyectos']) && is_array($_POST['proyectos']) ? array_values(array_filter($_POST['proyectos'], 'is_string')) : [];
        nx_modificar('area', function (&$a) use ($email, $proy) {
          $a += ['usuarios' => [], 'proyectos' => [], 'siguiente' => 1];
          $prev = $a['usuarios'][$email] ?? ['alta' => date('Y-m-d')];
          $a['usuarios'][$email] = [
            'nombre' => nx_post('nombre', 120), 'empresa' => nx_post('empresa', 160),
            'lang' => in_array(nx_post('lang'), ['es', 'en', 'pt'], true) ? nx_post('lang') : 'es',
            'activo' => nx_post('activo') === '1',
            'proyectos' => array_values(array_intersect($proy, array_keys($a['proyectos']))),
            'alta' => $prev['alta'] ?? date('Y-m-d'),
            'cargo' => nx_post('cargo', 120),
            'roles' => isset($_POST['roles']) && is_array($_POST['roles']) ? array_values(array_intersect(['promotor', 'partner'], $_POST['roles'])) : ($prev['roles'] ?? ['promotor']),
            'nda_partner' => in_array(nx_post('nda_partner'), ['pendiente', 'firmado'], true) ? nx_post('nda_partner') : ($prev['nda_partner'] ?? 'pendiente'),
          ] + $prev;
        });
        nx_registro($u, "guarda usuario $email (" . (nx_post('activo') === '1' ? 'activo' : 'sin acceso') . '): ' . implode(',', $proy));
        $volver('', 'Usuario guardado.');
      }
    }

    elseif (strpos($acc, 'op_') === 0) {
      /* Operación: de la Introducción al cobro y al reparto (D6). Importes sin IVA. */
      $num = function ($k) { $x = str_replace(',', '.', preg_replace('/[^0-9,.\-]/', '', nx_post($k, 30))); return is_numeric($x) ? round((float) $x, 2) : null; };
      $fe = function ($k) { $x = nx_post($k, 10); return preg_match('/^\d{4}-\d{2}-\d{2}$/', $x) ? $x : ''; };
      $msg = ''; $err = '';
      if (!isset(nx_area()['proyectos'][$id])) $err = 'Proyecto no encontrado.';
      elseif ($acc === 'op_datos') {
        $d = ['estado' => array_key_exists(nx_post('estado'), NX_OP_ESTADOS) ? nx_post('estado') : 'negociacion', 'fecha_cierre' => $fe('fecha_cierre'), 'valor' => $num('valor') ?? '',
              'moneda' => in_array(nx_post('moneda'), ['EUR', 'USD', 'BRL'], true) ? nx_post('moneda') : 'EUR', 'descripcion' => nx_post('descripcion', 600),
              'entidad' => in_array(nx_post('entidad'), ['GO2RING, S.L.', 'GO2RING, C.A.', 'Ambas (Modelo 3)'], true) ? nx_post('entidad') : 'GO2RING, S.L.'];
        if ($d['estado'] === 'cerrada' && !$d['fecha_cierre']) $err = 'Indique la fecha de cierre (firma de la Operación Cubierta).';
        else { nx_modificar('area', function (&$a) use ($id, $d) { $a['proyectos'][$id]['operacion'] = $d + nx_op($a['proyectos'][$id]); }); $msg = 'Datos de la operación guardados.'; }
      } elseif ($acc === 'op_honorario') {
        $h = ['parte' => nx_post('parte', 120), 'concepto' => nx_post('concepto', 200), 'importe' => $num('importe'), 'vence' => $fe('vence')];
        if ($h['parte'] === '' || !$h['importe']) $err = 'Indique la parte que paga y el importe.';
        else { nx_modificar('area', function (&$a) use ($id, $h) { $o = nx_op($a['proyectos'][$id]); $o['honorarios'][] = $h; $a['proyectos'][$id]['operacion'] = $o; }); $msg = 'Honorario añadido.'; }
      } elseif ($acc === 'op_cobro') {
        $c = ['id' => 'C' . strtoupper(bin2hex(random_bytes(3))), 'fecha' => $fe('fecha'), 'parte' => nx_post('parte', 120), 'importe' => $num('importe'), 'factura' => nx_post('factura', 60)];
        if (!$c['fecha'] || !$c['importe'] || $c['parte'] === '') $err = 'Indique fecha, parte e importe cobrado (sin IVA, ya conciliado en la cuenta).';
        else { nx_modificar('area', function (&$a) use ($id, $c) { $o = nx_op($a['proyectos'][$id]); $o['cobros'][] = $c; $a['proyectos'][$id]['operacion'] = $o; });
          nx_avisar_proyecto($id, 'cobro registrado', 'Se ha registrado un cobro en ' . $id . ' (' . nx_fecha($c['fecha']) . '). Cada persona con porcentaje en la Hoja de reparto puede ver su parte en el proyecto y presentar su factura.', $u);
          $msg = 'Cobro registrado. Se ha avisado al equipo del proyecto para que presente sus facturas.'; }
      } elseif ($acc === 'op_coste') {
        $c = ['concepto' => nx_post('concepto', 200), 'importe' => $num('importe'), 'doc' => nx_post('doc', 120)];
        if ($c['concepto'] === '' || !$c['importe']) $err = 'Indique el concepto y el importe del coste aprobado.';
        else { nx_modificar('area', function (&$a) use ($id, $c) { $o = nx_op($a['proyectos'][$id]); $o['costes'][] = $c; $a['proyectos'][$id]['operacion'] = $o; }); $msg = 'Coste aprobado añadido.'; }
      } elseif ($acc === 'op_reparto') {
        $r = []; foreach ((array) ($_POST['pct'] ?? []) as $k => $v) { $k = (string) $k; $v = str_replace(',', '.', trim((string) $v)); if ($v !== '' && is_numeric($v) && (float) $v > 0 && ($k === 'entidad' || nx_codigo_ok($k))) $r[$k] = round((float) $v, 2); }
        if (abs(array_sum($r) - 100) > 0.01) $err = 'Los porcentajes deben sumar 100 (ahora suman ' . array_sum($r) . ').';
        elseif (nx_post('d6_ok') !== '1') $err = 'Confirme que estos porcentajes son los de la Hoja de reparto (D6) firmada.';
        else { nx_modificar('area', function (&$a) use ($id, $r) { $o = nx_op($a['proyectos'][$id]); $o['reparto'] = $r; $a['proyectos'][$id]['operacion'] = $o; }); $msg = 'Reparto de la D6 guardado.'; }
      } elseif ($acc === 'op_liquidar') {
        $cid = nx_post('cid', 10); $cod = nx_post('cod', 7);
        nx_modificar('area', function (&$a) use ($id, $cid, $cod) { $o = nx_op($a['proyectos'][$id]); if (empty($o['liquidado'][$cid][$cod])) $o['liquidado'][$cid][$cod] = date('Y-m-d'); else unset($o['liquidado'][$cid][$cod]); $a['proyectos'][$id]['operacion'] = $o; });
        $msg = 'Pago al colaborador actualizado.';
      } elseif ($acc === 'op_quitar') {
        $tipo = nx_post('tipo', 12); $n = (int) nx_post('n', 4);
        if (in_array($tipo, ['honorarios', 'cobros', 'costes'], true)) nx_modificar('area', function (&$a) use ($id, $tipo, $n) { $o = nx_op($a['proyectos'][$id]); if (isset($o[$tipo][$n])) { if ($tipo === 'cobros') unset($o['liquidado'][$o['cobros'][$n]['id']]); array_splice($o[$tipo], $n, 1); } $a['proyectos'][$id]['operacion'] = $o; });
        $msg = 'Línea quitada.';
      }
      if ($err) $error = $err; else { nx_registro($u, "operación $id: $acc"); $volver('p=' . rawurlencode($id) . '#operacion', $msg); }
    }

    elseif ($acc === 'anonimo_fuera') {
      $p0 = nx_area()['proyectos'][$id] ?? null; $medio = nx_post('medio', 40); $ev = nx_post('evidencia', 300);
      if (!$p0 || empty($p0['titulo_anonimo'])) { $error = 'No hay texto anónimo que aprobar.'; }
      elseif ($ev === '' || !isset(NX_CANALES[$medio])) { $error = 'Indique cómo lo aprobó el titular y el documento o mensaje que lo acredita.'; }
      else {
        nx_modificar('area', function (&$a) use ($id, $u, $medio, $ev) {
          $a['proyectos'][$id]['anonimo_ok'] = ['hash' => nx_hash_anonimo($a['proyectos'][$id]), 'fecha' => date('c'), 'por' => $u, 'medio' => $medio, 'evidencia' => $ev];
          $a['proyectos'][$id]['historial'][] = ['fecha' => date('Y-m-d'), 'de' => '', 'a' => $a['proyectos'][$id]['etapa'], 'motivo' => 'Texto anónimo aprobado por el titular fuera de la plataforma (' . NX_CANALES[$medio] . ')', 'ref' => $ev, 'por' => $u];
        });
        nx_registro($u, "aprobación anónima fuera de la plataforma $id · $medio · $ev");
        $volver('p=' . rawurlencode($id), 'Aprobación del texto anónimo registrada. Si es en papel, añada el documento con su original y regístrelo en OP2.');
      }
    }

    elseif ($acc === 'interes_fuera') {
      $p0 = nx_area()['proyectos'][$id] ?? null; $v = [];
      foreach (['usuario' => 190, 'nombre' => 120, 'empresa' => 160, 'pais' => 80, 'cargo' => 120, 'telefono' => 40, 'capacidad' => 1200, 'plazo' => 10, 'volumen' => 4, 'canal' => 20, 'evidencia' => 300] as $k => $max) $v[$k] = nx_post($k, $max);
      $usI = $v['usuario'] !== '' ? (nx_area()['usuarios'][$v['usuario']] ?? null) : null;
      if (!$p0) { $error = 'Proyecto no encontrado.'; }
      elseif ($v['usuario'] !== '' && !$usI) { $error = 'Usuario no encontrado.'; }
      elseif (($usI ? false : ($v['empresa'] === '' || $v['nombre'] === '')) || $v['capacidad'] === '' || $v['evidencia'] === '' || !isset(NX_CANALES[$v['canal']])) { $error = 'Complete quién es, su capacidad, el canal y el documento que lo acredita.'; }
      else {
        $em = $usI ? $v['usuario'] : nx_correo_interno();
        $iid = nx_modificar('area', function (&$a) use ($id, $v, $em, $usI, $u) {
          $a += ['intereses' => []];
          $iid = 'INT-' . strtoupper(bin2hex(random_bytes(4)));
          $r = ['nombre' => $v['nombre'] ?: ($usI['nombre'] ?? ''), 'empresa' => $v['empresa'] ?: ($usI['empresa'] ?? ''), 'pais' => $v['pais'] ?: ($usI['pais'] ?? ''), 'cargo' => $v['cargo'] ?: ($usI['cargo'] ?? ''),
                'decide' => 'yo', 'mandante' => '', 'capacidad' => $v['capacidad'], 'plazo' => $v['plazo'], 'volumen' => $v['volumen'], 'email' => $em, 'telefono' => $v['telefono'] ?: ($usI['telefono'] ?? '')];
          $a['intereses'][$iid] = ['proyecto' => $id, 'email' => $em, 'entidad' => $r['empresa'], 'fecha' => date('c'), 'lang' => $usI['lang'] ?? 'es', 'estado' => 'recibido', 'respuestas' => $r,
            'originador' => $usI['originador'] ?? '', 'canal' => $v['canal'], 'evidencia' => $v['evidencia'], 'historial' => [[date('c'), 'recibido', $u, 'Fuera de la plataforma: ' . NX_CANALES[$v['canal']] . ' · ' . $v['evidencia']]]];
          return $iid;
        });
        nx_registro($u, "interés fuera de la plataforma $id ($iid) · {$v['canal']}");
        $volver('p=' . rawurlencode($id) . '#interesados', "Interés $iid registrado. Siga el mismo recorrido; los correos solo llegan si tiene correo real.");
      }
    }

    elseif ($acc === 'pasar_digital') {
      $old = strtolower(nx_post('email', 190)); $new = strtolower(nx_post('nuevo', 190)); $a0 = nx_area();
      $us0 = $a0['usuarios'][$old] ?? null;
      if (!$us0) { $error = 'Usuario no encontrado.'; }
      elseif (nx_sin_correo($old) && !nx_email_ok($new)) { $error = 'Indique un correo válido.'; }
      elseif ($new !== '' && $new !== $old && (isset($a0['usuarios'][$new]) || nx_es_admin($new))) { $error = 'Ese correo ya existe en la plataforma.'; }
      else {
        $em = ($new !== '' && nx_email_ok($new)) ? $new : $old;
        nx_modificar('area', function (&$a) use ($old, $em) {
          $us = $a['usuarios'][$old]; unset($a['usuarios'][$old]);
          $us['digital'] = true; $us['activo'] = true; $us['digital_desde'] = date('c');
          $a['usuarios'][$em] = $us;
          foreach ($a['intereses'] as $k => $i) if (strtolower($i['email']) === $old) { $a['intereses'][$k]['email'] = $em; $a['intereses'][$k]['respuestas']['email'] = $em; }
          foreach ($a['solicitudes'] as $k => $x) if (strtolower($x['datos']['email'] ?? '') === $old) $a['solicitudes'][$k]['datos']['email'] = $em;
        });
        $antes = nx_lang(); nx_lang($us0['lang'] ?? 'es');
        $ok = nx_mail($em, t('mail_ok_asunto'), sprintf(t('mail_ok'), $us0['nombre'] ?? '', nx_base() . '/?lang=' . ($us0['lang'] ?? 'es')));
        nx_lang($antes);
        nx_registro($u, "pasa a digital $old -> $em");
        $volver('#fisico', "Acceso digital activado para $em. " . ($ok ? 'Se le ha enviado el correo de acceso.' : 'No se pudo enviar el correo: dígale que entre con su correo en el área privada.'));
      }
    }

    elseif ($acc === 'equipo_nuevo') {
      $nom = nx_post('nombre', 120); $em = strtolower(nx_post('email', 190)); $rolE = nx_post('rol', 20); $areas = nx_post('areas', 200);
      if ($nom === '' || !nx_email_ok($em) || !isset(NX_ROLES_EQUIPO[$rolE])) { $error = 'Indique nombre, correo válido y rol.'; }
      else {
        $nuevo = false;
        $cod = nx_modificar('area', function (&$a) use ($nom, $em, $rolE, $areas, $u, &$nuevo) {
          $a += ['equipo' => []];
          foreach ($a['equipo'] as $c => $o) if (strtolower($o['email']) === $em) return $c;
          $nuevo = true;
          $c = nx_nuevo_codigo($a);
          $a['equipo'][$c] = ['nombre' => $nom, 'email' => $em, 'rol' => $rolE, 'areas' => $areas, 'activo' => true, 'alta' => date('Y-m-d'), 'por' => $u];
          // Cuenta en el área privada: entra con el mismo correo y ve solo los proyectos en los que participa.
          $us = $a['usuarios'][$em] ?? ['alta' => date('Y-m-d'), 'proyectos' => [], 'roles' => [], 'nombre' => $nom, 'empresa' => '', 'lang' => 'es'];
          $us['roles'] = array_values(array_unique(array_merge($us['roles'] ?? [], ['equipo'])));
          $us['codigo'] = $c; $us['activo'] = true; if (empty($us['nombre'])) $us['nombre'] = $nom;
          $a['usuarios'][$em] = $us;
          return $c;
        });
        nx_registro($u, "equipo: código $cod para $nom ($rolE)");
        // Bienvenida: cómo entrar, la guía de su papel y sus enlaces de invitación.
        $env = $nuevo && nx_mail($em, 'Bienvenida al equipo NEXBISSA · cómo funciona el área privada', nx_bienvenida_equipo($nom, $em, $cod));
        $volver('#equipo', "Código $cod listo para $nom. Ya puede entrar al área privada con su correo ($em): verá solo los proyectos en los que participe." . ($nuevo ? ($env ? ' Se le ha enviado el correo de bienvenida con la guía.' : ' No se pudo enviar el correo de bienvenida: reenvíelo desde la tabla.') : ' Ya tenía código: no se ha creado otro.'));
      }
    }

    elseif ($acc === 'equipo_bienvenida') {
      $c = nx_post('codigo', 7); $o = nx_area()['equipo'][$c] ?? null;
      if (!$o || empty($o['activo'])) { $error = 'Código no encontrado o inactivo.'; }
      else {
        $env = nx_mail($o['email'], 'Bienvenida al equipo NEXBISSA · cómo funciona el área privada', nx_bienvenida_equipo($o['nombre'], $o['email'], $c));
        nx_registro($u, "equipo: reenvía bienvenida a $c");
        $volver('#equipo', $env ? "Correo de bienvenida enviado a {$o['nombre']}." : 'No se pudo enviar el correo.');
      }
    }

    elseif ($acc === 'equipo_agenda') {
      $c = nx_post('codigo', 7); $url = nx_post('agenda', 300); $areas = nx_post('areas', 200);
      if ($url !== '' && !nx_url_ok($url)) { $error = 'La agenda debe ser un enlace https (por ejemplo, la página de reservas de esa persona en Zoho Bookings).'; }
      else {
        nx_modificar('area', function (&$a) use ($c, $url, $areas) { if (isset($a['equipo'][$c])) { $a['equipo'][$c]['agenda'] = $url; $a['equipo'][$c]['areas'] = $areas; } });
        nx_registro($u, "equipo: agenda de $c " . ($url ?: 'quitada'));
        $volver('#equipo', 'Agenda y áreas guardadas.');
      }
    }

    elseif ($acc === 'equipo_correo') {
      // Cambia el correo de trabajo de una persona del equipo (p. ej., a su buzón @nexbissa.com) sin cambiar su código, proyectos ni historial.
      $c = nx_post('codigo', 7); $nuevo = strtolower(nx_post('email', 190)); $res = '';
      if (!nx_email_ok($nuevo)) $error = 'Indique un correo válido.';
      else {
        $res = nx_modificar('area', function (&$a) use ($c, $nuevo) {
          if (!isset($a['equipo'][$c])) return 'Código no válido.';
          $viejo = strtolower($a['equipo'][$c]['email']);
          if ($viejo === $nuevo) return 'Ese ya es su correo.';
          foreach ($a['equipo'] as $k => $o) if ($k !== $c && strtolower($o['email']) === $nuevo) return 'Ese correo ya lo usa ' . $o['nombre'] . ' (' . $k . ').';
          if (isset($a['usuarios'][$nuevo]) && ($a['usuarios'][$nuevo]['codigo'] ?? $c) !== $c) return 'Ese correo ya tiene otro usuario en la plataforma.';
          $a['equipo'][$c]['email'] = $nuevo;
          if (!preg_match('/@nexbissa\.com$/', $viejo) && empty($a['equipo'][$c]['email_personal'])) $a['equipo'][$c]['email_personal'] = $viejo;
          $a['equipo'][$c]['correos'][] = ['de' => $viejo, 'a' => $nuevo, 'fecha' => date('c')];
          if (isset($a['usuarios'][$viejo])) { $a['usuarios'][$nuevo] = array_merge($a['usuarios'][$nuevo] ?? [], $a['usuarios'][$viejo], ['correo_anterior' => $viejo]); unset($a['usuarios'][$viejo]); }
          foreach ($a['invitaciones'] ?? [] as $k => $v) if (strtolower($v['email'] ?? '') === $viejo && ($v['estado'] ?? '') === 'enviada') $a['invitaciones'][$k]['estado'] = 'anulada';
          return '';
        });
        if ($res !== '') $error = $res;
        else { nx_registro($u, "equipo: correo de $c cambiado a $nuevo"); $volver('#equipo', 'Correo cambiado. Desde ahora entra con ' . $nuevo . ' (mismo código, proyectos e historial). Si tenía una invitación sin completar a su correo anterior, se ha anulado. Puede pulsar «Reenviar bienvenida» para que le llegue el acceso al correo nuevo.'); }
      }
    }
    elseif ($acc === 'equipo_estado') {
      $c = nx_post('codigo', 7);
      nx_modificar('area', function (&$a) use ($c) {
        if (!isset($a['equipo'][$c])) return;
        $a['equipo'][$c]['activo'] = empty($a['equipo'][$c]['activo']);
        $em = strtolower($a['equipo'][$c]['email']);
        if (isset($a['usuarios'][$em])) {
          $r = array_values(array_diff($a['usuarios'][$em]['roles'] ?? [], ['equipo']));
          if ($a['equipo'][$c]['activo']) $r[] = 'equipo';
          $a['usuarios'][$em]['roles'] = array_values(array_unique($r));
          if (!$a['usuarios'][$em]['roles']) $a['usuarios'][$em]['activo'] = false; elseif ($a['equipo'][$c]['activo']) $a['usuarios'][$em]['activo'] = true;
        }
      });
      nx_registro($u, "equipo: cambia estado de $c");
      $volver('#equipo', 'Estado del código actualizado. Los expedientes ya registrados conservan su originador.');
    }

    elseif ($acc === 'reparto') {
      // Reparto propuesto para la D6 v1.5: función y porcentaje de cada persona por cuadro. La entidad se queda el resto.
      $a0 = nx_area(); $p0 = $a0['proyectos'][$id] ?? null;
      $modelo = in_array(nx_post('modelo', 1), ['1', '2', '3'], true) ? nx_post('modelo', 1) : '1';
      $base = (float) str_replace(['.', ','], ['', '.'], nx_post('base', 20));
      $filas = []; $cu = nx_rep_cuadros($modelo);
      foreach ((isset($_POST['f']) && is_array($_POST['f']) ? $_POST['f'] : []) as $x) {
        if (!is_array($x)) continue;
        $c = substr(trim((string) ($x['c'] ?? '')), 0, 7); if ($c === '' || !isset($a0['equipo'][$c])) continue;
        $fn = isset(NX_FUNCIONES[$x['f'] ?? '']) ? $x['f'] : 'otra';
        $pa = in_array('A', $cu, true) ? max(0, round((float) str_replace(',', '.', (string) ($x['A'] ?? 0)), 2)) : 0;
        $pb = in_array('B', $cu, true) ? max(0, round((float) str_replace(',', '.', (string) ($x['B'] ?? 0)), 2)) : 0;
        if ($pa <= 0 && $pb <= 0) continue;
        $filas[] = ['c' => $c, 'f' => $fn, 'd' => mb_substr(trim((string) ($x['d'] ?? '')), 0, 80), 'A' => $pa, 'B' => $pb];
      }
      $r = ['modelo' => $modelo, 'base' => $base > 0 ? $base : '', 'filas' => $filas];
      [, , , $errR] = $p0 ? nx_rep_revisar($r, $p0, $a0) : [0, 0, [], ['Proyecto no válido.']];
      if ($errR) { $error = implode(' ', $errR); $repPost = $r; }
      else {
        nx_modificar('area', function (&$a) use ($id, $r, $u) { $a['proyectos'][$id]['reparto'] = $r + ['fecha' => date('c'), 'por' => $u]; });
        nx_registro($u, "reparto propuesto de $id: " . count($filas) . ' filas, modelo ' . $modelo);
        nx_evento($id, 'reparto propuesto', "Se ha actualizado el reparto propuesto para la Hoja de reparto (D6) de $id. Quienes figuran en él con acceso completo pueden verlo en el proyecto antes de firmar.", $u, ['anon' => "Se ha actualizado el reparto propuesto del proyecto $id. Entre en su área privada para verlo."]);
        $volver('p=' . rawurlencode($id) . '#reparto', 'Reparto guardado. Es una propuesta: obliga la D6 firmada.');
      }
    }
    elseif ($acc === 'entidad') {
      // Sociedad que contrata y cobra en este proyecto (modelo de la Ficha, Acuerdo Marco cl. 5.4).
      $m = nx_post('modelo', 1); $a0 = nx_area();
      if (!isset($a0['proyectos'][$id]) || !in_array($m, ['1', '2', '3'], true)) { $error = 'Elija la sociedad.'; }
      else {
        $antes = $a0['proyectos'][$id]['modelo'] ?? '';
        nx_modificar('area', function (&$a) use ($id, $m, $u, $antes) {
          $a['proyectos'][$id]['modelo'] = $m;
          $a['proyectos'][$id]['historial'][] = ['fecha' => date('Y-m-d'), 'de' => '', 'a' => $a['proyectos'][$id]['etapa'], 'motivo' => 'Sociedad que contrata y cobra: ' . NX_REP_MODELOS[$m] . ($antes ? ' (antes: modelo ' . $antes . ')' : ''), 'por' => $u];
        });
        nx_registro($u, "sociedad de $id: modelo $m");
        $volver('p=' . rawurlencode($id) . '#sociedad', 'Sociedad guardada: ' . NX_REP_MODELOS[$m] . '. Se usa en la Ficha, en el reparto y en los documentos del proyecto.');
      }
    }
    elseif ($acc === 'titular_docs') {

      // Titular sin usuario: se le preparan en el sistema de firma el Acuerdo Marco, la Ficha de encargo y la Carta 02b, con sus datos.
      // No se envía nada a terceros: quedan en borrador y administración completa la Ficha y los envía. Opcional: correo de aviso al titular.
      $a0 = nx_area(); $p0 = $a0['proyectos'][$id] ?? null;
      $T = ['nombre' => nx_post('nombre', 160), 'email' => strtolower(nx_post('email', 190)), 'empresa' => nx_post('empresa', 160), 'pais' => nx_post('pais', 80),
        'como' => nx_post('como', 20) === 'representante' ? 'representante' : 'titular', 'lang' => in_array(nx_post('lang', 2), ['es', 'pt', 'en'], true) ? nx_post('lang', 2) : 'es'];
      $chk = isset($_POST['chk']) && is_array($_POST['chk']) ? array_intersect(['sanciones', 'publico'], $_POST['chk']) : [];
      $marco = nx_post('marco') === '1'; $aviso = nx_post('aviso') === '1'; $enviarYa = nx_post('modo', 10) === 'enviar';
      $C = ['hon' => nx_post('hon', 300), 'nat' => nx_post('nat', 40), 'moneda' => nx_post('moneda', 20) ?: 'USD', 'orig' => nx_post('orig', 160),
        'oport' => nx_post('oport', 300), 'inv' => nx_post('inv', 300), 'plazo' => nx_post('plazo', 120), 'ubic' => nx_post('ubic', 160), 'regul' => nx_post('regul', 60)];
      $esCA = ($p0['modelo'] ?? '') === '2';
      if (!$p0) { $error = 'Proyecto no válido.'; }
      elseif (in_array($p0['modelo'] ?? '', ['', '3'], true)) { $error = 'Decida antes en «Sociedad del proyecto» qué sociedad contrata (Modelo 1 o 2). El Modelo 3 se prepara a mano.'; }
      elseif ($esCA && $enviarYa && $C['regul'] === '') { $error = 'Para enviar con GO2RING, C.A. indique la fecha en que se verificó su situación registral y tributaria (RIF y SENIAT). Puede guardar en borrador sin ella.'; }
      elseif ($C['hon'] === '') { $error = 'Indique el honorario de éxito.'; }
      elseif ($T['nombre'] === '' || !nx_email_ok($T['email'])) { $error = 'Indique el nombre de quien firma y un correo válido. El resto de sus datos los rellena el titular al firmar.'; }
      else {
        $repr = $T['como'] === 'representante'; $paq = false; $rb = ['ok' => false, 'paquete' => '', 'marco' => '', 'ficha' => '', 'carta' => '', 'error' => 'el sistema de firma no está configurado en este servidor'];
        if (is_file(__DIR__ . '/../privado/config-zoho.php')) require_once __DIR__ . '/../privado/aprobacion.php';
        if ($esCA && is_file(__DIR__ . '/../privado/config-zoho.php') && !defined('NX_ZOHO_PAQUETE_CA') && !defined('NX_ZOHO_CARTA_CA')) $rb['error'] = 'aún no están en el sistema de firma las plantillas de GO2RING, C.A.';
        elseif (is_file(__DIR__ . '/../privado/config-zoho.php')) {
          $paq = $marco && (!$esCA || defined('NX_ZOHO_PAQUETE_CA'));
          $rb = nx_borradores_titular(['paquete' => $paq, 'paquete_tpl' => $esCA && defined('NX_ZOHO_PAQUETE_CA') ? NX_ZOHO_PAQUETE_CA : NX_ZOHO_PAQUETE, 'carta_tpl' => $esCA && defined('NX_ZOHO_CARTA_CA') ? NX_ZOHO_CARTA_CA : NX_ZOHO_CARTA, 'marco' => $marco, 'nombre' => $T['nombre'], 'email' => $T['email'], 'entidad' => $T['empresa'] ?: $T['nombre'], 'pais' => $T['pais'], 'ref' => $id,
            'pagador' => $T['empresa'] . ' · ' . $T['pais'] . ' · ' . $T['nombre'] . ($repr ? ' (representante)' : ''),
            'oportunidad' => trim(($p0['nombre'] ?? '') . ' · ' . nx_sector($p0['sector'] ?? 'OTROS') . ' · ' . ($p0['pais'] ?? ''), ' ·'),
            'como' => $repr ? 'Representante con poder de los dueños' : 'Titular (propietario)',
            'proyecto_carta' => $id . ' · ' . (($p0['titulo_anonimo'] ?? '') ?: ($p0['nombre'] ?? '')), 'ubicacion' => $p0['pais'] ?? '']);
          // Datos de NEXBISSA: se escriben en el borrador para no tener que completarlos en el sistema de firma.
          $natTxt = NX_NAT_OP[$C['nat']] ?? $C['nat'];
          $V = ['CodigoFecha' => $id . ' · ' . date('d/m/Y'), 'FechaMarco' => $marco ? 'Se firma en este mismo envío' : '', 'CriterioAsig' => $esCA ? 'GO2RING, C.A.: servicio de intermediación prestado en Venezuela sobre un activo situado en Venezuela' : 'GO2RING, S.L.: servicio internacional de intermediación prestado desde España', 'FechaRegul' => $esCA ? $C['regul'] : '',
            'OtrosPartic' => 'Ninguno', 'Oportunidad' => $C['oport'], 'Aportante' => $C['orig'], 'Naturaleza' => $natTxt,
            'Servicios' => 'Búsqueda, verificación y presentación de inversores o compradores, y coordinación hasta el cierre (cl. 16.1)', 'Representa' => 'Al Pagador (titular)',
            'Difusion' => 'Resumen anónimo; identidad e información completa solo tras el Alta aceptada', 'HonExito' => $C['hon'], 'Moneda' => $C['moneda'],
            'PlazoPago' => '10 días hábiles desde la factura', 'Impuestos' => 'Impuestos indirectos aparte; retenciones según la ley aplicable',
            'BaseActivos' => $C['nat'] === 'activos' ? 'Precio de compraventa' : '', 'BaseJV' => $C['nat'] === 'jv' ? 'Valor atribuido a los activos que aporta el Titular a la empresa conjunta' : '',
            'BaseAcciones' => $C['nat'] === 'acciones' ? 'Precio total de las acciones o participaciones' : '',
            'DocsVerif' => 'Título de propiedad y datos registrales de los activos; poder, si firma por otro', 'Garantia' => 'Instrucción irrevocable de pago al notario o agente de cierre',
            'Proyecto' => $id . ' · ' . (($p0['titulo_anonimo'] ?? '') ?: ($p0['nombre'] ?? '')), 'Ubicacion' => $C['ubic'], 'Inversores' => $C['inv'], 'Plazo' => $C['plazo'],
            'FichaRef' => 'Ficha de encargo ' . $id . ' de esta misma fecha'];
          $V = array_filter($V, 'strlen'); $relleno = []; $envios = [];
          foreach (($paq ? ['paquete'] : ['marco', 'ficha', 'carta']) as $kk) if (!empty($rb[$kk])) {
            $rr = nx_rellenar_borrador($rb[$kk], $kk === 'marco' ? [] : $V, $enviarYa);
            $relleno[$kk] = $rr; if (!empty($rr['enviado'])) $envios[] = $kk;
          }
        }
        $envios = $envios ?? [];
        nx_modificar('area', function (&$a) use ($id, $T, $repr, $rb, $marco, $u, $chk, $paq, $envios, $C, $esCA) {
          $p = &$a['proyectos'][$id];
          $p['titular_contacto'] = $T + ['fecha' => date('c'), 'por' => $u, 'chk' => array_values($chk), 'condiciones' => $C, 'enviado' => $envios ? date('c') : ''];
          $p['como_firma'] = $T['como'];
          if (in_array($p['promotor'] ?? '', ['', 'Por confirmar'], true) && $T['empresa'] !== '') $p['promotor'] = $T['empresa'];
          $docs = ['FICHA' => ['ficha', 'Ficha de encargo (Anexo A)'], 'AUTORIZACION' => ['carta', $esCA ? 'Carta de autorización para presentar (02b-CA, GO2RING, C.A.)' : 'Carta de autorización para presentar (02b)']];
          if ($marco) $docs = ['NDA' => ['marco', 'Acuerdo Marco NEXBISSA v1.4.1']] + $docs;
          if ($paq) { foreach ($docs as $tp => $dd) $docs[$tp][0] = 'paquete'; $docs['OTRO'] = ['paquete', 'Hoja de identificación del titular (02c)']; }
          foreach ($docs as $tp => [$k, $tt]) $p['documentos'][] = ['tipo' => $tp, 'titulo' => $tt . (!empty($rb[$k]) ? (in_array($paq ? 'paquete' : $k, $envios, true) ? ($paq ? ' · enviado en el sobre único para firma' : ' · enviado para firma') : ($paq ? ' · en el sobre único (borrador)' : ' · borrador en el sistema de firma')) : ' · prepárelo desde la plantilla y envíelo'), 'estado' => 'pendiente', 'fecha' => date('Y-m-d'), 'version' => '', 'enlace' => '', 'contrapartes' => false, 'forma' => 'zoho', 'original' => '', 'op2' => '', 'zoho' => $rb[$k] ?? ''];
          if ($repr && !isset($p['pedidos']['poder'])) $p['pedidos']['poder'] = ['e' => 'pendiente', 'f' => date('c'), 'n' => ''];
          $p['historial'][] = ['fecha' => date('Y-m-d'), 'de' => '', 'a' => $p['etapa'], 'motivo' => "Documentos del titular preparados ({$T['nombre']}, " . ($repr ? 'representante' : 'titular') . '): ' . implode(', ', array_column($docs, 1)) . '. Sociedad: ' . (NX_REP_MODELOS[$p['modelo'] ?? ''] ?? 'sin decidir') . '.', 'por' => $u];
          $p['actualizado'] = date('Y-m-d');
        });
        nx_registro($u, "documentos del titular de $id preparados para {$T['email']}" . ($rb['ok'] ? ' (borradores)' : ''));
        if ($aviso) {
          $AV = ['es' => ["NEXBISSA · documentos para firmar · $id", "Hola %s:\n\nGracias por confiar en NEXBISSA para su proyecto. En breve le llegarán, desde nuestro sistema de firma electrónica, los documentos para firmar:\n\n%s- Ficha de encargo: el encargo, el honorario (solo se paga si la operación se cierra con alguien que le presentemos) y las condiciones.\n- Carta de autorización para presentar su proyecto: es la que mostramos a los interesados. Sin exclusividad: usted sigue libre de vender a otros; solo quedan protegidos los interesados que le presentemos.\n- Hoja de identificación: sus datos (persona física o jurídica) y en calidad de qué firma.\n\nSe firman desde el correo, con un código de verificación. Nadie conocerá su identidad sin su firma.\n\nSi tiene cualquier duda, responda a este correo o escriba a access@nexbissa.com.\n\nNEXBISSA Global Partners\n", "- Acuerdo Marco: las reglas comunes (confidencialidad, no elusión y cómo trabajamos). No genera pagos.\n"],
            'pt' => ["NEXBISSA · documentos para assinar · $id", "Olá, %s.\n\nObrigado por confiar na NEXBISSA para o seu projeto. Em breve chegarão, pelo nosso sistema de assinatura eletrônica, os documentos para assinar:\n\n%s- Ficha de encargo: o encargo, o honorário (só é pago se a operação for concluída com alguém que apresentarmos) e as condições.\n- Carta de autorização para apresentar o seu projeto: é a que mostramos aos interessados. Sem exclusividade: você continua livre para vender a outros; só ficam protegidos os interessados que apresentarmos.\n- Folha de identificação: os seus dados (pessoa física ou jurídica) e em que qualidade assina.\n\nSão assinados pelo e-mail, com um código de verificação. Ninguém conhecerá a sua identidade sem a sua assinatura.\n\nEm caso de dúvida, responda a este e-mail ou escreva para access@nexbissa.com.\n\nNEXBISSA Global Partners\n", "- Acordo-Quadro: as regras comuns (confidencialidade, não elusão e como trabalhamos). Não gera pagamentos.\n"],
            'en' => ["NEXBISSA · documents to sign · $id", "Hello %s,\n\nThank you for trusting NEXBISSA with your project. You will shortly receive, from our electronic signature system, the documents to sign:\n\n%s- Engagement Sheet: the engagement, the fee (only payable if the transaction closes with someone we introduce) and the terms.\n- Authorisation Letter to present your project: this is what we show to interested parties. Non-exclusive: you remain free to sell to others; only the parties we introduce are protected.\n- Identification sheet: your details (individual or legal entity) and in what capacity you sign.\n\nThey are signed from your email, with a verification code. Nobody will learn your identity without your signature.\n\nIf you have any questions, reply to this email or write to access@nexbissa.com.\n\nNEXBISSA Global Partners\n", "- Framework Agreement: the common rules (confidentiality, non-circumvention and how we work). It creates no payments.\n"]][$T['lang']];
          nx_mail($T['email'], $AV[0], sprintf($AV[1], $T['nombre'], $marco ? $AV[2] : ''));
        }
        $fallos = []; foreach (($relleno ?? []) as $kk => $rr) if (!$rr['ok'] || ($enviarYa && empty($rr['enviado']))) $fallos[] = $kk . ': ' . $rr['error'];
        if ($rb['ok'] && empty($fallos)) {
          $volver('p=' . rawurlencode($id) . '#autorizacion', ($enviarYa ? 'Enviado. Le llegará primero a usted un correo para revisar y firmar la Ficha y la Carta (ya completas); después pasa solo al titular' . ($paq ? ', que rellena sus datos y firma todo' . ($esCA ? '; luego firman los dos directores de GO2RING, C.A. la Ficha y la Carta' : '') . ', y al final usted contrafirma el Marco.' : '.') : 'Listo: el sobre está completo en borrador en el sistema de firma, con sus condiciones. Cuando quiera, vuelva a pulsar «Preparar y enviar» o envíelo desde allí.') . ($aviso ? ' Se le ha enviado el correo de aviso.' : '') . ($repr ? ' Se le pide además el poder.' : ''));
        }
        if ($fallos) $res_fallos = ' Atención: ' . implode('; ', $fallos) . '.';
        $volver('p=' . rawurlencode($id) . '#autorizacion', ($res_fallos ?? '') . ($rb['ok'] && $paq ? 'Listo: en el sistema de firma tiene en borrador un solo sobre «Documentos para firmar · ' . $id . '» con el Acuerdo Marco, la Ficha de encargo, la Carta 02b y la Hoja de identificación 02c. Ábralo, complete el honorario y las condiciones de la Ficha y los datos de la Carta, y envíelo: usted firma primero la Ficha y la Carta, después el titular rellena y firma todo, y al final usted contrafirma el Marco.' : '') . ($rb['ok'] && !$paq ? 'Listo: en el sistema de firma tiene en borrador ' . ($marco ? 'el Acuerdo Marco, ' : '') . 'la Ficha de encargo y la Carta 02b, con los datos del titular. Complete el honorario y las condiciones de la Ficha' . (in_array($p0['modelo'] ?? '', ['2', '3'], true) ? ' (Modelo ' . $p0['modelo'] . ': firman también dos directores de GO2RING, C.A.)' : ' (Modelo 1: quite antes de enviar a los directores de GO2RING, C.A.)') . ' y envíe los tres.' : '') . (!$rb['ok'] ? 'Datos del titular guardados. No se pudieron preparar los borradores (' . $rb['error'] . '): prepárelos desde las plantillas ' . ($marco ? '«Acuerdo Marco», ' : '') . '«Ficha de Operación» y «02b · Carta de autorización» y envíelos.' : '') . ($aviso ? ' Se le ha enviado el correo de aviso.' : ' No se le ha enviado ningún correo.') . ($repr ? ' Se le pide además el poder.' : ''));
      }
    }
    elseif ($acc === 'participante') {
      // Alta o cambio de un participante del proyecto: papel, forma de cobro, tarea y documento que desbloquea la identidad.
      $c = nx_post('codigo', 7); $papel = nx_post('papel', 20); $cobro = nx_post('cobro', 10); $tarea = nx_post('tarea', 600);
      $doc = nx_post('doc', 200); $docOk = nx_post('doc_ok') === '1'; $nivel = array_key_exists(nx_post('nivel', 12), NX_NIVELES) ? nx_post('nivel', 12) : ''; $quitar = nx_post('quitar') === '1'; $invitar = nx_post('invitar') === '1';
      $a0 = nx_area(); $o = $a0['equipo'][$c] ?? null;
      if (!$o || !isset($a0['proyectos'][$id])) { $error = 'Persona o proyecto no válidos.'; }
      elseif (!$quitar && (!isset(NX_PAPELES[$papel]) || !isset(NX_COBROS[$cobro]))) { $error = 'Indique papel y forma de cobro.'; }
      elseif ($docOk && $doc === '') { $error = 'Para dar acceso completo indique el documento firmado que fija cómo cobra (' . (NX_DOC_PAPEL[$papel] ?? '') . ').'; }
      elseif ($papel === 'externo' && $cobro === 'd6' && !$quitar) { $error = 'Un especialista externo cobra por importe fijo (O3). Solo entra en la D6 si firma un D3.'; }
      else {
        $prev = nx_participantes($a0['proyectos'][$id])[$c] ?? null;
        nx_modificar('area', function (&$a) use ($id, $c, $papel, $cobro, $tarea, $doc, $docOk, $quitar, $invitar, $u, $prev, $nivel) {
          $a['proyectos'][$id] += ['participantes' => []];
          if ($quitar) { $a['proyectos'][$id]['participantes'][$c] = ($prev ?: []) + ['papel' => 'otro', 'cobro' => 'entidad']; $a['proyectos'][$id]['participantes'][$c]['estado'] = 'cerrado'; }
          else {
            $estado = $prev ? ($prev['estado'] === 'cerrado' ? ($invitar ? 'invitado' : 'activo') : $prev['estado']) : ($invitar ? 'invitado' : 'activo');
            $a['proyectos'][$id]['participantes'][$c] = ['papel' => $papel, 'cobro' => $cobro, 'nivel' => $nivel ?: nx_nivel_de(['papel' => $papel] + ($prev ?: [])), 'tarea' => $tarea, 'doc' => $doc,
              'doc_ok' => $docOk ? (!empty($prev['doc_ok']) ? $prev['doc_ok'] : date('c')) : '', 'estado' => $estado, 'alta' => $prev['alta'] ?? date('c'), 'por' => $u];
          }
          $a['proyectos'][$id]['historial'][] = ['fecha' => date('Y-m-d'), 'de' => '', 'a' => $a['proyectos'][$id]['etapa'], 'motivo' => $quitar ? "Sale del proyecto: $c" : "Participante $c: " . NX_PAPELES[$papel] . ' · ' . (NX_NIVELES[$nivel] ?? NX_NIVELES[nx_nivel_de(['papel' => $papel])]) . ' · ' . NX_COBROS[$cobro] . ($docOk ? " · acceso completo ($doc)" : ' · solo ficha anónima'), 'ref' => $doc, 'por' => $u];
        });
        nx_registro($u, "participante $c en $id: " . ($quitar ? 'sale' : "$papel/$cobro/$nivel" . ($docOk ? ' completo' : '')));
        $nomP = $o['nombre'] ?? $c;
        if ($quitar) nx_evento($id, 'cambio en el equipo', "$nomP deja de participar en $id.", $u, ['hito' => true, 'anon' => "$nomP deja de participar en el proyecto $id."]);
        elseif (!$prev || ($prev['estado'] ?? '') === 'cerrado') nx_evento($id, 'cambio en el equipo', "$nomP se incorpora a $id como " . NX_PAPELES[$papel] . ' (' . (NX_NIVELES[$nivel] ?? NX_NIVELES[nx_nivel_de(['papel' => $papel])]) . ').', $u, ['hito' => true, 'anon' => "$nomP se incorpora al proyecto $id como " . NX_PAPELES[$papel] . '.']);
        elseif (($prev['papel'] ?? '') !== $papel || nx_nivel_de($prev) !== ($nivel ?: nx_nivel_de($prev))) nx_evento($id, 'cambio en el equipo', "$nomP pasa a " . NX_PAPELES[$papel] . ' · ' . NX_NIVELES[$nivel ?: nx_nivel_de($prev)] . " en $id.", $u, ['anon' => "Cambio de papel en el equipo del proyecto $id."]);
        if ($invitar && !$quitar && (!$prev || $prev['estado'] === 'cerrado')) {
          nx_mail($o['email'], "NEXBISSA · invitación a participar en $id",
            "Hola {$o['nombre']}:\n\nNEXBISSA le propone participar en el proyecto $id como " . NX_PAPELES[$papel] . ".\n\nTarea: $tarea\nForma de cobro: " . NX_COBROS[$cobro]
            . "\n\nPuede ver la ficha anónima y aceptar o rechazar en su área privada: " . nx_base() . "/panel.php\nLa identidad de las partes se le facilitará cuando conste firmado el documento que fija su retribución (" . NX_DOC_PAPEL[$papel] . ").\n\nNEXBISSA\n");
        }
        if ($docOk && empty($prev['doc_ok'])) nx_mail($o['email'], "NEXBISSA · $id · acceso completo", "Hola {$o['nombre']}:\n\nYa tiene acceso completo al proyecto $id en el área privada: " . nx_base() . '/proyecto.php?id=' . rawurlencode($id) . "\n\nNEXBISSA\n");
        $volver('p=' . rawurlencode($id) . '#participantes', $quitar ? 'Participante retirado del proyecto. Deja de verlo al instante.' : ($invitar && !$prev ? 'Invitación enviada. Verá la ficha anónima hasta que marque su documento como firmado.' : 'Participante guardado.'));
      }
    }

    elseif ($acc === 'filtro') {
      $dec = nx_post('decision', 12); $c1 = nx_post('comite1', 120); $c2 = nx_post('comite2', 120);
      $inv = nx_post('invstia', 20); $mot = nx_post('motivo', 600);
      $chk = isset($_POST['chk']) && is_array($_POST['chk']) ? array_values(array_intersect(['legalidad', 'encaje', 'potencial'], $_POST['chk'])) : [];
      if (!in_array($dec, ['SIGUE', 'DESCARTADO'], true) || $mot === '') { $error = 'Indique la decisión y el motivo.'; }
      elseif ($dec === 'SIGUE' && (count($chk) < 3 || $c1 === '' || $c2 === '' || strcasecmp($c1, $c2) === 0)) { $error = 'Para SIGUE hay que marcar legalidad, encaje y potencial real, y el visto bueno de dos personas distintas del comité.'; }
      elseif (!in_array($inv, ['no_aplica', 'realizada', 'no_autorizada', 'pendiente'], true)) { $error = 'Indique qué pasa con la valoración INVSTIA.'; }
      else {
        nx_modificar('area', function (&$a) use ($id, $dec, $c1, $c2, $inv, $mot, $chk, $u) {
          if (!isset($a['proyectos'][$id])) return;
          $a['proyectos'][$id]['filtro'] = ['decision' => $dec, 'comite' => [$c1, $c2], 'invstia' => $inv, 'motivo' => $mot, 'comprobado' => $chk, 'fecha' => date('c'), 'por' => $u];
          if ($dec === 'DESCARTADO') $a['proyectos'][$id]['publicar'] = false;
          $a['proyectos'][$id]['historial'][] = ['fecha' => date('Y-m-d'), 'de' => '', 'a' => $a['proyectos'][$id]['etapa'], 'motivo' => "Filtro interno (CB2): $dec · $mot", 'ref' => trim("$c1 · $c2", ' ·'), 'por' => $u];
          $a['proyectos'][$id]['actualizado'] = date('Y-m-d');
        });
        nx_registro($u, "filtro $id: $dec ($c1, $c2) · INVSTIA $inv");
        nx_evento($id, 'filtro del comité', "Filtro interno de $id: $dec.\nMotivo: $mot", $u, ['hito' => true, 'anon' => "El comité ha registrado su decisión sobre el proyecto $id: $dec.",
          'titular' => $dec === 'SIGUE' ? ['es' => "El comité de NEXBISSA ha revisado su proyecto $id y sigue adelante. El siguiente paso es aprobar su ficha anónima.", 'pt' => "O comitê da NEXBISSA revisou o seu projeto $id e ele segue adiante. O próximo passo é aprovar a sua ficha anônima.", 'en' => "The NEXBISSA committee has reviewed your project $id and it moves forward. The next step is to approve your anonymous listing."] : '']);
        $volver('p=' . rawurlencode($id), $dec === 'SIGUE' ? 'Filtro registrado: SIGUE. Prepare la ficha anónima y pida al titular que la apruebe desde su expediente.' : 'Filtro registrado: DESCARTADO. Escriba usted al titular para explicárselo.');
      }
    }

    elseif ($acc === 'solicitud_aprobar' || $acc === 'solicitud_rechazar') {
      $sid = nx_post('sid', 20);
      $a0 = nx_area();
      $sol = $a0['solicitudes'][$sid] ?? null;
      $filtro = isset($_POST['filtro']) && is_array($_POST['filtro']) ? count($_POST['filtro']) : 0;
      $necesarios = 2 + (($sol['datos']['perfil'] ?? '') === 'intermediario' ? 1 : 0);
      if (!$sol || $sol['estado'] !== 'pendiente') { $error = 'La solicitud no existe o ya está resuelta.'; }
      elseif ($acc === 'solicitud_rechazar') {
        nx_modificar('area', function (&$a) use ($sid, $u) { $a['solicitudes'][$sid]['estado'] = 'rechazada'; $a['solicitudes'][$sid]['resuelta'] = [date('c'), $u, nx_post('motivo', 300)]; });
        nx_registro($u, "rechaza solicitud $sid · " . nx_post('motivo', 300));
        $volver('', 'Solicitud rechazada. No se ha enviado ningún correo: si quiere responder, hágalo usted.');
      }
      elseif ($filtro < $necesarios) { $error = 'Para aprobar hay que confirmar todas las comprobaciones del filtro.'; }
      elseif (($sol['presencial']['modo'] ?? '') === 'pantalla' && empty($sol['presencial']['firma'])) { $error = 'Falta la firma en pantalla de esta alta: ábrala desde «Firmar en pantalla».'; }
      else {
        $d = $sol['datos']; $email = strtolower($d['email']);
        if (nx_es_admin($email)) { $error = 'Ese correo es de administrador.'; }
        else {
          $pr = $sol['presencial'] ?? [];
          $dig = !$pr || (($pr['acceso'] ?? 'no') === 'si' && !nx_sin_correo($email));
          $ref = nx_modificar('area', function (&$a) use ($sid, $sol, $d, $email, $u, $pr, $dig) {
            $prev = $a['usuarios'][$email] ?? ['alta' => date('Y-m-d'), 'proyectos' => [], 'roles' => []];
            $rol = $sol['puerta'] === 'presentar' ? 'promotor' : 'partner';
            $us = array_merge($prev, ['nombre' => trim($d['nombre'] . ' ' . $d['apellidos']), 'empresa' => $d['entidad'], 'cargo' => $d['cargo'],
              'pais' => $d['pais_entidad'], 'web' => $d['web'], 'tipo' => $d['perfil'], 'lang' => $sol['lang'], 'activo' => $dig || !empty($prev['activo']),
              'digital' => $dig || !empty($prev['digital']), 'canal' => $pr['canal'] ?? 'web', 'telefono' => $d['telefono'] ?? ($prev['telefono'] ?? '')]);
            $us['roles'] = array_values(array_unique(array_merge($prev['roles'] ?? [], [$rol])));
            $ref = '';
            if ($rol === 'partner') {
              $us['interes'] = ['sectores' => $d['sectores'], 'paises' => $d['paises'], 'rangos' => $d['rangos'], 'participaciones' => $d['participaciones']];
              $us['nda_partner'] = $prev['nda_partner'] ?? 'pendiente';
            } else {
              $ref = nx_nueva_ref($a);
              $a['proyectos'][$ref] = ['nombre' => NX_SECTORES[$d['sector']] . ' · ' . $d['pais_proyecto'], 'promotor' => $d['entidad'], 'sector' => $d['sector'],
                'pais' => $d['pais_proyecto'], 'resumen' => $d['descripcion'], 'rango' => $d['rango'], 'busca' => $d['busca'],
                'pasos' => "Firmar el Acuerdo Marco (llega por correo para firma electrónica)\nFirmar la Ficha de encargo", 'responsable' => '',
                'etapa' => 'IDEA', 'actualizado' => date('Y-m-d'), 'origen' => ['solicitud' => $sid, 'perfil' => $d['perfil'], 'mandato' => $d['mandato']],
                'originador' => $d['originador'] ?? '', 'canal' => $pr['canal'] ?? 'web',
                'documentos' => [$pr
                  ? ['tipo' => 'SOLICITUD', 'titulo' => 'E1 · Formulario de alta (' . strtolower(NX_CANALES[$pr['canal']] ?? '') . ')', 'estado' => !empty($pr['firma']) ? 'firmado' : 'recibido', 'fecha' => $pr['fecha'], 'version' => '', 'enlace' => !empty($pr['firma']) ? nx_base() . '/firma.php?ver=' . $pr['firma'] : '', 'contrapartes' => false,
                     'forma' => !empty($pr['firma']) ? 'pantalla' : (in_array($pr['canal'], ['presencial', 'papel'], true) ? 'papel' : 'otro'), 'original' => !empty($pr['firma']) ? 'Firma en pantalla ' . $pr['firma'] . ' (servidor)' : ($pr['original'] ?? ''), 'op2' => '', 'firma' => $pr['firma'] ?? '']
                  : ['tipo' => 'SOLICITUD', 'titulo' => 'E1 · Solicitud de acceso', 'estado' => 'recibido', 'fecha' => substr($sol['fecha'], 0, 10), 'version' => '', 'enlace' => '', 'contrapartes' => false]],
                'historial' => [['fecha' => date('Y-m-d'), 'de' => '', 'a' => 'IDEA', 'motivo' => "Alta desde la solicitud $sid", 'ref' => $sid, 'por' => $u]]];
              $us['proyectos'][] = $ref;
            }
            if (!empty($d['originador']) && empty($us['originador'])) $us['originador'] = $d['originador'];
            $a['usuarios'][$email] = $us;
            $a['solicitudes'][$sid]['estado'] = 'aprobada';
            $a['solicitudes'][$sid]['resuelta'] = [date('c'), $u, $ref];
            return $ref;
          });
          nx_registro($u, "aprueba solicitud $sid ($email)" . ($ref ? " · crea $ref" : ' · partner'));
          $antes = nx_lang(); nx_lang($sol['lang']);
          $ok = $dig ? nx_mail($email, t('mail_ok_asunto'), sprintf(t('mail_ok'), $d['nombre'], nx_base() . '/?lang=' . $sol['lang'])) : false;
          nx_lang($antes);
          $volver($ref ? 'p=' . rawurlencode($ref) : '', 'Solicitud aprobada' . ($ref ? " y expediente $ref creado" : ' como interesado (Acuerdo Marco pendiente)') . '. ' . (!$dig ? 'Sin acceso digital: comuníqueselo por su canal (' . strtolower(NX_CANALES[$pr['canal']] ?? '') . (!empty($d['telefono']) ? ' · ' . $d['telefono'] : '') . ') y entréguele los documentos en papel o por Zoho Sign si tiene correo.' : ($ok ? 'Se le ha enviado el correo de bienvenida.' : 'No se pudo enviar el correo de bienvenida.')) . ' Siguiente paso: enviarle el Acuerdo Marco desde Zoho Sign' . ($ref ? ' y después la Ficha de encargo (plantilla 58802), con el originador en su fila.' : '.'));
        }
      }
    }

    elseif ($acc === 'interes_borradores' || $acc === 'interes_borradores_ficha') {
      // Deja en Zoho, en borrador, el NDA-IN del interesado (con la oportunidad puesta) y, si se pide, su Ficha de encargo. No se envía nada.
      $iid = nx_post('iid', 20); $a0 = nx_area(); $in = $a0['intereses'][$iid] ?? null; $pI = $in ? ($a0['proyectos'][$in['proyecto']] ?? null) : null;
      if (!$in || !$pI) { $error = 'Interesado no encontrado.'; }
      elseif (!is_file(__DIR__ . '/../privado/config-zoho.php')) { $error = 'El sistema de firma no está configurado en este servidor: prepárelos desde las plantillas NDA-IN y Ficha.'; }
      else {
        require_once __DIR__ . '/../privado/aprobacion.php';
        $rI = nx_borradores_interesado(['nombre' => $in['respuestas']['nombre'] ?? ($a0['usuarios'][$in['email']]['nombre'] ?? $in['email']), 'email' => $in['email'],
          'entidad' => ($in['entidad'] ?? '') ?: ($in['respuestas']['empresa'] ?? ''), 'ref' => $in['proyecto'],
          'oportunidad' => ($pI['titulo_anonimo'] ?? '') ?: nx_sector($pI['sector'] ?? 'OTROS'), 'ficha' => $acc === 'interes_borradores_ficha']);
        nx_modificar('area', function (&$a) use ($iid, $rI) { $a['intereses'][$iid]['borradores'][] = ['nda' => $rI['nda'], 'ficha' => $rI['ficha'], 'fecha' => date('c')]; });
        @unlink(nx_dir() . '/zoho-envios.json');
        nx_registro($u, "interés $iid: borradores en Zoho (NDA-IN {$rI['nda']}" . ($rI['ficha'] ? ", Ficha {$rI['ficha']}" : '') . ')' . ($rI['error'] ? ' · ' . $rI['error'] : ''));
        $volver('p=' . rawurlencode($in['proyecto']) . '#interesados', ($rI['nda'] || $rI['ficha'] ? 'Preparado en borrador en el sistema de firma: ' . implode(' y ', array_filter([$rI['nda'] ? 'NDA-IN' : '', $rI['ficha'] ? 'Ficha de encargo del interesado (complete el honorario)' : ''])) . '. Revíselo y envíelo usted desde Zoho.' : 'No se pudo preparar.') . ($rI['error'] ? ' Aviso: ' . $rI['error'] : ''));
      }
    }
    elseif ($acc === 'interes') {
      // Interesados (OP1, C ter y C5–C7). Cada paso exige lo que pide el checklist; los correos salen en el idioma del interesado.
      $iid = nx_post('iid', 20); $nuevo = nx_post('estado', 20); $nota = nx_post('nota', 600); $mail = nx_post('correo') === '1';
      $a0 = nx_area(); $in = $a0['intereses'][$iid] ?? null;
      $actual = $in ? nx_interes_norm($in['estado']) : '';
      $permitidos = ['recibido' => ['sigue', 'no_sigue'], 'sigue' => ['capacidad_ok', 'cerrado'], 'capacidad_ok' => ['alta_pedida', 'cerrado'],
                     'alta_pedida' => ['alta_aceptada', 'alta_rechazada', 'cerrado'], 'alta_aceptada' => ['abierto', 'cerrado'], 'abierto' => ['cerrado']];
      $ok = $in && in_array($nuevo, $permitidos[$actual] ?? [], true);
      if (!$ok) { $error = 'Ese paso no es posible desde el estado actual.'; }
      elseif ($nuevo === 'sigue' && $nota === '') { $error = 'Para SIGUE indique qué prueba de capacidad le pide (carta de su entidad financiera, operaciones similares, estados financieros, referencias o capacidad técnica).'; }
      elseif ($nuevo === 'capacidad_ok' && $nota === '') { $error = 'Indique qué prueba de capacidad ha recibido (CT3). Lo recibido se trata como confidencial.'; }
      elseif (in_array($nuevo, ['alta_pedida', 'alta_aceptada', 'abierto'], true) && empty(nx_docs_firmados($a0['proyectos'][$in['proyecto']] ?? [])['AUTORIZACION'])) { $error = 'Antes de proponer el interesado al titular o de presentarlo, la Carta de autorización para presentar (02b) debe constar firmada por el titular en los documentos del proyecto.'; }
      elseif ($nuevo === 'alta_pedida' && $nota === '') { $error = 'Escriba el resumen anónimo del interesado que verá el titular (tipo de empresa, país y capacidad, sin nombres).'; }
      elseif (in_array($nuevo, ['alta_aceptada', 'alta_rechazada'], true) && $nota === '') { $error = 'Indique el documento donde consta la respuesta del titular (Acta parte 1).'; }
      elseif ($nuevo === 'abierto' && ($chkI = array_intersect(['verificaciones', 'reparto', 'dobles'], (array) ($_POST['chk'] ?? []))) !== null
        && (count(array_intersect(['verificaciones', 'reparto'], $chkI)) < 2 || ($pagaI = nx_post('paga') === '1') && !in_array('dobles', $chkI, true) || $nota === '' || !in_array(nx_post('paga'), ['0', '1'], true))) {
        $error = 'Para la Introducción indique si el interesado también paga honorario, confirme las verificaciones C5 y la Hoja de reparto (si hay colaboradores), y, si paga, la aceptación escrita del doble cobro (OP1, C7 bis); e indique el Acta parte 2.'; }
      elseif ($nuevo === 'abierto' && nx_post('fuera_op2', 200) === '' && ($protI = (function () use ($in) { nx_zoho_envios(true); return nx_zs_proteccion_interes($in, nx_post('paga') === '1'); })())['falta']) {
        $error = 'No se puede revelar el proyecto todavía: en el sistema de firma falta, firmado por todos, ' . implode(' y ', $protI['falta']) . '. Use «Preparar en borrador» para crearlos y envíelos desde Zoho. Si se firmaron en papel u otro sistema, indique la referencia OP2.'; }
      else {
        $protI = $protI ?? null;
        nx_modificar('area', function (&$a) use ($iid, $nuevo, $nota, $u, $protI) {
          $a['intereses'][$iid]['estado'] = $nuevo;
          if ($nuevo === 'abierto') { $a['intereses'][$iid]['abierto'] = date('c'); $a['intereses'][$iid]['paga'] = nx_post('paga') === '1';
            $op2 = nx_post('fuera_op2', 200); $pr = $protI;
            $a['intereses'][$iid]['proteccion'] = $op2 !== '' ? ['fuera_op2' => $op2, 'fecha' => date('c'), 'por' => $u]
              : ['compromiso' => $pr['compromiso']['id'] ?? '', 'compromiso_doc' => $pr['compromiso']['doc'] ?? '', 'ficha' => $pr['ficha']['id'] ?? '', 'fecha' => date('c'), 'por' => $u]; }
          if ($nuevo === 'alta_pedida') $a['intereses'][$iid]['resumen_alta'] = $nota;
          if (in_array($nuevo, ['alta_aceptada', 'alta_rechazada'], true) && empty($a['intereses'][$iid]['alta'])) $a['intereses'][$iid]['alta'] = ['respuesta' => $nuevo === 'alta_aceptada' ? 'ACEPTADA' : 'RECHAZADA', 'fecha' => date('c'), 'por' => $u . ' (registrado por NEXBISSA)', 'doc' => $nota];
          $a['intereses'][$iid]['historial'][] = [date('c'), $nuevo, $u, $nota];
        });
        nx_registro($u, "interés $iid ({$in['proyecto']} · {$in['email']}): $nuevo · $nota");
        $paisI = $in['respuestas']['pais'] ?? '';
        nx_evento($in['proyecto'], 'interesado', "Interesado $iid" . ($paisI ? " ($paisI)" : '') . " en {$in['proyecto']}: " . NX_INTERES_ESTADOS[$nuevo] . '.', $u,
          ['hito' => in_array($nuevo, ['alta_aceptada', 'abierto', 'alta_pedida'], true), 'anon' => "Un interesado" . ($paisI ? " de $paisI" : '') . " en el proyecto {$in['proyecto']} avanza: " . NX_INTERES_ESTADOS[$nuevo] . '.']);
        $enviado = '';
        $nomI = $in['respuestas']['nombre'] ?? ($a0['usuarios'][$in['email']]['nombre'] ?? '');
        if ($mail && in_array($nuevo, ['sigue', 'no_sigue'], true)) {
          $antes = nx_lang(); nx_lang($in['lang'] ?? ($a0['usuarios'][$in['email']]['lang'] ?? 'es'));
          $okm = $nuevo === 'sigue'
            ? nx_mail($in['email'], sprintf(t('sigue_asunto'), $in['proyecto']), sprintf(t('sigue_mail'), $nomI, $in['proyecto'], $nota))
            : nx_mail($in['email'], sprintf(t('nosigue_asunto'), $in['proyecto']), sprintf(t('nosigue_mail'), $nomI, $in['proyecto']));
          nx_lang($antes); $enviado = $okm ? ' Correo enviado al interesado.' : ' No se pudo enviar el correo: escríbale usted.';
        }
        if ($nuevo === 'alta_pedida') {
          foreach ($a0['usuarios'] as $em => $us) if (in_array($in['proyecto'], $us['proyectos'] ?? [], true) && !empty($us['activo'])) {
            $antes = nx_lang(); nx_lang($us['lang'] ?? 'es');
            nx_mail($em, sprintf(t('alta_mail_asunto'), $in['proyecto']), sprintf(t('alta_mail'), $us['nombre'] ?? '', $in['proyecto'], nx_base() . '/proyecto.php?id=' . rawurlencode($in['proyecto'])));
            nx_lang($antes);
          }
          $enviado = ' Se ha avisado al titular para que responda desde su expediente.';
        }
        $volver('p=' . rawurlencode($in['proyecto']) . '#interesados', 'Interesado: ' . NX_INTERES_ESTADOS[$nuevo] . '.' . $enviado);
      }
    }

    elseif ($acc === 'usuario_borrar') {
      $email = strtolower(nx_post('email', 190));
      nx_modificar('area', function (&$a) use ($email) { unset($a['usuarios'][$email]); });
      nx_registro($u, "borra usuario $email");
      $volver('', 'Usuario borrado.');
    }

    elseif ($acc === 'demo_guardar') {
    // Usuario de demostración: la clave la escribe administración; se guarda cifrada.
    $act = nx_post('demo_activo') === '1'; $pidD = nx_post('demo_proyecto', 20);
    $hastaIn = nx_post('demo_hasta', 20); $hastaIso = '';
    if ($hastaIn !== '' && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $hastaIn)) { try { $hastaIso = (new DateTime($hastaIn, new DateTimeZone('Europe/Madrid')))->format('c'); } catch (Exception $ex) { $hastaIso = ''; } }
    $c1 = isset($_POST['demo_clave']) && is_string($_POST['demo_clave']) ? $_POST['demo_clave'] : ''; $c2 = isset($_POST['demo_clave2']) && is_string($_POST['demo_clave2']) ? $_POST['demo_clave2'] : '';
    if ($c1 !== '' && $c1 !== $c2) $error = 'Las dos claves no coinciden.';
    elseif ($c1 !== '' && !nx_clave_valida($c1, NX_DEMO_EMAIL)) $error = 'La clave debe tener al menos 10 caracteres, con letras y números, y no contener «demo».';
    elseif ($act && $c1 === '' && !nx_tiene_clave(NX_DEMO_EMAIL)) $error = 'Para activar el usuario de demostración, escriba antes una clave.';
    elseif ($act && $hastaIso === '') $error = 'Indique hasta qué día y hora vale el acceso de demostración.';
    elseif ($act && strtotime($hastaIso) <= time()) $error = 'La fecha «válido hasta» ya ha pasado: ponga una posterior.';
    elseif ($pidD === '' || !nx_demo_es_proyecto_demo($pidD)) $error = 'Elija un proyecto «DEMOSTRACIÓN» (con datos ficticios).';
    else {
      if ($c1 !== '') nx_guardar_clave(NX_DEMO_EMAIL, $c1);
      nx_modificar('area', function (&$x) use ($act) { $x['usuarios'][NX_DEMO_EMAIL] = ['nombre' => 'Demostración NEXBISSA', 'empresa' => 'Demostración', 'cargo' => '', 'papel' => 'demo', 'lang' => 'es', 'proyectos' => [], 'demo' => true, 'activo' => $act] + ($x['usuarios'][NX_DEMO_EMAIL] ?? []); $x['usuarios'][NX_DEMO_EMAIL]['activo'] = $act; $x['usuarios'][NX_DEMO_EMAIL]['proyectos'] = []; });
      nx_modificar('demo', function (&$d) use ($pidD, $u, $hastaIso, $act, $c1) { $d['proyecto'] = $pidD; $d['actualizado'] = date('c'); $d['por'] = $u; $d['hasta'] = $hastaIso; if (!$act || $c1 !== '') $d['tok'] = 'cerrada-' . bin2hex(random_bytes(6)); });
      nx_registro($u, 'usuario de demostración: ' . ($act ? 'activo' : 'desactivado') . ($c1 !== '' ? ' · clave cambiada' : '') . ' · proyecto ' . $pidD . ($hastaIso ? ' · válido hasta ' . $hastaIso : ''));
      $volver('', 'Usuario de demostración ' . ($act ? 'ACTIVO' : 'desactivado') . ($c1 !== '' ? '. Clave guardada (no se muestra en ningún sitio).' : '.') . ' Correo de acceso: ' . NX_DEMO_EMAIL . '.');
    }
  }
  elseif ($acc === 'invitar') {
      // Alta exprés de involucrados: un solo correo con la explicación, los pasos y el enlace personal (invitaciones.php).
      $d = ['tipo' => nx_post('tipo', 20), 'nombre' => nx_post('nombre', 160), 'email' => strtolower(nx_post('email', 190)),
        'lang' => in_array(nx_post('lang', 2), ['es', 'pt', 'en'], true) ? nx_post('lang', 2) : 'es', 'proyecto' => $id,
        'papel' => array_key_exists(nx_post('papel', 20), NX_PAPELES) ? nx_post('papel', 20) : '', 'nivel' => array_key_exists(nx_post('nivel', 12), NX_NIVELES) ? nx_post('nivel', 12) : 'participa',
        'cobro' => array_key_exists(nx_post('cobro', 10), NX_COBROS) ? nx_post('cobro', 10) : '', 'rol' => array_key_exists(nx_post('rol', 20), NX_ROLES_EQUIPO) ? nx_post('rol', 20) : 'colaborador',
        'tarea' => nx_post('tarea', 600), 'mensaje' => nx_post('mensaje', 800)];
      $a0 = nx_area();
      if (!isset(NX_INV_TIPOS[$d['tipo']]) || $d['nombre'] === '' || !nx_email_ok($d['email'])) { $error = 'Indique quién es, su nombre y un correo válido.'; }
      elseif ($d['tipo'] === 'titular') { $error = 'Al titular no se le invita a la plataforma: use «Enviar al titular lo que debe firmar» en «Autorización del titular para presentar».'; }
      elseif (nx_es_admin($d['email'])) { $error = 'Ese correo es de administración.'; }
      elseif ($d['tipo'] === 'equipo' && preg_match('/@nexbissa\.com$/', $d['email'])) { $error = 'Invite al equipo a su correo personal: con él firma sus documentos. El buzón de NEXBISSA se le da al incorporarlo, cuando lo tenga todo firmado.'; }
      elseif ($id !== '' && !isset($a0['proyectos'][$id])) { $error = 'Proyecto no válido.'; }
      elseif (in_array($d['tipo'], ['titular', 'interesado'], true) && $id === '') { $error = 'Un titular o un interesado se invita desde su proyecto.'; }
      elseif ($d['tipo'] === 'especialista' && $d['tarea'] === '') { $error = 'Describa la tarea del especialista: área, alcance y plazo.'; }
      else {
        if ($d['tipo'] === 'especialista') { $d['papel'] = 'externo'; $d['cobro'] = 'coste'; }
        if ($d['tipo'] === 'equipo' && $d['papel'] === '') $d['papel'] = 'especialista';
        if ($d['tipo'] === 'equipo' && $d['cobro'] === '') $d['cobro'] = 'd6';
        [$iid, $tk] = nx_inv_crear($d, $u);
        $ok = nx_inv_mail($iid, $tk);
        nx_registro($u, "invita $iid: {$d['email']} ({$d['tipo']})" . ($id ? " a $id" : ''));
        $volver(($id ? 'p=' . rawurlencode($id) : '') . '#invitaciones', $ok ? "Invitación enviada a {$d['email']}. Le avisaremos cuando complete su alta; si no lo hace, se le recuerda a los 3 días." : "Invitación creada, pero no se pudo enviar el correo a {$d['email']}. Reenvíela o compruebe la dirección.");
      }
    }

    elseif ($acc === 'inv_incorporar') {
      // Fase 2 del equipo: todo firmado con su correo personal → usuario con su buzón @nexbissa.com y un solo correo con las instrucciones.
      $iid = nx_post('iid', 12); $v0 = nx_area()['invitaciones'][$iid] ?? null; $nx = strtolower(nx_post('email_nx', 190));
      // Su acuerdo tiene que constar firmado por todos en Zoho. Solo si se firmó fuera de Zoho (papel u otro sistema) se acepta con su referencia OP2.
      $req = $v0 ? nx_zs_requisito_inv($v0) : []; $fuera = nx_post('fuera_op2', 200); $firma = [];
      if ($req && $fuera === '') nx_zoho_envios(true); // consulta en el momento, sin caché
      $z = $req && $fuera === '' ? nx_zoho_acuerdo_de([$v0['email'], $v0['datos']['email'] ?? ''], $req) : null;
      if (!$v0 || $v0['tipo'] !== 'equipo' || $v0['estado'] !== 'verificada') { $error = 'Esa invitación no está lista para incorporar.'; }
      elseif ($z && $z['estado'] !== 'completed') { $error = 'Todavía no se puede incorporar: en el sistema de firma su ' . implode('/', $req) . ' está «' . (NX_ZS_ESTADOS[$z['estado']] ?? $z['estado']) . '»' . ($z['nombre'] ? ' (' . $z['nombre'] . ')' : '') . '. Cuando conste firmado por todos, vuelva a pulsar «Incorporar». Si lo firmó en papel u otro sistema, indique la referencia OP2.'; }
      elseif (!nx_email_ok($nx) || !preg_match('/@nexbissa\.com$/', $nx)) { $error = 'Indique su buzón @nexbissa.com (créelo antes en Strato).'; }
      else {
        if ($z) $firma['zoho'] = ['estado' => $z['estado'], 'id' => $z['id'], 'doc' => $z['doc']];
        if ($req && $fuera !== '') $firma['fuera'] = ['op2' => $fuera, 'fecha' => date('c'), 'por' => $u];
        $res = nx_inv_incorporar($iid, $nx, $u, $firma);
        nx_registro($u, "incorpora $iid con acuerdo " . ($z ? 'firmado en Zoho ' . $z['id'] : ($req ? 'firmado fuera de Zoho (OP2: ' . $fuera . ')' : 'no aplica (socio)')));
        if ($res['error'] !== '') $error = $res['error'];
        else $volver(($v0['proyecto'] ?? '') ? 'p=' . rawurlencode($v0['proyecto']) . '#invitaciones' : '#invitaciones', 'Incorporado: ' . $v0['nombre'] . ' entra ya con ' . $nx . ' (código ' . $res['codigo'] . '). ' . ($res['enviado'] ? 'Le ha llegado a su correo personal (' . $v0['email'] . ') el correo con su buzón y todas las instrucciones. Envíele ahora la contraseña del buzón por WhatsApp.' : 'No se pudo enviar el correo de instrucciones: reenvíe la bienvenida desde «Equipo y códigos».'));
      }
    }
    elseif ($acc === 'inv_reenviar' || $acc === 'inv_anular') {
      $iid = nx_post('iid', 12); $v0 = nx_area()['invitaciones'][$iid] ?? null;
      if (!$v0 || !in_array($v0['estado'], ['enviada', 'caducada'], true)) { $error = 'Esa invitación ya no se puede cambiar.'; }
      elseif ($acc === 'inv_anular') {
        nx_modificar('area', function (&$a) use ($iid) { $a['invitaciones'][$iid]['estado'] = 'anulada'; $a['invitaciones'][$iid]['th'] = ''; $a['invitaciones'][$iid]['th_prev'] = []; });
        nx_registro($u, "anula invitación $iid");
        $volver((!empty($v0['proyecto']) ? 'p=' . rawurlencode($v0['proyecto']) : '') . '#invitaciones', 'Invitación anulada: el enlace ya no sirve.');
      } else {
        nx_modificar('area', function (&$a) use ($iid) { $a['invitaciones'][$iid]['estado'] = 'enviada'; $a['invitaciones'][$iid]['exp'] = time() + 86400 * NX_INV_DIAS; unset($a['invitaciones'][$iid]['recordada'], $a['invitaciones'][$iid]['avisada']); });
        $ok = nx_inv_mail($iid, nx_inv_nuevo_token($iid));
        nx_registro($u, "reenvía invitación $iid");
        $volver((!empty($v0['proyecto']) ? 'p=' . rawurlencode($v0['proyecto']) : '') . '#invitaciones', $ok ? 'Invitación reenviada con un enlace nuevo. Los enlaces anteriores siguen valiendo hasta que complete el alta o caduque.' : 'No se pudo enviar el correo.');
      }
    }

    elseif ($acc === 'inv_verificar') {
      // Tras el alta: administración comprueba sanciones y cargo público y envía el contrato que corresponde.
      $iid = nx_post('iid', 12); $a0 = nx_area(); $v0 = $a0['invitaciones'][$iid] ?? null;
      $chk = isset($_POST['chk']) && is_array($_POST['chk']) ? array_intersect(['sanciones', 'publico'], $_POST['chk']) : [];
      $envMano = nx_post('enviado') === '1';
      if (!$v0 || $v0['estado'] !== 'completada') { $error = 'Esa alta no está pendiente de verificar.'; }
      elseif (count($chk) < 2) { $error = 'Confirme la revisión de sanciones y de cargo público.'; }
      elseif ($v0['tipo'] === 'equipo' && !$envMano && ($autoEq = nx_inv_auto_acuerdo($v0))['error'] !== '') { $error = $autoEq['error']; }
      elseif ($v0['tipo'] === 'especialista' && !$envMano) { $error = 'Envíe su NDA y su O3 desde el sistema de firma y marque que lo ha enviado.'; }
      else {
        $res = ''; $req = '';
        if (in_array($v0['tipo'], ['titular', 'interesado'], true)) {
          $cfgZ = __DIR__ . '/../privado/config-zoho.php';
          if (!$envMano && is_file($cfgZ)) {
            require_once __DIR__ . '/../privado/aprobacion.php';
            $r = nx_enviar_acuerdos(['nombre' => $v0['datos']['nombre'], 'email' => $v0['email'], 'entidad' => $v0['datos']['empresa'], 'pais' => $v0['datos']['pais']]);
            $req = $r['ok'] ? ($r['request_id'] ?? '') : '';
            $res = $r['ok'] ? ' Acuerdo Marco enviado para firma electrónica.' : ' No se pudo enviar el Acuerdo Marco automáticamente (' . $r['error'] . '): envíelo usted desde el sistema de firma.';
            $pidT = $v0['proyecto'] ?? '';
            if ($v0['tipo'] === 'titular' && $pidT && isset($a0['proyectos'][$pidT])) {
              $pT = $a0['proyectos'][$pidT]; $repr = ($pT['como_firma'] ?? '') === 'representante';
              $rb = nx_borradores_titular(['nombre' => $v0['datos']['nombre'], 'email' => $v0['email'], 'entidad' => $v0['datos']['empresa'], 'ref' => $pidT,
                'pagador' => $v0['datos']['empresa'] . ' · ' . $v0['datos']['pais'] . ' · ' . $v0['datos']['nombre'] . ($repr ? ' (representante)' : ''),
                'oportunidad' => trim(($pT['nombre'] ?? '') . ' · ' . nx_sector($pT['sector'] ?? 'OTROS') . ' · ' . ($pT['pais'] ?? ''), ' ·'),
                'como' => $repr ? 'Representante con poder de los dueños' : 'Titular (propietario)',
                'proyecto_carta' => $pidT . ' · ' . (($pT['titulo_anonimo'] ?? '') ?: ($pT['nombre'] ?? '')), 'ubicacion' => $pT['pais'] ?? '']);
              $res .= ($rb['ficha'] || $rb['carta']) ? ' Ficha de encargo y Carta de autorización (02b) preparadas en borrador en el sistema de firma, con sus datos: complete el honorario y las condiciones y envíelas.' : '';
              if (!$rb['ok']) $res .= ' No se pudieron preparar todos los borradores (' . $rb['error'] . '): prepárelos desde las plantillas «Ficha de Operación» y «02b · Carta de autorización».';
              $GLOBALS['nx_borr'] = $rb;
            }
          } elseif (!$envMano) { $res = ' El envío automático no está configurado: envíe el Acuerdo Marco usted.'; }
          else $res = ' Ha indicado que envió usted el Acuerdo Marco.';
        } elseif (!empty($autoEq) && $autoEq['res'] !== '') { $res = $autoEq['res']; $req = $autoEq['req']; } else $res = nx_inv_sub($v0) === 'socio' ? ' Socio: no firma acuerdo.' : ' Acuerdo marcado como enviado.';
        nx_modificar('area', function (&$a) use ($iid, $v0, $u, $req, $chk) {
          $a['invitaciones'][$iid]['estado'] = 'verificada'; $a['invitaciones'][$iid]['verificada'] = ['fecha' => date('c'), 'por' => $u, 'chk' => array_values($chk), 'zoho' => $req];
          $pid = $v0['proyecto'] ?? '';
          if (in_array($v0['tipo'], ['equipo', 'especialista'], true)) { foreach ($a['equipo'] as $c => &$o) if (strtolower($o['email']) === nx_inv_usuario($v0)) $o['acuerdo'] = nx_inv_sub($v0) === 'socio' ? 'no_aplica' : 'enviado'; unset($o); }
          $rb = $GLOBALS['nx_borr'] ?? null;
          if ($pid && isset($a['proyectos'][$pid]) && $v0['tipo'] === 'titular' && $rb) foreach (['ficha' => ['FICHA', 'Ficha de encargo (borrador en el sistema de firma: falta completar el honorario y enviar)'], 'carta' => ['AUTORIZACION', 'Carta de autorización para presentar (02b) (borrador en el sistema de firma: enviar con la Ficha)']] as $kb => [$tb, $ttb]) if (!empty($rb[$kb])) $a['proyectos'][$pid]['documentos'][] = ['tipo' => $tb, 'titulo' => $ttb, 'estado' => 'pendiente', 'fecha' => date('Y-m-d'), 'version' => '', 'enlace' => '', 'contrapartes' => false, 'forma' => 'zoho', 'original' => '', 'op2' => '', 'zoho' => $rb[$kb]];
          if ($pid && isset($a['proyectos'][$pid]) && $v0['tipo'] === 'titular' && $req) $a['proyectos'][$pid]['documentos'][] = ['tipo' => 'NDA', 'titulo' => 'Acuerdo Marco NEXBISSA v1.4 (enviado para firma electrónica)', 'estado' => 'pendiente', 'fecha' => date('Y-m-d'), 'version' => '1.4', 'enlace' => '', 'contrapartes' => false, 'forma' => 'zoho', 'original' => '', 'op2' => '', 'ref_envio' => $req];
          if ($pid && isset($a['proyectos'][$pid])) $a['proyectos'][$pid]['historial'][] = ['fecha' => date('Y-m-d'), 'de' => '', 'a' => $a['proyectos'][$pid]['etapa'], 'motivo' => "Verificada el alta $iid ({$v0['datos']['nombre']}): sanciones y cargo público revisados; contrato enviado", 'ref' => $req, 'por' => $u];
        });
        nx_registro($u, "verifica alta $iid ({$v0['email']})" . ($req ? " · envío $req" : ''));
        if (!empty($v0['proyecto'])) nx_evento($v0['proyecto'], 'alta verificada', "Alta de {$v0['datos']['nombre']} verificada" . (nx_inv_sub($v0) === 'socio' ? '.' : '; su contrato está enviado para firma.'), $u, ['anon' => "Se ha verificado el alta de una persona del proyecto {$v0['proyecto']}."]);
        $volver((!empty($v0['proyecto']) ? 'p=' . rawurlencode($v0['proyecto']) : '') . '#invitaciones', 'Alta verificada.' . $res);
      }
    }

    elseif ($acc === 'equipo_acuerdo') {
      // El estado sale de Zoho. A mano solo: «firmado fuera de Zoho» (con referencia OP2), «no aplica (socio)» o volver a lo que diga Zoho.
      $c = nx_post('codigo', 7); $est = nx_post('acuerdo', 12); $op2 = nx_post('op2', 200);
      if (!isset(nx_area()['equipo'][$c]) || !in_array($est, ['zoho', 'fuera', 'no_aplica'], true)) { $error = 'Datos no válidos.'; }
      elseif ($est === 'fuera' && $op2 === '') { $error = 'Para marcarlo firmado fuera de Zoho, indique la referencia OP2 y dónde está el original.'; }
      else {
        nx_modificar('area', function (&$a) use ($c, $est, $op2, $u) {
          $o = &$a['equipo'][$c]; $o['acuerdo_fecha'] = date('c');
          if ($est === 'fuera') { $o['acuerdo'] = 'firmado'; $o['acuerdo_fuera'] = ['op2' => $op2, 'fecha' => date('c'), 'por' => $u]; }
          elseif ($est === 'no_aplica') { $o['acuerdo'] = 'no_aplica'; unset($o['acuerdo_fuera']); }
          else { unset($o['acuerdo_fuera']); if (($o['acuerdo'] ?? '') === 'no_aplica') $o['acuerdo'] = 'pendiente'; }
          unset($o);
        });
        $rs = nx_zoho_sincronizar(true, $u);
        nx_registro($u, "acuerdo de $c: $est" . ($op2 !== '' ? " (OP2: $op2)" : ''));
        $volver('#equipo', 'Estado del acuerdo actualizado.' . ($rs['error'] !== '' ? ' ' . $rs['error'] : ''));
      }
    }
    elseif ($acc === 'zoho_sync') {
      $rs = nx_zoho_sincronizar(true, $u);
      $volver('#equipo', $rs['error'] !== '' ? $rs['error'] : ($rs['cambios'] ? 'Comprobado con Zoho. Cambios: ' . implode(' · ', $rs['cambios']) : 'Comprobado con Zoho: todo coincide.'));
    }

    elseif ($acc === 'pedidos') {
      // Documentación que se pide al titular para terminar la ficha (avisos.php).
      $a0 = nx_area(); $p0 = $a0['proyectos'][$id] ?? null;
      if (!$p0) { $error = 'Proyecto no válido.'; }
      else {
        $cargar = nx_post('cargar') === '1'; $nuevoT = nx_post('nuevo_t', 200);
        $est = isset($_POST['est']) && is_array($_POST['est']) ? $_POST['est'] : []; $nota = isset($_POST['nota']) && is_array($_POST['nota']) ? $_POST['nota'] : [];
        $quita = isset($_POST['quita']) && is_array($_POST['quita']) ? $_POST['quita'] : [];
        $cambios = [];
        nx_modificar('area', function (&$a) use ($id, $cargar, $nuevoT, $est, $nota, $quita, &$cambios) {
          $p = &$a['proyectos'][$id]; $p += ['pedidos' => []];
          if ($cargar) foreach (nx_pedidos_propuestos($p['sector'] ?? 'OTROS') as $k) if (!isset($p['pedidos'][$k])) { $p['pedidos'][$k] = ['e' => 'pendiente', 'f' => date('c'), 'n' => '']; $cambios[] = 'pide: ' . nx_pedido_titulo($k, []); }
          if ($nuevoT !== '') { $p['pedidos']['x' . bin2hex(random_bytes(3))] = ['t' => $nuevoT, 'e' => 'pendiente', 'f' => date('c'), 'n' => '']; $cambios[] = 'pide: ' . $nuevoT; }
          foreach ($p['pedidos'] as $k => &$it) {
            if (!empty($quita[$k])) { $cambios[] = 'ya no se pide: ' . nx_pedido_titulo($k, $it); unset($p['pedidos'][$k]); continue; }
            if (isset($est[$k]) && isset(NX_PEDIDO_ESTADOS[$est[$k]]) && $est[$k] !== ($it['e'] ?? '')) { $it['e'] = $est[$k]; $it['f'] = date('c'); $cambios[] = nx_pedido_titulo($k, $it) . ': ' . NX_PEDIDO_ESTADOS[$est[$k]]; }
            if (isset($nota[$k]) && is_string($nota[$k])) $it['n'] = mb_substr(trim($nota[$k]), 0, 300);
          }
          unset($it);
          if ($p['pedidos'] && empty($p['pedidos_desde'])) $p['pedidos_desde'] = date('c');
          if ($cambios) { $p['historial'][] = ['fecha' => date('Y-m-d'), 'de' => '', 'a' => $p['etapa'], 'motivo' => 'Documentación: ' . implode(' · ', $cambios), 'ref' => '', 'por' => $GLOBALS['u']]; $p['actualizado'] = date('Y-m-d'); }
        });
        if ($cambios) {
          nx_registro($u, "documentación $id: " . implode(' · ', $cambios));
          $pedNuevos = []; $p1 = nx_area()['proyectos'][$id];
          foreach ($p1['pedidos'] ?? [] as $k => $it) if (!isset(($p0['pedidos'] ?? [])[$k])) $pedNuevos[$k] = $it;
          $titTx = [];
          if ($pedNuevos) foreach (['es', 'pt', 'en'] as $l) $titTx[$l] = ['es' => "Para completar la ficha de su proyecto $id le pedimos:", 'pt' => "Para completar a ficha do seu projeto $id, pedimos:", 'en' => "To complete the listing for your project $id, we need:"][$l] . "\n- " . implode("\n- ", array_map(function ($k) use ($pedNuevos, $l) { return nx_pedido_titulo($k, $pedNuevos[$k], $l); }, array_keys($pedNuevos))) . "\n\n" . nx_tx_l('como', $l);
          nx_evento($id, 'documentación', "Documentación de $id:\n- " . implode("\n- ", $cambios), $u, ['anon' => "Se ha actualizado la documentación pedida en el proyecto $id.", 'titular' => $titTx ?: '']);
        }
        $volver('p=' . rawurlencode($id) . '#pedidos', $cambios ? 'Documentación actualizada.' : 'Sin cambios.');
      }
    }

    elseif ($acc === 'recordar') {
      if (!isset(nx_area()['proyectos'][$id])) { $error = 'Proyecto no válido.'; }
      else {
        [$n, $quienes] = nx_recordar_faltas($id, $u, true);
        $volver('p=' . rawurlencode($id) . '#pedidos', $n ? 'Recordatorio enviado a ' . implode(', ', $quienes) . '.' : 'No se envió nada: el proyecto no tiene titular con correo ni nadie que lo lidere con algo pendiente. Entregue la lista en persona.');
      }
    }

    elseif ($acc === 'asignar') {
      // Desde la ficha del proyecto: qué usuarios lo ven.
      $quienes = isset($_POST['usuarios']) && is_array($_POST['usuarios']) ? $_POST['usuarios'] : [];
      nx_modificar('area', function (&$a) use ($id, $quienes) {
        if (!isset($a['proyectos'][$id])) return;
        foreach ($a['usuarios'] as $em => &$us) {
          $tiene = in_array($id, $us['proyectos'], true);
          $debe = in_array($em, $quienes, true);
          if ($debe && !$tiene) $us['proyectos'][] = $id;
          if (!$debe && $tiene) $us['proyectos'] = array_values(array_diff($us['proyectos'], [$id]));
        }
      });
      nx_registro($u, "acceso a $id: " . implode(',', $quienes));
      $volver('p=' . rawurlencode($id), 'Accesos actualizados.');
    }
  }
}

if (!empty($_SESSION['nx_aviso'])) { $aviso = $_SESSION['nx_aviso']; unset($_SESSION['nx_aviso']); }
if ($nxRefrescar && $aviso === '') $aviso = !empty($nxSync['error']) ? 'Página actualizada. ' . $nxSync['error'] : 'Página actualizada y comprobada con Zoho a las ' . date('H:i') . ($nxSync['cambios'] ? '. Cambios: ' . implode(' · ', $nxSync['cambios']) : ': todo coincide.');
/* Invitación con datos ya puestos por enlace: admin.php?inv_nombre=…&inv_email=…&inv_rol=…&inv_lang=…#invitaciones (solo rellena, no envía). */
$invPre = ['tipo' => preg_replace('/[^a-z]/', '', (string) ($_GET['inv_tipo'] ?? '')), 'nombre' => mb_substr(trim((string) ($_GET['inv_nombre'] ?? '')), 0, 120), 'email' => strtolower(mb_substr(trim((string) ($_GET['inv_email'] ?? '')), 0, 190)),
  'lang' => preg_replace('/[^a-z]/', '', (string) ($_GET['inv_lang'] ?? '')), 'rol' => preg_replace('/[^a-z_]/', '', (string) ($_GET['inv_rol'] ?? '')), 'mensaje' => mb_substr(trim((string) ($_GET['inv_mensaje'] ?? '')), 0, 300)];
$a = nx_area();
$a += ['usuarios' => [], 'proyectos' => []];
$pid = isset($_GET['p']) ? (string) $_GET['p'] : '';
$uid = isset($_GET['u']) ? strtolower((string) $_GET['u']) : '';
nx_cabecera('Administración', $u);

$NX_REC_ADMIN = ['REGISTRADO' => '1 · Registrado', 'MARCO' => '2 · Acuerdo Marco firmado', 'FILTRO' => '3 · Ficha firmada, falta filtro', 'PROYECTO' => '4 · Proyecto NEXBISSA', 'ESCAPARATE' => '5 · En escaparate', 'DESCARTADO' => 'Descartado'];
function nom_orig($c, $a) { if (!$c) return '—'; $o = $a['equipo'][$c] ?? null; return $o ? $c . ' · ' . $o['nombre'] : $c; }
function sel($nombre, array $op, $actual) {
  $h = '<select name="' . e($nombre) . '" id="' . e($nombre) . '">';
  foreach ($op as $k => $v) $h .= '<option value="' . e($k) . '"' . ((string) $k === (string) $actual ? ' selected' : '') . '>' . e($v) . '</option>';
  return $h . '</select>';
}
/* Invitaciones: tabla con estado y acciones, y formulario para invitar (alta exprés). */
function inv_bloque(array $a, $pid) {
  $lista = array_filter($a['invitaciones'] ?? [], function ($v) use ($pid) { return $pid === null ? true : ($v['proyecto'] ?? '') === $pid; });
  if ($pid === null) $lista = array_filter($lista, function ($v) { return in_array($v['estado'], ['enviada', 'completada', 'caducada'], true) || ($v['estado'] === 'verificada' && $v['tipo'] === 'equipo') || (time() - strtotime($v['creada'])) < 86400 * 30; });
  uasort($lista, function ($x, $y) { return strcmp($y['creada'], $x['creada']); });
  $act = 'admin.php' . ($pid ? '?p=' . rawurlencode($pid) : '');
  $h = '';
  if (!$lista) $h .= '<p class="ap-empty small">Todavía no hay invitaciones' . ($pid ? ' en este proyecto' : '') . '.</p>';
  else {
    $h .= '<table class="ap-ped"><thead><tr><th>Persona</th><th>Como</th><th>Estado</th><th>Acción</th></tr></thead><tbody>';
    foreach ($lista as $iid => $v) {
      $st = ['enviada' => 'state--wait', 'completada' => 'state--wait', 'verificada' => $v['tipo'] === 'equipo' ? 'state--wait' : 'state--ok', 'incorporada' => 'state--ok', 'caducada' => 'state--off', 'anulada' => 'state--off'][$v['estado']] ?? '';
      $h .= '<tr><td><b>' . e($v['nombre']) . '</b><br><span class="small">' . e($v['email']) . (!empty($v['email_nx']) ? ' → usuario ' . e($v['email_nx']) : '') . ' · ' . e(strtoupper($v['lang'] ?? 'es')) . ($pid === null && !empty($v['proyecto']) ? ' · <a href="admin.php?p=' . e(rawurlencode($v['proyecto'])) . '#invitaciones">' . e($v['proyecto']) . '</a>' : '') . '</span></td>';
      $h .= '<td class="small">' . e(NX_INV_TIPOS[$v['tipo']] ?? '') . ($v['tipo'] === 'equipo' && !empty($v['rol']) ? '<br>' . e(NX_ROLES_EQUIPO[$v['rol']] ?? $v['rol']) : '') . (!empty($v['papel']) && !empty($v['proyecto']) && in_array($v['tipo'], ['equipo', 'especialista'], true) ? '<br>' . e((NX_PAPELES[$v['papel']] ?? '') . ' · ' . (NX_NIVELES[$v['nivel'] ?? 'participa'] ?? '')) : '') . '</td>';
      $h .= '<td><span class="state ' . $st . '">' . e(NX_INV_ESTADOS[$v['estado']] ?? $v['estado']) . '</span><br><span class="small">' . e($iid) . ' · ' . e(nx_fecha(substr($v['creada'], 0, 10))) . (!empty($v['completada']) ? ' · alta ' . e(nx_fecha(substr($v['completada'], 0, 10))) : '') . (!empty($v['recordada']) && $v['estado'] === 'enviada' ? ' · recordada' : '') . '</span>'
        . (!empty($v['datos']) ? '<br><span class="small">' . e($v['datos']['empresa'] . ' · ' . $v['datos']['pais'] . ' · ' . $v['datos']['telefono']) . (($v['datos']['obs'] ?? '') !== '' ? ' · <b>Obs.:</b> ' . e($v['datos']['obs']) : '') . '</span>' : '') . '</td><td>';
      if (in_array($v['estado'], ['enviada', 'caducada'], true)) {
        $h .= '<form method="post" action="' . e($act) . '#invitaciones" class="ap-inline">' . nx_csrf_campo() . '<input type="hidden" name="iid" value="' . e($iid) . '"><button class="btn btn--small" name="accion" value="inv_reenviar">Reenviar</button> <button class="btn btn--small ap-btn-x" name="accion" value="inv_anular">Anular</button></form>';
      } elseif ($v['estado'] === 'completada') {
        $eq = in_array($v['tipo'], ['equipo', 'especialista'], true);
        $h .= '<form method="post" action="' . e($act) . '#invitaciones" class="stack" style="gap:6px">' . nx_csrf_campo() . '<input type="hidden" name="accion" value="inv_verificar"><input type="hidden" name="iid" value="' . e($iid) . '">'
          . '<label class="check small"><input type="checkbox" name="chk[]" value="sanciones"> <span>Listas de sanciones (OFAC, UE, ONU) revisadas, sin coincidencias</span></label>'
          . '<label class="check small"><input type="checkbox" name="chk[]" value="publico"> <span>No es cargo público ni entidad estatal, o es aceptable</span></label>'
          . (nx_inv_sub($v) === 'socio' ? '<input type="hidden" name="enviado" value="1"><span class="small">Socio: no firma acuerdo.</span>'
            : '<label class="check small"><input type="checkbox" name="enviado" value="1"> <span>' . ($eq ? ($v['tipo'] === 'equipo' ? 'Ya se lo envié yo a mano. Si no la marca, al pulsar «Verificado» se le envía solo desde el sistema de firma el ' : 'He enviado su acuerdo (') . ['especialista' => 'NDA y O3', 'juridico' => 'D7 y, si además presta servicios jurídicos, D5', 'equipo' => 'Partner D3'][nx_inv_sub($v)] . ') desde el sistema de firma' : 'Lo envío yo (no enviar el Acuerdo Marco automáticamente)') . '</span></label>')
          . '<button class="btn btn--small btn--dark">' . ($eq ? 'Verificado' : 'Verificado y enviar Acuerdo Marco') . '</button></form>';
      } elseif ($v['estado'] === 'verificada' && $v['tipo'] === 'equipo') {
        $soc = nx_inv_sub($v) === 'socio'; $acu = ['juridico' => 'D7 y, si además presta servicios jurídicos, D5', 'equipo' => 'Partner D3'][nx_inv_sub($v)] ?? '';
        $h .= '<form method="post" action="' . e($act) . '#invitaciones" class="stack" style="gap:6px">' . nx_csrf_campo() . '<input type="hidden" name="accion" value="inv_incorporar"><input type="hidden" name="iid" value="' . e($iid) . '">'
          . '<span class="small"><b>Fase 2 · Incorporación</b> · cuando lo tenga todo firmado con su correo personal</span>'
          . ($soc ? '<span class="small">Socio: no firma acuerdo.</span>' : nx_zs_linea_inv($v)
            . '<details class="small"><summary>Lo firmó fuera de Zoho (papel u otro sistema)</summary><input name="fuera_op2" maxlength="200" placeholder="Referencia OP2 y dónde está el original" aria-label="Referencia OP2"></details>')
          . '<input name="email_nx" type="email" placeholder="nombre_apellido@nexbissa.com" aria-label="Correo NEXBISSA" required>'
          . '<span class="small">Cree antes el buzón en Strato. La contraseña, por WhatsApp o en persona.</span>'
          . '<button class="btn btn--small btn--dark">Incorporar al equipo</button></form>';
      } elseif ($v['estado'] === 'incorporada') {
        $h .= '<span class="small">Incorporado ' . e(nx_fecha(substr($v['incorporada'] ?? '', 0, 10))) . ' · usuario ' . e($v['email_nx'] ?? '') . '</span>';
      } elseif ($v['estado'] === 'verificada') {
        $h .= '<span class="small">Verificada ' . e(nx_fecha(substr($v['verificada']['fecha'] ?? '', 0, 10))) . (!empty($v['verificada']['zoho']) ? ' · envío ' . e($v['verificada']['zoho']) : '') . '</span>';
      }
      $h .= '</td></tr>';
    }
    $h .= '</tbody></table>';
  }
  // Formulario
  $tipos = $pid ? array_diff_key(NX_INV_TIPOS, ['titular' => 1]) : array_intersect_key(NX_INV_TIPOS, ['equipo' => 1, 'especialista' => 1]);
  $h .= '<form method="post" action="' . e($act) . '#invitaciones" class="ap-sol">' . nx_csrf_campo() . '<input type="hidden" name="accion" value="invitar"><input type="hidden" name="id" value="' . e((string) $pid) . '">'
    . '<p><b>Invitar' . ($pid ? ' a este proyecto' : ' al equipo') . '</b> <span class="small">· sale un solo correo, en su idioma, con la explicación, los pasos y su enlace personal (14 días)</span></p>'
    . (($GLOBALS['invPre']['email'] ?? '') !== '' ? '<p class="alert small" role="status">Invitación con los datos ya puestos. Revíselos y pulse «Enviar invitación»: no sale nada hasta que lo pulse.</p>' : '')
    . '<div class="ap-inline">' . sel('tipo', $tipos, isset($tipos[$GLOBALS['invPre']['tipo'] ?? '']) ? $GLOBALS['invPre']['tipo'] : ($pid ? 'interesado' : 'equipo'))
    . '<input name="nombre" placeholder="Nombre y apellidos" aria-label="Nombre" required value="' . e($GLOBALS['invPre']['nombre'] ?? '') . '"><input name="email" type="email" placeholder="Correo (personal, si es del equipo)" aria-label="Correo" required value="' . e($GLOBALS['invPre']['email'] ?? '') . '">'
    . sel('lang', ['es' => 'Español', 'pt' => 'Português', 'en' => 'English'], in_array($GLOBALS['invPre']['lang'] ?? '', ['es', 'pt', 'en'], true) ? $GLOBALS['invPre']['lang'] : 'es') . '</div>'
    . '<div class="ap-inline"><span class="small">Si es del equipo o especialista:</span>' . sel('rol', NX_ROLES_EQUIPO, isset(NX_ROLES_EQUIPO[$GLOBALS['invPre']['rol'] ?? '']) ? $GLOBALS['invPre']['rol'] : 'colaborador') . ($pid ? sel('papel', NX_PAPELES, 'originador') . sel('nivel', NX_NIVELES, 'participa') . sel('cobro', NX_COBROS, 'd6') : '') . '</div>'
    . '<div class="ap-inline"><input name="tarea" placeholder="Tarea (obligatoria para un especialista)" aria-label="Tarea"><input name="mensaje" placeholder="Mensaje personal (opcional)" aria-label="Mensaje" value="' . e($GLOBALS['invPre']['mensaje'] ?? '') . '"><button class="btn btn--small btn--dark">Enviar invitación</button></div>'
    . '<p class="small"><b>Equipo (socio, Partner, jurídico), en dos fases:</b> 1) <b>Preingreso</b>, todo a su correo personal: completa sus datos y declaraciones (sin acceso a la plataforma todavía), usted verifica y le envía desde el sistema de firma lo que debe firmar (NDA de la C.A. si no lo tiene y su acuerdo D3, o D5 y D7). 2) <b>Incorporación</b>, cuando todo esté firmado: crea su buzón nombre_apellido@nexbissa.com en Strato, lo escribe en su fila y pulsa «Incorporar al equipo»: se crea su usuario con ese correo y le llega a su correo personal un solo correo con el buzón y todas las instrucciones. La contraseña, aparte (WhatsApp o en persona). Especialistas externos e interesados: una sola fase, con su propio correo.</p>'
    . '<p class="small">Al completar el alta acepta las declaraciones (veracidad, confidencialidad y no elusión hasta firmar, sanciones, firma electrónica y privacidad). Especialistas externos e interesados entran ya con acceso limitado; el equipo, no: entra cuando usted lo incorpora. En los dos casos, usted recibe el aviso para verificarla.</p></form>';
  return $h;
}
function campo_txt($n, $label, $v, $hint = '', $tipo = 'text', $req = false) {
  return '<div class="field"><label for="' . $n . '">' . e($label) . '</label><input id="' . $n . '" name="' . $n . '" type="' . $tipo . '" value="' . e($v) . '"' . ($req ? ' required' : '') . '>' . ($hint ? '<span class="hint">' . e($hint) . '</span>' : '') . '</div>';
}
$estados = ['firmado' => 'Firmado', 'pendiente' => 'Pendiente de firma', 'recibido' => 'Recibido', 'no_emitido' => 'No emitido'];
?>
<section class="section section--hormigon ap-top"><div class="wrap stack" style="gap:36px">
<?php if ($aviso): ?><p class="alert" role="status"><?= e($aviso) ?></p><?php endif; ?>
<?php if ($error): ?><p class="alert alert--stop" role="alert"><?= e($error) ?></p><?php endif; ?>

<?php if ($pid !== '' && isset($a['proyectos'][$pid])): $p = $a['proyectos'][$pid]; $pos = array_search($p['etapa'], NX_ETAPAS, true); ?>
<p><a href="admin.php">← Administración</a> · <a href="proyecto.php?id=<?= e(rawurlencode($pid)) ?>">Ver como lo ve el cliente</a> · Firmar en pantalla: <a href="firma.php?doc=autorizacion&amp;id=<?= e(rawurlencode($pid)) ?>" target="_blank">carta de autorización ↗</a> · <a href="firma.php?doc=entrega&amp;id=<?= e(rawurlencode($pid)) ?>" target="_blank">acuse de entrega ↗</a><?= (!empty($p['titulo_anonimo']) && !nx_anonimo_aprobado($p)) ? ' · <a href="firma.php?doc=anonima&amp;id=' . e(rawurlencode($pid)) . '" target="_blank">ficha anónima ↗</a>' : '' ?> · Imprimir: <a href="imprimir.php?doc=autorizacion&amp;id=<?= e(rawurlencode($pid)) ?>" target="_blank">carta de autorización ↗</a> · <a href="imprimir.php?doc=visita&amp;id=<?= e(rawurlencode($pid)) ?>" target="_blank">hoja de visita ↗</a> · <a href="imprimir.php?doc=entrega&amp;id=<?= e(rawurlencode($pid)) ?>" target="_blank">acuse de entrega ↗</a><?= !empty($p['titulo_anonimo']) ? ' · <a href="imprimir.php?doc=anonima&amp;id=' . e(rawurlencode($pid)) . '" target="_blank">ficha anónima para firmar ↗</a>' : '' ?><?= ($p['canal'] ?? 'web') !== 'web' ? ' · <span class="state state--wait">Alta ' . e(strtolower(NX_CANALES[$p['canal']] ?? '')) . '</span>' : '' ?></p>
<div class="stack" style="gap:8px">
<p class="eyebrow"><?= e($pid) ?> · <?= e($NX_REC_ADMIN[nx_etapa_nexbissa($p)]) ?> · INVSTIA <?= e($p['etapa']) ?> · originador <?= e(nom_orig($p['originador'] ?? '', $a)) ?></p>
<h1 class="h-section"><?= e($p['nombre']) ?></h1>
<p class="ap-inline"><a class="btn btn--small" href="admin.php?p=<?= e(rawurlencode($pid)) ?>&amp;refrescar=1" data-keep-hash>↻ Actualizar</a> <a class="btn btn--small" href="selecciones.php?ficha=<?= e(rawurlencode($pid)) ?>">Ficha privada</a></p>
<?php $reuP = array_filter(nx_reu_de($u), function ($r) use ($pid) { return $r['proyecto'] === $pid && $r['estado'] !== 'cancelada' && nx_reu_dt($r['inicio']) >= new DateTimeImmutable('-2 hours', nx_reu_tz()); });
if ($reuP || nx_reu_puede_crear($u, $pid)): ?><p class="ap-inline small"><?php foreach ($reuP as $rk => $rv): ?><a class="btn btn--small" href="reuniones.php?r=<?= e(rawurlencode($rk)) ?>">📅 <?= e($rv['titulo']) ?> · <?= e(nx_reu_cuando($rv)) ?></a> <?php endforeach; ?><?php if (nx_reu_puede_crear($u, $pid)): ?><a class="btn btn--small btn--dark" href="reuniones.php?nueva=1&amp;p=<?= e(rawurlencode($pid)) ?>">Programar reunión</a><?php endif; ?></p><?php endif; ?>
</div>

<?php $en = nx_etapa_nexbissa($p); $falta = nx_falta_escaparate($p); $fil = $p['filtro'] ?? []; ?>
<div class="ap-box">
<h2 class="ap-h">Recorrido NEXBISSA</h2>
<ol class="ap-steps ap-steps--5 ap-steps--admin">
<?php $rp = array_search($en, NX_RECORRIDO, true); foreach (NX_RECORRIDO as $i => $x): ?>
<li class="<?= $rp !== false && $i < $rp ? 'done' : ($i === $rp ? 'now' : '') ?>"><span><?= e($NX_REC_ADMIN[$x]) ?></span></li>
<?php endforeach; ?>
</ol>
<?php if ($en === 'DESCARTADO'): ?><p class="alert alert--stop">Descartado en el filtro interno: <?= e($fil['motivo'] ?? '') ?></p>
<?php elseif ($falta): ?><p class="small"><b>Para el escaparate falta:</b> <?= e(implode(' · ', $falta)) ?>.</p>
<?php else: ?><p class="small"><b>Publicado en el escaparate.</b> Se retira desmarcando «Mostrar» o si el titular lo retira desde su expediente.</p><?php endif; ?>
<?php if (!empty($p['retirado'])): ?><p class="small">El titular retiró la difusión el <?= e(nx_fecha($p['retirado']['fecha'])) ?>.</p><?php endif; ?>
<p class="small">El estado se calcula solo con los documentos firmados (Acuerdo Marco, Ficha de encargo, difusión), el filtro y la aprobación del texto anónimo por el titular.</p>
</div>
<?php $tit = null; foreach ($a['usuarios'] as $em => $us) if (in_array($pid, $us['proyectos'] ?? [], true)) { $tit = $us + ['email' => $em]; break; }
$sig = ['REGISTRADO' => ['01 · Acuerdo Marco v1.4.1 + Anexo C, con la Ficha y la Carta 02b', '57561', 'Prepárelos en «Enviar al titular lo que debe firmar» (más abajo): quedan en borrador en el sistema de firma. El titular rellena él mismo sus datos de identidad en el Marco, la Ficha y la Carta; usted completa el honorario y las condiciones y los envía.'],
        'MARCO' => ['02 · Ficha de Operación y de encargo v1.4.2 y Carta 02b', '58802', 'Firma 1 NEXBISSA (honorario, condiciones y originador) · Firma 2 titular (rellena su identificación y su calidad, la difusión y, si quiere, la autorización INVSTIA) · Firmas 3 y 4 solo en los Modelos 2 y 3. Si aún no se prepararon, use «Enviar al titular lo que debe firmar».'],
        'FILTRO' => ['OP1 · fase C bis', '59269', 'Registre aquí debajo el filtro interno en 2 días hábiles.']][$en] ?? null; ?>
<?php if ($sig): ?>
<div class="ap-box">
<h2 class="ap-h">Siguiente documento</h2>
<p class="ap-text"><b><?= e($sig[0]) ?></b> · plantilla …<?= e($sig[1]) ?></p>
<p class="small"><?= e($sig[2]) ?></p>
<?php if ($tit): ?><p class="small">Datos para la plantilla · Pagador: <b><?= e($tit['nombre'] ?? '') ?></b> · <?= e($tit['email']) ?> · <?= e($tit['empresa'] ?? '') ?> (<?= e($tit['pais'] ?? '') ?>) · calidad declarada: <?= e(t('perfiles')[$p['origen']['perfil'] ?? ''] ?? '—') ?><?= !empty($p['origen']['mandato']) ? ' · mandato escrito: ' . e($p['origen']['mandato']) : '' ?> · originador: <b><?= e(nom_orig($p['originador'] ?? '', $a)) ?></b></p><?php endif; ?>
<p class="small">La web deja la Ficha y la Carta en borrador; las envía usted desde el sistema de firma. Cuando consten firmadas, márquelas aquí en «Documentos del expediente» (tipos «Ficha de encargo» y «Carta de autorización para presentar (02b)»). Cuando conste firmada la Ficha, márquela aquí en «Documentos del expediente» (tipo «Ficha de encargo») y, si autoriza la difusión, añada también «Difusión autorizada en la Ficha».</p>
</div>
<?php endif; ?>

<div class="dossier" id="invitaciones">
<p class="dossier-head"><strong>Involucrados: invitar y dar de alta</strong> <span class="small">· titular, equipo, especialista o interesado, con un solo correo</span></p>
<?= inv_bloque($a, $pid) ?>
</div>

<?php $ped = $p['pedidos'] ?? []; $faltaE = nx_faltas($p, false); $tits = nx_titulares($pid, $a); $faltaFirmas = nx_falta_escaparate($p); $nPend = count(array_filter($ped, function ($it) { return !nx_pedido_hecho($it); })); ?>
<div class="dossier" id="pedidos">
<p class="dossier-head"><strong>Lo que falta para terminar la ficha</strong> <span class="small">· firmas, filtro y documentos pedidos al titular; el titular lo ve en su expediente</span></p>
<div class="ap-sol"><?php if (!$faltaE): ?><p class="small"><span class="state state--ok">No falta nada para el escaparate.</span></p><?php else: ?><ul class="ap-faltas"><?php foreach ($faltaFirmas as $f): ?><li><?= e($f) ?></li><?php endforeach; ?><?php if ($nPend): ?><li><?= $nPend ?> de <?= count($ped) ?> documento(s) pedidos al titular sin recibir (tabla de abajo)</li><?php endif; ?></ul><?php endif; ?></div>
<form method="post" action="admin.php?p=<?= e(rawurlencode($pid)) ?>" class="ap-sol">
<?= nx_csrf_campo() ?><input type="hidden" name="accion" value="pedidos"><input type="hidden" name="id" value="<?= e($pid) ?>">
<?php if ($ped): ?><table class="ap-ped"><thead><tr><th>Documento pedido</th><th>Estado</th><th>Nota interna</th><th>Quitar</th></tr></thead><tbody>
<?php foreach ($ped as $k => $it): ?><tr><td><?= e(nx_pedido_titulo($k, $it)) ?></td><td><?= sel('est[' . $k . ']', NX_PEDIDO_ESTADOS, $it['e'] ?? 'pendiente') ?></td><td><input name="nota[<?= e($k) ?>]" value="<?= e($it['n'] ?? '') ?>" aria-label="Nota"></td><td><input type="checkbox" name="quita[<?= e($k) ?>]" value="1" aria-label="Quitar"></td></tr><?php endforeach; ?>
</tbody></table><?php else: ?><p class="small">Todavía no se ha pedido ningún documento.</p><?php endif; ?>
<div class="ap-inline"><input name="nuevo_t" placeholder="Pedir otro documento (por ejemplo, avalúo reciente)" aria-label="Otro documento">
<?php if (array_diff(nx_pedidos_propuestos($p['sector'] ?? 'OTROS'), array_keys($ped))): ?><label class="check small"><input type="checkbox" name="cargar" value="1"<?= $ped ? '' : ' checked' ?>> <span>Añadir la lista propuesta para <?= e(nx_sector($p['sector'] ?? 'OTROS')) ?></span></label><?php endif; ?>
<button class="btn btn--small btn--dark">Guardar</button></div>
</form>
<form method="post" action="admin.php?p=<?= e(rawurlencode($pid)) ?>" class="ap-inline">
<?= nx_csrf_campo() ?><input type="hidden" name="accion" value="recordar"><input type="hidden" name="id" value="<?= e($pid) ?>">
<button class="btn btn--small"<?= $faltaE ? '' : ' disabled' ?>>Enviar recordatorio de lo que falta</button>
<span class="small"><?= $tits ? 'Al titular (' . e(implode(', ', array_keys($tits))) . ') y a quien lidera.' : 'El proyecto aún no tiene titular con acceso: entréguele la lista en persona o asígnele el proyecto en «Usuarios».' ?> Se recuerda solo cada 7 días mientras falte algo<?= !empty($p['recordado']) ? ' · último: ' . e(nx_fecha(substr($p['recordado'], 0, 10))) : '' ?>.</span>
</form>
</div>

<?php $modP = $p['modelo'] ?? ''; ?>
<div class="ap-box" id="sociedad">
<h2 class="ap-h">Sociedad que ejecuta el proyecto</h2>
<form method="post" action="admin.php?p=<?= e(rawurlencode($pid)) ?>#sociedad" class="ap-inline"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="entidad"><input type="hidden" name="id" value="<?= e($pid) ?>">
<?= sel('modelo', ['' => '— Sin decidir —'] + NX_REP_MODELOS, $modP) ?> <button class="btn btn--small btn--dark">Guardar</button></form>
<p class="small"><?php if ($modP === '1'): ?>Contrata, factura y paga GO2RING, S.L. (España). NDA con el titular: NDA-ES. En la Ficha y en la D6, solo el cuadro A.<?php elseif ($modP === '2'): ?>Contrata, factura y paga GO2RING, C.A. (Venezuela): firman la Ficha dos de sus tres directores y la C.A. se adhiere al Marco para esta operación. Requisitos (OP1, C3): D1 y O1 firmados, RIF vigente y aceptación expresa del titular. NDA: NDA-VE. En la D6, cuadro B.<?php elseif ($modP === '3'): ?>Las dos sociedades, cada una por los servicios que presta (cuadros A y B). Mismos requisitos de la C.A. que en el Modelo 2.<?php else: ?>Decídalo antes de preparar la Ficha. Por defecto, los negocios en Venezuela los contrata y cobra GO2RING, C.A. (Modelo 2); GO2RING, S.L. queda como titular de las marcas, el software y la protección de los intangibles.<?php endif; ?></p>
</div>

<?php [$autE, $autD] = nx_aut_estado($p); $autNom = $p['promotor'] ?? ''; $autPro = '«' . trim($p['nombre'] ?? '') . '» (' . $pid . ')'; ?>
<div class="ap-box" id="autorizacion">
<h2 class="ap-h">Autorización del titular para presentar</h2>
<?php if ($autE === 'firmada'): ?><p class="small"><span class="state state--ok">Carta de autorización (02b) firmada</span> · ya se puede pedir el Alta y hacer la Introducción (si lo demás está en regla).</p>
<?php else: ?>
<p class="small"><?= $autE === 'provisional' ? '<span class="state state--wait">Autorización provisional vigente · quedan ' . (int) $autD . ' días</span> Sirve para preparar la ficha anónima y el NDA-IN del interesado. No permite revelar la identidad del titular, pedir el Alta ni presentar.' : ($autE === 'caducada' ? '<span class="state state--off">Autorización provisional caducada</span> Hace falta la carta firmada.' : '<span class="state state--off">Sin autorización del titular</span>') ?></p>
<?php $tc = $p['titular_contacto'] ?? []; $docsT = nx_docs_firmados($p); ?>
<form method="post" action="admin.php?p=<?= e(rawurlencode($pid)) ?>#autorizacion" class="ap-sol stack" style="gap:8px">
<?= nx_csrf_campo() ?><input type="hidden" name="accion" value="titular_docs"><input type="hidden" name="id" value="<?= e($pid) ?>">
<p><b>Enviar al titular lo que debe firmar</b> <span class="small">· sin usuario en la plataforma. Se preparan en borrador, en el sistema de firma y con sus datos, <?= empty($docsT['NDA']) ? 'el Acuerdo Marco, ' : '' ?>la Ficha de encargo y la Carta 02b. Usted solo revisa las condiciones de abajo y pulsa un botón; no hay que completar nada en el sistema de firma.</span><?= $tc ? ' <span class="small">· Última preparación: ' . e($tc['nombre']) . ' · ' . e(nx_fecha(substr($tc['fecha'], 0, 10))) . '</span>' : '' ?></p>
<div class="ap-inline"><input name="nombre" placeholder="Nombre y apellidos de quien firma" aria-label="Nombre" value="<?= e($tc['nombre'] ?? '') ?>" required><input name="email" type="email" placeholder="Correo" aria-label="Correo" value="<?= e($tc['email'] ?? '') ?>" required>
<input name="empresa" placeholder="Sociedad o nombre del dueño (opcional)" aria-label="Sociedad" value="<?= e($tc['empresa'] ?? '') ?>"><input name="pais" placeholder="País (opcional)" aria-label="País" value="<?= e($tc['pais'] ?? '') ?>"></div>
<p class="small">Solo hacen falta el nombre y el correo exactos: el titular rellena él mismo su identificación (NIF/RIF, domicilio, registro, «firma como») al firmar el Marco, la Ficha y la Carta.</p>
<?php $cc = $tc['condiciones'] ?? []; $origDef = !empty($p['originador']) ? (($a['equipo'][$p['originador']]['nombre'] ?? $p['originador']) . ' (' . $p['originador'] . ')') : (($p['modelo'] ?? '') === '2' ? 'NEXBISSA (GO2RING, C.A.)' : 'NEXBISSA (GO2RING, S.L.)'); ?>
<p><b>Condiciones de la Ficha y de la Carta</b> <span class="small">· se escriben solas en el sobre; usted ya no completa nada en el sistema de firma</span></p>
<?php if (($p['modelo'] ?? '') === '2'): ?><div class="field"><label for="regul">GO2RING, C.A.: situación registral y tributaria (RIF y SENIAT) verificada el</label><input id="regul" name="regul" value="<?= e($cc['regul'] ?? '') ?>" placeholder="dd/mm/aaaa"><span class="hint">Contrata y cobra GO2RING, C.A. (Modelo 2). Hace falta para enviar; para guardar en borrador, no.</span></div>
<?php elseif (($p['modelo'] ?? '') === ''): ?><p class="small"><span class="state state--wait">Antes decida la sociedad del proyecto</span> en «Sociedad del proyecto», arriba.</p>
<?php endif; ?>
<div class="field"><label for="hon">Honorario de éxito</label><textarea id="hon" name="hon" rows="2" required><?= e($cc['hon'] ?? '2,5 % del precio de compraventa efectivamente pagado; si se estructura como empresa conjunta, 2,5 % del valor atribuido a los activos que aporta el Titular. El Titular queda informado de que NEXBISSA podrá percibir también un honorario del inversor, que constará por escrito.') ?></textarea><span class="hint">Tarifa de referencia: 2,5 % a cada parte (titular e inversor), 5 % en total, siempre solo si hay cierre. El honorario del inversor se pacta aparte, en su propia Ficha. Sin exclusividad.</span></div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:0 12px"><div class="field"><label for="nat">Tipo de operación</label><?= sel('nat', NX_NAT_OP, $cc['nat'] ?? 'activos') ?></div><div class="field"><label for="moneda">Moneda</label><input id="moneda" name="moneda" value="<?= e($cc['moneda'] ?? 'USD') ?>"></div><div class="field"><label for="orig">Originador (aportante)</label><input id="orig" name="orig" value="<?= e($cc['orig'] ?? $origDef) ?>"></div></div>
<div class="field"><label for="oport">Oportunidad (como figura en la Ficha)</label><input id="oport" name="oport" value="<?= e($cc['oport'] ?? trim(($p['nombre'] ?? '') . ' · ' . nx_sector($p['sector'] ?? 'OTROS'), ' ·')) ?>"></div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:0 12px"><div class="field"><label for="inv">Inversores autorizados (Carta)</label><input id="inv" name="inv" value="<?= e($cc['inv'] ?? 'Los que NEXBISSA le presente y el Titular acepte por escrito') ?>"></div><div class="field"><label for="plazo">Plazo de la autorización</label><input id="plazo" name="plazo" value="<?= e($cc['plazo'] ?? '6 meses desde la firma, renovables con la Ficha') ?>"></div><div class="field"><label for="ubic">Ubicación general (Carta)</label><input id="ubic" name="ubic" value="<?= e($cc['ubic'] ?? ($p['pais'] ?? '')) ?>"></div></div>
<div class="ap-inline"><?= sel('como', ['titular' => 'Firma como dueño o titular', 'representante' => 'Firma como representante (se le pide el poder)'], $tc['como'] ?? 'titular') ?><?= sel('lang', ['es' => 'Español', 'pt' => 'Português', 'en' => 'English'], $tc['lang'] ?? 'es') ?></div>
<p class="small">El titular declara sanciones y cargo público al firmar el Acuerdo Marco (cl. 16.6). NEXBISSA lo comprueba antes de la Introducción (C5).</p>
<label class="check small"><input type="checkbox" name="marco" value="1"<?= empty($docsT['NDA']) ? ' checked' : '' ?>> <span>Incluir el Acuerdo Marco (si aún no lo ha firmado)</span></label>
<label class="check small"><input type="checkbox" name="aviso" value="1" checked> <span>Enviarle un correo de aviso, en su idioma, explicando los documentos que le llegarán</span></label>
<div class="ap-inline"><button class="btn btn--small" name="modo" value="borrador">Guardar en borrador</button> <button class="btn btn--small btn--dark" name="modo" value="enviar">Preparar y enviar</button></div>
<p class="small">«Preparar y enviar»: le llega primero a usted para revisar y firmar la Ficha y la Carta (ya completas) y después al titular. En los Modelos 2 y 3 firman también dos directores de la C.A.</p>
</form>
<p class="small"><b>Carta 02b, por el medio que se pueda:</b> firma electrónica (plantilla «02b · Carta de autorización»), <a href="firma.php?doc=autorizacion&amp;id=<?= e(rawurlencode($pid)) ?>" target="_blank">en pantalla con el titular ↗</a> o <a href="imprimir.php?doc=autorizacion&amp;id=<?= e(rawurlencode($pid)) ?>" target="_blank">impresa en papel ↗</a> (subir el escaneo en Documentos como «Carta de autorización para presentar (02b)»).</p>
<details class="ap-sol"><summary><b>Autorización provisional por WhatsApp o correo</b> (válida <?= NX_AUT_PROV_DIAS ?> días)</summary>
<p class="small">Envíe al titular este texto para que lo devuelva tal cual desde su teléfono o su correo. Guarde la captura o el correo y regístrelo en Documentos como «Autorización provisional del titular» (forma: otro sistema; OP2).</p>
<?php foreach (['es' => 'Español', 'pt' => 'Português', 'en' => 'English'] as $lk => $ln): ?><p class="small"><b><?= $ln ?>:</b></p><pre class="small" style="white-space:pre-wrap"><?= e(nx_aut_prov_texto($lk, $autNom, $autPro, $p['modelo'] ?? '')) ?></pre><?php endforeach; ?>
</details>
<?php endif; ?>
</div>

<?php $parts = nx_participantes($p); $estP = ['activo' => 'Activo', 'invitado' => 'Invitado, pendiente de aceptar', 'rechazado' => 'Rechazó', 'cerrado' => 'Fuera del proyecto']; ?>
<div class="dossier" id="participantes">
<p class="dossier-head"><strong>Equipo del proyecto y retribución</strong> <span class="small">· cada persona ve según su papel; sin el documento de su forma de cobro firmado, solo la ficha anónima y su tarea</span></p>
<?php if (!$parts): ?><p class="ap-empty small">Nadie del equipo participa todavía en este proyecto.</p><?php endif; ?>
<p class="small ap-sol">Nivel de implicación: <?php foreach (NX_NIVELES as $k => $v): ?><b><?= e($v) ?></b>, <?= e(NX_NIVELES_AYUDA[$k]) ?>. <?php endforeach; ?>Quien no tiene firmado cómo cobra recibe los avisos sin identidades ni importes.</p>
<?php foreach ($parts as $c => $pt): $o = $a['equipo'][$c] ?? ['nombre' => $c, 'rol' => '']; $pp = $pt['papel'] ?? 'originador'; ?>
<form method="post" action="admin.php?p=<?= e(rawurlencode($pid)) ?>" class="ap-sol">
<?= nx_csrf_campo() ?><input type="hidden" name="accion" value="participante"><input type="hidden" name="id" value="<?= e($pid) ?>"><input type="hidden" name="codigo" value="<?= e($c) ?>">
<p><b><?= e($o['nombre']) ?></b> · <?= e($c) ?> · <?= e(NX_ROLES_EQUIPO[$o['rol']] ?? '') ?> · <span class="ap-nivel ap-nivel--<?= e(nx_nivel_de($pt)) ?>"><?= e(NX_NIVELES[nx_nivel_de($pt)]) ?></span> · <span class="state <?= ($pt['estado'] ?? '') === 'activo' && !empty($pt['doc_ok']) ? 'state--ok' : (($pt['estado'] ?? '') === 'cerrado' ? 'state--off' : 'state--wait') ?>"><?= e($estP[$pt['estado'] ?? 'activo'] ?? '') ?><?= ($pt['estado'] ?? '') === 'activo' ? (!empty($pt['doc_ok']) ? ' · acceso completo' : ' · solo ficha anónima') : '' ?></span></p>
<div class="ap-inline"><?= sel('papel', NX_PAPELES, $pp) ?><?= sel('nivel', NX_NIVELES, nx_nivel_de($pt)) ?><?= sel('cobro', NX_COBROS, $pt['cobro'] ?? 'd6') ?>
<input name="tarea" value="<?= e($pt['tarea'] ?? '') ?>" placeholder="Tarea en el proyecto" aria-label="Tarea">
<input name="doc" value="<?= e($pt['doc'] ?? '') ?>" placeholder="<?= e(NX_DOC_PAPEL[$pp] ?? 'Documento firmado') ?>" aria-label="Documento firmado">
<label class="check small"><input type="checkbox" name="doc_ok" value="1"<?= !empty($pt['doc_ok']) ? ' checked' : '' ?>> <span>Firmado: acceso completo</span></label>
<button class="btn btn--small btn--dark">Guardar</button><?php if (($pt['estado'] ?? '') !== 'cerrado'): ?> <button class="btn btn--small ap-btn-x" name="quitar" value="1">Sacar del proyecto</button><?php endif; ?></div>
</form>
<?php endforeach; ?>
<?php $libres = array_filter($a['equipo'], function ($o, $c) use ($parts) { return !empty($o['activo']) && (!isset($parts[$c]) || ($parts[$c]['estado'] ?? '') === 'cerrado'); }, ARRAY_FILTER_USE_BOTH); ?>
<?php if ($libres): ?>
<form method="post" action="admin.php?p=<?= e(rawurlencode($pid)) ?>" class="ap-sol">
<?= nx_csrf_campo() ?><input type="hidden" name="accion" value="participante"><input type="hidden" name="id" value="<?= e($pid) ?>"><input type="hidden" name="invitar" value="1">
<p><b>Sumar a alguien o pedir un especialista</b> <span class="small">· primero el equipo; si nadie tiene el área, cree a la persona externa en «Equipo y códigos» con el rol «Especialista externo» (firma NDA y O3)</span></p>
<?php $opts = []; foreach ($libres as $c => $o) $opts[$c] = $o['nombre'] . ' · ' . (NX_ROLES_EQUIPO[$o['rol']] ?? '') . (!empty($o['areas']) ? ' · ' . $o['areas'] : ''); ?>
<div class="ap-inline"><?= sel('codigo', $opts, '') ?><?= sel('papel', NX_PAPELES, 'especialista') ?><?= sel('nivel', NX_NIVELES, 'participa') ?><?= sel('cobro', NX_COBROS, 'coste') ?>
<input name="tarea" placeholder="Qué necesitamos: área, tarea, alcance y plazo" aria-label="Tarea" required>
<button class="btn btn--small btn--dark">Invitar</button></div>
<p class="small">Recibe un correo con la propuesta y la ficha anónima, y acepta o rechaza en su área privada. Al aceptar, prepare su O3 (importe fijo) o inclúyalo en la D6 (porcentaje) y marque «Firmado».</p>
</form>
<?php endif; ?>
</div>

<?php // Reparto propuesto para la D6 v1.5 (privado/area/reparto.php): no obliga, la D6 firmada decide
$rep = isset($repPost) && ($_POST['id'] ?? '') === $pid ? $repPost + ['guardado' => false] : nx_rep_de($p, $pid, $a); [$repTot, $repEnt, $repAv, $repErr] = nx_rep_revisar($rep, $p, $a); $repCu = nx_rep_cuadros($rep['modelo']);
$repBase = (float) ($rep['base'] ?? 0);
$repOpts = ['' => '— Persona —']; foreach ($a['equipo'] as $c => $o) if (!empty($o['activo'])) $repOpts[$c] = $o['nombre'] . ' · ' . nx_rep_acuerdo($o);
$repFilas = $rep['filas']; for ($k = 0; $k < 5; $k++) $repFilas[] = ['c' => '', 'f' => 'originador', 'd' => '', 'A' => '', 'B' => ''];
?>
<div class="ap-box" id="reparto">
<h2 class="ap-h">Reparto propuesto para la Hoja de reparto (D6)</h2>
<p class="small">Asigne a cada persona su función y su porcentaje. La entidad que cobra se queda lo que falta hasta el 100 %. Una función puede repartirse entre varias personas, y una persona puede tener varias filas. Hasta <?= NX_REP_MAX ?> colaboradores por cuadro. <b>Es una propuesta:</b> obliga la D6 firmada antes de revelar identidades. Los especialistas con importe fijo (O3) no van aquí: se descuentan antes como coste.</p>
<?php if (!$rep['guardado']): ?><p class="small ap-sol">Propuesta de partida calculada con el reparto de referencia (entidad <?= NX_REPARTO_REF['entidad'] ?> %, originación del proyecto <?= NX_REPARTO_REF['originador'] ?> %, del interesado <?= NX_REPARTO_REF['interesado'] ?> %, gestión y cierre <?= NX_REPARTO_REF['gestion'] ?> %) y de quién participa. Aún no está guardada.</p>
<?php else: ?><p class="small">Guardado el <?= e(nx_fecha(substr($rep['fecha'] ?? '', 0, 10))) ?>. Lo ven las personas del reparto con acceso completo al proyecto.</p><?php endif; ?>
<?php foreach ($repErr as $m): ?><p class="alert alert--stop small"><?= e($m) ?></p><?php endforeach; ?>
<?php foreach ($repAv as $m): ?><p class="alert small"><?= e($m) ?></p><?php endforeach; ?>
<?php foreach ($repCu as $q): ?>
<p class="small" style="margin-top:12px"><b>Cuadro <?= $q ?> · <?= e(nx_rep_entidad($q)) ?></b></p>
<table><thead><tr><th>Participante</th><th>Función</th><th>%</th><?php if ($repBase > 0): ?><th>Ejemplo (€)</th><?php endif; ?></tr></thead><tbody>
<tr><td><?= e(nx_rep_entidad($q)) ?> (entidad que paga)</td><td>Parte de la entidad</td><td><b><?= nx_rep_pct($repEnt[$q]) ?> %</b></td><?php if ($repBase > 0): ?><td><?= nx_rep_eur($repBase, $repEnt[$q]) ?></td><?php endif; ?></tr>
<?php foreach ($rep['filas'] as $x): if ((float) ($x[$q] ?? 0) <= 0) continue; $o = $a['equipo'][$x['c']] ?? ['nombre' => $x['c']]; ?>
<tr><td><?= e($o['nombre']) ?> · <?= e(nx_rep_acuerdo($o)) ?></td><td><?= e(NX_FUNCIONES[$x['f']] ?? $x['f']) ?><?= ($x['d'] ?? '') !== '' ? ': ' . e($x['d']) : '' ?></td><td><b><?= nx_rep_pct($x[$q]) ?> %</b></td><?php if ($repBase > 0): ?><td><?= nx_rep_eur($repBase, $x[$q]) ?></td><?php endif; ?></tr>
<?php endforeach; ?>
<tr><td><b>Total</b></td><td></td><td><b>100 %</b></td><?php if ($repBase > 0): ?><td><b><?= nx_rep_eur($repBase, 100) ?></b></td><?php endif; ?></tr>
</tbody></table>
<?php endforeach; ?>

<details class="ap-sol"<?= !$rep['guardado'] || $repErr ? ' open' : '' ?>><summary><b>Editar el reparto</b></summary>
<form method="post" action="admin.php?p=<?= e(rawurlencode($pid)) ?>#reparto" class="stack" style="gap:10px">
<?= nx_csrf_campo() ?><input type="hidden" name="accion" value="reparto"><input type="hidden" name="id" value="<?= e($pid) ?>">
<div class="fields">
<div class="field"><label for="modelo">Modelo de la Ficha</label><?= sel('modelo', NX_REP_MODELOS, $rep['modelo']) ?></div>
<div class="field"><label for="base">Base estimada (€, orientativa)</label><input id="base" name="base" inputmode="decimal" value="<?= $repBase > 0 ? e(number_format($repBase, 2, ',', '.')) : '' ?>" placeholder="Ej.: 95.000"></div>
</div>
<div class="tw"><table><thead><tr><th>Persona</th><th>Función</th><th>Detalle (opcional)</th><th>% cuadro A (S.L.)</th><th>% cuadro B (C.A.)</th></tr></thead><tbody>
<?php foreach ($repFilas as $k => $x): ?>
<tr><td><select name="f[<?= $k ?>][c]" aria-label="Persona"><?php foreach ($repOpts as $c => $n): ?><option value="<?= e($c) ?>"<?= (string) $c === (string) $x['c'] ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select></td>
<td><select name="f[<?= $k ?>][f]" aria-label="Función"><?php foreach (NX_FUNCIONES as $fk => $fn): ?><option value="<?= e($fk) ?>"<?= $fk === $x['f'] ? ' selected' : '' ?>><?= e($fn) ?></option><?php endforeach; ?></select></td>
<td><input name="f[<?= $k ?>][d]" value="<?= e($x['d'] ?? '') ?>" aria-label="Detalle" placeholder="Ej.: trae al comprador"></td>
<td><input name="f[<?= $k ?>][A]" value="<?= (float) $x['A'] > 0 ? e(nx_rep_pct($x['A'])) : '' ?>" inputmode="decimal" aria-label="% cuadro A" style="max-width:90px"></td>
<td><input name="f[<?= $k ?>][B]" value="<?= (float) $x['B'] > 0 ? e(nx_rep_pct($x['B'])) : '' ?>" inputmode="decimal" aria-label="% cuadro B" style="max-width:90px"></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<p class="small">Hay cinco filas vacías para añadir personas; al guardar aparecen otras cinco. Para quitar a alguien, deje sus porcentajes vacíos. Solo cuentan los cuadros del modelo elegido.</p>
<div class="form-actions"><button class="btn btn--dark">Guardar el reparto</button></div>
</form>
</details>
<?php if ($rep['guardado'] && $rep['filas'] && !$repErr): ?>
<details class="ap-sol"><summary><b>Datos para rellenar la D6 v1.5</b></summary>
<pre class="small" style="white-space:pre-wrap"><?= e(nx_rep_texto_d6($rep, $pid, $a)) ?></pre>
<p class="small">Colaboradores 1 a 3: firman la D6. Del 4 en adelante: cada uno firma un ejemplar idéntico con la entidad obligada (D6, cláusula 7.1). Si alguien no firma en 15 días hábiles, su parte pasa a la entidad (cláusula 7.3).</p>
</details>
<?php endif; ?>
</div>

<form class="form" method="post" action="admin.php?p=<?= e(rawurlencode($pid)) ?>">
<?= nx_csrf_campo() ?><input type="hidden" name="accion" value="filtro"><input type="hidden" name="id" value="<?= e($pid) ?>">
<fieldset><legend>Filtro interno (OP1, CB2) · en 2 días hábiles desde la Ficha</legend>
<?php if ($fil): ?><p class="small">Último: <b><?= e($fil['decision']) ?></b> el <?= e(nx_fecha($fil['fecha'])) ?> · comité: <?= e(implode(' y ', $fil['comite'])) ?> · INVSTIA: <?= e($fil['invstia']) ?> · <?= e($fil['motivo']) ?></p><?php endif; ?>
<?php if (empty(nx_docs_firmados($p)['FICHA'])): ?><p class="small">Normalmente se decide cuando la Ficha de encargo consta firmada. Puede descartar antes si el proyecto no encaja.</p><?php endif; ?>
<div class="checks">
<label class="check small"><input type="checkbox" name="chk[]" value="legalidad"> <span><b>Legalidad:</b> no es producto o servicio financiero, no capta fondos del público ni coloca valores, sin indicios de sanciones. Si busca financiación o vende participaciones: escenario complejo, Anexo C.</span></label>
<label class="check small"><input type="checkbox" name="chk[]" value="encaje"> <span><b>Encaje:</b> sector y mercados de NEXBISSA.</span></label>
<label class="check small"><input type="checkbox" name="chk[]" value="potencial"> <span><b>Potencial real:</b> el proyecto existe, el promotor tiene facultades y la operación es ejecutable.</span></label>
</div>
<?php $comite = []; foreach ($a['equipo'] as $c => $o) if (!empty($o['activo'])) $comite[$o['nombre']] = $o['nombre']; $comite = ['' => '—', 'Luis' => 'Luis (administración)'] + $comite; ?>
<div class="fields">
<div class="field"><label for="comite1">Visto bueno 1 (comité R2)</label><?= sel('comite1', $comite, $fil['comite'][0] ?? '') ?></div>
<div class="field"><label for="comite2">Visto bueno 2 (otra persona)</label><?= sel('comite2', $comite, $fil['comite'][1] ?? '') ?></div>
<div class="field"><label for="invstia">Valoración INVSTIA</label><?= sel('invstia', ['no_aplica' => 'No aplica (tamaño o complejidad)', 'pendiente' => 'Autorizada en la Ficha, pendiente', 'realizada' => 'Autorizada y realizada (resultado en el expediente)', 'no_autorizada' => 'El titular no la autorizó'], $fil['invstia'] ?? 'no_aplica') ?><span class="hint">Solo con la casilla AutorizaINVSTIA marcada en la Ficha. No es independiente ni una recomendación.</span></div>
<div class="field"><label for="decision">Decisión</label><?= sel('decision', ['' => '—', 'SIGUE' => 'SIGUE', 'DESCARTADO' => 'DESCARTADO'], $fil['decision'] ?? '') ?></div>
</div>
<div class="field"><label for="motivo_f">Motivo (queda en el historial)</label><textarea id="motivo_f" name="motivo" style="min-height:70px"></textarea></div>
</fieldset>
<div class="form-actions"><button class="btn btn--dark" type="submit">Registrar el filtro</button></div>
</form>

<form class="form" method="post" action="admin.php?p=<?= e(rawurlencode($pid)) ?>">
<?= nx_csrf_campo() ?><input type="hidden" name="accion" value="guardar_proyecto"><input type="hidden" name="id" value="<?= e($pid) ?>">
<fieldset><legend>Datos del proyecto</legend>
<div class="fields">
<?= campo_txt('nombre', 'Nombre (lo ve el cliente)', $p['nombre'], '', 'text', true) ?>
<?= campo_txt('promotor', 'Empresa promotora', $p['promotor'] ?? '') ?>
<div class="field"><label for="sector">Sector (lista de INVSTIA)</label><?= sel('sector', NX_SECTORES, $p['sector'] ?? 'OTROS') ?></div>
<?= campo_txt('pais', 'País', $p['pais'] ?? '') ?>
<?php $ops = ['' => '— sin originador —']; foreach ($a['equipo'] as $c => $o) $ops[$c] = $c . ' · ' . $o['nombre'] . (empty($o['activo']) ? ' (inactivo)' : ''); if (!empty($p['originador']) && !isset($ops[$p['originador']])) $ops[$p['originador']] = $p['originador']; ?>
<div class="field"><label for="originador">Originador (fila de la Ficha que el Pagador reconoce)</label><?= sel('originador', $ops, $p['originador'] ?? '') ?><span class="hint">Llega solo con el enlace de invitación. Cambiarlo queda en el registro.</span></div>
<?= campo_txt('responsable', 'Contacto NEXBISSA que ve el cliente', $p['responsable'] ?? '', 'Nombre y correo, p. ej. «Luis López · luis_lopez@nexbissa.com».') ?>
</div>
<div class="field"><label for="resumen">Resumen</label><textarea id="resumen" name="resumen"><?= e($p['resumen'] ?? '') ?></textarea><span class="hint">Solo lo que el cliente ya sabe o puede ver. Nada de otros participantes ni de importes que no haya autorizado.</span></div>
<div class="field"><label for="pasos">Siguientes pasos (uno por línea)</label><textarea id="pasos" name="pasos"><?= e($p['pasos'] ?? '') ?></textarea></div>
</fieldset>
<fieldset><legend>Ficha de escaparate (lo que ven los usuarios aprobados)</legend>
<?php $f5 = nx_docs_firmados($p); $prohib = nx_palabras_prohibidas(($p['titulo_anonimo'] ?? '') . ' ' . ($p['resumen_anonimo'] ?? '')); ?>
<p class="small">Solo: tipo de operación y sector, país o región, tamaño en rango, qué se busca y fase. Nunca nombres, marcas, ciudades, direcciones, cifras exactas, documentos ni palabras como rentabilidad, intereses, retorno, dividendos, garantizado o «invierta» (OP1, CB3 y CB4). Si cambia el texto después de que el titular lo apruebe, tendrá que aprobarlo de nuevo.</p>
<?php if ($prohib): ?><p class="alert alert--stop small">Lenguaje prohibido en el texto anónimo: <?= e(implode(', ', $prohib)) ?>. No se publicará hasta quitarlo.</p><?php endif; ?>
<p class="small">Aprobación del titular: <?= nx_anonimo_aprobado($p) ? 'aprobado el ' . e(nx_fecha($p['anonimo_ok']['fecha'])) : (!empty($p['anonimo_ok']) ? '<b>el texto cambió después de su aprobación</b>' : 'pendiente') ?>.</p>
<div class="fields">
<?= campo_txt('titulo_anonimo', 'Título anónimo', $p['titulo_anonimo'] ?? '', 'P. ej. «Hotel boutique en el Caribe venezolano».') ?>
<div class="field"><label for="rango">Tamaño (rango)</label><?= sel('rango', ['' => '—'] + t('rangos'), $p['rango'] ?? '') ?></div>
<div class="field"><label for="fase_escaparate">Fase</label><?= sel('fase_escaparate', ['' => '—', 'IDEA' => 'Idea', 'DESARROLLO' => 'En desarrollo', 'OPERATIVO' => 'Operativo'], $p['fase_escaparate'] ?? '') ?></div>
</div>
<div class="field"><label for="resumen_anonimo">Resumen anónimo</label><textarea id="resumen_anonimo" name="resumen_anonimo" maxlength="600"><?= e($p['resumen_anonimo'] ?? '') ?></textarea></div>
<p class="small"><b>Qué busca</b></p><div class="checks">
<?php foreach (t('participaciones') as $k => $l): ?><label class="check"><input type="checkbox" name="busca[]" value="<?= e($k) ?>"<?= in_array($k, $p['busca'] ?? [], true) ? ' checked' : '' ?>> <span><?= e($l) ?></span></label><?php endforeach; ?>
</div>
<label class="check"><input type="checkbox" name="publicar" value="1"<?= !empty($p['publicar']) ? ' checked' : '' ?>> <span>Mostrar en el escaparate <?= nx_falta_escaparate($p) ? '(no saldrá hasta completar lo que falta arriba)' : '(cumple todas las condiciones)' ?></span></label>
</fieldset>
<div class="form-actions"><button class="btn btn--dark" type="submit">Guardar datos</button></div>
</form>
<?php if (!empty($p['titulo_anonimo']) && !nx_anonimo_aprobado($p)): ?>
<form method="post" action="admin.php?p=<?= e(rawurlencode($pid)) ?>" class="ap-box stack" style="gap:8px"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="anonimo_fuera"><input type="hidden" name="id" value="<?= e($pid) ?>">
<p class="small"><b>¿El titular aprobó el texto anónimo fuera de la plataforma?</b><?= nx_q('anonimo_fuera') ?> Imprima la <a href="imprimir.php?doc=anonima&amp;id=<?= e(rawurlencode($pid)) ?>" target="_blank">ficha anónima para firmar ↗</a> o envíesela por mensaje, y registre aquí su aprobación con el documento que la acredita.</p>
<div class="ap-inline"><?= sel('medio', array_diff_key(NX_CANALES, ['web' => 1]), 'papel') ?><input name="evidencia" placeholder="Ficha anónima firmada el 20/11, original en archivo de Abigail" aria-label="Documento que lo acredita" required style="min-width:340px"><button class="btn btn--small btn--dark">Registrar la aprobación</button></div>
</form>
<?php endif; ?>

<form class="form" method="post" action="admin.php?p=<?= e(rawurlencode($pid)) ?>">
<?= nx_csrf_campo() ?><input type="hidden" name="accion" value="etapa"><input type="hidden" name="id" value="<?= e($pid) ?>">
<fieldset><legend>Etapa (la misma que project.stage de INVSTIA)</legend>
<ol class="ap-steps ap-steps--admin">
<?php foreach (NX_ETAPAS as $i => $x): $f = $i > $pos ? nx_faltan($p, $x) : []; ?>
<li class="<?= $i < $pos ? 'done' : ($i === $pos ? 'now' : '') ?>"><span><?= e($x) ?></span><?php if ($f): ?><em>Faltan: <?= e(implode(', ', $f)) ?></em><?php endif; ?></li>
<?php endforeach; ?>
</ol>
<div class="fields">
<div class="field"><label for="etapa">Pasar a</label><?= sel('etapa', array_combine(NX_ETAPAS, NX_ETAPAS), $p['etapa']) ?><span class="hint">Las etapas se pueden retroceder (si una revisión sale en rojo o se cae un papel) indicando el motivo.</span></div>
<?= campo_txt('ref', 'Documento que lo acredita', '', 'Título o enlace. Obligatorio para las etapas con condiciones a confirmar.') ?>
</div>
<div class="field"><label for="motivo">Motivo (queda en el historial)</label><textarea id="motivo" name="motivo" style="min-height:80px"></textarea></div>
<div class="stack ap-puertas">
<p class="small"><b>Condiciones a confirmar según la etapa elegida</b> (los documentos se comprueban solos):</p>
<?php foreach (NX_ETAPAS as $x): if (!NX_PUERTAS[$x]['confirmar']) continue; ?>
<details><summary><?= e($x) ?></summary><?php foreach (NX_PUERTAS[$x]['confirmar'] as $k => $c): ?>
<label class="check"><input type="checkbox" name="conf[]" value="<?= e($x . $k) ?>"> <span><?= e($c) ?></span></label>
<?php endforeach; ?></details>
<?php endforeach; ?>
</div>
</fieldset>
<div class="form-actions"><button class="btn btn--dark" type="submit">Cambiar etapa</button></div>
</form>

<div class="dossier">
<p class="dossier-head" id="documentos"><strong>Documentos del expediente</strong><?= nx_q('papel_doc') ?> <span class="small">· firmados en Zoho Sign o en papel; del papel, dónde está el original y su registro OP2</span></p>
<?php if (!empty($p['documentos'])): ?>
<table><tbody>
<?php foreach ($p['documentos'] as $n => $d): ?>
<tr><td colspan="7" class="ap-docrow">
<form method="post" action="admin.php?p=<?= e(rawurlencode($pid)) ?>" class="ap-inline" enctype="multipart/form-data">
<?= nx_csrf_campo() ?><input type="hidden" name="id" value="<?= e($pid) ?>"><input type="hidden" name="n" value="<?= (int) $n ?>">
<?= sel('tipo', NX_TIPOS_DOC, $d['tipo']) ?>
<input name="titulo" value="<?= e($d['titulo']) ?>" aria-label="Título">
<?= sel('estado', $estados, $d['estado']) ?>
<input name="fecha" type="date" value="<?= e($d['fecha']) ?>" aria-label="Fecha">
<input name="version" value="<?= e($d['version']) ?>" aria-label="Versión" size="5">
<input name="enlace" value="<?= e($d['enlace']) ?>" aria-label="Enlace https" placeholder="https://">
<?= sel('forma', NX_FORMAS, $d['forma'] ?? 'zoho') ?>
<input name="original" value="<?= e($d['original'] ?? '') ?>" aria-label="Dónde está el original" placeholder="Original en papel: dónde">
<input name="op2" value="<?= e($d['op2'] ?? '') ?>" aria-label="Registro OP2" placeholder="OP2: enlace o referencia">
<label class="check small"><input type="checkbox" name="contrapartes" value="1"<?= !empty($d['contrapartes']) ? ' checked' : '' ?>> <span>Visible a contrapartes</span></label>
<?php if (!empty($d['entregado_por'])): ?><span class="small ap-fis">Entregado en papel por <?= e(nom_orig($d['entregado_por'], $a)) ?> el <?= e(nx_fecha($d['entregado'] ?? '')) ?><?= !empty($d['acuse']) ? ' · acuse: ' . e($d['acuse']) : '' ?><?= !empty($d['nota']) ? ' · ' . e($d['nota']) : '' ?><?= ($d['estado'] ?? '') === 'recibido' ? ' · <b>pendiente de validar</b>: compruébelo y márquelo «firmado»' : '' ?></span><?php endif; ?>
<?php if (nx_es_fisico($d) && in_array($d['estado'] ?? '', ['firmado', 'recibido'], true) && empty($d['op2'])): ?><span class="small ap-vencido">Falta registrarlo en OP2<?= $d['fecha'] ? ' antes del ' . e(nx_fecha(nx_habiles($d['fecha'], 5))) : '' ?></span><?php endif; ?>
<?php if (!empty($d['escaneo'])): ?><a class="small" href="<?= e(nx_esc_url($pid, $n)) ?>" target="_blank">Ver escaneo (<?= e(nx_esc_tam($d['escaneo']['s'])) ?>) ↗</a><?php elseif (nx_esc_necesita($d)): ?><span class="small ap-vencido">Falta el escaneo</span><?php endif; ?>
<label class="small">Escaneo <input type="file" name="escaneo" accept="application/pdf,image/jpeg,image/png" aria-label="Escaneo del documento firmado"></label>
<button class="btn btn--small btn--dark" name="accion" value="doc_guardar">Guardar</button>
<button class="btn btn--small ap-btn-x" name="accion" value="doc_borrar">Quitar</button>
</form></td></tr>
<?php endforeach; ?>
</tbody></table>
<?php endif; ?>
<form method="post" action="admin.php?p=<?= e(rawurlencode($pid)) ?>" class="ap-inline ap-newdoc" enctype="multipart/form-data">
<?= nx_csrf_campo() ?><input type="hidden" name="accion" value="doc_nuevo"><input type="hidden" name="id" value="<?= e($pid) ?>">
<?= sel('tipo', NX_TIPOS_DOC, 'NDA') ?>
<input name="titulo" placeholder="Título (opcional)" aria-label="Título">
<?= sel('estado', $estados, 'pendiente') ?>
<input name="fecha" type="date" aria-label="Fecha">
<input name="version" placeholder="v1.1" aria-label="Versión" size="5">
<input name="enlace" placeholder="https:// (Zoho)" aria-label="Enlace https">
<?= sel('forma', NX_FORMAS, 'zoho') ?>
<input name="original" placeholder="Original en papel: dónde" aria-label="Dónde está el original">
<input name="op2" placeholder="OP2: enlace o referencia" aria-label="Registro OP2">
<label class="check small"><input type="checkbox" name="contrapartes" value="1"> <span>Visible a contrapartes</span></label>
<label class="small">Escaneo (obligatorio si se firmó en papel) <input type="file" name="escaneo" accept="application/pdf,image/jpeg,image/png" aria-label="Escaneo"></label>
<button class="btn btn--small btn--dark" type="submit">Añadir documento</button>
</form>
</div>

<form class="form" method="post" action="admin.php?p=<?= e(rawurlencode($pid)) ?>">
<?= nx_csrf_campo() ?><input type="hidden" name="accion" value="asignar"><input type="hidden" name="id" value="<?= e($pid) ?>">
<fieldset><legend>Promotor: quién ve todo el expediente</legend>
<?php if (!$a['usuarios']): ?><p class="small">Todavía no hay usuarios. Créelos en Administración.</p><?php endif; ?>
<div class="checks">
<?php foreach ($a['usuarios'] as $em => $us): if (($us['roles'] ?? []) === ['equipo']) continue; ?>
<label class="check"><input type="checkbox" name="usuarios[]" value="<?= e($em) ?>"<?= in_array($pid, $us['proyectos'], true) ? ' checked' : '' ?>> <span><?= e(($us['nombre'] ?: $em) . ' · ' . ($us['empresa'] ?: $em)) ?><?= empty($us['activo']) ? ' (sin acceso)' : '' ?></span></label>
<?php endforeach; ?>
</div>
</fieldset>
<div class="form-actions"><button class="btn btn--dark" type="submit">Guardar accesos</button></div>
</form>

<div class="dossier" id="interesados">
<p class="dossier-head"><strong>Interesados</strong> <span class="small">· OP1, fase C ter · respuesta en 3 días hábiles · nada identificable sin capacidad acreditada, Alta aceptada por el titular y compromiso firmado</span></p>
<?php $ints = array_filter($a['intereses'], function ($i) use ($pid) { return $i['proyecto'] === $pid; }); ?>
<details class="ap-sol"><summary class="small"><b>Registrar un interesado que no usa la plataforma</b> (en persona, por teléfono o en papel)</summary>
<form method="post" action="admin.php?p=<?= e(rawurlencode($pid)) ?>#interesados" class="stack" style="gap:8px;margin-top:10px"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="interes_fuera"><input type="hidden" name="id" value="<?= e($pid) ?>">
<?php $partners = ['' => '— no está registrado: datos abajo —']; foreach ($a['usuarios'] as $em => $us) if (in_array('partner', $us['roles'] ?? [], true)) $partners[$em] = ($us['empresa'] ?? '') . ' · ' . ($us['nombre'] ?? '') . (nx_sin_correo($em) ? ' (sin correo)' : ''); ?>
<div class="ap-inline"><?= sel('usuario', $partners, '') ?><?= sel('canal', array_diff_key(NX_CANALES, ['web' => 1]), 'presencial') ?></div>
<div class="ap-inline"><input name="nombre" placeholder="Nombre y apellidos" aria-label="Nombre"><input name="empresa" placeholder="Empresa" aria-label="Empresa"><input name="pais" placeholder="País" aria-label="País"><input name="cargo" placeholder="Cargo" aria-label="Cargo"><input name="telefono" placeholder="Teléfono" aria-label="Teléfono"></div>
<textarea name="capacidad" style="min-height:60px" placeholder="Capacidad declarada: qué hace, operaciones similares, cómo lo financiaría" aria-label="Capacidad" required></textarea>
<div class="ap-inline"><?= sel('plazo', ['' => 'Plazo'] + t('plazos'), '') ?><?= sel('volumen', ['' => 'Volumen'] + t('rangos'), '') ?><input name="evidencia" placeholder="Documento: formulario firmado en papel, original en…" aria-label="Documento que lo acredita" required style="min-width:300px"><button class="btn btn--small btn--dark">Registrar interés</button></div>
<p class="small">Sigue el mismo recorrido de abajo. Si no tiene correo, las respuestas se le dan por su canal y su compromiso se firma en papel (después, OP2).</p>
</form></details>
<?php if (!$ints): ?><p class="ap-empty small">Nadie ha enviado «Me interesa» en este proyecto todavía.</p><?php else: ?>
<?php foreach ($ints as $iid => $i): $est = nx_interes_norm($i['estado']); $r = $i['respuestas'] ?? []; ?>
<div class="ap-sol">
<p class="ap-meta"><?= e($iid) ?> · <?= e(nx_fecha($i['fecha'])) ?> · <?= e(strtoupper($i['lang'] ?? '')) ?> · originador <?= e(nom_orig($i['originador'] ?? '', $a)) ?></p>
<p><b><?= e($r['nombre'] ?? '') ?></b> · <?= e($r['cargo'] ?? '') ?> · <b><?= e($i['entidad']) ?></b> (<?= e($r['pais'] ?? '') ?>) · <?= e(nx_sin_correo($i['email']) ? 'sin correo' : $i['email']) ?><?= !empty($i['canal']) ? ' · <span class="ap-fis">' . e(NX_CANALES[$i['canal']] ?? '') . ' · ' . e($i['evidencia'] ?? '') . '</span>' : '' ?><?= !empty($r['telefono']) ? ' · ' . e($r['telefono']) : '' ?></p>
<?php if ($r): ?><p class="small"><?= ($r['decide'] ?? '') === 'mandato' ? 'Actúa con mandato de: <b>' . e($r['mandante']) . '</b>' : 'Decide él o ella' ?> · plazo: <?= e(t('plazos')[$r['plazo']] ?? '—') ?> · volumen: <?= e(t('rangos')[$r['volumen']] ?? '—') ?></p>
<p class="ap-text small"><b>Capacidad declarada:</b> <?= nl2br(e($r['capacidad'] ?? '')) ?></p><?php endif; ?>
<p><span class="state <?= $est === 'abierto' ? 'state--ok' : (nx_interes_grupo($est) === 'cerrado' ? 'state--off' : 'state--wait') ?>"><?= e(NX_INTERES_ESTADOS[$est] ?? $est) ?></span>
<?php if ($est === 'recibido'): $lim = nx_habiles($i['fecha'], 3); ?> <span class="small<?= time() > strtotime($lim) ? ' ap-vencido' : '' ?>">Responder antes del <?= e(nx_fecha($lim)) ?></span><?php endif; ?>
<?php if (!empty($i['alta'])): ?> <span class="small">Alta: <b><?= e($i['alta']['respuesta']) ?></b> el <?= e(nx_fecha($i['alta']['fecha'])) ?> (<?= e($i['alta']['por']) ?>)</span><?php endif; ?></p>
<?php if (!empty($i['resumen_alta'])): ?><p class="small">Resumen anónimo que ve el titular: «<?= e($i['resumen_alta']) ?>»</p><?php endif; ?>
<?php if (!in_array($est, ['no_sigue', 'alta_rechazada', 'cerrado'], true)): ?>
<form method="post" action="admin.php?p=<?= e(rawurlencode($pid)) ?>" class="stack" style="gap:8px">
<?= nx_csrf_campo() ?><input type="hidden" name="accion" value="interes"><input type="hidden" name="iid" value="<?= e($iid) ?>">
<?php if ($est === 'recibido'): ?>
<p class="small">CT2 · Se descarta a quien no conteste las cinco preguntas, no se identifique o no acredite actuar por sí o con mandato. NO SIGUE no da más motivos. Si el interesado también va a pagar honorario (tarifa de referencia por tipo de operación), prepare su Ficha de encargo (plantilla …58802, «firma como interesado») antes de la Introducción.</p>
<input name="nota" placeholder="Para SIGUE: qué prueba de capacidad le pide" aria-label="Prueba de capacidad que se pide">
<label class="check small"><input type="checkbox" name="correo" value="1" checked> <span>Enviar el correo de respuesta al interesado (texto del documento 24, en su idioma)</span></label>
<div class="ap-inline"><button class="btn btn--small btn--dark" name="estado" value="sigue">SIGUE</button> <button class="btn btn--small ap-btn-x" name="estado" value="no_sigue">NO SIGUE</button></div>
<?php elseif ($est === 'sigue'): ?>
<input name="nota" placeholder="Prueba de capacidad recibida (CT3)" aria-label="Prueba recibida">
<div class="ap-inline"><button class="btn btn--small btn--dark" name="estado" value="capacidad_ok">Capacidad acreditada</button> <button class="btn btn--small ap-btn-x" name="estado" value="cerrado">Cerrar</button></div>
<?php elseif ($est === 'capacidad_ok'): ?>
<textarea name="nota" style="min-height:70px" placeholder="Resumen anónimo para el titular: tipo de empresa, país, capacidad. Sin nombres." aria-label="Resumen anónimo"></textarea>
<p class="small">El titular lo verá en su expediente y responderá ACEPTADA o RECHAZADA (Acta parte 1, plantilla 03b). Se le avisa por correo.</p>
<div class="ap-inline"><button class="btn btn--small btn--dark" name="estado" value="alta_pedida">Pedir el Alta al titular</button> <button class="btn btn--small ap-btn-x" name="estado" value="cerrado">Cerrar</button></div>
<?php elseif ($est === 'alta_pedida'): ?>
<p class="small">Esperando la respuesta del titular en su expediente. Si respondió fuera de la web, regístrelo aquí con el documento.</p>
<input name="nota" placeholder="Documento: Acta parte 1 firmada / correo" aria-label="Documento">
<div class="ap-inline"><button class="btn btn--small btn--dark" name="estado" value="alta_aceptada">Registrar ACEPTADA</button> <button class="btn btn--small ap-btn-x" name="estado" value="alta_rechazada">Registrar RECHAZADA</button></div>
<?php elseif ($est === 'alta_aceptada'): ?>
<?= nx_zs_linea_interes($i) ?>
<p class="small">La identidad del titular solo se revela cuando conste <b>firmado por todos en Zoho</b> su Acuerdo Marco o NDA-IN y, si también paga, su Ficha de encargo de este proyecto. La web lo comprueba al pulsar el botón.</p>
<div class="ap-inline"><button class="btn btn--small" name="accion" value="interes_borradores" formnovalidate>Preparar en borrador su NDA-IN</button> <button class="btn btn--small" name="accion" value="interes_borradores_ficha" formnovalidate>NDA-IN + su Ficha de encargo (si paga)</button></div>
<div class="ap-inline small"><span>¿El interesado también paga honorario?</span> <label class="check"><input type="radio" name="paga" value="0"> <span>No</span></label> <label class="check"><input type="radio" name="paga" value="1"> <span>Sí</span></label></div>
<label class="check small"><input type="checkbox" name="chk[]" value="verificaciones"> <span>Verificaciones C5 hechas y anotadas: identidad y poderes, titulares reales, sanciones, exposición pública y, si procede, origen de los fondos.</span></label>
<label class="check small"><input type="checkbox" name="chk[]" value="reparto"> <span>Si hay colaboradores, la Hoja de reparto (D6) está firmada; si no los hay, márquelo igualmente.</span></label>
<label class="check small"><input type="checkbox" name="chk[]" value="dobles"> <span>Si paga: las dos partes han aceptado por escrito el doble cobro (Acuerdo Marco, cl. 3.4). Su Ficha de encargo la comprueba la web en Zoho.</span></label>
<input name="nota" placeholder="Acta parte 2 (Introducción) · documento" aria-label="Acta parte 2">
<details class="small"><summary>Se firmó fuera de Zoho (papel u otro sistema)</summary><input name="fuera_op2" maxlength="200" placeholder="Referencia OP2 y dónde está el original" aria-label="Referencia OP2"></details>
<div class="ap-inline"><button class="btn btn--small btn--dark" name="estado" value="abierto">Hacer la Introducción y abrir el expediente</button> <button class="btn btn--small ap-btn-x" name="estado" value="cerrado">Cerrar</button></div>
<?php elseif ($est === 'abierto'): ?>
<div class="ap-inline"><input name="nota" placeholder="Motivo" aria-label="Motivo"><button class="btn btn--small ap-btn-x" name="estado" value="cerrado">Retirar acceso</button></div>
<?php endif; ?>
</form>
<?php endif; ?>
</div>
<?php endforeach; ?>
<?php endif; ?>
</div>

<?php $K = nx_op_calculo($p); $O = $K['op']; $M = $O['moneda']; $intro = nx_introducciones($pid, $a); $partsOp = nx_participantes($p);
$sug = $O['reparto'];
if (!$sug) { $ref = NX_REPARTO_REF; $sug = ['entidad' => $ref['entidad']]; $og = array_keys(array_filter($partsOp, function ($x) { return ($x['papel'] ?? '') === 'originador' && ($x['estado'] ?? '') !== 'cerrado'; }));
  $io = []; foreach ($a['intereses'] as $i) if ($i['proyecto'] === $pid && !empty($i['originador']) && nx_interes_norm($i['estado']) === 'abierto') $io[$i['originador']] = 1; $io = array_keys($io);
  $gs = array_keys(array_filter($partsOp, function ($x) { return in_array($x['papel'] ?? '', ['responsable', 'especialista'], true) && ($x['estado'] ?? '') === 'activo' && ($x['cobro'] ?? '') === 'd6'; }));
  foreach ([[$og, $ref['originador']], [$io, $ref['interesado']], [$gs, $ref['gestion']]] as $g) { if (!$g[0]) { $sug['entidad'] += $g[1]; continue; } foreach ($g[0] as $c) $sug[$c] = ($sug[$c] ?? 0) + round($g[1] / count($g[0]), 2); } } ?>
<div class="dossier" id="operacion">
<p class="dossier-head"><strong>Operación, cierre y cobro</strong><?= nx_q('operacion') ?> <span class="small">· después de la Introducción · importes sin IVA</span></p>
<div class="stack" style="gap:12px;padding:14px 20px">
<?php if ($intro): ?><p class="small">Introducciones: <?php foreach ($intro as $iid => $x): ?><b><?= e($x['entidad']) ?></b> el <?= e(nx_fecha($x['fecha'])) ?> (protección hasta el <?= e(nx_fecha(nx_mas_meses($x['fecha'], NX_PROTECCION_MESES))) ?>) · <?php endforeach; ?></p><?php else: ?><p class="small">Todavía no hay ninguna Introducción hecha. Puede preparar los honorarios de la Ficha desde ya.</p><?php endif; ?>
<div class="ap-op-res"><div><span>Estado</span><b><?= e(NX_OP_ESTADOS[$O['estado']] ?? 'Sin empezar') ?></b></div><div><span>Honorario previsto</span><b><?= e(nx_dinero($K['esperado'], $M)) ?></b></div><div><span>Cobrado</span><b><?= e(nx_dinero($K['cobrado'], $M)) ?></b></div><div><span>Pendiente de cobro</span><b><?= e(nx_dinero($K['pendiente'], $M)) ?></b></div><div><span>Costes aprobados</span><b><?= e(nx_dinero($K['costes'], $M)) ?></b></div></div>
<form method="post" action="admin.php?p=<?= e(rawurlencode($pid)) ?>#operacion" class="ap-inline ap-newdoc"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="op_datos"><input type="hidden" name="id" value="<?= e($pid) ?>">
<?= sel('estado', NX_OP_ESTADOS, $O['estado'] ?: 'negociacion') ?><input type="date" name="fecha_cierre" value="<?= e($O['fecha_cierre']) ?>" aria-label="Fecha de cierre" title="Fecha de cierre"><input name="valor" value="<?= e($O['valor']) ?>" placeholder="Valor de la operación" aria-label="Valor" size="12"><?= sel('moneda', ['EUR' => 'EUR', 'USD' => 'USD', 'BRL' => 'BRL'], $O['moneda']) ?><?= sel('entidad', ['GO2RING, S.L.' => 'Cobra GO2RING, S.L.', 'GO2RING, C.A.' => 'Cobra GO2RING, C.A.', 'Ambas (Modelo 3)' => 'Ambas (Modelo 3)'], $O['entidad']) ?>
<input name="descripcion" value="<?= e($O['descripcion']) ?>" placeholder="Qué se firmó: tipo de operación, partes, tramos" aria-label="Descripción" style="min-width:280px"><button class="btn btn--small btn--dark">Guardar</button></form>

<p class="small"><b>Honorarios según cada Ficha de encargo</b> (quién paga, cuánto y cuándo)</p>
<?php if ($O['honorarios']): ?><table><tbody><?php foreach ($O['honorarios'] as $n => $h): ?><tr><td><?= e($h['parte']) ?></td><td class="small"><?= e($h['concepto']) ?></td><td><b><?= e(nx_dinero($h['importe'], $M)) ?></b></td><td class="small"><?= $h['vence'] ? 'vence ' . e(nx_fecha($h['vence'])) : '' ?></td><td><form method="post" action="admin.php?p=<?= e(rawurlencode($pid)) ?>#operacion"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="op_quitar"><input type="hidden" name="id" value="<?= e($pid) ?>"><input type="hidden" name="tipo" value="honorarios"><input type="hidden" name="n" value="<?= $n ?>"><button class="btn btn--small ap-btn-x">Quitar</button></form></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
<form method="post" action="admin.php?p=<?= e(rawurlencode($pid)) ?>#operacion" class="ap-inline ap-newdoc"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="op_honorario"><input type="hidden" name="id" value="<?= e($pid) ?>"><input name="parte" placeholder="Parte que paga (titular, interesado)" aria-label="Parte"><input name="concepto" placeholder="Concepto: 2,5 % de 2 M€, tramo 1…" aria-label="Concepto" style="min-width:220px"><input name="importe" placeholder="Importe" size="10" aria-label="Importe"><input type="date" name="vence" aria-label="Vence" title="Vence"><button class="btn btn--small btn--dark">Añadir honorario</button></form>

<p class="small"><b>Cobros conciliados</b> (abonados en la cuenta de la entidad, sin IVA)</p>
<?php if ($O['cobros']): ?><table><tbody><?php foreach ($O['cobros'] as $n => $c): ?><tr><td><?= e(nx_fecha($c['fecha'])) ?></td><td><?= e($c['parte']) ?></td><td><b><?= e(nx_dinero($c['importe'], $M)) ?></b></td><td class="small">Factura <?= e($c['factura'] ?: '—') ?></td><td><form method="post" action="admin.php?p=<?= e(rawurlencode($pid)) ?>#operacion"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="op_quitar"><input type="hidden" name="id" value="<?= e($pid) ?>"><input type="hidden" name="tipo" value="cobros"><input type="hidden" name="n" value="<?= $n ?>"><button class="btn btn--small ap-btn-x">Quitar</button></form></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
<form method="post" action="admin.php?p=<?= e(rawurlencode($pid)) ?>#operacion" class="ap-inline ap-newdoc"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="op_cobro"><input type="hidden" name="id" value="<?= e($pid) ?>"><input type="date" name="fecha" aria-label="Fecha del cobro" title="Fecha del cobro"><input name="parte" placeholder="Quién pagó" aria-label="Quién pagó"><input name="importe" placeholder="Importe sin IVA" size="12" aria-label="Importe"><input name="factura" placeholder="N.º de factura" size="10" aria-label="Factura"><button class="btn btn--small btn--dark">Registrar cobro</button></form>

<p class="small"><b>Costes aprobados</b> que se descuentan antes del reparto (D6, cl. 3.2), p. ej. una O3 de importe fijo</p>
<?php if ($O['costes']): ?><table><tbody><?php foreach ($O['costes'] as $n => $c): ?><tr><td><?= e($c['concepto']) ?></td><td><b><?= e(nx_dinero($c['importe'], $M)) ?></b></td><td class="small"><?= e($c['doc']) ?></td><td><form method="post" action="admin.php?p=<?= e(rawurlencode($pid)) ?>#operacion"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="op_quitar"><input type="hidden" name="id" value="<?= e($pid) ?>"><input type="hidden" name="tipo" value="costes"><input type="hidden" name="n" value="<?= $n ?>"><button class="btn btn--small ap-btn-x">Quitar</button></form></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
<form method="post" action="admin.php?p=<?= e(rawurlencode($pid)) ?>#operacion" class="ap-inline ap-newdoc"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="op_coste"><input type="hidden" name="id" value="<?= e($pid) ?>"><input name="concepto" placeholder="Concepto" aria-label="Concepto"><input name="importe" placeholder="Importe" size="10" aria-label="Importe"><input name="doc" placeholder="Documento: O3 n.º…" aria-label="Documento"><button class="btn btn--small btn--dark">Añadir coste</button></form>

<p class="small"><b>Reparto de la Hoja de reparto (D6) firmada</b><?= $O['reparto'] ? '' : ' · propuesta de partida según el reparto de referencia: ajústela a la D6 firmada' ?></p>
<form method="post" action="admin.php?p=<?= e(rawurlencode($pid)) ?>#operacion" class="stack" style="gap:6px"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="op_reparto"><input type="hidden" name="id" value="<?= e($pid) ?>">
<div class="ap-inline"><label class="small">GO2RING (entidad) <input name="pct[entidad]" value="<?= e($sug['entidad'] ?? '') ?>" size="5"> %</label>
<?php foreach ($partsOp as $c => $pt): if (in_array($pt['estado'] ?? '', ['cerrado', 'rechazado'], true)) continue; ?><label class="small"><?= e(($a['equipo'][$c]['nombre'] ?? $c) . ' · ' . (NX_PAPELES[$pt['papel'] ?? ''] ?? '')) ?> <input name="pct[<?= e($c) ?>]" value="<?= e($sug[$c] ?? '') ?>" size="5"> %</label><?php endforeach; ?>
<?php foreach (array_diff(array_keys($sug), array_merge(['entidad'], array_keys($partsOp))) as $c): ?><label class="small"><?= e($a['equipo'][$c]['nombre'] ?? $c) ?> · originador del interesado <input name="pct[<?= e($c) ?>]" value="<?= e($sug[$c]) ?>" size="5"> %</label><?php endforeach; ?></div>
<div class="ap-inline"><label class="check small"><input type="checkbox" name="d6_ok" value="1"> <span>Son los porcentajes de la D6 firmada (suman 100).</span></label><button class="btn btn--small btn--dark">Guardar reparto</button></div></form>

<?php if ($K['porCobro'] && $O['reparto']): ?>
<p class="small"><b>Liquidación a cada persona</b> (se paga en 10 días hábiles desde su factura · pulse para marcar pagado)</p>
<table><thead><tr><th>Cobro</th><th>Base</th><?php foreach ($O['reparto'] as $k => $v): ?><th><?= e($k === 'entidad' ? 'Entidad' : ($a['equipo'][$k]['nombre'] ?? $k)) ?> · <?= e($v) ?> %</th><?php endforeach; ?></tr></thead><tbody>
<?php foreach ($K['porCobro'] as $cid => $x): ?><tr><td class="small"><?= e(nx_fecha($x['cobro']['fecha'])) ?> · <?= e(nx_dinero($x['cobro']['importe'], $M)) ?><?= $x['deducido'] > 0 ? '<br>− costes ' . e(nx_dinero($x['deducido'], $M)) : '' ?></td><td><?= e(nx_dinero($x['base'], $M)) ?></td>
<?php foreach ($x['lineas'] as $k => $v): ?><td><?= e(nx_dinero($v, $M)) ?><?php if ($k !== 'entidad' && $v > 0): $pg = $O['liquidado'][$cid][$k] ?? ''; ?><form method="post" action="admin.php?p=<?= e(rawurlencode($pid)) ?>#operacion"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="op_liquidar"><input type="hidden" name="id" value="<?= e($pid) ?>"><input type="hidden" name="cid" value="<?= e($cid) ?>"><input type="hidden" name="cod" value="<?= e($k) ?>"><button class="btn btn--small <?= $pg ? '' : 'btn--dark' ?>"><?= $pg ? 'Pagado ' . e(nx_fecha($pg)) : 'Marcar pagado' ?></button></form><?php endif; ?></td><?php endforeach; ?></tr><?php endforeach; ?>
</tbody></table>
<?php endif; ?>
</div>
</div>

<div class="dossier">
<p class="dossier-head"><strong>Historial de etapas</strong></p>
<table><thead><tr><th>Fecha</th><th>Cambio</th><th>Motivo</th><th>Acredita</th><th>Por</th></tr></thead><tbody>
<?php foreach (array_reverse($p['historial'] ?? []) as $h): ?>
<tr><td><?= e(nx_fecha($h['fecha'])) ?></td><td><?= e(($h['de'] ? $h['de'] . ' → ' : '') . $h['a']) ?></td><td><?= e($h['motivo']) ?></td><td><?= e($h['ref'] ?? '') ?></td><td><?= e($h['por'] ?? '') ?></td></tr>
<?php endforeach; ?>
</tbody></table>
</div>

<?php else:
$editU = ($uid !== '' && isset($a['usuarios'][$uid])) ? $a['usuarios'][$uid] + ['email' => $uid] : ['email' => '', 'nombre' => '', 'empresa' => '', 'lang' => 'es', 'activo' => true, 'proyectos' => []];
?>
<div class="stack" style="gap:8px"><p class="eyebrow">Solo administradores</p><h1 class="h-section">Administración</h1>
<p class="ap-inline"><a class="btn btn--small" href="admin.php?refrescar=1" data-keep-hash>↻ Actualizar</a> <span class="small">· recarga la página con los últimos cambios y comprueba las firmas en Zoho</span></p></div>

<?php $pf = nx_pendientes_fisico($a); $fuera = array_filter($a['usuarios'], function ($us, $em) { return nx_fuera_plataforma($us, $em); }, ARRAY_FILTER_USE_BOTH); ?>
<div class="dossier" id="fisico">
<p class="dossier-head"><strong>Papel y en persona</strong><?= nx_q('fisico') ?> <span class="small">· lo que falta para que lo firmado en papel o hablado en persona quede en la plataforma</span></p>
<div class="ap-inline ap-newdoc"><a class="btn btn--small btn--dark" href="alta-presencial.php">Registrar un alta presencial</a> <a class="btn btn--small" href="imprimir.php?doc=alta" target="_blank">Formulario de alta en blanco ↗</a> <a class="btn btn--small" href="imprimir.php?doc=alta&amp;puerta=valorar" target="_blank">Formulario de interesado en blanco ↗</a></div>
<?php if (!$pf): ?><p class="ap-empty small">No hay nada en papel pendiente de registrar.</p><?php else: ?>
<table><thead><tr><th>Expediente</th><th>Pendiente</th><th>Plazo</th></tr></thead><tbody>
<?php foreach ($pf as $x): ?><tr><td><?= $x[0] ? '<a href="admin.php?p=' . e(rawurlencode($x[0])) . '#' . e($x[3]) . '">' . e($x[0]) . '</a>' : '<a href="#solicitudes">Solicitudes</a>' ?></td><td><?= e($x[1]) ?></td><td class="small"><?= $x[2] ? e(nx_fecha($x[2])) . ($x[2] < date('Y-m-d') ? ' <span class="ap-vencido">vencido</span>' : '') : '' ?></td></tr><?php endforeach; ?>
</tbody></table><?php endif; ?>
<?php if ($fuera): ?>
<p class="dossier-head"><strong>Personas gestionadas fuera de la plataforma</strong> <span class="small">· se les comunica todo por su canal; cuando tengan correo, pase a digital</span></p>
<table><tbody>
<?php foreach ($fuera as $em => $us): ?><tr><td><b><?= e($us['nombre'] ?? '') ?></b> · <?= e($us['empresa'] ?? '') ?><br><span class="small"><?= e(NX_CANALES[$us['canal'] ?? ''] ?? '') ?><?= !empty($us['telefono']) ? ' · ' . e($us['telefono']) : '' ?> · <?= e(nx_sin_correo($em) ? 'sin correo' : $em) ?> · <?= e(implode(', ', $us['proyectos'] ?? []) ?: implode(', ', $us['roles'] ?? [])) ?></span></td>
<td><form method="post" action="admin.php" class="ap-inline"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="pasar_digital"><input type="hidden" name="email" value="<?= e($em) ?>"><?php if (nx_sin_correo($em)): ?><input name="nuevo" type="email" placeholder="Su correo" aria-label="Correo" required><?php endif; ?><button class="btn btn--small btn--dark">Dar acceso digital</button></form></td></tr><?php endforeach; ?>
</tbody></table><?php endif; ?>
</div>

<?php $pl = nx_plazos($a); $ci = nx_copias_info(); ?>
<div class="dossier" id="plazos">
<p class="dossier-head"><strong>Plazos y cobros</strong><?= nx_q('plazos') ?> <span class="small">· fin de protecciones, Fichas que caducan, honorarios vencidos y pagos al equipo</span></p>
<?php if (!$pl): ?><p class="ap-empty small">No hay plazos próximos ni pagos pendientes.</p><?php else: ?><table><thead><tr><th>Expediente</th><th>Qué</th><th>Fecha</th></tr></thead><tbody>
<?php foreach ($pl as $x): ?><tr><td><a href="admin.php?p=<?= e(rawurlencode($x[0])) ?>#operacion"><?= e($x[0]) ?></a></td><td><?= e($x[1]) ?></td><td class="small"><?= e(nx_fecha($x[2])) ?><?= $x[3] === 'vencido' ? ' <span class="ap-vencido">vencido</span>' : '' ?></td></tr><?php endforeach; ?>
</tbody></table><?php endif; ?>
<p class="dossier-head"><strong>Copias de seguridad</strong></p>
<div class="stack" style="gap:8px;padding:14px 20px"><p class="small">Se hace una copia automática al día en el servidor (se guardan las 30 últimas). Última: <b><?= $ci['ultima'] ? e(nx_fecha($ci['ultima'])) : '—' ?></b> · <?= (int) $ci['n'] ?> copia(s) · <?= e(number_format($ci['bytes'] / 1024, 0, ',', '.')) ?> KB. Descargue una copia completa cada semana y guárdela fuera del servidor, en un lugar de acceso restringido: contiene datos personales.</p>
<p><a class="btn btn--small btn--dark" href="admin.php?copia=descargar">Descargar copia completa</a><?php $escT = nx_esc_tamano_total(); if ($escT > 0 && class_exists('ZipArchive')): ?> <a class="btn btn--small" href="admin.php?copia=escaneos">Descargar escaneos (<?= e(nx_esc_tam($escT)) ?>)</a><?php endif; ?></p><?php if ($escT > 0): ?><p class="small">Los escaneos de lo firmado en papel no entran en la copia diaria por su tamaño: descárguelos aparte con la copia semanal.</p><?php endif; ?></div>
</div>

<?php $dmC = nx_demo_cfg(); $dmA = nx_demo_activo(); $dmK = nx_tiene_clave(NX_DEMO_EMAIL); ?>
<div class="dossier" id="demo">
<p class="dossier-head"><strong>Usuario de demostración</strong> <span class="small">· para enseñar cómo trabaja NEXBISSA sin dar acceso al sistema</span></p>
<div class="stack" style="gap:10px;padding:14px 20px">
<p class="small">Entra con <b><?= e(NX_DEMO_EMAIL) ?></b> y la clave que usted ponga aquí. Solo ve una presentación de solo lectura con el proyecto de demostración y el recorrido explicado (qué documento, para qué, cuándo se genera y cómo llega), sin documentos, sin plantillas y sin el sistema de firma. Antes de verla acepta un compromiso de confidencialidad, en cada sesión. Estado: <b><?= $dmA ? 'ACTIVO' : 'desactivado' ?></b><?= $dmK ? '' : ' · sin clave' ?><?= $dmC['hasta'] ? (strtotime($dmC['hasta']) > time() ? ' · válido hasta el ' . e((new DateTime($dmC['hasta']))->setTimezone(new DateTimeZone('Europe/Madrid'))->format('d/m/Y H:i')) : ' · <b>CADUCADO</b>') : '' ?><?= $dmC['actualizado'] ? ' · cambiado el ' . e(nx_fecha($dmC['actualizado'])) : '' ?>. Consejo: cambie la clave después de cada presentación o desactívelo hasta la siguiente. <a href="demo.php">Ver la presentación (vista previa)</a></p>
<form method="post" class="stack" style="gap:8px"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="demo_guardar">
<div class="ap-inline"><label class="small" for="demo_proyecto">Proyecto que se muestra</label><select id="demo_proyecto" name="demo_proyecto"><?php foreach ($a['proyectos'] as $pidX => $pX): if (!nx_demo_es_proyecto_demo($pidX)) continue; ?><option value="<?= e($pidX) ?>"<?= ($dmC['proyecto'] ?: '') === $pidX || (!$dmC['proyecto'] && stripos($pX['nombre'] ?? '', 'DEMOSTRACI') === 0) ? ' selected' : '' ?>><?= e($pidX . ' · ' . ($pX['nombre'] ?? '')) ?></option><?php endforeach; ?></select></div>
<div class="ap-inline"><input type="password" name="demo_clave" autocomplete="new-password" placeholder="Nueva clave (vacío = no cambiarla)" aria-label="Nueva clave"><input type="password" name="demo_clave2" autocomplete="new-password" placeholder="Repita la clave" aria-label="Repita la clave"></div>
<div class="ap-inline"><label class="small" for="demo_hasta">Válido hasta (hora de Madrid)</label><input type="datetime-local" id="demo_hasta" name="demo_hasta" value="<?= $dmC['hasta'] ? e((new DateTime($dmC['hasta']))->setTimezone(new DateTimeZone('Europe/Madrid'))->format('Y-m-d\TH:i')) : e(nx_demo_ahora('Y-m-d') . 'T21:00') ?>"></div>
<p class="small">Pasada esa hora el acceso se apaga solo. Cada entrada le llega por correo, solo puede haber una sesión abierta a la vez (si entra otro dispositivo, el anterior se cierra) y la pantalla lleva marca de agua con fecha y hora.</p>
<label class="check small"><input type="checkbox" name="demo_activo" value="1"<?= $dmA ? ' checked' : '' ?>> <span>Activo (desmarcar corta el acceso al instante)</span></label>
<div><button class="btn btn--dark btn--small">Guardar</button></div></form>
<p class="small">Use solo el proyecto «DEMOSTRACIÓN», con datos ficticios: nunca un proyecto real.</p>
</div></div>

<div class="dossier" id="solicitudes">
<p class="dossier-head"><strong>Solicitudes de registro pendientes</strong> <span class="small">· nadie tiene acceso hasta que usted aprueba</span></p>
<?php $pend = array_filter($a['solicitudes'], function ($s) { return $s['estado'] === 'pendiente'; }); ?>
<?php if (!$pend): ?><p class="ap-empty small">No hay solicitudes pendientes.</p><?php endif; ?>
<?php foreach ($pend as $sid => $sol): $d = $sol['datos']; ?>
<div class="ap-sol">
<p class="ap-meta"><?= e($sid) ?> · <?= e(nx_fecha($sol['fecha'])) ?> · <?= $sol['puerta'] === 'presentar' ? 'PRESENTAR UN PROYECTO' : 'VALORAR PROYECTOS (INTERESADO)' ?> · <?= e(strtoupper($sol['lang'])) ?></p>
<?php if (!empty($sol['presencial'])): $pr = $sol['presencial']; ?><p class="ap-fis small"><b>Alta <?= e(strtolower(NX_CANALES[$pr['canal']] ?? '')) ?></b> · <?= e($pr['lugar']) ?> · <?= e(nx_fecha($pr['fecha'])) ?> · registrada por <?= e($pr['por_codigo'] ? nom_orig($pr['por_codigo'], $a) : 'Administración') ?> · consentimiento <?= e($pr['consentimiento']) ?> · original: <?= e($pr['original'] ?: '—') ?> · <?= $pr['sin_correo'] ? '<b>sin correo</b>' . (!empty($d['telefono']) ? ' · tel. ' . e($d['telefono']) : '') : 'acceso digital: ' . e($pr['acceso']) ?><?= $pr['notas'] ? '<br>Notas: ' . e($pr['notas']) : '' ?> · <a href="imprimir.php?doc=alta&amp;sid=<?= e($sid) ?>" target="_blank">Formulario relleno ↗</a><?= !empty($pr['firma']) ? ' · <a href="firma.php?ver=' . e($pr['firma']) . '" target="_blank">firmado en pantalla ↗</a>' : ((($pr['modo'] ?? '') === 'pantalla') ? ' · <b>falta la firma en pantalla</b> · <a href="firma.php?doc=alta&amp;sid=' . e($sid) . '" target="_blank">Firmar en pantalla ↗</a>' : '') ?></p><?php endif; ?>
<p><b><?= e($d['nombre'] . ' ' . $d['apellidos']) ?></b> · <?= e($d['cargo']) ?> · <?= e(nx_sin_correo($d['email']) ? 'sin correo' : $d['email']) ?><br>
Originador: <b><?= e(nom_orig($d['originador'] ?? '', $a)) ?></b><br>
<?= e($d['entidad']) ?> (<?= e($d['pais_entidad']) ?>)<?= $d['web'] ? ' · ' . e($d['web']) : '' ?> · <b><?= e(t('perfiles')[$d['perfil']] ?? $d['perfil']) ?></b><?= $d['perfil'] === 'intermediario' ? ' · mandato escrito: ' . e($d['mandato'] ?: '—') : '' ?></p>
<?php if ($sol['puerta'] === 'presentar'): ?>
<p class="small"><b><?= e(NX_SECTORES[$d['sector']] ?? '') ?></b> · <?= e($d['pais_proyecto']) ?><?= $d['rango'] ? ' · ' . e(t('rangos')[$d['rango']]) : '' ?> · busca: <?= e(implode(', ', array_map(function ($k) { return t('participaciones')[$k]; }, $d['busca']))) ?></p>
<p class="ap-text small"><?= nl2br(e($d['descripcion'])) ?></p>
<?php else: ?>
<p class="small">Sectores: <?= e(implode(', ', array_map(function ($k) { return NX_SECTORES[$k]; }, $d['sectores']))) ?> · países: <?= e($d['paises'] ?: '—') ?> · tamaños: <?= e(implode(', ', array_map(function ($k) { return t('rangos')[$k]; }, $d['rangos'])) ?: '—') ?> · participación: <?= e(implode(', ', array_map(function ($k) { return t('participaciones')[$k]; }, $d['participaciones']))) ?></p>
<?php endif; ?>
<form method="post" action="admin.php" class="stack" style="gap:8px">
<?= nx_csrf_campo() ?><input type="hidden" name="sid" value="<?= e($sid) ?>">
<label class="check small"><input type="checkbox" name="filtro[]" value="sanciones"> <span>Revisadas las listas de sanciones (OFAC, UE, ONU) para la persona y la entidad, sin coincidencias.</span></label>
<label class="check small"><input type="checkbox" name="filtro[]" value="publico"> <span>No es una entidad estatal ni un cargo público, o se ha revisado y es aceptable.</span></label>
<?php if ($d['perfil'] === 'intermediario'): ?><label class="check small"><input type="checkbox" name="filtro[]" value="mandato"> <span>Hemos recibido el mandato escrito del titular del proyecto.</span></label><?php endif; ?>
<div class="ap-inline"><input name="motivo" placeholder="Motivo (si rechaza)" aria-label="Motivo">
<button class="btn btn--small btn--dark" name="accion" value="solicitud_aprobar">Aprobar<?= $sol['puerta'] === 'presentar' ? ' y crear expediente' : ' como interesado' ?></button>
<button class="btn btn--small ap-btn-x" name="accion" value="solicitud_rechazar">Rechazar</button></div>
</form>
</div>
<?php endforeach; ?>
</div>

<div class="dossier" id="invitaciones">
<p class="dossier-head"><strong>Invitaciones y altas exprés</strong> <span class="small">· pendientes y de los últimos 30 días; las de titulares e interesados se hacen desde cada proyecto</span></p>
<?= inv_bloque($a, null) ?>
</div>

<div class="dossier" id="equipo">
<p class="dossier-head"><strong>Equipo y códigos de invitación</strong><?= nx_q('alta_equipo') ?> <span class="small">· registro R2 · cada enlace deja constancia de quién trajo el proyecto o al interesado</span></p>
<form method="post" action="admin.php#equipo" class="ap-inline"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="zoho_sync"><button class="btn btn--small">Comprobar firmas con Zoho</button> <span class="small">· el estado de los acuerdos y de los documentos sale del sistema de firma; se comprueba solo cada 30 minutos<?= !empty($nxSync['error']) ? ' · <b>' . e($nxSync['error']) . '</b>' : '' ?></span></form>
<?php if ($a['equipo']): $base = nx_base(); ?>
<table><thead><tr><th>Código</th><th>Persona</th><th>Rol</th><th>Enlace para titulares</th><th>Enlace para interesados</th><th>Trajo</th><th>Áreas y agenda</th><th></th></tr></thead><tbody>
<?php foreach ($a['equipo'] as $c => $o): $nP = count(array_filter($a['proyectos'], function ($x) use ($c) { return ($x['originador'] ?? '') === $c; })); $nS = count(array_filter($a['solicitudes'], function ($x) use ($c) { return ($x['datos']['originador'] ?? '') === $c; })); ?>
<tr><td><b><?= e($c) ?></b></td><td><?= e($o['nombre']) ?><br><span class="small"><?= e($o['email']) ?><?= !empty($o['email_personal']) ? '<br>personal (contratos): ' . e($o['email_personal']) : '' ?></span><details class="small"><summary>Cambiar correo</summary><form method="post" action="admin.php" class="ap-inline"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="equipo_correo"><input type="hidden" name="codigo" value="<?= e($c) ?>"><input name="email" type="email" placeholder="nombre_apellido@nexbissa.com" aria-label="Correo nuevo" required><button class="btn btn--small">Cambiar</button></form></details></td><td><?= e(NX_ROLES_EQUIPO[$o['rol']] ?? $o['rol']) ?><form method="post" action="admin.php" class="ap-inline" style="margin-top:6px"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="equipo_acuerdo"><input type="hidden" name="codigo" value="<?= e($c) ?>"><?= sel('acuerdo', ['zoho' => 'Según Zoho', 'fuera' => 'Firmado fuera de Zoho (OP2)', 'no_aplica' => 'No aplica (socio)'], ($o['acuerdo'] ?? '') === 'no_aplica' ? 'no_aplica' : (!empty($o['acuerdo_fuera']) ? 'fuera' : 'zoho')) ?><input name="op2" maxlength="200" placeholder="Ref. OP2 (solo si es fuera de Zoho)" aria-label="Referencia OP2" value="<?= e($o['acuerdo_fuera']['op2'] ?? '') ?>"><button class="btn btn--small">OK</button></form><?= nx_zs_linea_eq($o) ?></td>
<td><input readonly class="ap-copy" value="<?= e($base . '/registro.php?puerta=presentar&o=' . $c) ?>" aria-label="Enlace para titulares"></td>
<td><input readonly class="ap-copy" value="<?= e($base . '/registro.php?puerta=valorar&o=' . $c) ?>" aria-label="Enlace para interesados"></td>
<td class="small"><?= $nS ?> solicitud(es) · <?= $nP ?> proyecto(s)</td>
<td><form method="post" action="admin.php" class="ap-inline"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="equipo_agenda"><input type="hidden" name="codigo" value="<?= e($c) ?>"><input name="areas" class="ap-copy" value="<?= e($o['areas'] ?? '') ?>" placeholder="Áreas: p. ej. jurídico Venezuela, energía" aria-label="Áreas de especialidad"><input name="agenda" class="ap-copy" value="<?= e($o['agenda'] ?? '') ?>" placeholder="https:// agenda propia (opcional)" aria-label="Agenda"><button class="btn btn--small btn--dark">Guardar</button></form></td>
<td><?php if (!empty($o['activo'])): ?><form method="post" action="admin.php" style="margin-bottom:6px"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="equipo_bienvenida"><input type="hidden" name="codigo" value="<?= e($c) ?>"><button class="btn btn--small btn--dark">Reenviar bienvenida</button></form><?php endif; ?><form method="post" action="admin.php"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="equipo_estado"><input type="hidden" name="codigo" value="<?= e($c) ?>"><button class="btn btn--small <?= empty($o['activo']) ? 'btn--dark' : 'ap-btn-x' ?>"><?= empty($o['activo']) ? 'Reactivar' : 'Desactivar' ?></button></form></td></tr>
<?php endforeach; ?>
</tbody></table>
<?php else: ?><p class="ap-empty small">Todavía no hay códigos. Cree uno por persona del equipo que traiga proyectos o interesados.</p><?php endif; ?>
<form method="post" action="admin.php" class="ap-inline ap-newdoc"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="equipo_nuevo">
<input name="nombre" placeholder="Nombre y apellidos" aria-label="Nombre" required><input name="email" type="email" placeholder="Correo" aria-label="Correo" required><input name="areas" placeholder="Áreas de especialidad" aria-label="Áreas">
<?= sel('rol', NX_ROLES_EQUIPO, 'colaborador') ?>
<button class="btn btn--small btn--dark" type="submit">Crear código</button></form>
<p class="small">Lo más rápido es <a href="#invitaciones">invitar</a>: la persona completa su alta, acepta las declaraciones y el código se crea solo.</p>
<p class="small">Con el código, la persona entra al área privada con su correo, pero solo ve los proyectos en los que participa y, hasta tener firmado cómo cobra en cada uno, solo su ficha anónima. Su derecho a honorario depende de su acuerdo de rol (D3, D5 o D7) y de la Hoja de reparto (D6).</p>
</div>

<div class="dossier">
<p class="dossier-head"><strong>Proyectos</strong></p>
<?php if ($a['proyectos']): ?>
<table><thead><tr><th>Id</th><th>Nombre</th><th>Recorrido NEXBISSA</th><th>Etapa INVSTIA</th><th>Originador</th><th>Usuarios</th><th>Actualizado</th></tr></thead><tbody>
<?php foreach ($a['proyectos'] as $id => $p): $n = count(array_filter($a['usuarios'], function ($x) use ($id) { return in_array($id, $x['proyectos'], true); })); ?>
<tr><td><a href="admin.php?p=<?= e(rawurlencode($id)) ?>"><?= e($id) ?></a></td><td><?= e($p['nombre']) ?></td><td><?= e($NX_REC_ADMIN[nx_etapa_nexbissa($p)]) ?></td><td><?= e($p['etapa']) ?></td><td><?= e(nom_orig($p['originador'] ?? '', $a)) ?></td><td><?= $n ?></td><td><?= e(nx_fecha($p['actualizado'] ?? '')) ?></td></tr>
<?php endforeach; ?>
</tbody></table>
<?php else: ?><p class="ap-empty small">Todavía no hay proyectos.</p><?php endif; ?>
</div>

<form class="form" method="post" action="admin.php" id="nuevo-proyecto">
<?= nx_csrf_campo() ?><input type="hidden" name="accion" value="nuevo_proyecto">
<fieldset><legend>Nuevo proyecto</legend>
<div class="fields">
<?= campo_txt('nombre', 'Nombre (lo ve el cliente)', '', '', 'text', true) ?>
<?= campo_txt('promotor', 'Empresa promotora', '') ?>
<div class="field"><label for="sector">Sector (lista de INVSTIA)</label><?= sel('sector', NX_SECTORES, 'OTROS') ?></div>
<?= campo_txt('pais', 'País', '') ?>
</div>
<?= campo_txt('ref_manual', 'Referencia (opcional)', '', 'Déjela vacía para asignar la siguiente NXB-AAAA-NNN. Úsela solo para traer un expediente que ya tiene número, p. ej. NXB-2026-001.') ?>
<p class="small">Empieza en IDEA (E1). La referencia NXB es la misma que usará INVSTIA.</p>
</fieldset>
<div class="form-actions"><button class="btn btn--dark" type="submit">Crear proyecto</button></div>
</form>

<div class="dossier">
<p class="dossier-head"><strong>Usuarios</strong> <span class="small">· solo entran los que estén activos; cada uno ve sus proyectos</span></p>
<?php if ($a['usuarios']): ?>
<table><thead><tr><th>Correo</th><th>Nombre</th><th>Empresa</th><th>Papel</th><th>Idioma</th><th>Proyectos</th><th>Acceso</th><th></th></tr></thead><tbody>
<?php foreach ($a['usuarios'] as $em => $us): ?>
<tr><td><a href="admin.php?u=<?= e(rawurlencode($em)) ?>"><?= e(nx_sin_correo($em) ? 'sin correo · ' . substr($em, 0, 12) : $em) ?></a><?= nx_fuera_plataforma($us, $em) ? '<br><span class="small">fuera de la plataforma · ' . e(NX_CANALES[$us['canal'] ?? ''] ?? '') . '</span>' : '' ?></td><td><?= e($us['nombre']) ?></td><td><?= e($us['empresa']) ?></td><td><?= e(implode(' + ', $us['roles'] ?? ['promotor'])) ?><?= in_array('partner', $us['roles'] ?? [], true) ? ' · Acuerdo Marco ' . e($us['nda_partner'] ?? 'pendiente') : '' ?></td><td><?= e(strtoupper($us['lang'])) ?></td><td><?= e(implode(', ', $us['proyectos']) ?: '—') ?></td>
<td><span class="state <?= $us['activo'] ? 'state--ok' : 'state--off' ?>"><?= $us['activo'] ? 'Activo' : 'Sin acceso' ?></span></td>
<td><form method="post" action="admin.php"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="usuario_borrar"><input type="hidden" name="email" value="<?= e($em) ?>"><button class="btn btn--small ap-btn-x">Borrar</button></form></td></tr>
<?php endforeach; ?>
</tbody></table>
<?php else: ?><p class="ap-empty small">Todavía no hay usuarios.</p><?php endif; ?>
</div>

<form class="form" method="post" action="admin.php">
<?= nx_csrf_campo() ?><input type="hidden" name="accion" value="usuario">
<fieldset><legend><?= $editU['email'] ? 'Editar usuario' : 'Dar de alta un usuario' ?></legend>
<div class="fields">
<?= campo_txt('email', 'Correo (con el que firmó el NDA)', $editU['email'], '', 'email', true) ?>
<?= campo_txt('nombre', 'Nombre', $editU['nombre']) ?>
<?= campo_txt('empresa', 'Empresa', $editU['empresa']) ?>
<?= campo_txt('cargo', 'Cargo', $editU['cargo'] ?? '') ?>
<div class="field"><label for="nda_partner">Acuerdo Marco del interesado</label><?= sel('nda_partner', ['pendiente' => 'Pendiente', 'firmado' => 'Firmado'], $editU['nda_partner'] ?? 'pendiente') ?><span class="hint">Con «Firmado» el interesado empieza a ver el escaparate.</span></div>
<div class="field"><label for="lang">Idioma</label><?= sel('lang', ['es' => 'Español', 'en' => 'English', 'pt' => 'Português'], $editU['lang']) ?></div>
</div>
<label class="check"><input type="checkbox" name="activo" value="1"<?= $editU['activo'] ? ' checked' : '' ?>> <span>Acceso activo (desmarcar cierra su sesión al instante)</span></label>
<div class="checks"><label class="check"><input type="checkbox" name="roles[]" value="promotor"<?= in_array('promotor', $editU['roles'] ?? ['promotor'], true) ? ' checked' : '' ?>> <span>Presenta proyectos (promotor)</span></label>
<label class="check"><input type="checkbox" name="roles[]" value="partner"<?= in_array('partner', $editU['roles'] ?? [], true) ? ' checked' : '' ?>> <span>Valora proyectos (interesado)</span></label></div>
<?php if ($a['proyectos']): ?><p class="small"><b>Proyectos que ve</b></p><div class="checks">
<?php foreach ($a['proyectos'] as $id => $p): ?><label class="check"><input type="checkbox" name="proyectos[]" value="<?= e($id) ?>"<?= in_array($id, $editU['proyectos'], true) ? ' checked' : '' ?>> <span><?= e($id . ' · ' . $p['nombre']) ?></span></label><?php endforeach; ?>
</div><?php endif; ?>
<p class="small">Dé de alta solo a quien tenga el NDA firmado. Cada uno ve solo los proyectos marcados.</p>
</fieldset>
<div class="form-actions"><button class="btn btn--dark" type="submit">Guardar usuario</button><?php if ($editU['email']): ?> <a href="admin.php">Cancelar</a><?php endif; ?></div>
</form>

<div class="dossier">
<p class="dossier-head"><strong>Registro de actividad</strong> <span class="small">· últimos 40 movimientos</span></p>
<table><tbody>
<?php $lf = nx_dir() . '/registro.log'; $lineas = is_file($lf) ? array_slice(file($lf, FILE_IGNORE_NEW_LINES), -40) : [];
foreach (array_reverse($lineas) as $l): list($f, $q, $x) = array_pad(explode("\t", $l, 3), 3, ''); ?>
<tr><td><?= e(date('d/m/Y H:i', strtotime($f))) ?></td><td><?= e($q) ?></td><td><?= e($x) ?></td></tr>
<?php endforeach; ?>
</tbody></table>
</div>
<?php endif; ?>
</div></section>
<?php nx_pie();
