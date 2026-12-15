<?php
/* NEXBISSA — firma en pantalla, asistida por el equipo. Para clientes a quienes les cuesta lo digital: la persona del equipo
 * prepara el documento en su tablet o móvil y el cliente solo lo lee y firma con el dedo, sin papel.
 * Solo para documentos de menor peso: formulario de alta con consentimiento, aprobación de la ficha anónima, acuse de entrega
 * y Carta de autorización para presentar (02b, sin importes).
 * Los contratos (Acuerdo Marco, Ficha de encargo, NDA) se firman en Zoho Sign o en papel.
 * Guarda una firma electrónica simple: el texto exacto que se mostró (con su huella SHA-256), las firmas, la hora del
 * servidor, quién asistió y el dispositivo. Después se registra con el modelo OP2 como «otro sistema de firma».
 *   firma.php?doc=alta&sid=SOL-…        firma.php?doc=anonima&id=NXB-…        firma.php?doc=entrega&id=NXB-…
 *   firma.php?ver=F-…                    certificado de una firma (para imprimir o guardar en PDF) */
require_once __DIR__ . '/../privado/area/nucleo.php';
$u = nx_exigir();
$a = nx_area();
$admin = nx_es_admin($u);
$miCod = $admin ? '' : nx_codigo_de($u, $a);
if (!$admin && !$miCod) { http_response_code(403); exit('Sin acceso.'); }
$dirF = nx_dir() . '/firmas';
$FX = [
 'es' => ['firma_t' => 'Firma', 'quien' => 'Nombre y apellidos de quien firma', 'cargo' => 'Cargo o en nombre de', 'firme' => 'Firme aquí con el dedo', 'borrar' => 'Borrar', 'firmar' => 'Firmar el documento', 'falta' => 'Falta la firma.', 'marque' => 'Marque lo que corresponda:', 'acceso_si' => 'Quiero acceder a la plataforma con mi correo', 'acceso_no' => 'Prefiero que me contacten por teléfono o en persona', 'correo' => 'Correo para recibir copia (opcional)', 'aviso' => 'Al firmar, se guarda este documento tal como lo ve, con su firma, la fecha y la hora. Recibirá una copia.'],
 'pt' => ['firma_t' => 'Assinatura', 'quien' => 'Nome completo de quem assina', 'cargo' => 'Cargo ou em nome de', 'firme' => 'Assine aqui com o dedo', 'borrar' => 'Apagar', 'firmar' => 'Assinar o documento', 'falta' => 'Falta a assinatura.', 'marque' => 'Marque o que corresponde:', 'acceso_si' => 'Quero acessar a plataforma com meu e-mail', 'acceso_no' => 'Prefiro ser contatado por telefone ou pessoalmente', 'correo' => 'E-mail para receber cópia (opcional)', 'aviso' => 'Ao assinar, este documento é guardado tal como você o vê, com sua assinatura, a data e a hora. Você receberá uma cópia.'],
 'en' => ['firma_t' => 'Signature', 'quien' => 'Full name of signatory', 'cargo' => 'Position or on behalf of', 'firme' => 'Sign here with your finger', 'borrar' => 'Clear', 'firmar' => 'Sign the document', 'falta' => 'The signature is missing.', 'marque' => 'Tick what applies:', 'acceso_si' => 'I want to access the platform with my email', 'acceso_no' => 'I prefer to be contacted by phone or in person', 'correo' => 'Email to receive a copy (optional)', 'aviso' => 'When you sign, this document is saved exactly as you see it, with your signature, the date and the time. You will receive a copy.'],
];
$inyectar = function ($html, $bloque) { $i = strrpos($html, '<div class="pr-pie">'); return $i === false ? str_replace('</body>', $bloque . '</body>', $html) : substr($html, 0, $i) . $bloque . substr($html, $i); };
$puede_ver = function ($F) use ($admin, $u, $a) {
  if ($admin || ($F['host'] ?? '') === $u) return true;
  return !empty($F['proyecto']) && (nx_proyectos_equipo($u, $a)[$F['proyecto']] ?? '') === 'completo';
};

