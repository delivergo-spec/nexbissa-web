<?php
/* NEXBISSA — Reuniones privadas de cada proyecto (sala de Zoho Meeting, plan Professional).
 *
 * Reglas (cumplir lo firmado por cada parte):
 *  - Crean reuniones: administración y quien del equipo tiene el proyecto completo (acuerdo firmado y su documento de cobro).
 *  - Equipo: asiste quien tiene el acuerdo firmado (D3, D7, O3) o es socio. Si no tiene el proyecto completo,
 *    solo puede asistir a reuniones anónimas.
 *  - Titular: asiste a las reuniones de su proyecto.
 *  - Interesado: antes de la Introducción la reunión es ANÓNIMA (no asiste el titular y no se revela su identidad);
 *    después de la Introducción (Acuerdo Marco o NDA-IN firmados, comprobados en Zoho) puede reunirse con el titular.
 *  - Nunca dos interesados distintos en la misma reunión.
 *  - El enlace de la sala solo se ve dentro del área privada: no va en los correos ni en el calendario.
 *  - No se graba sin el consentimiento expreso de todos los asistentes, que consta en la reunión.
 *  - Plan Professional de Zoho Meeting (desde 29/11/2026): sin el límite de 60 minutos del plan gratuito.
 *  - Cada reunión deja su acta en la plataforma; si en ella se revela la identidad o hay Introducción, se anota en el R1. */

const NX_REU_TIPOS = ['general' => 'General, sin proyecto (presentación de NEXBISSA a un inversor, fondo o socio)', 'promotor' => 'General, sin proyecto (alguien que quiere presentar un proyecto a NEXBISSA)', 'interna' => 'Interna del equipo', 'titular' => 'Con el titular', 'interesado' => 'Con un interesado (anónima, antes de la Introducción)', 'introduccion' => 'Titular e interesado (después de la Introducción)'];
const NX_REU_DUR = [15 => '15 min', 30 => '30 min', 45 => '45 min', 60 => '60 min', 90 => '1 h 30 min', 120 => '2 h', 180 => '3 h', 240 => '4 h'];
const NX_REU_ZONA = 'Europe/Madrid';
const NX_REU_MAX_EXT = 6; // invitados externos por reunión general
const NX_REU_GENERAL = [
  'es' => 'Reunión general: se presenta NEXBISSA y su forma de trabajar. No se comparte información de ningún proyecto concreto; si hay interés, el invitado se registra y firma sus acuerdos antes de recibirla.',
  'pt' => 'Reunião geral: apresenta-se a NEXBISSA e sua forma de trabalhar. Não se compartilha informação de nenhum projeto concreto; se houver interesse, o convidado se registra e assina seus acordos antes de recebê-la.',
  'en' => 'General meeting: NEXBISSA and how it works are presented. No information on any specific project is shared; if there is interest, the guest registers and signs their agreements before receiving it.'];
const NX_REU_AVISO = [
  'es' => 'Reunión confidencial de NEXBISSA. Lo que se trate en ella está protegido por los acuerdos firmados por cada asistente (Acuerdo Marco, NDA-IN, D3, D7 u O3). No se graba sin el consentimiento expreso de todos. No reenvíe el enlace de la sala: entre siempre desde su área privada.',
  'pt' => 'Reunião confidencial da NEXBISSA. O que for tratado está protegido pelos acordos assinados por cada participante (Acordo-Quadro, NDA-IN, D3, D7 ou O3). Não é gravada sem o consentimento expresso de todos. Não reencaminhe o link da sala: entre sempre pela sua área privada.',
  'en' => 'Confidential NEXBISSA meeting. Everything discussed is protected by the agreements signed by each attendee (Framework Agreement, NDA-IN, D3, D7 or O3). It is not recorded without everyone\'s express consent. Do not forward the room link: always join from your private area.'];
const NX_REU_ANON = [
  'es' => 'Reunión anónima: no se revela la identidad del titular ni datos que permitan identificar el proyecto o su ubicación exacta hasta la Introducción.',
  'pt' => 'Reunião anônima: não se revela a identidade do titular nem dados que permitam identificar o projeto ou sua localização exata até a Apresentação.',
  'en' => 'Anonymous meeting: the owner\'s identity and any data identifying the project or its exact location are not disclosed until the Introduction.'];

const NX_REU_GENERALES = ['general', 'promotor']; // reuniones sin proyecto
const NX_REU_PROMOTOR = [
  'es' => 'Reunión de presentación de un proyecto: el invitado presenta su oportunidad a NEXBISSA. NEXBISSA trata con reserva lo que se presente y no lo comparte con terceros sin su autorización. En esta reunión no se comparte información de otros proyectos ni contactos, y no obliga a ninguna de las partes: si hay interés, se firmarán después los documentos que correspondan.',
  'pt' => 'Reunião de apresentação de um projeto: o convidado apresenta sua oportunidade à NEXBISSA. A NEXBISSA trata com reserva o que for apresentado e não o compartilha com terceiros sem sua autorização. Nesta reunião não se compartilha informação de outros projetos nem contatos, e ela não obriga nenhuma das partes: se houver interesse, depois serão assinados os documentos correspondentes.',
  'en' => 'Project presentation meeting: the guest presents their opportunity to NEXBISSA. NEXBISSA keeps what is presented confidential and does not share it with third parties without their authorisation. No information on other projects or contacts is shared in this meeting, and it does not bind either party: if there is interest, the relevant documents will be signed afterwards.'];
function nx_reu_txt_gen(array $r, $l) { return ((($r['tipo'] ?? '') === 'promotor') ? NX_REU_PROMOTOR : NX_REU_GENERAL)[$l] ?? NX_REU_GENERAL['es']; }
function nx_reu_tz() { static $z = null; return $z ?: ($z = new DateTimeZone(NX_REU_ZONA)); }
function nx_reu_dt($iso) { try { return new DateTimeImmutable($iso, nx_reu_tz()); } catch (Exception $e) { return null; } }
/* «Lunes 24/11/2026, 16:00 (Madrid) · 11:00 Caracas · 12:00 São Paulo» */
function nx_reu_cuando(array $r, $lang = 'es') {
  $d = nx_reu_dt($r['inicio'] ?? ''); if (!$d) return '—';
  $dias = ['es' => ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'], 'pt' => ['domingo', 'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado'], 'en' => ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']][$lang] ?? [];
  $f = ucfirst($dias[(int) $d->format('w')] ?? '') . ' ' . $d->format('d/m/Y, H:i') . ' (Madrid)';
  foreach (['Caracas' => 'America/Caracas', 'São Paulo' => 'America/Sao_Paulo'] as $n => $z) $f .= ' · ' . $d->setTimezone(new DateTimeZone($z))->format('H:i') . " $n";
  return $f . ' · ' . (int) ($r['duracion'] ?? 30) . ' min';
}
function nx_reu_url_ok($s) { return (bool) preg_match('~^https://([a-z0-9-]+\.)*zoho\.(eu|com|in|com\.au|jp)/[^\s<>"]+$~i', $s); }

