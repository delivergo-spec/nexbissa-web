<?php
/* NEXBISSA — Sala de datos de un proyecto. Índice por secciones, visor de páginas con marca de agua personal,
 * reglas aceptadas en cada sesión, permisos por interesado y registro de accesos. Ver privado/area/salas.php. */
require __DIR__ . '/../privado/area/nucleo.php';
$u = strtolower(nx_exigir());
$pid = (string) ($_GET['id'] ?? '');
$a = nx_area();
$acc = nx_sala_acceso($u, $pid, $a);
if (!$acc) { http_response_code(403); nx_cabecera('Sala de datos', $u); echo '<section class="section section--hormigon ap-top"><div class="wrap stack"><p class="alert alert--stop">No tiene acceso a esta sala de datos. Si cree que debería tenerlo, escriba a su contacto en NEXBISSA.</p><p><a href="panel.php">← Volver</a></p></div></section>'; nx_pie(); exit; }
$admin = $acc['modo'] === 'admin';
$p = $a['proyectos'][$pid];
$huella = nx_sala_huella();
$amparo = nx_sala_amparo($p); // permiso expreso del titular (carta 02b firmada)
$self = 'sala.php?id=' . rawurlencode($pid);
$ir = function ($q = '', $msg = '') use ($self) { if ($msg !== '') $_SESSION['nx_aviso'] = $msg; header('Location: ' . $self . $q, true, 303); exit; };
$err = ''; $errCampo = ''; $errBloque = ''; $old = [];
/* Si un formulario tiene un error: se conservan los datos escritos, se marca el campo exacto y se vuelve a su bloque. */
$mk = function ($c) use (&$err, &$errCampo) { return ($err !== '' && $errCampo === $c) ? ' style="border:2px solid #B3261E;background:#FDECEA" aria-invalid="true" autofocus' : ''; };
$ov = function ($k, $def = '') use (&$old) { return e(isset($old[$k]) && is_string($old[$k]) ? $old[$k] : $def); };
$errAqui = function ($b) use (&$err, &$errBloque) { return ($err !== '' && $errBloque === $b) ? '<p class="alert alert--stop" role="alert" style="margin:0 0 6px">⚠ ' . e($err) . '</p>' : ''; };
$nota = function ($c) use (&$err, &$errCampo) { return ($err !== '' && $errCampo === $c) ? '<span class="small" style="color:#B3261E;font-weight:600">↑ ' . e($err) . '</span>' : ''; };