/* ── Certificado ── */
if (isset($_GET['ver'])) {
  $fid = preg_replace('/[^A-Z0-9-]/', '', strtoupper((string) $_GET['ver']));
  $F = is_file("$dirF/$fid.json") ? json_decode(file_get_contents("$dirF/$fid.json"), true) : null;
  if (!$F || !$puede_ver($F)) { http_response_code(404); exit('Firma no encontrada.'); }
  $T = $FX[$F['lang']] ?? $FX['es'];
  $b = '<h2>' . e($T['firma_t']) . ' · ' . e($fid) . '</h2><div class="pr-grid" style="grid-template-columns:repeat(' . (empty($F['firma_equipo']) ? 1 : 2) . ',1fr)">';
  $b .= '<div class="pr-box"><img src="' . e($F['firma_cliente']) . '" alt="" style="max-width:100%;height:90px;display:block"><p style="margin:6px 0 0"><b>' . e($F['firmante']) . '</b>' . ($F['cargo'] ? ' · ' . e($F['cargo']) : '') . '</p></div>';
  if (!empty($F['firma_equipo'])) $b .= '<div class="pr-box"><img src="' . e($F['firma_equipo']) . '" alt="" style="max-width:100%;height:90px;display:block"><p style="margin:6px 0 0"><b>' . e($F['host_nombre']) . '</b> · NEXBISSA</p></div>';
  $b .= '</div>';
  if (!empty($F['marcas'])) $b .= '<p class="pr-small"><b>' . e($T['marque']) . '</b> ' . e(implode(' · ', $F['marcas'])) . '</p>';
  $b .= '<table style="margin-top:6px"><tbody>'
    . '<tr><th style="width:30%">Firmado el</th><td>' . e((new DateTime($F['fecha']))->setTimezone(new DateTimeZone('Europe/Madrid'))->format('d/m/Y H:i:s')) . ' (hora de Madrid · registro ' . e($F['fecha']) . ')</td></tr>'
    . ($F['acceso'] ? '<tr><th>Comunicación</th><td>' . e($F['acceso'] === 'si' ? $T['acceso_si'] : $T['acceso_no']) . '</td></tr>' : '')
    . '<tr><th>Forma</th><td>Firma electrónica simple en pantalla, asistida por NEXBISSA, en el dispositivo de la persona del equipo</td></tr>'
    . '<tr><th>Asistió</th><td>' . e($F['host_nombre']) . ($F['host_codigo'] ? ' (' . e($F['host_codigo']) . ')' : '') . ' · identidad comprobada con documento original: ' . e($F['identidad'] ?: 'no') . '</td></tr>'
    . '<tr><th>Huella del documento</th><td style="font-family:monospace;font-size:10px;word-break:break-all">SHA-256 ' . e($F['hash']) . '</td></tr>'
    . '<tr><th>Dispositivo</th><td class="pr-small">' . e(substr($F['agente'], 0, 160)) . '</td></tr>'
    . '<tr><th>Registro</th><td>' . e($F['ref_tipo']) . ' ' . e($F['ref']) . ' · se registra en el expediente con el modelo OP2</td></tr></tbody></table>';
  nx_cabeceras();
  if (!empty($_GET['ok'])) $b = '<p style="background:#E5F4E4;padding:8px 10px;font-weight:700">Firma guardada. Guarde este certificado en PDF, entréguele una copia a la persona y páselo a administración para el registro OP2.</p>' . $b;
  echo $inyectar(str_replace('Lea el documento y firme abajo.', 'Certificado de firma en pantalla · ' . e($fid), $F['html']), $b);
  exit;
}

