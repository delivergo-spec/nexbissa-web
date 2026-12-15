<?php
/* NEXBISSA — registro con dos puertas:
 *   ?puerta=presentar  promotor, empresa o intermediario que trae un proyecto
 *   ?puerta=valorar    inversor profesional, family office, fondo, banco, empresa u operador que valora proyectos
 * La solicitud no da acceso: queda pendiente hasta que NEXBISSA la revisa y la aprueba en Administración. */
require __DIR__ . '/../privado/area/nucleo.php';
require_once __DIR__ . '/../privado/turnstile.php';
nx_sesion();
$orig = nx_capturar_invitacion(); // enlace de invitación con código de originador (?o=OR-XXXX)
if (isset($_GET['lang'])) $_SESSION['nx_lang'] = nx_lang();
$puerta = (($_GET['puerta'] ?? $_POST['puerta'] ?? '') === 'valorar') ? 'valorar' : 'presentar';
$PERFILES = $puerta === 'presentar' ? ['promotor', 'empresa', 'intermediario'] : ['inversor_profesional', 'family_office', 'fondo', 'banco', 'empresa_partner', 'operador'];
$RANGOS = array_keys(t('rangos'));
$PARTS = array_keys(t('participaciones'));

function lista_post($k, $ok) {
  $v = isset($_POST[$k]) && is_array($_POST[$k]) ? array_map('strval', $_POST[$k]) : [];
  return array_values(array_intersect($ok, $v));
}