/* Personas que se pueden convocar en un proyecto: [clave => ['email','nombre','lang','clase','ok','motivo','interes']]. */
function nx_reu_candidatos($pid, $a = null) {
  $a = $a ?: nx_area();
  if ($pid === '') { // reunión general: solo el equipo (los externos se añaden aparte)
    $r = [];
    foreach ($a['equipo'] as $c => $o) { if (empty($o['activo'])) continue; $acu = in_array($o['acuerdo'] ?? 'pendiente', ['firmado', 'no_aplica'], true) || nx_es_admin(strtolower($o['email'] ?? '')); // administración no necesita D3 para asistir
      $r["eq:$c"] = ['email' => strtolower($o['email']), 'nombre' => $o['nombre'] ?? $c, 'lang' => 'es', 'clase' => 'equipo', 'completo' => false, 'ok' => $acu,
        'motivo' => $acu ? '' : 'su acuerdo (' . implode('/', nx_zs_requisito_rol($o['rol'] ?? '')) . ') no consta firmado en Zoho']; }
    return $r;
  }
  $p = $a['proyectos'][$pid] ?? null; if (!$p) return [];
  $r = [];
  foreach ($a['equipo'] as $c => $o) {
    if (empty($o['activo'])) continue;
    $pt = nx_participantes($p)[$c] ?? null; $socio = ($o['rol'] ?? '') === 'socio';
    if (!$pt && !$socio) continue;
    $acu = in_array($o['acuerdo'] ?? 'pendiente', ['firmado', 'no_aplica'], true) || nx_es_admin(strtolower($o['email'] ?? '')); // administración no necesita D3 para asistir
    $nivel = $socio ? 'completo' : (nx_proyectos_equipo($o['email'], $a)[$pid] ?? '');
    $r["eq:$c"] = ['email' => strtolower($o['email']), 'nombre' => $o['nombre'] ?? $c, 'lang' => 'es', 'clase' => 'equipo', 'completo' => $nivel === 'completo',
      'ok' => $acu, 'motivo' => $acu ? '' : 'su acuerdo (' . implode('/', nx_zs_requisito_rol($o['rol'] ?? '')) . ') no consta firmado en Zoho'];
  }
  foreach (nx_titulares($pid, $a) as $em => $us) $r['tit:' . strtolower($em)] = ['email' => strtolower($em), 'nombre' => $us['nombre'] ?? $em, 'lang' => $us['lang'] ?? 'es', 'clase' => 'titular', 'ok' => true, 'motivo' => ''];
  foreach ($a['intereses'] as $iid => $i) {
    if ($i['proyecto'] !== $pid || nx_interes_grupo($i['estado']) === 'cerrado') continue;
    $us = $a['usuarios'][$i['email']] ?? [];
    $r["int:$iid"] = ['email' => strtolower($i['email']), 'nombre' => ($i['respuestas']['nombre'] ?? '') ?: ($us['nombre'] ?? $i['email']), 'lang' => $us['lang'] ?? ($i['lang'] ?? 'es'),
      'clase' => 'interesado', 'interes' => $iid, 'abierto' => $i['estado'] === 'abierto', 'ok' => true, 'motivo' => '', 'entidad' => ($i['entidad'] ?? '') ?: ($i['respuestas']['empresa'] ?? '')];
  }
  return $r;
}

/* Comprueba una reunión antes de guardarla. Devuelve [errores, anónima]. */
function nx_reu_comprobar($pid, $tipo, array $claves, $creador, $a = null, array $ext = []) {
  $a = $a ?: nx_area(); $cand = nx_reu_candidatos($pid, $a); $err = [];
  if (!isset(NX_REU_TIPOS[$tipo])) $err[] = 'Tipo de reunión no válido.';
  if (in_array($tipo, NX_REU_GENERALES, true) !== ($pid === '')) $err[] = $pid === '' ? 'Sin proyecto, la reunión solo puede ser general.' : 'Una reunión general no va en un proyecto: elija «Reunión general (sin proyecto)».';
  if ($ext && !in_array($tipo, NX_REU_GENERALES, true)) $err[] = 'Los invitados externos solo pueden asistir a reuniones generales. Para hablar de un proyecto, deben registrarse como interesados.';
  if (count($ext) > NX_REU_MAX_EXT) $err[] = 'Como máximo ' . NX_REU_MAX_EXT . ' invitados externos.';
  $emEq = array_map('strtolower', array_column($a['equipo'], 'email'));
  foreach ($ext as $x) { if (!nx_email_ok($x['email'])) $err[] = 'Correo no válido: ' . $x['email'] . '.'; elseif (in_array($x['email'], $emEq, true)) $err[] = $x['email'] . ' es del equipo: márquelo en la lista del equipo.'; if ($x['nombre'] === '') $err[] = 'Indique el nombre de cada invitado externo.'; }
  // Externos de empresas distintas en la misma reunión: permitido; todos aceptan la no elusión (NX_REU_ACUERDOS) y queda constancia.
  foreach ($ext as $x) if (trim($x['empresa'] ?? '') === '') { $err[] = 'Indique la empresa o el fondo de cada invitado externo.'; break; }
  if ($tipo === 'promotor' && !$ext) $err[] = 'Añada como invitado externo a quien presenta el proyecto.';
  elseif ($tipo === 'general' && !$ext && count($claves) < 2) $err[] = 'Añada al menos un invitado externo o dos personas del equipo.';
  $sel = array_intersect_key($cand, array_flip($claves));
  if (count($sel) !== count(array_unique($claves))) $err[] = 'Hay asistentes que no pertenecen a este proyecto.';
  $cl = array_count_values(array_column($sel, 'clase'));
  $ints = array_filter($sel, function ($x) { return $x['clase'] === 'interesado'; });
  $tit = !empty($cl['titular']);
  if (count($ints) > 1) $err[] = 'No se puede reunir a dos interesados distintos en la misma reunión (confidencialidad entre interesados).';
  $anon = false;
  if ($tipo === 'interna' && ($tit || $ints)) $err[] = 'Una reunión interna es solo del equipo.';
  if ($tipo === 'titular' && $ints) $err[] = 'Para reunir al titular con un interesado use «Titular e interesado (después de la Introducción)».';
  if ($tipo === 'titular' && !$tit) $err[] = 'Añada al titular.';
  if ($tipo === 'interesado') { $anon = true; if ($tit) $err[] = 'Antes de la Introducción el titular no puede estar en la reunión con el interesado.'; if (!$ints) $err[] = 'Añada al interesado.'; }
  if ($tipo === 'introduccion') {
    if (!$tit || !$ints) $err[] = 'Añada al titular y al interesado.';
    foreach ($ints as $x) if (empty($x['abierto'])) $err[] = $x['nombre'] . ': todavía no se ha hecho la Introducción (Acuerdo Marco o NDA-IN firmados en Zoho). Mientras tanto, solo reunión anónima sin el titular.';
  }
  if (in_array($tipo, NX_REU_GENERALES, true)) $anon = true; // no se habla de proyectos concretos
  foreach ($sel as $x) if ($x['clase'] === 'equipo') {
    if (in_array($tipo, NX_REU_GENERALES, true)) { if (!$x['ok']) $err[] = $x['nombre'] . ': ' . $x['motivo'] . '. No puede asistir hasta que conste firmado.'; continue; }
    if (!$x['ok']) $err[] = $x['nombre'] . ': ' . $x['motivo'] . '. No puede asistir hasta que conste firmado.';
    elseif (!$x['completo'] && !$anon) $err[] = $x['nombre'] . ': ve este proyecto solo en versión anónima; solo puede asistir a reuniones anónimas.';
  }
  if (!array_filter($sel, function ($x) { return $x['clase'] === 'equipo'; }) && !nx_es_admin($creador)) $err[] = 'Debe asistir al menos una persona del equipo.';
  return [$err, $anon, $sel];
}