/* ── Preparar y firmar ── */
$doc = (string) ($_GET['doc'] ?? $_POST['doc'] ?? '');
if (!in_array($doc, ['alta', 'anonima', 'entrega', 'autorizacion'], true)) { http_response_code(400); exit('Documento no válido.'); }
$_GET['doc'] = $doc;
$id = (string) ($_GET['id'] ?? $_POST['id'] ?? ''); $sid = (string) ($_GET['sid'] ?? $_POST['sid'] ?? '');
if ($id !== '') $_GET['id'] = $id; if ($sid !== '') $_GET['sid'] = $sid;
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && nx_post('accion', 20) === 'firmar') {
  $tok = nx_post('tok', 40); $S = $_SESSION['nx_firma'][$tok] ?? null;
  $fc = (string) ($_POST['firma_cliente'] ?? ''); $fe = (string) ($_POST['firma_equipo'] ?? '');
  $okImg = function ($x) { return strlen($x) < 400000 && preg_match('~^data:image/png;base64,[A-Za-z0-9+/=]+$~', $x); };
  $T = $FX[$S['lang'] ?? 'es'] ?? $FX['es'];
  if (!nx_csrf_ok() || !$S || $S['doc'] !== $doc) { $err = 'La sesión de firma ha caducado. Vuelva a abrir el documento.'; }
  elseif (nx_post('firmante', 160) === '') { $err = $T['quien']; }
  elseif (!$okImg($fc) || (in_array($doc, ['entrega', 'autorizacion'], true) && !$okImg($fe))) { $err = $T['falta']; }
  elseif (in_array($doc, ['alta', 'autorizacion'], true) && count(array_filter((array) ($_POST['marca'] ?? []))) < count($S['marcas_req'])) { $err = $T['marque']; }
  else {
    $marcas = array_values(array_intersect(array_keys($S['marcas']), array_map('strval', (array) ($_POST['marca'] ?? []))));
    $acceso = in_array(nx_post('acceso', 3), ['si', 'no'], true) ? nx_post('acceso', 3) : '';
    $fid = 'F-' . strtoupper(bin2hex(random_bytes(5)));
    $F = ['id' => $fid, 'doc' => $doc, 'ref' => $S['ref'], 'ref_tipo' => $doc === 'alta' ? 'Solicitud' : 'Expediente', 'proyecto' => $doc === 'alta' ? '' : $id,
      'lang' => $S['lang'], 'html' => $S['html'], 'hash' => $S['hash'], 'fecha' => date('c'), 'firmante' => nx_post('firmante', 160), 'cargo' => nx_post('cargo', 160),
      'correo_copia' => nx_email_ok(strtolower(nx_post('correo', 190))) ? strtolower(nx_post('correo', 190)) : '',
      'marcas' => array_map(function ($k) use ($S) { return $S['marcas'][$k]; }, $marcas), 'acceso' => $acceso,
      'firma_cliente' => $fc, 'firma_equipo' => in_array($doc, ['entrega', 'autorizacion'], true) ? $fe : '',
      'host' => $u, 'host_codigo' => $miCod, 'host_nombre' => $admin ? 'Administración NEXBISSA' : ($a['equipo'][$miCod]['nombre'] ?? $u),
      'identidad' => nx_post('identidad') === '1' ? (nx_post('id_tipo', 40) ?: 'sí') : '', 'ip' => nx_ip(), 'agente' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300)];
    if (!is_dir($dirF)) @mkdir($dirF, 0750, true);
    if (@file_put_contents("$dirF/$fid.json", json_encode($F, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX) === false) { $err = 'No se pudo guardar la firma.'; }
    else {
      unset($_SESSION['nx_firma'][$tok], $_SESSION['nx_filas'][$id], $_SESSION['nx_aut'][$id]);
      $enl = nx_base() . '/firma.php?ver=' . $fid;
      $docE = ['estado' => 'firmado', 'fecha' => date('Y-m-d'), 'version' => '', 'enlace' => $enl, 'contrapartes' => false, 'forma' => 'pantalla', 'original' => 'Firma en pantalla ' . $fid . ' (servidor)', 'op2' => '', 'firma' => $fid];
      nx_modificar('area', function (&$x) use ($doc, $sid, $id, $F, $fid, $docE, $u, $marcas, $acceso) {
        if ($doc === 'alta' && isset($x['solicitudes'][$sid])) {
          $x['solicitudes'][$sid]['presencial']['firma'] = $fid;
          $x['solicitudes'][$sid]['presencial']['consentimiento'] = 'firmado en pantalla (' . $fid . ')';
          if ($acceso === 'si' && !nx_sin_correo($x['solicitudes'][$sid]['datos']['email'] ?? '')) $x['solicitudes'][$sid]['presencial']['acceso'] = 'si';
        } elseif ($doc === 'anonima' && isset($x['proyectos'][$id])) {
          $x['proyectos'][$id]['anonimo_ok'] = ['hash' => nx_hash_anonimo($x['proyectos'][$id]), 'fecha' => date('c'), 'por' => $u, 'medio' => 'presencial', 'evidencia' => "Firma en pantalla $fid"];
          $x['proyectos'][$id]['documentos'][] = ['tipo' => 'OTRO', 'titulo' => 'Aprobación de la ficha anónima (firma en pantalla)'] + $docE;
          $x['proyectos'][$id]['historial'][] = ['fecha' => date('Y-m-d'), 'de' => '', 'a' => $x['proyectos'][$id]['etapa'], 'motivo' => 'Texto anónimo aprobado por el titular con firma en pantalla', 'ref' => $fid, 'por' => $u];
        } elseif ($doc === 'autorizacion' && isset($x['proyectos'][$id])) {
          $x['proyectos'][$id]['documentos'][] = ['tipo' => 'AUTORIZACION', 'titulo' => 'Carta de autorización para presentar (02b) · firma en pantalla'] + $docE;
          $x['proyectos'][$id]['historial'][] = ['fecha' => date('Y-m-d'), 'de' => '', 'a' => $x['proyectos'][$id]['etapa'], 'motivo' => 'Carta de autorización para presentar firmada en pantalla por el titular', 'ref' => $fid, 'por' => $u];
        } elseif ($doc === 'entrega' && isset($x['proyectos'][$id])) {
          $x['proyectos'][$id]['documentos'][] = ['tipo' => 'OTRO', 'titulo' => 'Acuse de entrega de documentos (firma en pantalla)'] + $docE;
        }
        if ($id !== '' && isset($x['proyectos'][$id])) $x['proyectos'][$id]['actualizado'] = date('Y-m-d');
      });
      nx_registro($u, "firma en pantalla $fid · $doc · " . ($sid ?: $id) . ' · ' . $F['firmante']);
      $copia = $F['correo_copia'] ?: ($doc === 'alta' && !nx_sin_correo($a['solicitudes'][$sid]['datos']['email'] ?? '@sin-correo.invalid') ? $a['solicitudes'][$sid]['datos']['email'] : '');
      if ($copia) nx_mail($copia, 'NEXBISSA · ' . $F['firmante'] . ' · copia de su firma', "Hola:\n\nQueda registrada su firma del documento «" . strip_tags(preg_replace('~.*<h1>(.*?)</h1>.*~s', '$1', $F['html'])) . "» el " . date('d/m/Y H:i', strtotime($F['fecha'])) . ".\nReferencia: $fid · huella SHA-256 {$F['hash']}\n\nLa persona de NEXBISSA que le atendió le hará llegar el documento completo en PDF. Si tiene cualquier duda, escriba a access@nexbissa.com.\n\nNEXBISSA\n");
      nx_avisar("NEXBISSA · firma en pantalla $fid", "{$F['host_nombre']} ha recogido una firma en pantalla.\n\nDocumento: $doc · " . ($sid ?: $id) . "\nFirma: {$F['firmante']}\n\nCertificado: $enl\nRegístrelo con el modelo OP2 (otro sistema de firma) en 5 días hábiles.\n");
      if ($doc === 'autorizacion') nx_evento($id, 'autorización del titular', "El titular ha firmado en pantalla la Carta de autorización para presentar $id ($fid).", $u, ['hito' => true, 'anon' => "El titular del proyecto $id ha firmado la autorización para presentarlo."]);
      header('Location: firma.php?ver=' . $fid . '&ok=1', true, 303); exit;
    }
  }
}