$v = []; $err = []; $hecho = false; $aviso = '';
// NEXBISSA 07/11/2026: si ya tiene cuenta activa, datos personales rellenos y siempre el correo de su cuenta
$nxU = nx_usuario(); $nxCuenta = $nxU ? strtolower($nxU) : '';
if ($nxCuenta && $_SERVER['REQUEST_METHOD'] !== 'POST') {
  foreach (array_reverse(nx_area()['solicitudes'] ?? []) as $s) {
    if (strtolower($s['datos']['email'] ?? '') !== $nxCuenta) continue;
    foreach (['nombre', 'apellidos', 'cargo', 'entidad', 'pais_entidad', 'web'] as $k) $v[$k] = $s['datos'][$k] ?? '';
    if (in_array($s['datos']['perfil'] ?? '', $PERFILES, true)) $v['perfil'] = $s['datos']['perfil'];
    break;
  }
  $v['email'] = $nxCuenta;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  foreach (['nombre' => 80, 'apellidos' => 120, 'cargo' => 120, 'email' => 190, 'entidad' => 160, 'pais_entidad' => 80, 'web' => 200,
            'perfil' => 30, 'mandato' => 3, 'sector' => 40, 'pais_proyecto' => 80, 'rango' => 4, 'descripcion' => 600, 'paises' => 300] as $k => $max) {
    $v[$k] = nx_post($k, $max);
  }
  $v['email'] = strtolower($v['email']);
  $v['originador'] = strtoupper(nx_post('originador', 7));
  if ($v['originador'] === '') $v['originador'] = $orig;
  if ($v['originador'] !== '' && !nx_originador($v['originador'])) $err['originador'] = 1;
  if ($nxCuenta) $v['email'] = $nxCuenta;
  $v['busca'] = lista_post('busca', $PARTS);
  $v['sectores'] = lista_post('sectores', array_keys(NX_SECTORES));
  $v['rangos'] = lista_post('rangos', $RANGOS);
  $v['participaciones'] = lista_post('participaciones', $PARTS);

  $req = ['nombre', 'apellidos', 'cargo', 'entidad', 'pais_entidad'];
  foreach ($req as $k) if ($v[$k] === '') $err[$k] = 1;
  if (!nx_email_ok($v['email'])) $err['email'] = 1;
  if (!in_array($v['perfil'], $PERFILES, true)) $err['perfil'] = 1;
  if ($v['web'] !== '' && !preg_match('~^(https?://)?[a-z0-9.-]+\.[a-z]{2,}(/\S*)?$~i', $v['web'])) $err['web'] = 1;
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
  foreach ($decl as $d) { $v[$d] = nx_post($d) === '1'; if (!$v[$d]) $err[$d] = 1; }

  $t0 = (int) ($_SESSION['nx_reg_t'] ?? 0);
  if (!nx_csrf_ok() || !$t0 || time() - $t0 > 6 * 3600) { $aviso = t('reg_tiempo'); }
  elseif (nx_post('web2') !== '' || time() - $t0 < 4) { $hecho = true; } // robot: se le responde igual y no se guarda
  elseif (!nx_ts_ok()) { $aviso = nx_ts_txt(nx_lang()); }
  elseif ($err) { $aviso = t('reg_falta'); }
  else {
    $ip = nx_ip();
    $id = 'SOL-' . strtoupper(bin2hex(random_bytes(4)));
    $nxDup = null; // NEXBISSA 07/11/2026: una sola solicitud abierta por correo y tipo
    $guardado = nx_modificar('area', function (&$a) use ($id, $v, $puerta, $ip, $decl, &$nxDup, $nxCuenta) {
      $a += ['solicitudes' => []];
      foreach ($a['solicitudes'] as $s) {
        if (strtolower($s['datos']['email'] ?? '') !== $v['email'] || ($s['puerta'] ?? '') !== $puerta || ($s['estado'] ?? '') === 'rechazada') continue;
        // Busco oportunidades: un solo registro por correo. Presentar: varios proyectos, pero no el mismo (mismo sector y país) dos veces.
        // Con cuenta: puede añadir búsquedas con otros sectores. Sin cuenta: un solo registro de búsqueda por correo.
        $ord = function ($x) { $x = array_values(array_unique((array) $x)); sort($x); return $x; };
        $mismo = $puerta === 'presentar'
          ? (($s['datos']['sector'] ?? '') === $v['sector'] && strtolower(trim($s['datos']['pais_proyecto'] ?? '')) === strtolower(trim($v['pais_proyecto'])))
          : (!$nxCuenta || $ord($s['datos']['sectores'] ?? []) === $ord($v['sectores']));
        if ($mismo) { $nxDup = $s['fecha'] ?? ''; return false; }
      }
      $recientes = 0;
      foreach ($a['solicitudes'] as $s) if (($s['ip'] ?? '') === $ip && strtotime($s['fecha']) > time() - 3600) $recientes++;
      if ($recientes >= 5) return false;
      $datos = $v;
      foreach ($decl as $d) unset($datos[$d]);
      $a['solicitudes'][$id] = ['puerta' => $puerta, 'fecha' => date('c'), 'lang' => nx_lang(), 'ip' => $ip, 'estado' => 'pendiente',
                                'declaraciones' => $decl, 'datos' => $datos];
      return true;
    });
    if ($guardado) {
      nx_registro($v['email'], "solicitud $id ($puerta · {$v['perfil']}) de {$v['entidad']}");
      $linea = function ($k, $x) { return str_pad($k . ':', 22) . (is_array($x) ? implode(', ', $x) : $x) . "\n"; };
      $c = "Nueva solicitud en el área privada de NEXBISSA\n\n" . $linea('Puerta', $puerta === 'presentar' ? 'Presentar un proyecto' : 'Valorar proyectos (interesado)')
         . $linea('Perfil', t('perfiles')[$v['perfil']]) . $linea('Persona', "{$v['nombre']} {$v['apellidos']} · {$v['cargo']}")
         . $linea('Correo', $v['email']) . $linea('Entidad', "{$v['entidad']} ({$v['pais_entidad']})")
         . $linea('Originador', $v['originador'] !== '' ? $v['originador'] . ' · ' . (nx_originador($v['originador'])['nombre'] ?? '') : 'sin código (llegó directamente)');
      if ($puerta === 'presentar') $c .= $linea('Sector', NX_SECTORES[$v['sector']]) . $linea('País del proyecto', $v['pais_proyecto']) . $linea('Busca', $v['busca']) . "\n" . $v['descripcion'] . "\n";
      else $c .= $linea('Sectores', array_map(function ($s) { return NX_SECTORES[$s]; }, $v['sectores'])) . $linea('Participación', $v['participaciones']);
      $c .= "\nRevisar y aprobar en: " . nx_base() . "/admin.php#solicitudes\nNo se ha dado ningún acceso todavía.\n";
      nx_avisar('NEXBISSA · nueva solicitud (' . ($puerta === 'presentar' ? 'proyecto' : 'interesado') . ') · ' . $v['entidad'], $c);
      // NEXBISSA 07/11/2026 · copia a la hoja Expedientes y acuse de recibo al solicitante
      try {
        $nxPerfil = t('perfiles')[$v['perfil']] ?? $v['perfil'];
        $nxSec = $puerta === 'presentar' ? (NX_SECTORES[$v['sector']] ?? $v['sector'])
               : implode(', ', array_map(function ($s) { return NX_SECTORES[$s] ?? $s; }, (array) ($v['sectores'] ?? [])));
        if (is_file(__DIR__ . '/../nexbissa_hoja.php')) {
          require_once __DIR__ . '/../nexbissa_hoja.php';
          nxb_reenviar_a_hoja([
            'tipo' => $puerta === 'presentar' ? 'proyecto' : 'empresa',
            'nombre' => trim($v['nombre'] . ' ' . $v['apellidos']), 'entidad' => $v['entidad'], 'pais' => $v['pais_entidad'],
            'email' => $v['email'], 'cargo' => $v['cargo'], 'perfil' => $nxPerfil, 'rol' => $nxPerfil,
            'mandato' => $v['mandato'] ?? '', 'sector' => $nxSec, 'sectores' => $nxSec, 'lang' => nx_lang(),
            'origen_web' => 'Área privada · ' . $id . ' · ' . ($puerta === 'presentar' ? 'Presentar un proyecto' : 'Valorar proyectos'),
            'descripcion' => $puerta === 'presentar' ? 'País del proyecto: ' . ($v['pais_proyecto'] ?? '') : '',
          ]);
        }
        $nxL = nx_lang();
        $nxAcuse = [
          'es' => ['NEXBISSA · Hemos recibido su solicitud',
                   "Hola " . $v['nombre'] . ":\n\nHemos recibido su solicitud de acceso al área privada de NEXBISSA (referencia " . $id . "). La revisaremos y le escribiremos a este correo.\n\nRecibir la solicitud no supone aceptarla ni ningún compromiso por ninguna de las partes.\n\nNEXBISSA Global Partners\naccess@nexbissa.com\n"],
          'en' => ['NEXBISSA · We have received your request',
                   "Hello " . $v['nombre'] . ",\n\nWe have received your request for access to the NEXBISSA private area (reference " . $id . "). We will review it and write to you at this address.\n\nReceiving the request does not mean it has been accepted, nor does it create any commitment for either party.\n\nNEXBISSA Global Partners\naccess@nexbissa.com\n"],
          'pt' => ['NEXBISSA · Recebemos sua solicitação',
                   "Olá, " . $v['nombre'] . ".\n\nRecebemos sua solicitação de acesso à área privada da NEXBISSA (referência " . $id . "). Vamos analisá-la e responderemos neste e-mail.\n\nO recebimento da solicitação não significa que ela foi aceita nem cria compromisso para nenhuma das partes.\n\nNEXBISSA Global Partners\naccess@nexbissa.com\n"],
        ];
        $nxA = $nxAcuse[$nxL] ?? $nxAcuse['es'];
        nx_mail($v['email'], $nxA[0], $nxA[1]);
      } catch (Throwable $e) { error_log('NEXBISSA registro: ' . $e->getMessage()); }
    }
    if ($nxDup !== null) {
      $nxF = $nxDup ? date('d/m/Y', strtotime($nxDup)) : '';
      $nxM = [
        'es' => $puerta === 'presentar'
          ? 'Ya recibimos este proyecto con este correo (%s) y lo estamos revisando. Si es otro proyecto distinto, indique su sector y país; para añadir o corregir algo de este, escríbanos a access@nexbissa.com.'
          : 'Este correo ya tiene una solicitud de registro (%s) y la estamos revisando. No hace falta enviarla de nuevo; si quiere añadir o corregir algo, escríbanos a access@nexbissa.com.',
        'en' => $puerta === 'presentar'
          ? 'We have already received this project from this email address (%s) and are reviewing it. If it is a different project, please indicate its sector and country; to add or correct anything about this one, write to access@nexbissa.com.'
          : 'This email address already has a registration request (%s) under review. There is no need to send it again; to add or correct anything, write to access@nexbissa.com.',
        'pt' => $puerta === 'presentar'
          ? 'Já recebemos este projeto com este e-mail (%s) e estamos analisando. Se for outro projeto, indique o setor e o país; para acrescentar ou corrigir algo deste, escreva para access@nexbissa.com.'
          : 'Este e-mail já tem uma solicitação de cadastro (%s) em análise. Não é preciso enviá-la novamente; para acrescentar ou corrigir algo, escreva para access@nexbissa.com.',
      ];
      if ($nxCuenta) $nxM = [
        'es' => 'Ya tiene una solicitud igual en revisión (%s). Para enviar otra, cambie el sector o el país del proyecto, o los sectores de la búsqueda.',
        'en' => 'You already have an identical request under review (%s). To send another one, change the project\'s sector or country, or the sectors of the search.',
        'pt' => 'Você já tem uma solicitação igual em análise (%s). Para enviar outra, altere o setor ou o país do projeto, ou os setores da busca.',
      ];
      $aviso = sprintf($nxM[nx_lang()] ?? $nxM['es'], $nxF);
    } else {
      $hecho = true; // con límite superado se responde igual, sin guardar
    }
  }
}
$_SESSION['nx_reg_t'] = time();