/* Quién puede crear reuniones en un proyecto. */
function nx_reu_puede_crear($email, $pid, $a = null) {
  if (nx_es_admin($email)) return true;
  $a = $a ?: nx_area(); $c = nx_codigo_de($email, $a); if (!$c) return false;
  if ($pid === '') return in_array($a['equipo'][$c]['acuerdo'] ?? 'pendiente', ['firmado', 'no_aplica'], true); // reunión general: equipo con acuerdo firmado
  return (nx_proyectos_equipo($email, $a)[$pid] ?? '') === 'completo' || (($a['equipo'][$c]['rol'] ?? '') === 'socio');
}

/* Reuniones que ve un usuario: las suyas como asistente, y todas si es admin. */
function nx_reu_de($email, $a = null) {
  $a = $a ?: nx_area(); $email = strtolower($email); $r = [];
  foreach ($a['reuniones'] ?? [] as $rid => $x) {
    $org = nx_es_admin($email) || strtolower($x['por'] ?? '') === $email;
    if (($x['estado'] ?? '') === 'tentativa' && !$org) continue; // las tentativas solo las ve quien organiza (y administración) hasta confirmarlas
    if ($org || in_array($email, array_column(array_filter($x['asistentes'], function ($y) { return empty($y['pendiente']); }), 'email'), true)) $r[$rid] = $x;
  }
  uasort($r, function ($x, $y) { return strcmp($x['inicio'], $y['inicio']); });
  return $r;
}

/* Título visible para un asistente: el anónimo del proyecto si la reunión es anónima o el asistente es interesado sin Introducción. */
function nx_reu_titulo(array $r, array $as, $a = null) {
  if (($r['proyecto'] ?? '') === '') return $r['titulo'] . ' · NEXBISSA';
  $a = $a ?: nx_area(); $p = $a['proyectos'][$r['proyecto']] ?? [];
  $anon = !empty($r['anonima']) || ($as['clase'] ?? '') === 'interesado' && empty($as['abierto']);
  $proy = $anon ? (($p['titulo_anonimo'] ?? '') ?: ('Proyecto ' . $r['proyecto'])) : ($p['nombre'] ?? $r['proyecto']);
  return $r['titulo'] . ' · ' . $proy;
}

/* Avisos por correo a los asistentes (sin el enlace de la sala) y novedad para el equipo del proyecto. */
/* Con $recoger (array) no envía nada: devuelve las líneas por asistente para un único correo del cronograma. */
function nx_reu_avisar($rid, $que, $quien, &$recoger = null, array $solo = []) {
  $a = nx_area(); $r = $a['reuniones'][$rid] ?? null; if (!$r) return 0;
  $enl = nx_base() . '/reuniones.php?r=' . rawurlencode($rid);
  $T = ['es' => ['nueva' => 'Nueva reunión', 'cambio' => 'Reunión modificada', 'cancelada' => 'Reunión cancelada', 'hola' => 'Hola %s:', 'cuando' => 'Cuándo', 'entrar' => 'Agenda, sala y calendario (.ics) en su área privada', 'pie' => 'El enlace de la sala no se envía por correo: entre desde su área privada, donde antes de verlo aceptará el compromiso de confidencialidad de la reunión (no grabar, lugar privado, no reenviar el enlace, no elusión).'],
        'pt' => ['nueva' => 'Nova reunião', 'cambio' => 'Reunião alterada', 'cancelada' => 'Reunião cancelada', 'hola' => 'Olá %s:', 'cuando' => 'Quando', 'entrar' => 'Pauta, sala e calendário (.ics) na sua área privada', 'pie' => 'O link da sala não é enviado por e-mail: entre pela sua área privada, onde antes de vê-lo aceitará o compromisso de confidencialidade da reunião (não gravar, lugar privado, não reencaminhar o link, não evasão).'],
        'en' => ['nueva' => 'New meeting', 'cambio' => 'Meeting updated', 'cancelada' => 'Meeting cancelled', 'hola' => 'Hello %s,', 'cuando' => 'When', 'entrar' => 'Agenda, room and calendar file (.ics) in your private area', 'pie' => 'The room link is not sent by e-mail: join from your private area, where you will first accept the meeting\'s confidentiality undertaking (no recording, private place, no forwarding the link, non-circumvention).']];
  $n = 0;
  $tokens = [];
  foreach ($r['asistentes'] as $ix => $as) {
    if (nx_sin_correo($as['email']) || strtolower($as['email']) === strtolower($quien) || !empty($as['pendiente']) || ($solo && !in_array($as['email'], $solo, true))) continue;
    $l = isset($T[$as['lang'] ?? '']) ? $as['lang'] : 'es'; $t = $T[$l];
    if (($as['clase'] ?? '') === 'externo') { // sin cuenta: enlace personal a su página de la reunión (la sala sigue tras el compromiso)
      $tk = bin2hex(random_bytes(24)); $tokens[$ix] = hash('sha256', $tk);
      $enlP = nx_base() . '/reunion-invitado.php?k=' . $tk;
      $t['entrar'] = ['es' => 'Agenda, compromiso de confidencialidad, sala y calendario en su enlace personal (no lo reenvíe)', 'pt' => 'Pauta, compromisso de confidencialidade, sala e calendário no seu link pessoal (não o reencaminhe)', 'en' => 'Agenda, confidentiality undertaking, room and calendar at your personal link (do not forward it)'][$l];
      $t['pie'] = ['es' => 'El enlace de la sala solo aparece en esa página, después de aceptar el compromiso de confidencialidad.', 'pt' => 'O link da sala só aparece nessa página, depois de aceitar o compromisso de confidencialidade.', 'en' => 'The room link only appears on that page, after accepting the confidentiality undertaking.'][$l];
    } else $enlP = $enl;
    $tit = nx_reu_titulo($r, $as, $a);
    if (is_array($recoger)) { $recoger[$as['email']]['as'] = $as; $recoger[$as['email']]['t'] = $t; $recoger[$as['email']]['lineas'][] = '- ' . nx_reu_cuando($r, $l) . "\n  $tit\n  $enlP"; continue; }
    $cuerpo = sprintf($t['hola'], $as['nombre']) . "\n\n" . $t[$que] . ": $tit\n" . $t['cuando'] . ': ' . nx_reu_cuando($r, $l) . "\n\n"
      . ($que !== 'cancelada' ? $t['entrar'] . ":\n$enlP\n\n" . (($r['proyecto'] ?? '') === '' ? nx_reu_txt_gen($r, $l) . "\n\n" : (!empty($r['anonima']) ? NX_REU_ANON[$l] . "\n\n" : '')) . NX_REU_AVISO[$l] . "\n" . $t['pie'] . "\n" : '')
      . "\nNEXBISSA · access@nexbissa.com\n";
    if (nx_mail($as['email'], 'NEXBISSA · ' . $t[$que] . ' · ' . $tit, $cuerpo)) $n++;
  }
  if ($tokens) nx_modificar('area', function (&$x) use ($rid, $tokens) { foreach ($tokens as $ix => $h) { $as = &$x['reuniones'][$rid]['asistentes'][$ix]; $as['ths'] = array_slice(array_merge([$h], $as['ths'] ?? []), 0, 5); unset($as); } });
  if (is_array($recoger) || $solo) return $n;
  if (($r['proyecto'] ?? '') === '') { // reunión general: administración queda informada
    nx_avisar('NEXBISSA · ' . strtolower($T['es'][$que]) . ' general · ' . $r['titulo'], $T['es'][$que] . ": {$r['titulo']} · " . nx_reu_cuando($r) . "\nOrganiza: " . ($r['por'] ?? '') . "\nAsistentes: " . implode(', ', array_map(function ($x) { return $x['nombre'] . (($x['clase'] ?? '') === 'externo' ? ' (' . ($x['empresa'] ?? '') . ', externo)' : ''); }, $r['asistentes'])) . "\n$enl\n");
    return $n;
  }
  // Todo el equipo del proyecto queda informado (quien no tiene el proyecto completo recibe la versión anónima).
  $txt = ['nueva' => 'Nueva reunión', 'cambio' => 'Reunión modificada', 'cancelada' => 'Reunión cancelada'][$que] . ": {$r['titulo']} · " . nx_reu_cuando($r) . ' · ' . NX_REU_TIPOS[$r['tipo']]
    . "\nAsistentes: " . implode(', ', array_column($r['asistentes'], 'nombre')) . "\n" . $enl;
  nx_evento($r['proyecto'], strtolower($T['es'][$que]), $txt, $quien, ['anon' => "Reunión en el proyecto {$r['proyecto']}: " . nx_reu_cuando($r) . '. Entre en su área privada para verla.']);
  return $n;
}