/* Acuse de entrega: primero se escriben los documentos que se entregan. */
if ($doc === 'entrega' && $_SERVER['REQUEST_METHOD'] === 'POST' && nx_post('accion', 20) === 'filas' && nx_csrf_ok()) {
  $filas = [];
  foreach ((array) ($_POST['f'] ?? []) as $r) { $r = array_map(function ($x) { return mb_substr(trim((string) $x), 0, 160); }, array_pad(array_values((array) $r), 5, '')); if ($r[0] !== '') $filas[] = array_slice($r, 0, 5); }
  $_SESSION['nx_filas'][$id] = array_slice($filas, 0, 12);
}
if ($doc === 'entrega' && empty($_SESSION['nx_filas'][$id])) {
  $p = $a['proyectos'][$id] ?? null;
  if (!$p || (!$admin && (nx_proyectos_equipo($u, $a)[$id] ?? '') !== 'completo')) { http_response_code(403); exit('Sin acceso a este expediente.'); }
  nx_cabecera('Acuse de entrega', $u); ?>
<section class="section section--hormigon ap-top"><div class="wrap stack" style="gap:20px">
<div class="stack" style="gap:8px"><p class="eyebrow"><?= e($id) ?> · firma en pantalla</p><h1 class="h-section">Acuse de entrega</h1>
<p class="ap-text">Escriba los documentos que le entregan. Después la persona y usted firman en esta pantalla.</p></div>
<form method="post" action="firma.php?doc=entrega&amp;id=<?= e(rawurlencode($id)) ?>" class="ap-box stack" style="gap:8px"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="filas">
<?php for ($i = 0; $i < 6; $i++): ?><div class="ap-inline"><input name="f[<?= $i ?>][0]" placeholder="Documento" aria-label="Documento" style="min-width:240px"><input name="f[<?= $i ?>][1]" placeholder="Versión" size="7" aria-label="Versión"><input name="f[<?= $i ?>][2]" placeholder="Páginas" size="6" aria-label="Páginas"><select name="f[<?= $i ?>][3]" aria-label="Original o copia"><option>Original</option><option>Copia</option></select><input name="f[<?= $i ?>][4]" placeholder="Observaciones" aria-label="Observaciones"></div><?php endfor; ?>
<div><button class="btn btn--dark btn--small">Continuar a la firma</button></div></form>
</div></section>
<?php nx_pie(); exit;
}
if ($doc === 'entrega') $GLOBALS['NX_FILAS'] = $_SESSION['nx_filas'][$id];