/* Original en PDF: solo administración. */
if ($admin && isset($_GET['original'], $_GET['d'])) {
  $did = (string) $_GET['d']; $doc = nx_sala($pid)['docs'][$did] ?? null; $bin = $doc ? nx_sala_leer($pid, $did, 'original.bin') : false;
  if ($bin === false) { http_response_code(404); exit('No encontrado.'); }
  nx_registro($u, "sala de datos $pid · descarga el original de $did");
  nx_cabeceras(); header('Content-Type: application/pdf'); header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9.\-]/', '_', $pid . '-' . $did . '.pdf') . '"'); echo $bin; exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && nx_csrf_ok()) {
  $accion = nx_post('accion', 20);
  if ($accion === 'reglas' && !$admin) {
    if (nx_post('acepto') !== '1') $err = 'Para entrar, marque la casilla y acepte las reglas de la sala.';
    else {
      $_SESSION['nx_sala_ok'][$pid] = $huella;
      nx_registro($u, "sala de datos $pid · acepta las reglas (huella $huella)");
      nx_sala_anotar($pid, $u, '', 0, 'acepta las reglas y entra');
      if (in_array($acc['modo'], ['interesado', 'compartido'], true)) nx_avisar("NEXBISSA · Sala de datos $pid · entra " . $acc['nombre'], $acc['nombre'] . ($acc['empresa'] ? ' (' . $acc['empresa'] . ')' : '') . " <$u> ha entrado en la sala de datos de $pid el " . nx_sala_ahora() . " (hora de Madrid).\n\nRegistro de accesos: " . nx_base() . '/' . $self . "#registro\n");
      $ir();
    }
  } elseif (($admin || $acc['modo'] === 'titular') && $accion === 'subir') {
    $tit = nx_post('titulo', 160); $sec = nx_post('seccion', 2); $niv = (int) nx_post('nivel', 1); $rep = $admin ? nx_post('reemplaza', 12) : '';
    $old = $_POST; $errBloque = 'gestion';
    if ($tit === '') { $err = 'Escriba el título del documento.'; $errCampo = 'titulo'; }
    elseif (!isset(NX_SALA_SECC[$sec]) || !isset(NX_SALA_NIV[$niv])) { $err = 'Elija sección y sensibilidad.'; $errCampo = 'titulo'; }
    elseif ($rep !== '' && !isset(nx_sala($pid)['docs'][$rep])) { $err = 'El documento a sustituir no existe.'; $errCampo = 'reemplaza'; }
    else {
      [$doc, $e2] = nx_sala_subir($pid, $_FILES['pdf'] ?? [], $tit, $sec, $niv, $u, $rep);
      if (!$doc) { $err = $e2 . ' Vuelva a elegir el archivo.'; $errCampo = 'pdf'; }
      else {
        nx_registro($u, "sala de datos $pid · sube «{$tit}» ({$doc['paginas']} págs., v{$doc['version']}, nivel $niv)");
        if (!$admin) {
          $didN = $doc['id']; nx_modificar('salas', function (&$s) use ($pid, $didN) { $s['proyectos'][$pid]['docs'][$didN]['activo'] = false; $s['proyectos'][$pid]['docs'][$didN]['pendiente'] = true; });
          nx_avisar("NEXBISSA · $pid · el titular ha subido «{$tit}»", "El titular ($u) ha subido «{$tit}» ({$doc['paginas']} páginas) a la biblioteca de $pid. Nadie lo verá hasta que lo revise y lo apruebe:\n" . nx_base() . '/' . $self . "#gestion\n");
          $ir('#gestion', "Documento «{$tit}» recibido ({$doc['paginas']} páginas). NEXBISSA lo revisará antes de que nadie pueda verlo.");
        }
        $ir('', "Documento «{$tit}» subido: {$doc['paginas']} páginas, versión {$doc['version']}.");
      }
    }
  } elseif ($admin && $accion === 'doc') {
    $did = nx_post('d', 12); $op = nx_post('op', 10);
    if (isset(nx_sala($pid)['docs'][$did]) && in_array($op, ['retirar', 'activar', 'aprobar', 'n1', 'n2'], true)) {
      nx_modificar('salas', function (&$s) use ($pid, $did, $op) { $d = &$s['proyectos'][$pid]['docs'][$did]; if ($op === 'retirar') $d['activo'] = false; elseif ($op === 'activar' || $op === 'aprobar') { $d['activo'] = true; $d['pendiente'] = false; } else $d['nivel'] = (int) substr($op, 1); });
      nx_registro($u, "sala de datos $pid · documento $did: $op"); $ir('#gestion', 'Documento actualizado.');
    }
  } elseif ($admin && $accion === 'permiso') {
    $iid = nx_post('iid', 40); $niv = (int) nx_post('nivel', 1); $hasta = nx_post('hasta', 10); $tok = nx_post('titular_ok') === '1';
    $i = $a['intereses'][$iid] ?? null;
    $old = $_POST; $errBloque = 'permisos';
    if (!$i || $i['proyecto'] !== $pid) $err = 'Interesado no encontrado.';
    elseif ($niv > 0 && nx_interes_norm($i['estado']) !== 'abierto') $err = 'Solo se puede abrir la sala a quien ya tiene la introducción abierta (acta firmada).';
    elseif ($niv > 0 && !$tok && $amparo === '') { $err = 'Marque que el titular ha autorizado este acceso (no hay carta de autorización firmada).'; $errCampo = 'titular_ok:' . $iid; }
    elseif ($niv > 0 && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta) || strtotime($hasta . ' 23:59:59') <= time())) { $err = 'Ponga una fecha de caducidad futura.'; $errCampo = 'hasta:' . $iid; }
    else {
      $hIso = $niv > 0 ? (new DateTime($hasta . ' 23:59:59', new DateTimeZone('Europe/Madrid')))->format('c') : date('c');
      nx_modificar('salas', function (&$s) use ($pid, $iid, $niv, $hIso, $u) { $s['proyectos'][$pid]['permisos'][$iid] = ['nivel' => $niv, 'hasta' => $hIso, 'por' => $u, 'fecha' => date('c'), 'titular_ok' => $niv > 0, 'amparo' => $amparo]; });
      nx_registro($u, "sala de datos $pid · permiso $iid ({$i['email']}): " . ($niv ? "nivel $niv hasta $hasta (autorizado por el titular)" : 'retirado'));
      $ir('#permisos', $niv ? "Acceso concedido a {$i['entidad']} (nivel $niv, hasta el " . nx_fecha($hIso) . ').' : "Acceso retirado a {$i['entidad']}.");
    }
  }
  elseif (($admin || $acc['modo'] === 'titular') && $accion === 'envio_crear') {
    $reserv = array_keys(array_filter(nx_sala($pid)['docs'], function ($d) { return !empty($d['activo']) && (int) $d['nivel'] === 1; }));
    $sel = array_values(array_intersect(array_map('strval', (array) ($_POST['docs'] ?? [])), $reserv));
    $nom = nx_post('nombre', 120); $emp = nx_post('empresa', 120); $em = strtolower(nx_post('email', 160)); $mot = nx_post('motivo', 300); $dias = (int) nx_post('dias', 3); $max = (int) nx_post('max', 3); $refd = nx_post('referido', 160);
    /* Dos tipos de destinatario: con acuerdo (se comparte en su área) o sin acuerdo (enlace blindado). */
    $acuerdo = nx_email_ok($em) ? nx_sala_con_acuerdo($em, $a) : ''; $tipoE = $acuerdo !== '' ? 'cuenta' : 'enlace';
    if ($tipoE === 'cuenta') { $usD = $a['usuarios'][$em]; $nom = $nom ?: ($usD['nombre'] ?? $em); $emp = $emp ?: ($usD['empresa'] ?? ''); $max = 0; }
    $old = $_POST; $errBloque = 'envios';
    if (!$sel) { $err = 'Marque al menos un documento.'; $errCampo = 'docs'; }
    elseif (!nx_email_ok($em)) { $err = 'El correo del destinatario no es válido.'; $errCampo = 'email'; }
    elseif ($tipoE === 'enlace' && $nom === '') { $err = 'Este correo no tiene acuerdo con NEXBISSA: escriba su nombre.'; $errCampo = 'nombre'; }
    elseif ($tipoE === 'enlace' && $emp === '') { $err = 'Este correo no tiene acuerdo con NEXBISSA: escriba su empresa.'; $errCampo = 'empresa'; }
    elseif ($mot === '') { $err = 'Escriba el motivo (lo verá el titular).'; $errCampo = 'motivo'; }
    elseif ($tipoE === 'enlace' && $refd === '') { $err = 'Este correo no tiene acuerdo con NEXBISSA: escriba quién lo refiere (o «Contacto directo de NEXBISSA»).'; $errCampo = 'referido'; }
    elseif ($tipoE === 'enlace' && ($dias < 1 || $dias > NX_ENV_MAX_DIAS_SIN || $max < 1 || $max > NX_ENV_MAX_AP_SIN) && ($errCampo = 'dias')) $err = 'Sin acuerdo: validez de 1 a ' . NX_ENV_MAX_DIAS_SIN . ' días y de 1 a ' . NX_ENV_MAX_AP_SIN . ' aperturas.';
    elseif ($tipoE === 'cuenta' && ($dias < 1 || $dias > NX_ENV_MAX_DIAS) && ($errCampo = 'dias')) $err = 'Con acuerdo: de 1 a ' . NX_ENV_MAX_DIAS . ' días.';
    else {
      $eid = 'E' . bin2hex(random_bytes(5)); $tit = $acc['modo'] === 'titular'; $directo = $tit || $amparo !== '';
      $autPor = $tit ? $u . ' (titular)' : $amparo;
      nx_modificar('salas', function (&$s) use ($pid, $eid, $sel, $nom, $emp, $em, $mot, $dias, $max, $u, $directo, $autPor, $tipoE, $acuerdo, $refd) {
        $s['proyectos'][$pid]['envios'][$eid] = ['docs' => $sel, 'nombre' => $nom, 'empresa' => $emp, 'email' => $em, 'motivo' => $mot, 'dias' => $dias, 'max' => $max, 'aperturas' => 0,
          'tipo' => $tipoE, 'acuerdo' => $acuerdo, 'referido' => $refd, 'personal' => nx_correo_personal($em),
          'estado' => $directo ? 'autorizado' : 'pendiente', 'pedido_por' => $u, 'pedido' => date('c')] + ($directo ? ['autorizado_por' => $autPor, 'autorizado' => date('c')] : []);
      });
      nx_registro($u, "sala $pid · " . ($tipoE === 'cuenta' ? 'comparte en su área' : 'envío blindado') . " $eid a $em" . ($refd ? " (referido por $refd)" : '') . ' · ' . ($directo ? 'autorizado: ' . $autPor : 'pendiente del titular'));
      if ($directo) {
        nx_env_enviar($pid, $eid, $u);
        $docsT = []; foreach ($sel as $d) $docsT[] = nx_sala($pid)['docs'][$d]['titulo'] ?? $d;
        $txt = "Se ha enviado de forma protegida documentación del proyecto $pid:\n\n- " . implode("\n- ", $docsT) . "\n\nA: $nom ($emp) <$em>\nTipo: " . ($tipoE === 'cuenta' ? "con acuerdo ($acuerdo): en su área privada" : "sin acuerdo, referido por $refd: enlace blindado con código en cada apertura" . (nx_correo_personal($em) ? ' (OJO: correo personal)' : '')) . "\nMotivo: $mot\nEnviado por: $u\nAmparo: $autPor\nValidez: $dias días" . ($tipoE === 'enlace' ? ", máximo $max aperturas" : '') . ". Solo en pantalla, con su identidad en cada página y sin descarga.\n\nPuede ver cada apertura, o cortar el enlace, en:\n" . nx_base() . '/' . $self . "#envios\n";
        nx_avisar("NEXBISSA · $pid · envío protegido a $nom", $txt);
        if (!$tit) nx_sala_avisar_titulares($pid, "NEXBISSA · $pid · hemos compartido documentación de su proyecto", $txt);
        $ir('#envios', ($tipoE === 'cuenta' ? "Compartido en el área de $nom ($acuerdo)" : "Enlace blindado enviado a $nom") . ($tit ? '' : ' · amparado por la ' . mb_strtolower($amparo) . '; el titular queda informado') . '. Verá aquí cada apertura.');
      }
      if (!nx_sala_titulares($pid)) {
        $aT = nx_env_pedir_titular($pid, $eid);
        $ir('#envios', $aT !== '' ? 'Petición enviada al titular por correo (' . nx_env_mascara($aT) . '). Cuando pulse «Autorizo», el envío sale solo y le avisamos. No se envía nada antes.' : 'Petición creada, pero el titular no tiene cuenta ni correo en la ficha del proyecto. Dele de alta como titular en Administración (recomendado) o registre aquí cómo y cuándo lo autorizó.');
      }
      nx_sala_avisar_titulares($pid, "NEXBISSA · $pid · ¿autoriza este envío de documentación?", "NEXBISSA le pide autorización para mostrar documentación de su proyecto $pid a:\n\n$nom ($emp) <$em>\nMotivo: $mot\n\nLo verá solo en pantalla, con su identidad en cada página y sin descarga, durante $dias días y como máximo $max aperturas.\n\nPara autorizarlo o rechazarlo, entre en su área privada:\n" . nx_base() . '/' . $self . "#envios\n");
      $ir('#envios', 'Petición creada. El titular debe autorizarla en su área; le hemos avisado por correo. No se envía nada hasta que la autorice.');
    }
  } elseif ($acc['modo'] === 'titular' && $accion === 'envio_decidir') {
    $eid = nx_post('e', 12); $si = nx_post('decision', 5) === 'si'; $env = nx_sala($pid)['envios'][$eid] ?? null;
    if ($env && $env['estado'] === 'pendiente') {
      nx_modificar('salas', function (&$s) use ($pid, $eid, $si, $u) { $e = &$s['proyectos'][$pid]['envios'][$eid]; $e['estado'] = $si ? 'autorizado' : 'rechazado'; $e[$si ? 'autorizado_por' : 'rechazado_por'] = $u; $e[$si ? 'autorizado' : 'rechazado'] = date('c'); });
      nx_registro($u, "sala $pid · envío $eid " . ($si ? 'autorizado' : 'rechazado') . ' por el titular');
      if ($si) nx_env_enviar($pid, $eid, $u);
      nx_avisar("NEXBISSA · $pid · el titular " . ($si ? 'AUTORIZA' : 'RECHAZA') . " el envío a {$env['nombre']}", "Envío $eid a {$env['nombre']} ({$env['empresa']}) <{$env['email']}>: " . ($si ? 'autorizado y enviado.' : 'rechazado; no se ha enviado nada.') . "\n" . nx_base() . '/' . $self . "#envios\n");
      $ir('#envios', $si ? "Autorizado. Hemos enviado el enlace protegido a {$env['nombre']}." : 'Rechazado. No se ha enviado nada.');
    }
  } elseif ($admin && $accion === 'envio_autorizar') {
    /* El titular no usa la plataforma: administración registra la autorización obtenida fuera (con su evidencia). */
    $eid = nx_post('e', 12); $evid = nx_post('evidencia', 300); $env = nx_sala($pid)['envios'][$eid] ?? null;
    if ($env && $env['estado'] === 'pendiente') {
      if ($evid === '' && ($errBloque = 'envios') && ($errCampo = 'evidencia:' . $eid)) $err = 'Indique cómo y cuándo autorizó el titular (por ejemplo: «correo del 26/11 a las 10:15» o «WhatsApp del 26/11»).';
      else {
        nx_modificar('salas', function (&$s) use ($pid, $eid, $u, $evid) { $e = &$s['proyectos'][$pid]['envios'][$eid]; $e['estado'] = 'autorizado'; $e['autorizado_por'] = 'titular (registrado por ' . $u . ')'; $e['autorizado'] = date('c'); $e['evidencia'] = $evid; });
        nx_registro($u, "sala $pid · envío $eid: registra la autorización del titular fuera de la plataforma ($evid)");
        nx_env_enviar($pid, $eid, $u);
        $ir('#envios', "Autorización registrada y enlace enviado a {$env['nombre']}.");
      }
    }
  } elseif (($admin || $acc['modo'] === 'titular') && $accion === 'envio_renovar') {
    $eid = nx_post('e', 12); $v = nx_sala($pid)['envios'][$eid] ?? null;
    if ($v && ($v['tipo'] ?? '') === 'cuenta' && $v['estado'] === 'enviado') {
      $nuevo = date('c', max(time(), strtotime($v['hasta'])) + 30 * 86400);
      nx_modificar('salas', function (&$s) use ($pid, $eid, $nuevo) { $s['proyectos'][$pid]['envios'][$eid]['hasta'] = $nuevo; });
      nx_registro($u, "sala $pid · renueva el acceso $eid de {$v['email']} hasta $nuevo"); nx_sala_anotar($pid, $u, '', 0, 'renueva 30 días el acceso de ' . $v['email']);
      $ir('#envios', "Acceso de {$v['nombre']} renovado hasta el " . nx_fecha($nuevo) . '.');
    }
  } elseif ($admin && $accion === 'envio_pedir') {
    $eid = nx_post('e', 12); $v = nx_sala($pid)['envios'][$eid] ?? null;
    if ($v && $v['estado'] === 'pendiente') { $aT = nx_env_pedir_titular($pid, $eid); $ir('#envios', $aT ? 'Petición enviada al titular (' . nx_env_mascara($aT) . ').' : 'Falta el correo del titular.'); }
  } elseif ($admin && $accion === 'envio_dispositivo') {
    $eid = nx_post('e', 12);
    if (!empty(nx_sala($pid)['envios'][$eid]['disp_h'])) { nx_modificar('salas', function (&$s) use ($pid, $eid) { $s['proyectos'][$pid]['envios'][$eid]['disp_h'] = ''; }); nx_registro($u, "sala $pid · envío $eid: permite abrirlo en otro dispositivo"); nx_sala_anotar($pid, $u, '', 0, 'administración permite abrir el envío ' . $eid . ' en otro dispositivo'); $ir('#envios', 'Listo: la próxima vez que lo abra quedará atado a su nuevo dispositivo.'); }
  } elseif (($admin || $acc['modo'] === 'titular') && $accion === 'envio_revocar') {
    $eid = nx_post('e', 12);
    if (isset(nx_sala($pid)['envios'][$eid])) {
      nx_modificar('salas', function (&$s) use ($pid, $eid, $u) { $e = &$s['proyectos'][$pid]['envios'][$eid]; $e['estado'] = 'revocado'; $e['revocado_por'] = $u; $e['revocado'] = date('c'); });
      nx_registro($u, "sala $pid · envío $eid cortado"); $ir('#envios', 'Enlace cortado: ya no se puede abrir.');
    }
  }

}