/* Cronograma: un solo correo por asistente con todas las fechas, y un solo aviso al equipo o a administración. */
function nx_reu_avisar_serie(array $ids, $quien) {
  $rec = []; foreach ($ids as $id) nx_reu_avisar($id, 'nueva', $quien, $rec);
  $a = nx_area(); $r0 = $a['reuniones'][$ids[0]]; $n = 0;
  $H = ['es' => ['as' => 'Nuevo cronograma de %d reuniones', 'intro' => 'Le convocamos a estas reuniones:'], 'pt' => ['as' => 'Novo cronograma de %d reuniões', 'intro' => 'Convocamos você para estas reuniões:'], 'en' => ['as' => 'New schedule of %d meetings', 'intro' => 'You are invited to these meetings:']];
  foreach ($rec as $em => $x) {
    $l = isset($H[$x['as']['lang'] ?? '']) ? $x['as']['lang'] : 'es'; $t = $x['t'];
    $cuerpo = sprintf($t['hola'], $x['as']['nombre']) . "\n\n" . $H[$l]['intro'] . "\n\n" . implode("\n\n", $x['lineas']) . "\n\n"
      . (($r0['proyecto'] ?? '') === '' ? nx_reu_txt_gen($r0, $l) . "\n\n" : (!empty($r0['anonima']) ? NX_REU_ANON[$l] . "\n\n" : '')) . NX_REU_AVISO[$l] . "\n" . $t['pie'] . "\n\nNEXBISSA · access@nexbissa.com\n";
    if (nx_mail($em, 'NEXBISSA · ' . sprintf($H[$l]['as'], count($x['lineas'])) . ' · ' . $r0['titulo'], $cuerpo)) $n++;
  }
  $fechas = implode("\n", array_map(function ($id) use ($a) { return '- ' . nx_reu_cuando($a['reuniones'][$id]); }, $ids));
  $txt = 'Nuevo cronograma: ' . $r0['titulo'] . ' (' . count($ids) . " reuniones)\n$fechas\nAsistentes: " . implode(', ', array_column($r0['asistentes'], 'nombre')) . "\n" . nx_base() . '/calendario.php';
  if (($r0['proyecto'] ?? '') === '') nx_avisar('NEXBISSA · nuevo cronograma general · ' . $r0['titulo'], $txt . "\nOrganiza: " . ($r0['por'] ?? '') . "\n");
  else nx_evento($r0['proyecto'], 'nuevo cronograma de reuniones', $txt, $quien, ['anon' => "Cronograma de " . count($ids) . " reuniones en el proyecto {$r0['proyecto']}. Entre en su área privada para verlo."]);
  return $n;
}

/* Archivo de calendario (.ics) sin el enlace de la sala. */
function nx_reu_ics($rid, array $r, array $as) {
  return "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//NEXBISSA//Reuniones//ES\r\nMETHOD:PUBLISH\r\n" . nx_reu_vevent($rid, $r, $as) . "END:VCALENDAR\r\n";
}
function nx_reu_vevent($rid, array $r, array $as) {
  $d = nx_reu_dt($r['inicio']); $fin = $d->modify('+' . (int) $r['duracion'] . ' minutes');
  $esc = function ($s) { return str_replace(["\\", ';', ',', "\n"], ["\\\\", '\;', '\,', '\n'], $s); };
  $l = $as['lang'] ?? 'es';
  $desc = (($r['proyecto'] ?? '') === '' ? nx_reu_txt_gen($r, $l) . "\n\n" : (!empty($r['anonima']) ? NX_REU_ANON[$l] . "\n\n" : '')) . NX_REU_AVISO[$l] . "\n\n" . (($as['clase'] ?? '') === 'externo' ? 'NEXBISSA · access@nexbissa.com' : nx_base() . '/reuniones.php?r=' . rawurlencode($rid));
  $seq = (int) ($r['version'] ?? 0); $st = ($r['estado'] ?? '') === 'cancelada' ? 'CANCELLED' : 'CONFIRMED';
  return "BEGIN:VEVENT\r\nUID:$rid@nexbissa.com\r\nSEQUENCE:$seq\r\nSTATUS:$st\r\n"
    . 'DTSTAMP:' . gmdate('Ymd\THis\Z') . "\r\nDTSTART:" . $d->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z') . "\r\nDTEND:" . $fin->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z') . "\r\n"
    . 'SUMMARY:' . $esc('NEXBISSA · ' . nx_reu_titulo($r, $as)) . "\r\nLOCATION:" . $esc('Área privada NEXBISSA') . "\r\nDESCRIPTION:" . $esc($desc) . "\r\n"
    . "ORGANIZER;CN=NEXBISSA:mailto:access@nexbissa.com\r\nCLASS:CONFIDENTIAL\r\nEND:VEVENT\r\n";
}