/* Carta de autorización (02b): primero se completa el cuadro con el titular; después firman él y NEXBISSA. */
if ($doc === 'autorizacion') {
  $p = $a['proyectos'][$id] ?? null;
  if (!$p || (!$admin && (nx_proyectos_equipo($u, $a)[$id] ?? '') !== 'completo')) { http_response_code(403); exit('Sin acceso a este expediente.'); }
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && nx_post('accion', 20) === 'cuadro' && nx_csrf_ok()) {
    $c = []; foreach (['titular' => 200, 'como' => 120, 'proyecto' => 240, 'ubicacion' => 160, 'inversores' => 300, 'plazo' => 80, 'ficha' => 120] as $k => $m) $c[$k] = nx_post($k, $m);
    if ($c['titular'] !== '' && $c['proyecto'] !== '' && $c['inversores'] !== '' && $c['plazo'] !== '') $_SESSION['nx_aut'][$id] = $c; else $err = 'Complete titular, proyecto, inversores y plazo.';
  }
  if (empty($_SESSION['nx_aut'][$id])) {
    $fi = ''; foreach ($p['documentos'] ?? [] as $d) if (($d['tipo'] ?? '') === 'FICHA' && ($d['estado'] ?? '') === 'firmado') $fi = trim(($d['titulo'] ?? 'Ficha') . ' · ' . nx_fecha($d['fecha'] ?? ''));
    $def = ['titular' => $p['promotor'] ?? '', 'como' => 'Titular (propietario)', 'proyecto' => $id . ' · ' . ($p['nombre'] ?? ''), 'ubicacion' => $p['pais'] ?? '',
      'inversores' => 'Los que NEXBISSA le presente y el Titular acepte por escrito', 'plazo' => '6 meses desde la firma, renovables con la Ficha', 'ficha' => $fi];
    nx_cabecera('Carta de autorización', $u); ?>
<section class="section section--hormigon ap-top"><div class="wrap stack" style="gap:20px">
<div class="stack" style="gap:8px"><p class="eyebrow"><?= e($id) ?> · firma en pantalla</p><h1 class="h-section">Carta de autorización para presentar el proyecto</h1>
<p class="ap-text">Complete el cuadro con el titular. Después la leerá en su idioma y firmarán él y usted en esta pantalla. Sin exclusividad: el titular sigue libre de vender a otros; solo quedan protegidos los inversores que presente NEXBISSA.</p></div>
<?php if ($err): ?><p class="alert alert--stop"><?= e($err) ?></p><?php endif; ?>
<form method="post" action="firma.php?doc=autorizacion&amp;id=<?= e(rawurlencode($id)) ?>&amp;lang=<?= e(nx_lang()) ?>" class="ap-box stack" style="gap:8px"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="cuadro">
<?php foreach (['titular' => 'Titular (nombre o razón social, documento o registro)', 'como' => 'Firma como (titular, administrador de…, apoderado de…)', 'proyecto' => 'Proyecto', 'ubicacion' => 'Ubicación general (sin dirección exacta)', 'inversores' => 'Inversores a los que se autoriza presentar', 'plazo' => 'Plazo', 'ficha' => 'Ficha de Operación de referencia (si ya está firmada)'] as $k => $lab): ?>
<div class="field"><label for="a_<?= $k ?>"><?= e($lab) ?></label><input id="a_<?= $k ?>" name="<?= $k ?>" value="<?= e($_POST[$k] ?? $def[$k]) ?>"></div>
<?php endforeach; ?>
<p class="small">Idioma de la carta: <?php foreach (['es' => 'Español', 'pt' => 'Português', 'en' => 'English'] as $lk => $ln): ?><a href="firma.php?doc=autorizacion&amp;id=<?= e(rawurlencode($id)) ?>&amp;lang=<?= $lk ?>"><?= $lk === nx_lang() ? '<b>' . $ln . '</b>' : $ln ?></a> <?php endforeach; ?></p>
<div><button class="btn btn--dark btn--small">Continuar a la firma</button></div></form>
</div></section>
<?php nx_pie(); exit;
  }
  $GLOBALS['NX_AUT'] = $_SESSION['nx_aut'][$id];
}