$ok = $admin || $acc['modo'] === 'titular' || (($_SESSION['nx_sala_ok'][$pid] ?? '') === $huella);
$sala = nx_sala($pid);
$docs = $admin ? $sala['docs'] : nx_sala_docs_visibles($pid, $acc['nivel'], $acc['modo'] === 'compartido' ? $acc['docs'] : null);
$titP = $p['nombre'] ?? $pid;
nx_cabecera('Sala de datos · ' . $pid, $u);
$aviso = $_SESSION['nx_aviso'] ?? ''; unset($_SESSION['nx_aviso']);
if (!$admin) {
  $wm = 'CONFIDENCIAL · ' . $acc['nombre'] . ' · ' . $u . ' · ' . nx_sala_ahora();
  $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="480" height="240"><text x="10" y="140" transform="rotate(-20 240 120)" font-family="Arial,sans-serif" font-size="14" fill="#122238" fill-opacity="0.08">' . htmlspecialchars($wm, ENT_XML1) . '</text></svg>';
  echo '<style>.sala-wm{position:fixed;inset:0;z-index:9999;pointer-events:none;background-image:url("data:image/svg+xml;base64,' . base64_encode($svg) . '")}body{-webkit-user-select:none;user-select:none;-webkit-touch-callout:none}input,textarea{-webkit-user-select:text;user-select:text}@media print{body *{visibility:hidden!important}body::after{content:"Documento no imprimible · sala de datos confidencial de NEXBISSA";visibility:visible}}</style><div class="sala-wm" aria-hidden="true"></div><script src="demo.js?v=1" defer></script>';
}
echo '<style>.sala-pag{display:block;width:100%;max-width:1000px;height:auto;margin:0 auto;border:1px solid rgba(18,34,56,.15);box-shadow:0 2px 14px rgba(18,34,56,.08);background:#fff}.sala-nav{display:flex;gap:12px;align-items:center;justify-content:center;flex-wrap:wrap}.sala-tab td,.sala-tab th{padding:6px 10px;vertical-align:top}.sala-tab{width:100%;border-collapse:collapse}.sala-tab tr+tr td{border-top:1px solid rgba(18,34,56,.08)}</style>';
echo '<section class="section section--hormigon ap-top"><div class="wrap stack" style="gap:24px">';
echo '<p><a href="' . ($acc['modo'] === 'compartido' ? 'panel.php' : 'proyecto.php?id=' . e(rawurlencode($pid))) . '">← Volver</a></p>';
echo '<div class="stack" style="gap:6px"><p class="eyebrow">' . e($pid) . ' · Sala de datos · ' . e(NX_SALA_NIV[$acc['nivel']] ?? '') . '</p><h1 class="h-section">' . e($titP) . '</h1></div>';
if ($aviso) echo '<p class="alert" role="status">' . e($aviso) . '</p>';
if ($err) echo '<p class="alert alert--stop" role="alert">' . e($err) . ($errBloque ? ' <a href="#' . e($errBloque) . '">Ir al campo marcado ↓</a>' : '') . '</p>';