/* Textos de la página para titulares e interesados (el equipo trabaja en español). */
function nx_reu_t($k) {
  static $T = [
    'es' => ['reuniones' => 'Reuniones', 'proximas' => 'Próximas reuniones', 'pasadas' => 'Reuniones pasadas', 'ninguna' => 'No tiene reuniones programadas.', 'entrar' => 'Entrar en la sala', 'ics' => 'Añadir a mi calendario (.ics)', 'agenda' => 'Orden del día', 'asisten' => 'Asisten', 'cancelada' => 'Cancelada', 'acta' => 'Acta', 'sala_pronto' => 'La sala se abrirá aquí antes de la reunión.', 'volver' => 'Volver a mis reuniones', 'calendario' => 'Calendario'],
    'pt' => ['reuniones' => 'Reuniões', 'proximas' => 'Próximas reuniões', 'pasadas' => 'Reuniões anteriores', 'ninguna' => 'Não tem reuniões agendadas.', 'entrar' => 'Entrar na sala', 'ics' => 'Adicionar ao meu calendário (.ics)', 'agenda' => 'Pauta', 'asisten' => 'Participantes', 'cancelada' => 'Cancelada', 'acta' => 'Ata', 'sala_pronto' => 'A sala estará disponível aqui antes da reunião.', 'volver' => 'Voltar às minhas reuniões', 'calendario' => 'Calendário'],
    'en' => ['reuniones' => 'Meetings', 'proximas' => 'Upcoming meetings', 'pasadas' => 'Past meetings', 'ninguna' => 'You have no meetings scheduled.', 'entrar' => 'Join the room', 'ics' => 'Add to my calendar (.ics)', 'agenda' => 'Agenda', 'asisten' => 'Attendees', 'cancelada' => 'Cancelled', 'acta' => 'Minutes', 'sala_pronto' => 'The room will open here before the meeting.', 'volver' => 'Back to my meetings', 'calendario' => 'Calendar']];
  $l = nx_lang(); return $T[$l][$k] ?? $T['es'][$k] ?? $k;
}

/* ── Compromiso de confidencialidad de cada reunión ──
 * Antes de ver el enlace de la sala, cada asistente marca y acepta este compromiso. Queda constancia (fecha, huella del texto
 * y de la conexión). No sustituye a lo firmado (Acuerdo Marco, NDA-IN, D3, D7, O3): lo recuerda y lo aplica a esta reunión. */
const NX_REU_COMPROMISO = [
  'es' => ['titulo' => 'Compromiso de confidencialidad para esta reunión', 'puntos' => [
      'Trataré como confidencial todo lo que se comparta en la reunión y solo lo usaré para valorar esta oportunidad, conforme a los acuerdos que he firmado con NEXBISSA.',
      'No grabaré, fotografiaré ni capturaré la pantalla, el audio o los documentos sin el consentimiento expreso de todos los asistentes.',
      'Asistiré desde un lugar privado, sin terceros que puedan ver u oír la reunión, y presentaré a cualquier acompañante al empezar.',
      'No reenviaré el enlace de la sala ni lo compartiré con nadie.',
      'No contactaré directamente con las demás partes presentadas por NEXBISSA al margen de NEXBISSA (no elusión).'],
    'anon' => 'Entiendo que la reunión es anónima: no preguntaré ni intentaré averiguar la identidad del titular ni la ubicación exacta del proyecto antes de la Introducción.',
    'gen' => 'Entiendo que en esta reunión no se comparte información de proyectos concretos y que, para recibirla, primero tendré que registrarme y firmar los acuerdos de confidencialidad de NEXBISSA.',
    'prom' => [
  'NEXBISSA tratará como confidencial la información de mi proyecto que presente en la reunión y no la compartirá con terceros sin mi autorización.',
  'Trataré como confidencial lo que NEXBISSA comparta sobre su forma de trabajar, sus condiciones y sus contactos, y no lo usaré al margen de NEXBISSA.',
  'No grabaré, fotografiaré ni capturaré la pantalla, el audio o los documentos sin el consentimiento expreso de todos los asistentes.',
  'Asistiré desde un lugar privado, sin terceros que puedan ver u oír la reunión, y presentaré a cualquier acompañante al empezar.',
  'No reenviaré el enlace de la sala ni lo compartiré con nadie.',
  'Entiendo que en esta reunión no se comparte información de otros proyectos y que no obliga a ninguna de las partes: si hay interés, se firmarán después los documentos que correspondan.'],
'boton' => 'Acepto y quiero ver la sala', 'ok' => 'Aceptado el %s', 'falta' => 'Para ver el enlace de la sala, acepte antes el compromiso de confidencialidad.'],
  'pt' => ['titulo' => 'Compromisso de confidencialidade para esta reunião', 'puntos' => [
      'Tratarei como confidencial tudo o que for compartilhado na reunião e só o usarei para avaliar esta oportunidade, conforme os acordos que assinei com a NEXBISSA.',
      'Não gravarei, fotografarei nem capturarei a tela, o áudio ou os documentos sem o consentimento expresso de todos os participantes.',
      'Participarei de um lugar privado, sem terceiros que possam ver ou ouvir a reunião, e apresentarei qualquer acompanhante no início.',
      'Não reencaminharei o link da sala nem o compartilharei com ninguém.',
      'Não contatarei diretamente as demais partes apresentadas pela NEXBISSA à margem da NEXBISSA (não evasão).'],
    'anon' => 'Entendo que a reunião é anônima: não perguntarei nem tentarei descobrir a identidade do titular nem a localização exata do projeto antes da Apresentação.',
    'gen' => 'Entendo que nesta reunião não se compartilha informação de projetos concretos e que, para recebê-la, primeiro terei de me registrar e assinar os acordos de confidencialidade da NEXBISSA.',
    'prom' => [
  'A NEXBISSA tratará como confidencial a informação do meu projeto apresentada na reunião e não a compartilhará com terceiros sem minha autorização.',
  'Tratarei como confidencial o que a NEXBISSA compartilhar sobre sua forma de trabalhar, suas condições e seus contatos, e não o usarei à margem da NEXBISSA.',
  'Não gravarei, fotografarei nem capturarei a tela, o áudio ou os documentos sem o consentimento expresso de todos os participantes.',
  'Participarei de um lugar privado, sem terceiros que possam ver ou ouvir a reunião, e apresentarei qualquer acompanhante no início.',
  'Não reencaminharei o link da sala nem o compartilharei com ninguém.',
  'Entendo que nesta reunião não se compartilha informação de outros projetos e que ela não obriga nenhuma das partes: se houver interesse, depois serão assinados os documentos correspondentes.'],
'boton' => 'Aceito e quero ver a sala', 'ok' => 'Aceito em %s', 'falta' => 'Para ver o link da sala, aceite antes o compromisso de confidencialidade.'],
  'en' => ['titulo' => 'Confidentiality undertaking for this meeting', 'puntos' => [
      'I will treat everything shared in the meeting as confidential and use it only to assess this opportunity, under the agreements I have signed with NEXBISSA.',
      'I will not record, photograph or capture the screen, audio or documents without the express consent of all attendees.',
      'I will join from a private place, with no third parties able to see or hear the meeting, and will introduce anyone accompanying me at the start.',
      'I will not forward or share the room link with anyone.',
      'I will not contact the other parties introduced by NEXBISSA directly, outside NEXBISSA (non-circumvention).'],
    'anon' => 'I understand the meeting is anonymous: I will not ask about or try to find out the owner\'s identity or the project\'s exact location before the Introduction.',
    'gen' => 'I understand that no information on specific projects is shared in this meeting and that, to receive it, I must first register and sign NEXBISSA\'s confidentiality agreements.',
    'prom' => [
  'NEXBISSA will treat the information on my project presented in the meeting as confidential and will not share it with third parties without my authorisation.',
  'I will treat what NEXBISSA shares about how it works, its terms and its contacts as confidential, and will not use it outside NEXBISSA.',
  'I will not record, photograph or capture the screen, audio or documents without the express consent of all attendees.',
  'I will join from a private place, with no third parties able to see or hear the meeting, and will introduce anyone accompanying me at the start.',
  'I will not forward or share the room link with anyone.',
  'I understand that no information on other projects is shared in this meeting and that it does not bind either party: if there is interest, the relevant documents will be signed afterwards.'],
'boton' => 'I accept and want to see the room', 'ok' => 'Accepted on %s', 'falta' => 'To see the room link, please accept the confidentiality undertaking first.']];
/* Acuerdos que aceptan TODOS los asistentes de CUALQUIER reunión (equipo, titulares, interesados e invitados externos).
 * Permiten reunir a externos de empresas distintas: cada uno acepta la no elusión y queda constancia. */