function f($n, $label, $v, $err, $tipo = 'text', $req = true, $hint = '', $auto = '') {
  $o = $req ? '' : ' <span class="hint">(' . e(t('opcional')) . ')</span>';
  return '<div class="field' . (isset($err[$n]) ? ' ap-err' : '') . '"><label for="' . $n . '">' . e($label) . $o . '</label><input id="' . $n . '" name="' . $n . '" type="' . $tipo . '" value="' . e($v[$n] ?? '') . '"' . ($req ? ' required' : '') . ($auto ? ' autocomplete="' . $auto . '"' : '') . '>' . ($hint ? '<span class="hint">' . e($hint) . '</span>' : '') . '</div>';
}
function marcas($n, array $op, $sel, $err, $legend) {
  $h = '<fieldset class="ap-group' . (isset($err[$n]) ? ' ap-err' : '') . '"><legend class="label">' . e($legend) . '</legend><div class="checks">';
  foreach ($op as $k => $lab) $h .= '<label class="check"><input type="checkbox" name="' . $n . '[]" value="' . e($k) . '"' . (in_array($k, $sel ?? [], true) ? ' checked' : '') . '> <span>' . e($lab) . '</span></label>';
  return $h . '</div></fieldset>';
}
function decl($n, $v, $err, $extra = '') {
  return '<label class="check' . (isset($err[$n]) ? ' ap-err' : '') . '"><input type="checkbox" name="' . $n . '" value="1"' . (!empty($v[$n]) ? ' checked' : '') . ' required> <span>' . e(t($n)) . $extra . '</span></label>';
}
$secLang = []; foreach (array_keys(NX_SECTORES) as $k) $secLang[$k] = nx_sector($k);