if (!$ok) {
  echo '<div class="dossier"><p class="dossier-head"><strong>Reglas de la sala de datos</strong></p><ul>';
  foreach (NX_SALA_REGLAS as $r) echo '<li>' . e($r) . '</li>';
  echo '</ul><form method="post" action="' . e($self) . '" class="stack" style="gap:10px;padding:0 20px 18px">' . nx_csrf_campo() . '<input type="hidden" name="accion" value="reglas"><label class="check"><input type="checkbox" name="acepto" value="1" required> <span>He leído y acepto las reglas de la sala</span></label><div><button class="btn btn--dark">Acepto y entro</button></div></form></div><p class="small">Se acepta en cada sesión. Queda constancia de la fecha y de la huella del texto aceptado.</p>';
  echo '</div></section>'; nx_pie(); exit;
}

/* Visor de un documento, página a página. */
$did = (string) ($_GET['d'] ?? '');
if ($did !== '' && isset($docs[$did])) {
  $doc = $docs[$did]; $n = max(1, min((int) ($_GET['pg'] ?? 1), (int) $doc['paginas']));
  if (!$admin && empty($_SESSION['nx_sala_vistos'][$pid][$did])) { $_SESSION['nx_sala_vistos'][$pid][$did] = 1; nx_sala_anotar($pid, $u, $did, 0, 'abre «' . $doc['titulo'] . '»'); }
  $q = function ($pg) use ($self, $did) { return $self . '&d=' . rawurlencode($did) . '&pg=' . $pg; };
  $nav = '<div class="sala-nav">' . ($n > 1 ? '<a class="btn btn--small" href="' . e($q($n - 1)) . '">← Anterior</a>' : '') . '<span>Página <b>' . $n . '</b> de ' . (int) $doc['paginas'] . '</span>' . ($n < $doc['paginas'] ? '<a class="btn btn--small btn--dark" href="' . e($q($n + 1)) . '">Siguiente →</a>' : '') . '</div>';
  echo '<p><a href="' . e($self) . '">← Índice de la sala</a></p><div class="stack" style="gap:4px"><h2 class="h-sub">' . e(($doc['seccion'] ?? '') . '. ' . $doc['titulo']) . '</h2><p class="small">' . e(NX_SALA_SECC[$doc['seccion']] ?? '') . ' · versión ' . (int) $doc['version'] . ' · ' . (int) $doc['paginas'] . ' páginas · subido el ' . e(nx_fecha($doc['subido'])) . '</p></div>';
  echo $nav . '<img class="sala-pag" src="sala-img.php?id=' . e(rawurlencode($pid)) . '&amp;d=' . e(rawurlencode($did)) . '&amp;p=' . $n . '" alt="Página ' . $n . '" draggable="false">' . $nav;
  echo '</div></section>'; nx_pie(); exit;
}