const NX_REU_ACUERDOS = [
  'es' => [
    'Los proyectos, titulares, inversores y demás contactos que conozca en esta reunión me son presentados por NEXBISSA.',
    'Durante 24 meses no trataré con ellos, directamente ni a través de terceros, al margen de NEXBISSA (no elusión).',
    'No intercambiaré datos de contacto con los demás asistentes externos: toda comunicación posterior será a través de NEXBISSA.',
    'En esta reunión no se acuerdan cifras ni honorarios: cualquier participación se fijará por escrito con NEXBISSA y solo por éxito.',
    'Acepto que queda constancia de mi asistencia y de esta aceptación (fecha, hora y huella del texto) como prueba de lo anterior.'],
  'pt' => [
    'Os projetos, titulares, investidores e demais contatos que eu conhecer nesta reunião me são apresentados pela NEXBISSA.',
    'Durante 24 meses não tratarei com eles, diretamente nem por meio de terceiros, à margem da NEXBISSA (não evasão).',
    'Não trocarei dados de contato com os demais participantes externos: toda comunicação posterior será por meio da NEXBISSA.',
    'Nesta reunião não se acordam valores nem honorários: qualquer participação será fixada por escrito com a NEXBISSA e somente em caso de sucesso.',
    'Aceito que fique registrada minha participação e esta aceitação (data, hora e impressão do texto) como prova do anterior.'],
  'en' => [
    'The projects, owners, investors and other contacts I meet in this meeting are introduced to me by NEXBISSA.',
    'For 24 months I will not deal with them, directly or through third parties, outside NEXBISSA (non-circumvention).',
    'I will not exchange contact details with the other external attendees: all further communication will go through NEXBISSA.',
    'No figures or fees are agreed in this meeting: any participation will be set in writing with NEXBISSA and only on success.',
    'I accept that my attendance and this acceptance (date, time and text fingerprint) are recorded as evidence of the above.'],
];

function nx_reu_compromiso_texto(array $r, $lang) {
  $c = NX_REU_COMPROMISO[$lang] ?? NX_REU_COMPROMISO['es'];
  return $c['titulo'] . "\n- " . implode("\n- ", nx_reu_compromiso_puntos($r, $lang));
}
function nx_reu_compromiso_puntos(array $r, $lang) {
  $c = NX_REU_COMPROMISO[$lang] ?? NX_REU_COMPROMISO['es'];
  $acu = NX_REU_ACUERDOS[$lang] ?? NX_REU_ACUERDOS['es'];
  if (($r['tipo'] ?? '') === 'promotor' && !empty($c['prom'])) return array_merge($c['prom'], $acu);
  return array_merge($c['puntos'], ($r['proyecto'] ?? '') === '' ? [$c['gen']] : (!empty($r['anonima']) ? [$c['anon']] : []), $acu);
}

/* Invitado externo por su enlace personal: [rid, índice del asistente] o [null, null]. Vale hasta un día después de la reunión. */
function nx_reu_por_token($tk) {
  if (!preg_match('/^[a-f0-9]{48}$/', (string) $tk)) return [null, null];
  $h = hash('sha256', $tk);
  foreach (nx_area()['reuniones'] ?? [] as $rid => $r) foreach ($r['asistentes'] as $ix => $as) {
    if (($as['clase'] ?? '') !== 'externo') continue;
    foreach ($as['ths'] ?? [] as $x) if (hash_equals((string) $x, $h)) {
      $fin = nx_reu_dt($r['inicio']); if (!$fin || $fin->modify('+' . ((int) $r['duracion'] + 1440) . ' minutes') < new DateTimeImmutable('now', nx_reu_tz())) return [null, null];
      return [$rid, $ix];
    }
  }
  return [null, null];
}

/* ── Calendario NEXBISSA ──
 * Suscripción privada por persona (Google Calendar, Outlook, iPhone): un enlace con su clave, que se puede anular y regenerar.
 * Lleva título (el anónimo cuando toca) y hora, nunca el enlace de la sala. */
function nx_cal_token($email, $nuevo = false) {
  $email = strtolower($email); $a = nx_area(); $tk = $a['usuarios'][$email]['cal_tk'] ?? '';
  if ($tk === '' || $nuevo) { $tk = bin2hex(random_bytes(20)); nx_modificar('area', function (&$x) use ($email, $tk) { if (isset($x['usuarios'][$email])) $x['usuarios'][$email]['cal_tk'] = $tk; }); }
  return $tk;
}
function nx_cal_por_token($tk) {
  if (!preg_match('/^[a-f0-9]{40}$/', (string) $tk)) return null;
  foreach (nx_area()['usuarios'] as $em => $us) if (!empty($us['activo']) && hash_equals((string) ($us['cal_tk'] ?? ''), $tk)) return $em;
  return null;
}
function nx_cal_feed($email) {
  $a = nx_area(); $out = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//NEXBISSA//Calendario//ES\r\nMETHOD:PUBLISH\r\nX-WR-CALNAME:NEXBISSA\r\nX-WR-TIMEZONE:Europe/Madrid\r\nREFRESH-INTERVAL;VALUE=DURATION:PT1H\r\nX-PUBLISHED-TTL:PT1H\r\n";
  $desde = new DateTimeImmutable('-60 days', nx_reu_tz());
  foreach (nx_reu_de($email, $a) as $rid => $r) {
    if (nx_reu_dt($r['inicio']) < $desde || ($r['estado'] ?? '') === 'tentativa') continue;
    $as = null; foreach ($r['asistentes'] as $x) if ($x['email'] === strtolower($email)) $as = $x;
    $out .= nx_reu_vevent($rid, $r, $as ?: ['lang' => $a['usuarios'][$email]['lang'] ?? 'es', 'clase' => 'equipo', 'abierto' => true]);
  }
  foreach (nx_cal_agenda_de($email, $a) as $id => $x) if (empty($x['ajeno']) && nx_cal_fin($x) >= $desde) $out .= nx_cal_vevent_agenda($id, $x, $email);
  return $out . "END:VCALENDAR\r\n";
}
/* Solapes: reuniones que coinciden en el tiempo y comparten algún asistente. [rid => [rid que se solapan]] */
function nx_cal_solapes(array $reus) {
  $r = []; $l = array_filter($reus, function ($x) { return ($x['estado'] ?? '') !== 'cancelada'; });
  foreach ($l as $i => $x) { $a0 = nx_reu_dt($x['inicio']); $a1 = $a0->modify('+' . (int) $x['duracion'] . ' minutes');
    foreach ($l as $j => $y) { if ($i === $j) continue; $b0 = nx_reu_dt($y['inicio']); $b1 = $b0->modify('+' . (int) $y['duracion'] . ' minutes'); if ($a0 < $b1 && $b0 < $a1 && array_intersect(array_column($x['asistentes'], 'email'), array_column($y['asistentes'], 'email'))) $r[$i][] = $j; } }
  return $r;
}

