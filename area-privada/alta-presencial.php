<?php
/* NEXBISSA — alta presencial o asistida. Una persona del equipo (o administración) registra a un titular o a un partner
 * que no usa la web: en una reunión, por teléfono o a partir de un formulario en papel. Crea la misma solicitud que la web,
 * con el canal, el consentimiento firmado en papel y dónde se guarda el original. Administración la aprueba como cualquier otra.
 * Si la persona no tiene correo, se le asigna una dirección interna y se gestiona por su canal hasta que pase a digital. */
require __DIR__ . '/../privado/area/nucleo.php';
$u = nx_exigir();
$a = nx_area();
$admin = nx_es_admin($u);
$miCod = $admin ? '' : nx_codigo_de($u, $a);
if (!$admin && !$miCod) { header('Location: panel.php'); exit; }
$puerta = (($_GET['puerta'] ?? $_POST['puerta'] ?? '') === 'valorar') ? 'valorar' : 'presentar';
$PERFILES = $puerta === 'presentar' ? ['promotor', 'empresa', 'intermediario'] : ['inversor_profesional', 'family_office', 'fondo', 'banco', 'empresa_partner', 'operador'];
$RANGOS = array_keys(t('rangos')); $PARTS = array_keys(t('participaciones'));
$CAN = array_diff_key(NX_CANALES, ['web' => 1]);
function lp($k, $ok) { $v = isset($_POST[$k]) && is_array($_POST[$k]) ? array_map('strval', $_POST[$k]) : []; return array_values(array_intersect($ok, $v)); }
$v = ['modo' => 'pantalla', 'lang' => 'es', 'canal' => 'presencial', 'fecha_alta' => date('Y-m-d'), 'acceso' => 'no', 'busca' => [], 'sectores' => [], 'rangos' => [], 'participaciones' => [], 'originador' => $miCod];
$err = []; $hecho = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && nx_csrf_ok()) {
  foreach (['nombre' => 80, 'apellidos' => 120, 'cargo' => 120, 'email' => 190, 'telefono' => 40, 'entidad' => 160, 'pais_entidad' => 80, 'web' => 200,
            'perfil' => 30, 'mandato' => 3, 'sector' => 40, 'pais_proyecto' => 80, 'rango' => 4, 'descripcion' => 600, 'paises' => 300,
            'canal' => 20, 'lugar' => 120, 'fecha_alta' => 10, 'original' => 200, 'acceso' => 3, 'notas' => 600, 'lang' => 2, 'originador' => 7, 'modo' => 10] as $k => $max) $v[$k] = nx_post($k, $max);
  $pant = $v['modo'] === 'pantalla';
  $v['email'] = strtolower($v['email']);
  if (!$admin) $v['originador'] = $miCod; else $v['originador'] = strtoupper($v['originador']);
  if ($v['originador'] !== '' && !nx_originador($v['originador'], $a)) $err['originador'] = 1;
  $v['busca'] = lp('busca', $PARTS); $v['sectores'] = lp('sectores', array_keys(NX_SECTORES)); $v['rangos'] = lp('rangos', $RANGOS); $v['participaciones'] = lp('participaciones', $PARTS);
  foreach (['nombre', 'apellidos', 'entidad', 'pais_entidad', 'lugar'] as $k) if ($v[$k] === '') $err[$k] = 1;
  if ($v['email'] !== '' && !nx_email_ok($v['email'])) $err['email'] = 1;
  if ($v['email'] === '' && $v['telefono'] === '') $err['telefono'] = 1;
  if ($v['email'] === '' && $v['acceso'] === 'si') $err['acceso'] = 1;
  if (!in_array($v['perfil'], $PERFILES, true)) $err['perfil'] = 1;
  if (!isset($CAN[$v['canal']])) $err['canal'] = 1;
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v['fecha_alta'])) $err['fecha_alta'] = 1;
  if (!$pant && in_array($v['canal'], ['presencial', 'papel'], true) && $v['original'] === '') $err['original'] = 1;
  if (!in_array($v['lang'], ['es', 'en', 'pt'], true)) $v['lang'] = 'es';
  if (!in_array($v['acceso'], ['si', 'no'], true)) $v['acceso'] = 'no';
  if ($puerta === 'presentar') {
    if (!array_key_exists($v['sector'], NX_SECTORES)) $err['sector'] = 1;
    if ($v['pais_proyecto'] === '') $err['pais_proyecto'] = 1;
    if (!$v['busca']) $err['busca'] = 1;
    if ($v['descripcion'] === '') $err['descripcion'] = 1;
    if ($v['perfil'] === 'intermediario' && !in_array($v['mandato'], ['si', 'no'], true)) $err['mandato'] = 1;
    if ($v['rango'] !== '' && !in_array($v['rango'], $RANGOS, true)) $v['rango'] = '';
    $decl = ['decl_titular', 'decl_no_confidencial', 'decl_privacidad'];
  } else {
    if (!$v['sectores']) $err['sectores'] = 1;
    if (!$v['participaciones']) $err['participaciones'] = 1;
    $decl = ['decl_profesional', 'decl_no_financiero', 'decl_privacidad'];
  }
  foreach (['conf_decl', 'conf_privacidad'] as $k) { $v[$k] = nx_post($k) === '1'; if (!$v[$k] && !$pant) $err[$k] = 1; }
  if (!$err) {
    $id = 'SOL-' . strtoupper(bin2hex(random_bytes(4)));
    $email = $v['email'] ?: nx_correo_interno();
    $datos = array_intersect_key($v, array_flip(['nombre', 'apellidos', 'cargo', 'telefono', 'entidad', 'pais_entidad', 'web', 'perfil', 'mandato', 'sector', 'pais_proyecto', 'rango', 'descripcion', 'paises', 'busca', 'sectores', 'rangos', 'participaciones', 'originador']));
    $datos['email'] = $email;
    $pres = ['canal' => $v['canal'], 'lugar' => $v['lugar'], 'fecha' => $v['fecha_alta'], 'por' => $u, 'por_codigo' => $miCod, 'original' => $v['original'],
             'acceso' => $v['acceso'], 'sin_correo' => $v['email'] === '', 'notas' => $v['notas'], 'consentimiento' => $pant ? 'pendiente de firma en pantalla' : 'firmado en papel', 'registrada' => date('c'), 'modo' => $pant ? 'pantalla' : 'papel'];
    nx_modificar('area', function (&$x) use ($id, $puerta, $v, $decl, $datos, $pres) {
      $x += ['solicitudes' => []];
      $x['solicitudes'][$id] = ['puerta' => $puerta, 'fecha' => date('c'), 'lang' => $v['lang'], 'ip' => '', 'estado' => 'pendiente', 'declaraciones' => $decl, 'datos' => $datos, 'presencial' => $pres];
    });
    $quien = $admin ? 'Administración' : ($a['equipo'][$miCod]['nombre'] ?? $u);
    nx_registro($u, "alta presencial $id ($puerta · {$v['canal']}) de {$v['entidad']}");
    if (!$admin) nx_avisar("NEXBISSA · alta presencial $id", "$quien ha registrado un alta " . strtolower(NX_CANALES[$v['canal']]) . " ({$v['lugar']}, " . nx_fecha($v['fecha_alta']) . ").\n\n"
      . ($puerta === 'presentar' ? 'Presentar un proyecto' : 'Valorar proyectos (interesado)') . " · {$v['nombre']} {$v['apellidos']} · {$v['entidad']} ({$v['pais_entidad']})\n"
      . 'Correo: ' . ($v['email'] ?: 'no tiene') . ' · Teléfono: ' . ($v['telefono'] ?: '—') . "\nOriginal en papel: " . ($v['original'] ?: '—') . "\n\nRevísela en Administración: " . nx_base() . "/admin.php#solicitudes\n");
    if ($pant) { header('Location: firma.php?doc=alta&sid=' . rawurlencode($id) . '&lang=' . $v['lang'], true, 303); exit; }
    $hecho = $id;
  }
}
$f = function ($k, $label, $hint = '', $type = 'text', $req = false) use ($v, $err) {
  return '<div class="field' . (isset($err[$k]) ? ' ap-err' : '') . '"><label for="' . $k . '">' . e($label) . ($req ? ' *' : '') . '</label><input id="' . $k . '" name="' . $k . '" type="' . $type . '" value="' . e($v[$k] ?? '') . '">' . ($hint ? '<span class="hint">' . e($hint) . '</span>' : '') . '</div>';
};
$sel = function ($k, $ops, $label, $req = false) use ($v, $err) {
  $h = '<div class="field' . (isset($err[$k]) ? ' ap-err' : '') . '"><label for="' . $k . '">' . e($label) . ($req ? ' *' : '') . '</label><select id="' . $k . '" name="' . $k . '">';
  foreach ($ops as $o => $l) $h .= '<option value="' . e($o) . '"' . ((string) ($v[$k] ?? '') === (string) $o ? ' selected' : '') . '>' . e($l) . '</option>';
  return $h . '</select></div>';
};
$chk = function ($k, $ops) use ($v, $err) {
  $h = '<div class="checks' . (isset($err[$k]) ? ' ap-err' : '') . '">';
  foreach ($ops as $o => $l) $h .= '<label class="check"><input type="checkbox" name="' . $k . '[]" value="' . e($o) . '"' . (in_array($o, $v[$k] ?? [], true) ? ' checked' : '') . '> <span>' . e($l) . '</span></label>';
  return $h . '</div>';
};
nx_cabecera('Alta presencial', $u);
?>
<section class="section section--hormigon ap-top"><div class="wrap stack" style="gap:28px">
<div class="stack" style="gap:8px">
<p class="eyebrow">Papel y en persona</p>
<h1 class="h-section">Alta presencial o asistida</h1>
<p class="ap-text" style="max-width:72ch">Para quien no usa la web: registre aquí a la persona que ha atendido en una reunión, por teléfono o con el formulario en papel. Queda como una solicitud más y administración la aprueba igual que las de la web. <a href="ayuda.php#papel">Cómo funciona el papel →</a></p>
</div>
<?php if ($hecho): ?>
<div class="ap-box">
<p class="alert">Alta registrada como solicitud <b><?= e($hecho) ?></b>. <?= $admin ? 'Apruébela en Administración cuando haya revisado los datos.' : 'Administración la revisará y le avisará.' ?></p>
<ul class="ap-list">
<li>Si la persona no firmó todavía el formulario, imprímalo ya relleno y que lo firme: <a href="imprimir.php?doc=alta&amp;sid=<?= e($hecho) ?>" target="_blank">Formulario de alta relleno ↗</a></li>
<li>Guarde el original donde ha indicado y entregue a la persona una copia o una foto.</li>
<li>Si recibió otros documentos en papel, regístrelos en el expediente cuando exista, con un acuse de entrega.</li>
</ul>
<p><a class="btn btn--small btn--dark" href="alta-presencial.php?puerta=<?= e($puerta) ?>">Registrar otra alta</a> <a href="<?= $admin ? 'admin.php#solicitudes' : 'panel.php' ?>">Volver</a></p>
</div>
<?php else: ?>
<p class="actions" style="gap:10px"><a class="btn btn--small <?= $puerta === 'presentar' ? 'btn--dark' : '' ?>" href="?puerta=presentar">Titular que presenta un proyecto</a> <a class="btn btn--small <?= $puerta === 'valorar' ? 'btn--dark' : '' ?>" href="?puerta=valorar">Interesado que valora proyectos</a></p>
<p class="small">¿Prefiere que la rellene a mano? <a href="imprimir.php?doc=alta&amp;puerta=<?= e($puerta) ?>" target="_blank">Imprimir el formulario en blanco (ES) ↗</a> · <a href="imprimir.php?doc=alta&amp;puerta=<?= e($puerta) ?>&amp;lang=pt" target="_blank">PT ↗</a> · <a href="imprimir.php?doc=alta&amp;puerta=<?= e($puerta) ?>&amp;lang=en" target="_blank">EN ↗</a></p>
<?php if ($err): ?><p class="alert alert--stop">Revise los campos marcados.</p><?php endif; ?>
<form class="form ap-box" method="post" action="alta-presencial.php"><?= nx_csrf_campo() ?><input type="hidden" name="puerta" value="<?= e($puerta) ?>">
<fieldset><legend>Cómo y dónde se hizo el alta</legend>
<?= $sel('modo', ['pantalla' => 'La persona firmará ahora en esta pantalla (sin papel)', 'papel' => 'La persona ya firmó el formulario en papel'], 'Cómo firma la persona', true) ?>
<div class="fields">
<?= $sel('canal', $CAN, 'Canal', true) ?>
<?= $f('lugar', 'Lugar o medio', 'P. ej. «Oficina del cliente, Caracas» o «Llamada».', 'text', true) ?>
<?= $f('fecha_alta', 'Fecha', '', 'date', true) ?>
<?= $sel('lang', ['es' => 'Español', 'pt' => 'Português', 'en' => 'English'], 'Idioma de la persona') ?>
</div>
<?= $f('original', 'Si firmó en papel: dónde se guarda el original', 'Obligatorio si firmó en papel. P. ej. «Archivo de Jenny, São Paulo, carpeta NEXBISSA 2026».') ?>
<?php if ($admin): $ops = ['' => '— sin originador —']; foreach ($a['equipo'] as $c => $o) if (!empty($o['activo'])) $ops[$c] = $c . ' · ' . $o['nombre']; echo $sel('originador', $ops, 'Quién la trajo (originador)'); else: ?>
<p class="small">Quedará registrado que la trajo usted (<?= e($miCod) ?>).</p>
<?php endif; ?>
</fieldset>
<fieldset><legend>Persona y entidad</legend>
<div class="fields">
<?= $f('nombre', 'Nombre', '', 'text', true) ?><?= $f('apellidos', 'Apellidos', '', 'text', true) ?><?= $f('cargo', 'Cargo') ?>
<?= $f('email', 'Correo', 'Déjelo vacío si no tiene. No entrará en la plataforma hasta tener uno.', 'email') ?>
<?= $f('telefono', 'Teléfono o WhatsApp', 'Obligatorio si no tiene correo.') ?>
<?= $f('entidad', 'Empresa o entidad', '', 'text', true) ?><?= $f('pais_entidad', 'País de la entidad', '', 'text', true) ?><?= $f('web', 'Web') ?>
<?= $sel('perfil', ['' => '—'] + array_intersect_key(t('perfiles'), array_flip($PERFILES)), 'Perfil', true) ?>
</div>
</fieldset>
<?php if ($puerta === 'presentar'): ?>
<fieldset><legend>Proyecto</legend>
<div class="fields">
<?= $sel('sector', ['' => '—'] + NX_SECTORES, 'Sector', true) ?><?= $f('pais_proyecto', 'País del proyecto', '', 'text', true) ?>
<?= $sel('rango', ['' => '—'] + t('rangos'), 'Tamaño aproximado') ?>
<?= $sel('mandato', ['' => '—', 'si' => 'Sí', 'no' => 'No'], 'Si es intermediario: ¿tiene mandato escrito?') ?>
</div>
<p class="small"><b>Qué busca *</b></p><?= $chk('busca', t('participaciones')) ?>
<div class="field<?= isset($err['descripcion']) ? ' ap-err' : '' ?>"><label for="descripcion">Descripción breve, sin información confidencial *</label><textarea id="descripcion" name="descripcion" maxlength="600"><?= e($v['descripcion'] ?? '') ?></textarea></div>
</fieldset>
<?php else: ?>
<fieldset><legend>Qué busca</legend>
<p class="small"><b>Sectores *</b></p><?= $chk('sectores', NX_SECTORES) ?>
<p class="small"><b>Forma de participación *</b></p><?= $chk('participaciones', t('participaciones')) ?>
<p class="small"><b>Tamaños</b></p><?= $chk('rangos', t('rangos')) ?>
<?= $f('paises', 'Países de interés') ?>
</fieldset>
<?php endif; ?>
<fieldset><legend>Lo que firmó la persona y acceso</legend>
<p class="small">Si firma en pantalla, las declaraciones y el consentimiento los marca la propia persona al firmar; no hace falta marcar estas dos casillas.</p>
<label class="check<?= isset($err['conf_decl']) ? ' ap-err' : '' ?>"><input type="checkbox" name="conf_decl" value="1"<?= !empty($v['conf_decl']) ? ' checked' : '' ?>> <span>La persona firmó en papel las declaraciones del formulario (<?= $puerta === 'presentar' ? 'es titular o tiene mandato y no incluye información confidencial de terceros' : 'actúa como profesional y entiende que NEXBISSA no ofrece inversiones' ?>). *</span></label>
<label class="check<?= isset($err['conf_privacidad']) ? ' ap-err' : '' ?>"><input type="checkbox" name="conf_privacidad" value="1"<?= !empty($v['conf_privacidad']) ? ' checked' : '' ?>> <span>Firmó el consentimiento de privacidad del formulario y se le entregó o mostró la información de protección de datos. *</span></label>
<?= $sel('acceso', ['no' => 'No por ahora: la gestiona el equipo por su canal', 'si' => 'Sí: al aprobar, enviarle el acceso a la plataforma'], 'Acceso a la plataforma') ?>
<?php if (isset($err['acceso'])): ?><p class="small ap-vencido">Para darle acceso hace falta un correo.</p><?php endif; ?>
<div class="field"><label for="notas">Notas para administración</label><textarea id="notas" name="notas" style="min-height:70px"><?= e($v['notas'] ?? '') ?></textarea></div>
</fieldset>
<div class="form-actions"><button class="btn btn--dark" type="submit">Registrar el alta</button> <span class="small">Si firma en pantalla, se abre el documento para que lo lea y firme.</span></div>
</form>
<?php endif; ?>
</div></section>
<?php nx_pie();