/* Índice por secciones. */
echo '<div class="dossier"><p class="dossier-head"><strong>Índice</strong> <span class="small">· solo visualización: cada página lleva la identidad de quien la ve</span></p><div style="padding:10px 20px 16px">';
$hay = false;
foreach (NX_SALA_SECC as $sk => $sn) {
  $ds = array_filter($docs, function ($d) use ($sk) { return ($d['seccion'] ?? '') === (string) $sk; });
  if (!$ds) continue; $hay = true;
  uasort($ds, function ($x, $y) { return strcmp($x['subido'], $y['subido']); });
  echo '<p style="margin-top:12px"><b>' . e($sk . '. ' . $sn) . '</b></p><table class="sala-tab"><tbody>'; $k = 0;
  foreach ($ds as $dk => $d) { $k++;
    echo '<tr><td style="width:56px">' . e($sk . '.' . $k) . '</td><td><a href="' . e($self . '&d=' . rawurlencode($dk)) . '">' . e($d['titulo']) . '</a>' . (empty($d['activo']) ? ' <span class="state state--wait">retirado</span>' : '') . '</td><td class="small">v' . (int) $d['version'] . ' · ' . (int) $d['paginas'] . ' págs.' . ($admin || $acc['modo'] === 'titular' ? ' · ' . ((int) $d['nivel'] === 1 ? 'Reservada' : 'Confidencial') : '') . ' · ' . e(nx_fecha($d['subido'])) . '</td></tr>';
  }
  echo '</tbody></table>';
}
if (!$hay) echo '<p class="ap-empty small">Todavía no hay documentos en esta sala.</p>';
echo '</div></div>';
echo '<p class="small">Para cualquier pregunta sobre la documentación, escriba a su contacto en NEXBISSA. Las consultas se canalizan siempre a través de NEXBISSA.</p>';