/* ── Asistentes pendientes ──
 * Se pueden poner ya en la reunión personas que todavía no cumplen lo necesario. No reciben nada ni ven nada hasta cumplirlo:
 *  - equipo: cuando tenga su usuario de NEXBISSA (incorporado) y su acuerdo (D3, D7, O3) firmado en Zoho;
 *  - externo en reunión de proyecto: cuando conste firmado en Zoho su acuerdo de confidencialidad (NDA-VE, NDA-ES, NDA-IN o Acuerdo Marco).
 * Al cumplirlo, la plataforma los añade sola y, si la reunión ya está confirmada, les envía la invitación. */
const NX_REU_NDA = ['NDA-VE', 'NDA-ES', 'NDA-IN', 'MARCO'];
function nx_reu_estado_pendiente(array $p, array $r, $a = null) {
  $a = $a ?: nx_area(); $em = strtolower($p['email']); $pid = $r['proyecto'] ?? '';
  if (($p['clase'] ?? '') === 'equipo') {
    foreach ($a['equipo'] as $c => $o) {
      if (empty($o['activo']) || !in_array($em, [strtolower($o['email'] ?? ''), strtolower($o['email_personal'] ?? '')], true)) continue;
      if (!in_array($o['acuerdo'] ?? 'pendiente', ['firmado', 'no_aplica'], true)) return ['ok' => false, 'motivo' => 'falta su acuerdo firmado en Zoho'];
      if ($pid !== '') { $cand = nx_reu_candidatos($pid, $a)["eq:$c"] ?? null;
        if (!$cand) return ['ok' => false, 'motivo' => 'falta añadirle al proyecto'];
        if (!$cand['completo'] && empty($r['anonima'])) return ['ok' => false, 'motivo' => 've el proyecto solo en versión anónima (falta su documento de cobro del proyecto)']; }
      return ['ok' => true, 'clave' => "eq:$c", 'email' => strtolower($o['email']), 'nombre' => $o['nombre'] ?? $p['nombre'], 'clase' => 'equipo', 'lang' => 'es'];
    }
    return ['ok' => false, 'motivo' => 'todavía no tiene usuario de NEXBISSA (incorporación pendiente)'];
  }
  $z = nx_zoho_acuerdo_de([$em], NX_REU_NDA);
  if ($z['estado'] === 'completed') return ['ok' => true, 'clave' => 'ext:' . $em, 'email' => $em, 'nombre' => $p['nombre'], 'clase' => 'externo', 'lang' => $p['lang'] ?? 'es', 'empresa' => $p['empresa'] ?? '', 'nda' => $z['doc'] . ' ' . $z['id']];
  return ['ok' => false, 'motivo' => 'falta su acuerdo de confidencialidad firmado en Zoho (' . (NX_ZS_ESTADOS[$z['estado']] ?? $z['estado']) . ')'];
}
/* Revisa todas las reuniones vigentes y añade a los pendientes que ya cumplen. Devuelve los cambios. */
function nx_reu_revisar_pendientes($quien = 'sistema') {
  $a = nx_area(); $cambios = []; $avisar = []; $ahora = new DateTimeImmutable('now', nx_reu_tz());
  foreach ($a['reuniones'] ?? [] as $rid => $r) {
    if (in_array($r['estado'], ['cancelada', 'celebrada'], true) || nx_reu_dt($r['inicio']) < $ahora) continue;
    foreach ($r['asistentes'] as $ix => $as) {
      if (empty($as['pendiente'])) continue;
      $e = nx_reu_estado_pendiente($as, $r, $a);
      if (!$e['ok']) { if (($as['motivo'] ?? '') !== $e['motivo']) $cambios[$rid][$ix] = ['motivo' => $e['motivo']]; continue; }
      $cambios[$rid][$ix] = ['ok' => $e];
      if ($r['estado'] === 'programada') $avisar[$rid][] = $e['email'];
    }
  }
  if (!$cambios) return [];
  $txt = [];
  nx_modificar('area', function (&$x) use ($cambios, &$txt) {
    foreach ($cambios as $rid => $l) foreach ($l as $ix => $c) {
      $as = &$x['reuniones'][$rid]['asistentes'][$ix];
      if (isset($c['ok'])) { $e = $c['ok']; $as = ['clave' => $e['clave'], 'email' => $e['email'], 'nombre' => $e['nombre'], 'lang' => $e['lang'], 'clase' => $e['clase'], 'abierto' => false]
          + ($e['clase'] === 'externo' ? ['empresa' => $e['empresa'], 'nda' => $e['nda'], 'ths' => []] : []); $txt[] = "$rid: {$e['nombre']} ya cumple y queda como asistente"; }
      else $as['motivo'] = $c['motivo'];
      unset($as);
    }
  });
  foreach ($avisar as $rid => $ems) nx_reu_avisar($rid, 'nueva', $quien, $nada, $ems);
  if ($txt) nx_registro($quien, 'reuniones · pendientes incorporados: ' . implode(' · ', $txt));
  return $txt;
}

/* ── Calendario global y disponibilidad ──
 * $a['agenda'][ID] = ['clase' => 'actividad'|'ocupado', 'titulo', 'inicio', 'fin' (Y-m-d\TH:i, Madrid), 'todo_dia' => bool, 'para' => email (ocupado), 'por', 'creada', 'bloquea' => bool (actividad)]
 *  - Actividad de la empresa (viaje, hito, plazo, evento): la ve todo el equipo. Si «bloquea», cuenta como ocupado para sus participantes.
 *  - Ocupado: bloque privado de una persona; los demás solo saben que está ocupada, nunca el motivo. */