nx_cabecera(t($puerta === 'presentar' ? 'puerta_presentar' : 'puerta_valorar'));
?>
<section class="section section--hormigon ap-top"><div class="wrap stack" style="gap:28px;max-width:900px">
<p><a href="./?lang=<?= e(nx_lang()) ?>">← <?= e(t('volver_entrada')) ?></a></p>
<div class="stack" style="gap:10px">
<p class="eyebrow"><?= e(t('primera_vez')) ?></p>
<h1 class="h-section"><?= e(t($puerta === 'presentar' ? 'puerta_presentar' : 'puerta_valorar')) ?></h1>
<p class="lead" style="color:var(--texto-2)"><?= e(t($puerta === 'presentar' ? 'reg_intro_presentar' : 'reg_intro_valorar')) ?></p>
</div>
<?php if ($hecho): ?>
<p class="alert" role="status"><?= e(sprintf(t('reg_ok'), $v['email'] ?? '')) ?></p>
<p class="ap-citas"><?= nx_citas_botones('primera', ['nombre' => trim(($v['nombre'] ?? '') . ' ' . ($v['apellidos'] ?? '')), 'email' => $v['email'] ?? '', 'empresa' => $v['entidad'] ?? ''], [$v['originador'] ?? $orig], t('cita_primera')) ?></p>
<?php else: ?>
<?php if ($aviso): ?><p class="alert alert--stop" role="alert"><?= e($aviso) ?></p><?php endif; ?>
<p class="small ap-citas"><?= e(t('cita_dudas')) ?> <?= nx_citas_botones('primera', [], [$orig], t('cita_primera')) ?></p>
<form class="form" method="post" action="registro.php?puerta=<?= $puerta ?>&amp;lang=<?= e(nx_lang()) ?>" novalidate>
<?= nx_csrf_campo() ?><input type="hidden" name="puerta" value="<?= $puerta ?>">
<div class="hp" aria-hidden="true"><label>Web <input name="web2" tabindex="-1" autocomplete="off"></label></div>
<fieldset><legend><?= e(t('sobre_usted')) ?></legend>
<div class="fields">
<?= f('nombre', t('nombre'), $v, $err, 'text', true, '', 'given-name') ?>
<?= f('apellidos', t('apellidos'), $v, $err, 'text', true, '', 'family-name') ?>
<?= f('cargo', t('cargo'), $v, $err, 'text', true, '', 'organization-title') ?>
<?= f('email', t('email_corp'), $v, $err, 'email', true, '', 'email') ?>
<?= f('entidad', t('entidad'), $v, $err, 'text', true, '', 'organization') ?>
<?= f('pais_entidad', t('pais_entidad'), $v, $err, 'text', true, '', 'country-name') ?>
<?= f('web', t('web'), $v, $err, 'text', false) ?>
</div>
<?php $codIn = $v['originador'] ?? $orig; $oInv = $codIn !== '' ? nx_originador($codIn) : null; ?>
<?php if ($oInv && !isset($err['originador'])): ?>
<p class="alert small" role="note"><?= e(sprintf(t('invitado_por'), $oInv['nombre'], $codIn)) ?></p><input type="hidden" name="originador" value="<?= e($codIn) ?>">
<?php else: ?>
<div class="field<?= isset($err['originador']) ? ' ap-err' : '' ?>"><label for="originador"><?= e(t('cod_invitacion')) ?> <span class="hint">(<?= e(t('opcional')) ?>)</span></label><input id="originador" name="originador" value="<?= e($codIn) ?>" maxlength="7" placeholder="OR-XXXX" autocomplete="off"><span class="hint"><?= e(isset($err['originador']) ? t('cod_mal') : t('cod_invitacion_hint')) ?></span></div>
<?php endif; ?>
<fieldset class="ap-group<?= isset($err['perfil']) ? ' ap-err' : '' ?>"><legend class="label"><?= e(t('perfil')) ?></legend><div class="checks">
<?php foreach ($PERFILES as $k): ?><label class="check"><input type="radio" name="perfil" value="<?= $k ?>"<?= ($v['perfil'] ?? '') === $k ? ' checked' : '' ?> required> <span><?= e(t('perfiles')[$k]) ?></span></label><?php endforeach; ?>
</div></fieldset>
</fieldset>