if ($admin || $acc['modo'] === 'titular') {
  /* Subir y gestionar documentos (lo que sube el titular queda pendiente de revisión). */
  echo '<div class="dossier" id="gestion"><p class="dossier-head"><strong>Subir documento</strong> <span class="small">· PDF de hasta ' . NX_SALA_MAX_MB . ' MB y ' . NX_SALA_MAX_PAG . ' páginas; se guarda cifrado y nunca se entrega el PDF a nadie' . ($admin ? '' : '. NEXBISSA lo revisa antes de que nadie pueda verlo') . '</span></p>';
  echo '<form method="post" action="' . e($self) . '#gestion" enctype="multipart/form-data" class="stack" style="gap:8px;padding:14px 20px">' . $errAqui('gestion') . nx_csrf_campo() . '<input type="hidden" name="accion" value="subir">';
  echo '<div class="ap-inline"><input name="titulo" maxlength="160" placeholder="Título del documento (p. ej. Estudio de mercado 2026)" required aria-label="Título" value="' . $ov('titulo') . '"' . $mk('titulo') . '><select name="seccion" aria-label="Sección">';
  foreach (NX_SALA_SECC as $sk => $sn) echo '<option value="' . e($sk) . '"' . (($old['seccion'] ?? '') === (string) $sk ? ' selected' : '') . '>' . e($sk . '. ' . $sn) . '</option>';
  echo '</select><select name="nivel" aria-label="Nivel">'; foreach (NX_SALA_NIV as $nk => $nn) echo '<option value="' . $nk . '"' . ((isset($old['nivel']) ? (int) $old['nivel'] === $nk : $nk === 2) ? ' selected' : '') . '>' . e($nn) . '</option>'; echo '</select></div>' . $nota('titulo');
  echo '<div class="ap-inline"><input type="file" name="pdf" accept="application/pdf" required aria-label="Archivo PDF"' . $mk('pdf') . '><select name="reemplaza" aria-label="Sustituye a"' . $mk('reemplaza') . '><option value="">Documento nuevo</option>';
  if ($admin) foreach ($sala['docs'] as $dk => $d) if (!empty($d['activo'])) echo '<option value="' . e($dk) . '"' . (($old['reemplaza'] ?? '') === $dk ? ' selected' : '') . '>Nueva versión de: ' . e($d['titulo']) . '</option>';
  echo '</select></div>' . $nota('pdf') . $nota('reemplaza') . '<p class="small">«Reservada» se puede enviar de forma protegida a alguien nuevo; «Confidencial» solo se abre a interesados con acuerdo de confidencialidad y acta de introducción firmados. Escrituras, contratos y cuentas detalladas: no los suba; se enseñan solo en reunión compartiendo pantalla.</p><div><button class="btn btn--dark btn--small">Subir y procesar</button></div></form>';
  if (!$admin) { $pend = array_filter($sala['docs'], function ($d) { return !empty($d['pendiente']); }); if ($pend) { echo '<p class="small" style="padding:0 20px 14px"><b>Pendientes de revisión por NEXBISSA:</b> '; foreach ($pend as $d) echo e($d['titulo']) . ' · '; echo '</p>'; } }
  if ($admin && $sala['docs']) {
    echo '<table class="sala-tab" style="margin:0 20px 16px;width:calc(100% - 40px)"><tbody>';
    foreach ($sala['docs'] as $dk => $d) {
      echo '<tr><td>' . e($d['titulo']) . ' <span class="small">· ' . e(NX_SALA_SECC[$d['seccion']] ?? '') . ' · v' . (int) $d['version'] . ' · ' . (int) $d['paginas'] . ' págs. · ' . e((int) $d['nivel'] === 1 ? 'Reservada' : 'Confidencial') . (!empty($d['pendiente']) ? ' · <b>PENDIENTE DE REVISIÓN (lo subió el titular)</b>' : (empty($d['activo']) ? ' · <b>retirado</b>' : '')) . '</span></td><td style="white-space:nowrap">';
      $cambio = [((int) $d['nivel'] === 2 ? 'n1' : 'n2') => 'Pasar a ' . ((int) $d['nivel'] === 2 ? 'Reservada' : 'Confidencial')];
      foreach ((!empty($d['pendiente']) ? ['aprobar' => 'Aprobar'] + $cambio : (empty($d['activo']) ? ['activar' => 'Volver a mostrar'] : ['retirar' => 'Retirar'] + $cambio)) as $op => $lb)
        echo '<form method="post" action="' . e($self) . '" style="display:inline">' . nx_csrf_campo() . '<input type="hidden" name="accion" value="doc"><input type="hidden" name="d" value="' . e($dk) . '"><input type="hidden" name="op" value="' . e($op) . '"><button class="btn btn--small">' . e($lb) . '</button></form> ';
      echo '<a class="small" href="' . e($self . '&d=' . rawurlencode($dk) . '&original=1') . '">Original</a></td></tr>';
    }
    echo '</tbody></table>';
  }
  echo '</div>';

}
if ($admin) {
  /* Permisos por interesado: solo con introducción abierta y autorización del titular. */
  $ints = array_filter($a['intereses'] ?? [], function ($i) use ($pid) { return ($i['proyecto'] ?? '') === $pid; });
  echo '<div class="dossier" id="permisos"><p class="dossier-head"><strong>Quién puede entrar</strong> <span class="small">· solo interesados con la introducción abierta (acta firmada) y con la autorización del titular</span></p><div style="padding:10px 20px 16px">' . $errAqui('permisos');
  if (!$ints) echo '<p class="ap-empty small">Este proyecto aún no tiene interesados.</p>';
  else {
    echo '<table class="sala-tab"><tbody>';
    foreach ($ints as $iid => $i) {
      $pm = $sala['permisos'][$iid] ?? null; $vig = $pm && $pm['nivel'] > 0 && strtotime($pm['hasta']) > time(); $abierto = nx_interes_norm($i['estado']) === 'abierto';
      echo '<tr><td>' . e($i['entidad'] ?? '') . ' <span class="small">· ' . e($i['email']) . '</span><br><span class="small">' . ($vig ? '<b>Acceso: ' . ((int) $pm['nivel'] === 1 ? 'Reservada' : 'Confidencial') . ' hasta el ' . e(nx_fecha($pm['hasta'])) . '</b>' : ($pm && $pm['nivel'] > 0 ? 'Acceso caducado el ' . e(nx_fecha($pm['hasta'])) : 'Sin acceso')) . ($abierto ? '' : ' · aún sin introducción abierta') . '</span></td><td>';
      if ($abierto) {
        echo '<form method="post" action="' . e($self) . '#permisos" class="ap-inline" style="gap:6px">' . nx_csrf_campo() . '<input type="hidden" name="accion" value="permiso"><input type="hidden" name="iid" value="' . e($iid) . '"><select name="nivel" aria-label="Nivel"><option value="1"' . ($vig && $pm['nivel'] == 1 ? ' selected' : '') . '>Reservada</option><option value="2"' . (!$vig || $pm['nivel'] == 2 ? ' selected' : '') . '>Confidencial</option><option value="0">Sin acceso</option></select><input type="date" name="hasta" value="' . e(($old['iid'] ?? '') === $iid && !empty($old['hasta']) ? $old['hasta'] : ($vig ? (new DateTime($pm['hasta']))->format('Y-m-d') : date('Y-m-d', strtotime('+30 days')))) . '" aria-label="Válido hasta"' . $mk('hasta:' . $iid) . '>' . ($amparo !== '' ? '<span class="small">Amparado por la ' . e(mb_strtolower($amparo)) . '</span>' : '<label class="check small"' . $mk('titular_ok:' . $iid) . '><input type="checkbox" name="titular_ok" value="1"' . ($vig ? ' checked' : '') . '> <span>El titular lo autoriza</span></label>') . '<button class="btn btn--small btn--dark">Guardar</button></form>' . $nota('hasta:' . $iid) . $nota('titular_ok:' . $iid);
      }
      echo '</td></tr>';
    }
    echo '</tbody></table>';
  }
  echo '</div></div>';
}