const NX_CAL_VENTANA = ['09:00', '18:00']; // horario para proponer huecos, en hora de Caracas
function nx_cal_fin(array $x) { return nx_reu_dt($x['fin'] ?? $x['inicio']); }
/* Intervalos ocupados de una persona entre dos fechas: [[desde, hasta], …] sin detalles. Excluye una reunión (la que se está editando). */
function nx_cal_ocupado($email, DateTimeImmutable $d0, DateTimeImmutable $d1, $excluir = '', $a = null) {
  $a = $a ?: nx_area(); $em = strtolower($email); $r = [];
  foreach ($a['reuniones'] ?? [] as $rid => $x) {
    if ($rid === $excluir || in_array($x['estado'], ['cancelada'], true)) continue;
    $en = false; foreach ($x['asistentes'] as $as) if (strtolower($as['email']) === $em && empty($as['pendiente'])) $en = true;
    if (!$en && strtolower($x['por'] ?? '') !== $em) continue;
    $i = nx_reu_dt($x['inicio']); $f = $i->modify('+' . (int) $x['duracion'] . ' minutes');
    if ($i < $d1 && $d0 < $f) $r[] = [$i, $f];
  }
  foreach ($a['agenda'] ?? [] as $x) {
    $mio = ($x['clase'] === 'ocupado' && strtolower($x['para'] ?? '') === $em) || ($x['clase'] === 'actividad' && !empty($x['bloquea']) && in_array($em, $x['participantes'] ?? [], true));
    if (!$mio) continue;
    $i = nx_reu_dt($x['inicio']); $f = nx_cal_fin($x); if (!empty($x['todo_dia'])) { $i = $i->setTime(0, 0); $f = $f->setTime(23, 59); }
    if ($i < $d1 && $d0 < $f) $r[] = [$i, $f];
  }
  return $r;
}
/* Disponibilidad de varias personas para una franja: [email => libre (bool)]. */
function nx_cal_disponibilidad(array $emails, $inicio, $dur, $excluir = '', $a = null) {
  $d0 = nx_reu_dt($inicio); if (!$d0) return []; $d1 = $d0->modify('+' . (int) $dur . ' minutes'); $out = [];
  foreach (array_unique(array_map('strtolower', $emails)) as $em) $out[$em] = !nx_cal_ocupado($em, $d0, $d1, $excluir, $a);
  return $out;
}
/* Huecos libres para todos en los próximos días, dentro del horario de Caracas. Devuelve inicios (Madrid, Y-m-d\TH:i). */
function nx_cal_huecos(array $emails, $desde, $dur, $n = 5, $excluir = '', $a = null) {
  $a = $a ?: nx_area(); $ccs = new DateTimeZone('America/Caracas'); $out = [];
  $t = nx_reu_dt($desde) ?: new DateTimeImmutable('now', nx_reu_tz()); $ahora = new DateTimeImmutable('+1 hour', nx_reu_tz()); if ($t < $ahora) $t = $ahora;
  $t = $t->setTimezone($ccs); $m = (int) $t->format('i'); $t = $t->setTime((int) $t->format('H'), $m <= 0 ? 0 : ($m <= 30 ? 30 : 60) % 60)->modify($m > 30 ? '+1 hour' : '+0 minutes');
  for ($k = 0; $k < 14 * 48 && count($out) < $n; $k++, $t = $t->modify('+30 minutes')) {
    if ((int) $t->format('N') === 7) continue; // domingo
    $tf = $t->modify('+' . (int) $dur . ' minutes'); $h = $t->format('H:i');
    if ($h < NX_CAL_VENTANA[0] || $tf->format('Y-m-d') !== $t->format('Y-m-d') || $tf->format('H:i') > NX_CAL_VENTANA[1]) continue;
    $tm = $t->setTimezone(nx_reu_tz()); $ok = true;
    foreach ($emails as $em) if (nx_cal_ocupado($em, $tm, $tm->modify('+' . (int) $dur . ' minutes'), $excluir, $a)) { $ok = false; break; }
    if ($ok) $out[] = $tm->format('Y-m-d\TH:i');
  }
  return $out;
}
/* Correo de cada asistente interno (usuario de la plataforma) a partir de las claves del formulario y de los pendientes de equipo con usuario. */
function nx_cal_emails_internos($pid, array $claves, array $pend = [], $a = null) {
  $a = $a ?: nx_area(); $cand = nx_reu_candidatos($pid, $a); $r = [];
  foreach ($claves as $k) if (isset($cand[$k])) $r[$cand[$k]['nombre']] = $cand[$k]['email'];
  foreach ($pend as $p) { if (($p['clase'] ?? '') !== 'equipo') continue;
    foreach ($a['equipo'] as $o) if (!empty($o['activo']) && in_array(strtolower($p['email']), [strtolower($o['email'] ?? ''), strtolower($o['email_personal'] ?? '')], true)) $r[$o['nombre'] ?? $p['nombre']] = strtolower($o['email']); }
  return $r;
}
/* VEVENT de un elemento de agenda (actividad u ocupado). */
function nx_cal_vevent_agenda($id, array $x, $email) {
  $esc = function ($s) { return str_replace(["\\", ';', ',', "\n"], ["\\\\", '\;', '\,', '\n'], $s); };
  $i = nx_reu_dt($x['inicio']); $f = nx_cal_fin($x);
  $tz = function ($d) { return $d->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z'); };
  $t = $x['clase'] === 'ocupado' ? 'Ocupado' . ($x['titulo'] !== '' ? ' · ' . $x['titulo'] : '') : 'NEXBISSA · ' . $x['titulo'];
  return "BEGIN:VEVENT\r\nUID:$id@nexbissa.com\r\nDTSTAMP:" . gmdate('Ymd\THis\Z') . "\r\n"
    . (!empty($x['todo_dia']) ? 'DTSTART;VALUE=DATE:' . $i->format('Ymd') . "\r\nDTEND;VALUE=DATE:" . $f->modify('+1 day')->format('Ymd') . "\r\n" : 'DTSTART:' . $tz($i) . "\r\nDTEND:" . $tz($f) . "\r\n")
    . 'SUMMARY:' . $esc($t) . "\r\nCLASS:" . ($x['clase'] === 'ocupado' ? 'PRIVATE' : 'CONFIDENTIAL') . "\r\nEND:VEVENT\r\n";
}
/* Elementos de agenda que ve una persona: actividades de la empresa (equipo y administración), sus bloques ocupados y, si es admin, los bloques de todos (sin motivo). */
function nx_cal_agenda_de($email, $a = null) {
  $a = $a ?: nx_area(); $em = strtolower($email); $adm = nx_es_admin($em); $eq = $adm || nx_codigo_de($em, $a); $r = [];
  foreach ($a['agenda'] ?? [] as $id => $x) {
    if ($x['clase'] === 'actividad' && $eq) $r[$id] = $x;
    elseif ($x['clase'] === 'ocupado' && strtolower($x['para']) === $em) $r[$id] = $x;
    elseif ($x['clase'] === 'ocupado' && $adm) { $x['titulo'] = ''; $x['ajeno'] = true; $r[$id] = $x; }
  }
  return $r;
}