/* El documento se genera con imprimir.php: lo que se ve es exactamente lo que se guarda. */
$GLOBALS['NX_EMBED'] = true;
ob_start(); include __DIR__ . '/imprimir.php'; $html = ob_get_clean();
$lang = nx_lang(); $T = $FX[$lang] ?? $FX['es'];
$marcas = []; $req = [];
if ($doc === 'alta') {
  $sol = $a['solicitudes'][$sid] ?? [];
  foreach (($sol['declaraciones'] ?? []) as $k) if ($k !== 'decl_privacidad') { $marcas[$k] = t($k); $req[] = $k; }
  $marcas['consiento'] = ['es' => 'He leído la información de protección de datos y acepto el tratamiento de mis datos para gestionar mi registro.', 'pt' => 'Li as informações de proteção de dados e autorizo o tratamento dos meus dados para gerenciar meu cadastro.', 'en' => 'I have read the data protection information and agree to the processing of my data to handle my registration.'][$lang];
  $req[] = 'consiento';
  $nomF = trim(($sol['datos']['nombre'] ?? '') . ' ' . ($sol['datos']['apellidos'] ?? '')); $cargoF = trim(($sol['datos']['cargo'] ?? '') . ' · ' . ($sol['datos']['entidad'] ?? ''), ' ·');
} elseif ($doc === 'anonima') {
  $marcas['aprueba'] = ['es' => 'Apruebo el texto de la ficha anónima.', 'pt' => 'Aprovo o texto da ficha anônima.', 'en' => 'I approve the text of the anonymous profile.'][$lang];
  $nomF = ''; $cargoF = $a['proyectos'][$id]['promotor'] ?? '';
} elseif ($doc === 'autorizacion') {
  $marcas['autoriza'] = ['es' => 'Autorizo a NEXBISSA a presentar el proyecto en los términos de esta carta.', 'pt' => 'Autorizo a NEXBISSA a apresentar o projeto nos termos desta carta.', 'en' => 'I authorise NEXBISSA to present the project on the terms of this letter.'][$lang];
  $req[] = 'autoriza';
  $nomF = ''; $cargoF = $GLOBALS['NX_AUT']['como'] ?? '';
} else { $nomF = ''; $cargoF = ''; }
$tok = bin2hex(random_bytes(12));
$_SESSION['nx_firma'] = array_slice(($_SESSION['nx_firma'] ?? []), -4, 4, true);
$_SESSION['nx_firma'][$tok] = ['doc' => $doc, 'ref' => $doc === 'alta' ? $sid : $id, 'html' => $html, 'hash' => hash('sha256', $html), 'lang' => $lang, 'marcas' => $marcas, 'marcas_req' => $req];
$self = 'firma.php?doc=' . rawurlencode($doc) . ($id !== '' ? '&id=' . rawurlencode($id) : '') . ($sid !== '' ? '&sid=' . rawurlencode($sid) : '') . '&lang=' . $lang;
ob_start(); ?>
<style>
.fx { margin-top: 18px; border: 2px solid #0E2A47; padding: 14px 16px; background: #F7F9FB; }
.fx h2 { margin-top: 0; }
.fx label { display: block; margin: 6px 0; }
.fx input[type=text], .fx input[type=email] { width: 100%; font: inherit; padding: 9px 10px; border: 1px solid #9AA7B5; background: #fff; }
.fx-pad { width: 100%; height: 170px; background: #fff; border: 1px dashed #4A5868; touch-action: none; display: block; }
.fx-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.fx-btns { display: flex; gap: 10px; align-items: center; margin-top: 10px; flex-wrap: wrap; }
.fx button { font: inherit; padding: 10px 16px; border: 1px solid #0E2A47; background: #fff; color: #0E2A47; cursor: pointer; }
.fx button.fx-ok { background: #0E2A47; color: #fff; font-weight: 700; padding: 12px 22px; }
.fx-err { color: #8A2E12; font-weight: 700; }
.fx-eq { border-top: 1px solid #9AA7B5; margin-top: 12px; padding-top: 8px; font-size: 12px; color: #4A5868; }
@media (max-width: 700px) { .fx-row { grid-template-columns: 1fr; } }
@media print { .fx { display: none; } }
</style>
<form method="post" action="<?= e($self) ?>" class="fx fx-form"><?= nx_csrf_campo() ?>
<input type="hidden" name="accion" value="firmar"><input type="hidden" name="tok" value="<?= e($tok) ?>"><input type="hidden" name="doc" value="<?= e($doc) ?>"><input type="hidden" name="id" value="<?= e($id) ?>"><input type="hidden" name="sid" value="<?= e($sid) ?>">
<h2><?= e($T['firma_t']) ?></h2>
<?php if ($err): ?><p class="fx-err"><?= e($err) ?></p><?php endif; ?>
<?php if ($marcas): ?><p><b><?= e($T['marque']) ?></b></p><?php foreach ($marcas as $k => $l): ?><label><input type="checkbox" name="marca[]" value="<?= e($k) ?>"> <?= e($l) ?></label><?php endforeach; endif; ?>
<?php if ($doc === 'alta'): ?><label><input type="radio" name="acceso" value="si"> <?= e($T['acceso_si']) ?></label><label><input type="radio" name="acceso" value="no" checked> <?= e($T['acceso_no']) ?></label><?php endif; ?>
<div class="fx-row"><label><?= e($T['quien']) ?><input type="text" name="firmante" value="<?= e($nomF) ?>" required></label><label><?= e($T['cargo']) ?><input type="text" name="cargo" value="<?= e($cargoF) ?>"></label></div>
<label><?= e($T['firme']) ?></label>
<canvas class="fx-pad" id="pad1" data-campo="fc"></canvas><input type="hidden" name="firma_cliente" id="fc" class="fx-firma" required-firma>
<div class="fx-btns"><button type="button" data-borrar="pad1"><?= e($T['borrar']) ?></button></div>
<?php if (in_array($doc, ['entrega', 'autorizacion'], true)): ?>
<label style="margin-top:12px"><?= $doc === 'autorizacion' ? (($p['modelo'] ?? '') === '2' ? 'Firma por GO2RING, C.A. (NEXBISSA), en conformidad (dos directores; el segundo firma en el sistema de firma o en papel)' : 'Firma por GO2RING, S.L. (NEXBISSA), en conformidad') : 'Firma de quien recibe (equipo NEXBISSA)' ?></label>
<canvas class="fx-pad" id="pad2" data-campo="fe"></canvas><input type="hidden" name="firma_equipo" id="fe" class="fx-firma" required-firma>
<div class="fx-btns"><button type="button" data-borrar="pad2"><?= e($T['borrar']) ?></button></div>
<?php endif; ?>
<label><?= e($T['correo']) ?><input type="email" name="correo"></label>
<p class="pr-small"><?= e($T['aviso']) ?></p>
<div class="fx-eq"><b>Para la persona de NEXBISSA:</b> <label style="display:inline"><input type="checkbox" name="identidad" value="1"> He comprobado su identidad con un documento original (no se guarda copia)</label> · tipo: <input type="text" name="id_tipo" placeholder="DNI, pasaporte, cédula" style="width:auto;display:inline-block;padding:4px 6px"></div>
<p class="fx-err fx-aviso" hidden><?= e($T['falta']) ?></p>
<div class="fx-btns"><button class="fx-ok" type="submit"><?= e($T['firmar']) ?></button></div>
</form>
<?php $panel = ob_get_clean();
nx_cabeceras();
echo $inyectar($html, $panel);