if ($admin || $acc['modo'] === 'titular') {
  $tit = $acc['modo'] === 'titular'; $envs = array_reverse($sala['envios'] ?? [], true);
  $reserv = array_filter($sala['docs'], function ($d) { return !empty($d['activo']) && (int) $d['nivel'] === 1; });
  $est = ['pendiente' => 'Pendiente de autorización del titular', 'autorizado' => 'Autorizado', 'enviado' => 'Enviado', 'rechazado' => 'Rechazado por el titular', 'revocado' => 'Cortado'];
  echo '<div class="dossier" id="envios"><p class="dossier-head"><strong>Compartir documentación</strong> <span class="small">· nunca se envía el archivo; quien lo recibe lo ve en pantalla con su identidad en cada página</span></p><div class="stack" style="gap:12px;padding:14px 20px">';
  if (!$reserv) echo '<p class="small">Para enviar algo de forma protegida, primero tiene que haber en la biblioteca algún documento «Reservado» y aprobado (por ejemplo, el pitch deck).</p>';
  else {
    $selOld = array_map('strval', (array) ($old['docs'] ?? []));
    echo '<form method="post" action="' . e($self) . '#envios" class="stack" style="gap:8px">' . $errAqui('envios') . nx_csrf_campo() . '<input type="hidden" name="accion" value="envio_crear"><p class="small"><b>Documentos</b> (solo «Reservados»):</p><div class="stack" style="gap:4px;padding:4px"' . $mk('docs') . '>';
    foreach ($reserv as $dk => $d) echo '<label class="check small"><input type="checkbox" name="docs[]" value="' . e($dk) . '"' . (in_array($dk, $selOld, true) ? ' checked' : '') . '> <span>' . e($d['titulo']) . '</span></label>';
    echo '</div>' . $nota('docs') . '<div class="ap-inline"><input type="email" name="email" maxlength="160" placeholder="Correo del destinatario" required aria-label="Correo" value="' . $ov('email') . '"' . $mk('email') . '><input name="nombre" maxlength="120" placeholder="Nombre y apellidos" aria-label="Nombre" value="' . $ov('nombre') . '"' . $mk('nombre') . '><input name="empresa" maxlength="120" placeholder="Empresa" aria-label="Empresa" value="' . $ov('empresa') . '"' . $mk('empresa') . '></div>' . $nota('email') . $nota('nombre') . $nota('empresa');
    echo '<div class="ap-inline"><input name="motivo" maxlength="300" placeholder="Motivo (lo verá el titular)" required aria-label="Motivo" value="' . $ov('motivo') . '"' . $mk('motivo') . '><input name="referido" maxlength="160" placeholder="Referido por (obligatorio si no tiene acuerdo)" aria-label="Referido por" value="' . $ov('referido') . '"' . $mk('referido') . '></div>' . $nota('motivo') . $nota('referido');
    echo '<div class="ap-inline"><label class="small"' . $mk('dias') . '>Días <input type="number" name="dias" value="' . $ov('dias', '5') . '" min="1" max="' . NX_ENV_MAX_DIAS . '" style="width:70px"></label><label class="small">Aperturas (sin acuerdo) <input type="number" name="max" value="' . $ov('max', '3') . '" min="1" max="' . NX_ENV_MAX_AP_SIN . '" style="width:70px"></label></div>' . $nota('dias');
    echo '<p class="small">La plataforma mira el correo: <b>con acuerdo</b> (cuenta y acuerdo firmado) se comparte en su área privada, entra con su usuario y puede tenerlo hasta ' . NX_ENV_MAX_DIAS . ' días; <b>sin acuerdo</b> recibe un enlace blindado: código en su correo en cada apertura, compromiso de confidencialidad y no elusión, 30 minutos por sesión, máximo ' . NX_ENV_MAX_DIAS_SIN . ' días y ' . NX_ENV_MAX_AP_SIN . ' aperturas, y hay que indicar quién lo refiere.</p>';
    echo '<p class="small">' . ($tit ? 'Usted es el titular: el envío sale al momento y queda registrado.' : ($amparo !== '' ? '<b>Amparado por la ' . e(mb_strtolower($amparo)) . '</b>: sale al momento, queda registrado y el titular recibe aviso de cada envío y apertura.' : (nx_sala_titulares($pid) ? 'Sin carta de autorización firmada: el titular debe autorizarlo con un clic en su área (le avisamos por correo).' : 'Sin carta de autorización firmada y el titular no usa la plataforma: le enviamos un correo para que lo autorice con un clic (o registre usted su autorización).'))) . '</p>';
    echo '<div><button class="btn btn--dark btn--small">' . ($tit || $amparo !== '' ? 'Compartir' : 'Pedir autorización al titular') . '</button></div></form>';
  }
  if ($admin && !nx_sala_titulares($pid) && $amparo === '') {
    $tmA = nx_sala_titular_email($pid, $a);
    echo '<p class="small" style="border-left:3px solid #C6A875;padding:6px 10px;background:rgba(198,168,117,.08)">' . ($tmA !== ''
      ? 'El titular no tiene cuenta en la plataforma. Las autorizaciones se le piden por correo a <b>' . e(nx_env_mascara($tmA)) . '</b>, el correo que consta en la ficha del proyecto. '
      : '<b>El titular no tiene cuenta en la plataforma ni correo en la ficha del proyecto.</b> ')
      . 'Lo recomendable: si ya firmó documentos, <a href="admin.php?p=' . e(rawurlencode($pid)) . '">dele de alta como titular en Administración</a>; así autoriza con un clic en su área y ve quién abre su documentación. Y con la Carta de autorización firmada no hace falta preguntarle cada vez.</p>';
  }
  if ($envs) {
    echo '<table class="sala-tab small"><tbody>';
    foreach ($envs as $ek => $v) {
      $vig = nx_env_vigente($v); $estado = $v['estado'] === 'enviado' && !$vig ? 'Caducado' : ($est[$v['estado']] ?? $v['estado']);
      $tits = []; foreach ($v['docs'] as $d) if (isset($sala['docs'][$d])) $tits[] = $sala['docs'][$d]['titulo'];
      $cuenta = ($v['tipo'] ?? 'enlace') === 'cuenta';
      echo '<tr><td><b>' . e($v['nombre']) . '</b> · ' . e($v['empresa']) . ' · ' . e($v['email']) . '<br><span class="state ' . ($cuenta ? 'state--ok' : 'state--wait') . '">' . ($cuenta ? 'Con acuerdo · en su área' : 'Sin acuerdo · enlace blindado') . '</span>' . (!empty($v['referido']) ? ' <span class="small">referido por ' . e($v['referido']) . '</span>' : '') . (!empty($v['personal']) ? ' <span class="small"><b>· correo personal</b></span>' : '') . '<br>' . e(implode(' · ', $tits)) . '<br><span class="small">Motivo: ' . e($v['motivo']) . ' · pedido por ' . e($v['pedido_por']) . ' el ' . e(nx_fecha($v['pedido'])) . (!empty($v['autorizado_por']) && $v['estado'] !== 'rechazado' ? ' · autorizado por ' . e($v['autorizado_por']) . (!empty($v['evidencia']) ? ' (' . e($v['evidencia']) . ')' : '') : '') . '</span></td>';
      echo '<td><b>' . e($estado) . '</b><br>' . ($cuenta ? 'en su área' : (int) $v['aperturas'] . ' de ' . (int) $v['max'] . ' aperturas') . (!empty($v['hasta']) ? '<br>hasta el ' . e(nx_fecha($v['hasta'])) : '') . '</td><td style="white-space:nowrap">';
      if ($tit && $v['estado'] === 'pendiente') foreach (['si' => 'Autorizo', 'no' => 'Rechazo'] as $dv => $lb) echo '<form method="post" action="' . e($self) . '" style="display:inline">' . nx_csrf_campo() . '<input type="hidden" name="accion" value="envio_decidir"><input type="hidden" name="e" value="' . e($ek) . '"><input type="hidden" name="decision" value="' . $dv . '"><button class="btn btn--small' . ($dv === 'si' ? ' btn--dark' : '') . '">' . $lb . '</button></form> ';
      if ($admin && $v['estado'] === 'pendiente' && !nx_sala_titulares($pid)) echo (!empty($v['dec_a']) ? '<span class="small">Pedido al titular por correo (' . e(nx_env_mascara($v['dec_a'])) . ') el ' . e(nx_fecha($v['dec_env'])) . '</span><br>' : '') . (nx_sala_titular_email($pid, $a) ? '<form method="post" action="' . e($self) . '#envios" style="display:inline">' . nx_csrf_campo() . '<input type="hidden" name="accion" value="envio_pedir"><input type="hidden" name="e" value="' . e($ek) . '"><button class="btn btn--small btn--dark">' . (!empty($v['dec_a']) ? 'Reenviar al titular' : 'Enviar al titular') . '</button></form><p class="small" style="margin:6px 0 2px">o, si ya lo autorizó por otra vía:</p>' : '') . '<form method="post" action="' . e($self) . '#envios" class="stack" style="gap:4px;margin-bottom:6px">' . nx_csrf_campo() . '<input type="hidden" name="accion" value="envio_autorizar"><input type="hidden" name="e" value="' . e($ek) . '"><input name="evidencia" maxlength="300" placeholder="Si el titular lo autorizó fuera: cómo y cuándo" aria-label="Evidencia de la autorización"' . $mk('evidencia:' . $ek) . '>' . $nota('evidencia:' . $ek) . '<button class="btn btn--small btn--dark">Registrar autorización y enviar</button></form>';
      if ($admin && $vig && !$cuenta && ($tk = nx_env_token($v)) !== '') echo '<details class="small" style="margin-bottom:6px"><summary>Enlace</summary><input readonly value="' . e(nx_env_url($tk)) . '" aria-label="Enlace protegido" style="width:100%"><span>Personal: pide un código que llega a ' . e($v['email']) . '.</span></details>';
      if ($admin && $vig && !$cuenta && !empty($v['disp_h'])) echo '<form method="post" action="' . e($self) . '#envios" style="display:inline">' . nx_csrf_campo() . '<input type="hidden" name="accion" value="envio_dispositivo"><input type="hidden" name="e" value="' . e($ek) . '"><button class="btn btn--small" title="Si cambió de ordenador o de móvil">Permitir otro dispositivo</button></form> ';
      if ($cuenta && $v['estado'] === 'enviado') echo '<form method="post" action="' . e($self) . '#envios" style="display:inline">' . nx_csrf_campo() . '<input type="hidden" name="accion" value="envio_renovar"><input type="hidden" name="e" value="' . e($ek) . '"><button class="btn btn--small">Renovar 30 días</button></form> ';
      if ($v['estado'] === 'pendiente' || $vig) echo '<form method="post" action="' . e($self) . '" style="display:inline">' . nx_csrf_campo() . '<input type="hidden" name="accion" value="envio_revocar"><input type="hidden" name="e" value="' . e($ek) . '"><button class="btn btn--small">' . ($v['estado'] === 'pendiente' ? 'Anular' : ($cuenta ? 'Retirar acceso' : 'Cortar enlace')) . '</button></form>';
      echo '</td></tr>';
    }
    echo '</tbody></table>';
  }
  echo '</div></div>';
}
if ($admin || $acc['modo'] === 'titular') {
  $docsAll = $sala['docs']; $log = array_reverse(array_slice($sala['accesos'], -200));
  echo '<div class="dossier" id="registro"><p class="dossier-head"><strong>Registro de accesos</strong> <span class="small">· últimos 200 movimientos · ' . (function ($r) { return $r[1] ? ($r[0] ? '<span class="state state--ok">Registro íntegro: ' . $r[1] . ' movimientos encadenados</span>' : '<span class="state state--stop">⚠ El registro no cuadra: avise a administración</span>') : 'registro encadenado activo'; })(nx_sala_integro($pid)) . '</span></p><div style="padding:10px 20px 16px;overflow-x:auto">';
  if (!$log) echo '<p class="ap-empty small">Nadie ha entrado todavía.</p>';
  else {
    echo '<table class="sala-tab small"><tbody>';
    foreach ($log as $l) echo '<tr><td style="white-space:nowrap">' . e((new DateTime($l['f']))->setTimezone(new DateTimeZone('Europe/Madrid'))->format('d/m/Y H:i')) . '</td><td>' . e(($a['usuarios'][$l['u']]['nombre'] ?? '') ?: $l['u']) . ' <span class="small">' . e($l['u']) . '</span></td><td>' . e($l['q'] . ($l['d'] && isset($docsAll[$l['d']]) && $l['p'] ? ' · «' . $docsAll[$l['d']]['titulo'] . '» pág. ' . $l['p'] : '')) . '</td></tr>';
    echo '</tbody></table>';
  }
  echo '</div></div>';
}
echo '</div></section>';
nx_pie();
