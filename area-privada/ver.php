<?php
/* NEXBISSA — Envío protegido: el destinatario abre el enlace, verifica su correo con un código, acepta un compromiso
 * de confidencialidad y ve las páginas (con su identidad) sin poder descargarlas. Ver privado/area/salas.php. */
require __DIR__ . '/../privado/area/nucleo.php';
nx_sesion();
$t = (string) ($_GET['t'] ?? $_POST['t'] ?? '');
$f = nx_env_buscar($t);
$pinta = function ($titulo, $html) { nx_cabecera($titulo); echo '<section class="section section--hormigon ap-top"><div class="wrap stack" style="gap:20px;max-width:900px">' . $html . '</div></section>'; nx_pie(); exit; };
if (!$f) $pinta('Documento protegido', '<p class="alert alert--stop">Este enlace no es válido.</p>');
[$pid, $eid, $env] = $f;
if (!nx_env_vigente($env)) $pinta('Documento protegido', '<p class="alert alert--stop">Este enlace ya no está activo. Si necesita la documentación, pídasela a su contacto en NEXBISSA.</p>');
$k = 'nx_env_' . $eid; $ses = $_SESSION[$k] ?? [];
/* El enlace queda atado al primer navegador donde se abrió: si se reenvía y se intenta abrir en otro, se bloquea y se avisa. */
$ckD = 'NXENV' . substr($eid, 1); $valD = (string) ($_COOKIE[$ckD] ?? '');
if (!empty($env['disp_h']) && !hash_equals((string) $env['disp_h'], hash('sha256', $valD))) {
  if (empty($_SESSION['nx_env_bloq'][$eid])) {
    $_SESSION['nx_env_bloq'][$eid] = 1;
    nx_sala_anotar($pid, $env['email'], '', 0, 'BLOQUEADO: intento de abrir el enlace desde otro dispositivo');
    $txtB = "Alguien ha intentado abrir desde OTRO dispositivo el enlace protegido de $pid enviado a {$env['nombre']} ({$env['empresa']}) <{$env['email']}>. Se ha bloqueado.\n\nPuede ser que lo haya reenviado, o que esa persona haya cambiado de ordenador o de móvil. Si es lo segundo, puede permitir otro dispositivo desde la sala:\n" . nx_base() . '/sala.php?id=' . rawurlencode($pid) . "#envios\n";
    nx_avisar("NEXBISSA · $pid · ALERTA: enlace abierto desde otro dispositivo", $txtB);
    nx_sala_avisar_titulares($pid, "NEXBISSA · $pid · Hemos bloqueado un intento de acceso", $txtB);
  }
  $pinta('Documento protegido', '<p class="alert alert--stop">Este enlace es personal y ya se abrió en otro dispositivo, así que aquí no se puede abrir. Si ha cambiado de ordenador o de móvil, pida a su contacto en NEXBISSA que lo habilite.</p>');
}
$dentro = !empty($ses['ok']) && time() - $ses['ok'] < NX_ENV_SESION;
$self = 'ver.php?t=' . rawurlencode($t);
$msg = ''; $err = '';
if (!$dentro && (int) $env['aperturas'] >= (int) $env['max']) $pinta('Documento protegido', '<p class="alert alert--stop">Se ha alcanzado el número máximo de aperturas de este enlace. Si necesita verlo de nuevo, pídaselo a su contacto en NEXBISSA.</p>');
if (!$dentro && $_SERVER['REQUEST_METHOD'] === 'POST' && nx_csrf_ok()) {
  $acc = nx_post('accion', 12);
  if ($acc === 'codigo') {
    if ((int) ($env['codigos'] ?? 0) >= 8) $err = 'Se han pedido demasiados códigos para este enlace. Pida uno nuevo a su contacto en NEXBISSA.';
    else {
      $cod = (string) random_int(100000, 999999);
      nx_modificar('salas', function (&$s) use ($pid, $eid, $cod) { $e = &$s['proyectos'][$pid]['envios'][$eid]; $e['cod_h'] = hash('sha256', $cod . '|' . $eid); $e['cod_exp'] = time() + 900; $e['cod_int'] = 0; $e['codigos'] = (int) ($e['codigos'] ?? 0) + 1; });
      nx_mail($env['email'], 'NEXBISSA · Su código de acceso: ' . $cod, "Hola, {$env['nombre']}:\n\nSu código para ver la documentación protegida es:\n\n$cod\n\nCaduca en 15 minutos. Si no lo ha pedido usted, ignore este mensaje.\n\nNEXBISSA\n");
      $_SESSION[$k]['cod'] = 1; $ses = $_SESSION[$k]; $msg = 'Le hemos enviado un código a ' . nx_env_mascara($env['email']) . '. Revise también la carpeta de correo no deseado.';
    }
  } elseif ($acc === 'verificar' && !empty($ses['cod'])) {
    $env = nx_env_buscar($t)[2];
    $c = preg_replace('/\D/', '', nx_post('codigo', 12));
    if ((int) ($env['cod_int'] ?? 0) >= 5 || time() > (int) ($env['cod_exp'] ?? 0)) $err = 'El código ha caducado o se ha equivocado demasiadas veces. Pida uno nuevo.';
    elseif (!hash_equals((string) ($env['cod_h'] ?? ''), hash('sha256', $c . '|' . $eid))) {
      nx_modificar('salas', function (&$s) use ($pid, $eid) { $s['proyectos'][$pid]['envios'][$eid]['cod_int'] = (int) ($s['proyectos'][$pid]['envios'][$eid]['cod_int'] ?? 0) + 1; });
      $err = 'El código no es correcto.';
      if ((int) ($env['cod_int'] ?? 0) + 1 === 3) { nx_sala_anotar($pid, $env['email'], '', 0, 'ALERTA: 3 códigos fallidos seguidos'); nx_avisar("NEXBISSA · $pid · ALERTA: códigos fallidos", "Se han introducido 3 códigos incorrectos seguidos en el enlace protegido de $pid enviado a {$env['nombre']} <{$env['email']}>. Puede ser un error o alguien sin acceso a su correo.\n" . nx_base() . '/sala.php?id=' . rawurlencode($pid) . "#envios\n"); }
    }
    else { nx_modificar('salas', function (&$s) use ($pid, $eid) { $s['proyectos'][$pid]['envios'][$eid]['cod_h'] = ''; }); $_SESSION[$k]['ver'] = 1; $ses = $_SESSION[$k]; }
  } elseif ($acc === 'aceptar' && !empty($ses['ver'])) {
    if (nx_post('acepto') !== '1') $err = 'Para ver la documentación, marque la casilla y acepte el compromiso.';
    else {
      $_SESSION[$k]['ok'] = time(); $_SESSION[$k]['rastro'] = strtoupper(bin2hex(random_bytes(4)));
      if (empty($env['disp_h'])) { $vD = bin2hex(random_bytes(24)); nx_set_cookie($ckD, $vD, max(time() + 3600, strtotime($env['hasta']))); nx_modificar('salas', function (&$s) use ($pid, $eid, $vD) { $s['proyectos'][$pid]['envios'][$eid]['disp_h'] = hash('sha256', $vD); $s['proyectos'][$pid]['envios'][$eid]['disp_f'] = date('c'); }); }
      $red = nx_red_h(); $redNueva = !empty($env['red_h']) && !hash_equals((string) $env['red_h'], $red);
      nx_modificar('salas', function (&$s) use ($pid, $eid, $red) { $e = &$s['proyectos'][$pid]['envios'][$eid]; $e['aperturas'] = (int) ($e['aperturas'] ?? 0) + 1; $e['ultima'] = date('c'); if (empty($e['red_h'])) $e['red_h'] = $red; });
      if ($redNueva) { nx_sala_anotar($pid, $env['email'], '', 0, 'AVISO: abre desde una red o lugar distinto al de la primera vez'); nx_avisar("NEXBISSA · $pid · aviso: {$env['nombre']} abre desde otra red", "{$env['nombre']} <{$env['email']}> ha abierto el enlace protegido de $pid desde una red o un lugar distinto al de la primera vez (mismo dispositivo). Puede ser normal (otra wifi, viaje) o no.\n" . nx_base() . '/sala.php?id=' . rawurlencode($pid) . "#registro\n"); }
      nx_sala_anotar($pid, $env['email'], '', 0, 'envío protegido: verifica su correo, acepta el compromiso (huella ' . substr(nx_env_huella(), 0, 12) . ') y abre');
      nx_registro($env['email'], "envío protegido $pid/$eid · abre (acepta el compromiso, huella " . nx_env_huella() . ')');
      $txt = "{$env['nombre']} ({$env['empresa']}) <{$env['email']}> acaba de abrir la documentación protegida de $pid que se le envió (" . nx_sala_ahora() . ", hora de Madrid). Apertura " . ((int) $env['aperturas'] + 1) . " de {$env['max']}.\n\n" . nx_base() . '/sala.php?id=' . rawurlencode($pid) . "#registro\n";
      nx_avisar("NEXBISSA · $pid · {$env['nombre']} abre la documentación", $txt);
      nx_sala_avisar_titulares($pid, "NEXBISSA · $pid · {$env['nombre']} ha abierto su documentación", $txt);
      header('Location: ' . $self, true, 303); exit;
    }
  }
}
nx_cabeceras();
nx_cabecera('Documentación confidencial');
$wm = 'CONFIDENCIAL · ' . $env['nombre'] . ' · ' . $env['email'] . ' · ' . nx_sala_ahora();
$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="480" height="240"><text x="10" y="140" transform="rotate(-20 240 120)" font-family="Arial,sans-serif" font-size="14" fill="#122238" fill-opacity="0.08">' . htmlspecialchars($wm, ENT_XML1) . '</text></svg>';
echo '<style>.sala-wm{position:fixed;inset:0;z-index:9999;pointer-events:none;background-image:url("data:image/svg+xml;base64,' . base64_encode($svg) . '")}body{-webkit-user-select:none;user-select:none;-webkit-touch-callout:none}input,textarea{-webkit-user-select:text;user-select:text}@media print{body *{visibility:hidden!important}body::after{content:"Documento no imprimible · documentación confidencial de NEXBISSA";visibility:visible}}.sala-pag{display:block;width:100%;max-width:1000px;height:auto;margin:0 auto;border:1px solid rgba(18,34,56,.15);background:#fff}.sala-nav{display:flex;gap:12px;align-items:center;justify-content:center;flex-wrap:wrap}</style><div class="sala-wm" aria-hidden="true"></div><script src="demo.js?v=1" defer></script>';
echo '<section class="section section--hormigon ap-top"><div class="wrap stack" style="gap:20px;max-width:1000px">';
echo '<div class="stack" style="gap:6px"><p class="eyebrow">NEXBISSA · documentación confidencial · ' . e($pid) . '</p><h1 class="h-section">Documentación para ' . e($env['nombre']) . '</h1></div>';
if ($msg) echo '<p class="alert" role="status">' . e($msg) . '</p>';
if ($err) echo '<p class="alert alert--stop" role="alert">' . e($err) . '</p>';
$form = function ($accion, $dentroHtml) use ($t) { return '<form method="post" action="ver.php" class="stack" style="gap:10px">' . nx_csrf_campo() . '<input type="hidden" name="t" value="' . e($t) . '"><input type="hidden" name="accion" value="' . $accion . '">' . $dentroHtml . '</form>'; };
if (!$dentro) {
  if (empty($ses['cod'])) {
    echo '<div class="dossier"><div class="stack" style="gap:10px;padding:16px 20px"><p>Para proteger esta documentación, primero comprobamos que es usted. Le enviaremos un código de 6 cifras a <b>' . e(nx_env_mascara($env['email'])) . '</b>.</p>' . $form('codigo', '<div><button class="btn btn--dark">Enviarme el código</button></div>') . '</div></div>';
  } elseif (empty($ses['ver'])) {
    echo '<div class="dossier"><div class="stack" style="gap:10px;padding:16px 20px"><p>Escriba el código que le hemos enviado a <b>' . e(nx_env_mascara($env['email'])) . '</b>.</p>' . $form('verificar', '<div class="ap-inline"><input name="codigo" inputmode="numeric" autocomplete="one-time-code" maxlength="8" placeholder="Código" required aria-label="Código"><button class="btn btn--dark">Comprobar</button></div>') . $form('codigo', '<div><button class="btn btn--small">Enviarme otro código</button></div>') . '</div></div>';
  } else {
    $li = ''; foreach (NX_ENV_COMPROMISO as $x) $li .= '<li>' . e($x) . '</li>';
    echo '<div class="dossier"><p class="dossier-head"><strong>Compromiso de confidencialidad</strong></p><ul>' . $li . '</ul><div style="padding:0 20px 18px">' . $form('aceptar', '<label class="check"><input type="checkbox" name="acepto" value="1" required> <span>Yo, ' . e($env['nombre']) . ' (' . e($env['empresa']) . '), acepto este compromiso</span></label><div><button class="btn btn--dark">Acepto y quiero ver la documentación</button></div>') . '</div></div><p class="small">Queda constancia de la aceptación, con su fecha y la huella del texto.</p>';
  }
  echo '</div></section>'; nx_pie(); exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && nx_csrf_ok() && nx_post('accion', 12) === 'mas' && empty($_SESSION[$k]['mas'])) {
  $_SESSION[$k]['mas'] = 1;
  nx_sala_anotar($pid, $env['email'], '', 0, 'pide ver más información (quiere firmar el acuerdo de confidencialidad)');
  nx_avisar("NEXBISSA · $pid · {$env['nombre']} quiere ver más información", "{$env['nombre']} ({$env['empresa']}) <{$env['email']}>, referido por " . ($env['referido'] ?? '—') . ", ha visto la documentación reservada de $pid y pide ver más información.\n\nSiguiente paso: enviarle el acuerdo de confidencialidad y no elusión (NDA-IN) y darle de alta. Cuando lo firme, pasará a «con acuerdo».\n\n" . nx_base() . '/sala.php?id=' . rawurlencode($pid) . "#envios\n");
  $msgMas = 'Gracias. Su contacto en NEXBISSA le enviará el acuerdo de confidencialidad; una vez firmado, podrá ver más información.';
}
$docs = nx_sala($pid)['docs'];
$mios = array_filter(array_intersect_key($docs, array_flip($env['docs'])), function ($d) { return !empty($d['activo']); });
$did = (string) ($_GET['d'] ?? '');
if ($did !== '' && isset($mios[$did])) {
  $d = $mios[$did]; $n = max(1, min((int) ($_GET['pg'] ?? 1), (int) $d['paginas']));
  if (empty($_SESSION[$k]['vistos'][$did])) { $_SESSION[$k]['vistos'][$did] = 1; nx_sala_anotar($pid, $env['email'], $did, 0, 'envío protegido: abre «' . $d['titulo'] . '»'); }
  $q = function ($pg) use ($self, $did) { return $self . '&d=' . rawurlencode($did) . '&pg=' . $pg; };
  $nav = '<div class="sala-nav">' . ($n > 1 ? '<a class="btn btn--small" href="' . e($q($n - 1)) . '">← Anterior</a>' : '') . '<span>Página <b>' . $n . '</b> de ' . (int) $d['paginas'] . '</span>' . ($n < $d['paginas'] ? '<a class="btn btn--small btn--dark" href="' . e($q($n + 1)) . '">Siguiente →</a>' : '') . '</div>';
  echo '<p><a href="' . e($self) . '">← Documentos</a></p><h2 class="h-sub">' . e($d['titulo']) . '</h2>' . $nav . '<img class="sala-pag" src="ver-img.php?t=' . e(rawurlencode($t)) . '&amp;d=' . e(rawurlencode($did)) . '&amp;p=' . $n . '" alt="Página ' . $n . '" draggable="false">' . $nav;
} else {
  echo '<div class="dossier"><p class="dossier-head"><strong>Documentos</strong> <span class="small">· solo visualización; cada página lleva su identidad</span></p><ul>';
  foreach ($mios as $dk => $d) echo '<li><a href="' . e($self . '&d=' . rawurlencode($dk)) . '">' . e($d['titulo']) . '</a> <span class="small">· ' . (int) $d['paginas'] . ' páginas</span></li>';
  if (!$mios) echo '<li>No hay documentos disponibles en este envío.</li>';
  echo '</ul></div><p class="small">La sesión de lectura dura 30 minutos; después le pediremos un código nuevo. Para cualquier consulta, escriba a su contacto en NEXBISSA.</p>';
  if (!empty($msgMas)) echo '<p class="alert" role="status">' . e($msgMas) . '</p>';
  elseif (empty($_SESSION[$k]['mas'])) echo '<div class="dossier"><div class="stack" style="gap:8px;padding:14px 20px"><p><b>¿Quiere ver más información del proyecto?</b> Para acceder a documentación confidencial, primero firmamos un acuerdo de confidencialidad y no elusión.</p><form method="post" action="' . e($self) . '">' . nx_csrf_campo() . '<input type="hidden" name="t" value="' . e($t) . '"><input type="hidden" name="accion" value="mas"><button class="btn btn--dark btn--small">Quiero ver más información</button></form></div></div>';
  else echo '<p class="small">Ya nos ha pedido más información: su contacto en NEXBISSA le escribirá.</p>';
}
echo '</div></section>';
nx_pie();