<?php if ($puerta === 'presentar'): ?>
<fieldset><legend><?= e(t('sobre_proyecto')) ?></legend>
<div class="fields">
<div class="field<?= isset($err['sector']) ? ' ap-err' : '' ?>"><label for="sector"><?= e(t('sector')) ?></label><select id="sector" name="sector" required><option value=""></option>
<?php foreach ($secLang as $k => $lab): ?><option value="<?= $k ?>"<?= ($v['sector'] ?? '') === $k ? ' selected' : '' ?>><?= e($lab) ?></option><?php endforeach; ?></select></div>
<?= f('pais_proyecto', t('pais_proyecto'), $v, $err) ?>
<div class="field"><label for="rango"><?= e(t('rango')) ?> <span class="hint">(<?= e(t('opcional')) ?>)</span></label><select id="rango" name="rango"><option value=""></option>
<?php foreach (t('rangos') as $k => $lab): ?><option value="<?= $k ?>"<?= ($v['rango'] ?? '') === $k ? ' selected' : '' ?>><?= e($lab) ?></option><?php endforeach; ?></select></div>
<div class="field<?= isset($err['mandato']) ? ' ap-err' : '' ?>"><label for="mandato"><?= e(t('mandato')) ?></label><select id="mandato" name="mandato"><option value=""></option>
<option value="si"<?= ($v['mandato'] ?? '') === 'si' ? ' selected' : '' ?>><?= e(t('si')) ?></option><option value="no"<?= ($v['mandato'] ?? '') === 'no' ? ' selected' : '' ?>><?= e(t('no')) ?></option></select>
<span class="hint"><?= e(t('perfiles')['intermediario']) ?></span></div>
</div>
<?= marcas('busca', t('participaciones'), $v['busca'] ?? [], $err, t('busca')) ?>
<div class="field<?= isset($err['descripcion']) ? ' ap-err' : '' ?>"><label for="descripcion"><?= e(t('descripcion')) ?></label><textarea id="descripcion" name="descripcion" maxlength="600" required><?= e($v['descripcion'] ?? '') ?></textarea><span class="hint"><?= e(t('descripcion_hint')) ?></span></div>
</fieldset>
<?php else: ?>
<fieldset><legend><?= e(t('sobre_interes')) ?></legend>
<?= marcas('sectores', $secLang, $v['sectores'] ?? [], $err, t('sectores_interes')) ?>
<?= f('paises', t('paises_interes'), $v, $err, 'text', false) ?>
<?= marcas('rangos', t('rangos'), $v['rangos'] ?? [], $err, t('rango')) ?>
<?= marcas('participaciones', t('participaciones'), $v['participaciones'] ?? [], $err, t('participacion')) ?>
</fieldset>
<?php endif; ?>

<fieldset><legend><?= e(t('declaraciones')) ?></legend>
<?php if ($puerta === 'presentar'): ?><?= decl('decl_titular', $v, $err) ?><?= decl('decl_no_confidencial', $v, $err) ?>
<?php else: ?><?= decl('decl_profesional', $v, $err) ?><?= decl('decl_no_financiero', $v, $err) ?><?php endif; ?>
<?= decl('decl_privacidad', $v, $err, ' <a href="' . e(t('privacidad_url')) . '" target="_blank" rel="noopener">' . e(t('ver_privacidad')) . '</a>') ?>
</fieldset>
<?= nx_ts_widget(nx_lang()) ?>
<div class="form-actions"><button class="btn btn--dark" type="submit"><?= e(t('enviar_solicitud')) ?></button></div>
</form>
<?php endif; ?>
</div></section>
<?php nx_pie();
