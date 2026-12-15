<?php
/* NEXBISSA — Reuniones privadas (privado/area/reuniones.php tiene las reglas). */
require __DIR__ . '/../privado/area/nucleo.php';
$u = strtolower(nx_exigir());
if (isset($_GET['lang'])) $_SESSION['nx_lang'] = nx_lang();
$admin = nx_es_admin($u);
if (nx_zm_activa()) nx_zm_traer('sistema');
$a = nx_area();
$msg = ''; $err = [];
$rid = preg_replace('/[^A-Z0-9-]/', '', (string) ($_GET['r'] ?? ''));
if (nx_codigo_de($u, $a) || $admin) { if (nx_reu_revisar_pendientes($u)) $a = nx_area(); }
$mias = nx_reu_de($u, $a);
$asist = function (array $r) use ($u) { foreach ($r['asistentes'] as $x) if ($x['email'] === $u && empty($x['pendiente'])) return $x; return null; };
$esEquipoR = function (array $r) use ($u, $admin, $a) { return $admin || strtolower($r['por'] ?? '') === $u || (nx_codigo_de($u, $a) && in_array($u, array_column(array_filter($r['asistentes'], function ($x) { return $x['clase'] === 'equipo'; }), 'email'), true)); };

/* Calendario (.ics), sin el enlace de la sala */
if (isset($_GET['ics']) && isset($mias[$rid])) {
  $r = $mias[$rid]; $as = $asist($r) ?: ['lang' => 'es', 'clase' => 'equipo'];
  header('Content-Type: text/calendar; charset=utf-8'); header('Content-Disposition: attachment; filename="NEXBISSA-' . $rid . '.ics"');
  echo nx_reu_ics($rid, $r, $as); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && nx_csrf_ok()) {
  $acc = nx_post('accion', 20);
  if ($acc === 'crear' || $acc === 'modificar') {
    $pid = nx_post('p', 20); $orig = $acc === 'modificar' ? ($a['reuniones'][$rid] ?? null) : null;
    if ($orig) $pid = $orig['proyecto'];
    $tipo = nx_post('tipo', 20); $tit = nx_post('titulo', 120); $ini = nx_post('inicio', 16); $dur = (int) nx_post('duracion', 3);
    $sala = nx_post('sala', 400); $agenda = nx_post('agenda', 3000); $claves = array_map('strval', (array) ($_POST['asis'] ?? []));
    if (!$admin && ($cY = nx_codigo_de($u, $a))) $claves[] = "eq:$cY"; // quien organiza desde el equipo asiste siempre
    $claves = array_values(array_unique($claves));
    $ext = [];
    foreach ((array) ($_POST['ext'] ?? []) as $x) { $x = array_map(function ($v) { return trim(mb_substr((string) $v, 0, 190)); }, (array) $x) + ['nombre' => '', 'email' => '', 'empresa' => '', 'lang' => 'es'];
      if ($x['nombre'] === '' && $x['email'] === '') continue; $ext[] = ['nombre' => $x['nombre'], 'email' => strtolower($x['email']), 'empresa' => $x['empresa'], 'lang' => in_array($x['lang'], ['es', 'pt', 'en'], true) ? $x['lang'] : 'es']; }
    if ($orig) foreach ($orig['asistentes'] as $x) if (($x['clase'] ?? '') === 'externo' && !in_array($x['email'], array_column($ext, 'email'), true) && isset($_POST['ext_keep'][$x['email']])) $ext[] = $x;
    // Pendientes: equipo sin usuario o sin acuerdo firmado, y externos de reuniones de proyecto sin NDA firmado en Zoho.
    $pend = [];
    foreach ((array) ($_POST['pend'] ?? []) as $x) { $x = array_map(function ($v) { return trim(mb_substr((string) $v, 0, 190)); }, (array) $x) + ['nombre' => '', 'email' => '', 'clase' => 'equipo', 'empresa' => '', 'lang' => 'es', 'rol' => 'colaborador', 'docs' => ''];
      if ($x['nombre'] === '' && $x['email'] === '') continue;
      if (!nx_email_ok(strtolower($x['email'])) || $x['nombre'] === '') { $err[] = 'Indique nombre y correo válido de cada persona pendiente.'; continue; }
      $pend[] = ['nombre' => $x['nombre'], 'email' => strtolower($x['email']), 'clase' => $x['clase'] === 'externo' ? 'externo' : 'equipo', 'empresa' => $x['empresa'], 'lang' => in_array($x['lang'], ['es', 'pt', 'en'], true) ? $x['lang'] : 'es', 'rol' => isset(NX_REU_ROLES[$x['rol']]) ? $x['rol'] : 'colaborador', 'docs' => $x['docs'] === '1']; }
    if ($pid !== '' && !isset($a['proyectos'][$pid])) $err[] = 'Proyecto no encontrado.';
    elseif (!nx_reu_puede_crear($u, $pid, $a) || ($orig && !$admin && strtolower($orig['por']) !== $u)) $err[] = 'No puede programar reuniones en este proyecto.';
    else {
      if ($tit === '') $err[] = 'Indique el asunto.';
      $dt = preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $ini) ? nx_reu_dt($ini) : null;
      if (!$dt) $err[] = 'Indique fecha y hora.'; elseif ($dt < new DateTimeImmutable('-5 minutes', nx_reu_tz())) $err[] = 'La fecha ya ha pasado.';
      // Cronograma (solo al crear): semanal o quincenal N veces, o fechas concretas; máximo 12 reuniones.
      $inicios = $dt ? [$dt->format('Y-m-d\TH:i')] : [];
      $rep = $orig ? 'no' : nx_post('repetir', 12);
      if ($dt && in_array($rep, ['semanal', 'quincenal'], true)) { $nv = max(2, min(12, (int) nx_post('veces', 2))); for ($i = 1; $i < $nv; $i++) $inicios[] = $dt->modify('+' . ($rep === 'semanal' ? 7 * $i : 14 * $i) . ' days')->format('Y-m-d\TH:i'); }
      if ($dt && $rep === 'fechas') foreach (preg_split('/\r?\n/', nx_post('fechas', 2000)) as $ln) { $ln = trim($ln); if ($ln === '') continue;
        $d2 = preg_match('/^(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2})$/', $ln, $mm) ? nx_reu_dt($mm[1] . 'T' . $mm[2]) : (preg_match('~^(\d{2})/(\d{2})/(\d{4}) (\d{2}:\d{2})$~', $ln, $mm) ? nx_reu_dt("$mm[3]-$mm[2]-$mm[1]T$mm[4]") : null);
        if (!$d2) $err[] = "Fecha no válida en el cronograma: «{$ln}» (use 25/11/2026 16:00)."; elseif ($d2 < new DateTimeImmutable('now', nx_reu_tz())) $err[] = "La fecha «{$ln}» ya ha pasado."; else $inicios[] = $d2->format('Y-m-d\TH:i'); }
      $inicios = array_values(array_unique($inicios)); sort($inicios);
      if (count($inicios) > 12) $err[] = 'Un cronograma tiene como máximo 12 reuniones.';
      if (!isset(NX_REU_DUR[$dur])) $err[] = 'Duración no válida.';
      if ($sala !== '' && !nx_reu_url_ok($sala)) $err[] = 'El enlace de la sala debe ser de Zoho Meeting (https://meeting.zoho.eu/…).';
      if ($tipo === 'interna') foreach ($pend as $x) if ($x['clase'] === 'externo') { $err[] = 'Una reunión interna es solo del equipo: ' . $x['nombre'] . ' no puede asistir.'; }
      if ($pid === '') foreach ($pend as $k => $x) if ($x['clase'] === 'externo') { $ext[] = $x; unset($pend[$k]); } // en reuniones generales los externos entran directamente con su enlace personal
      [$e2, $anon, $sel] = nx_reu_comprobar($pid, $tipo, $claves, $u, $a, $ext);
      // Tentativa: se puede guardar sin asistentes (se añaden después); las reglas de asistentes se exigen al confirmar.
      $faltaGente = function ($m) { foreach (['Debe asistir al menos una persona del equipo', 'Añada al menos un invitado externo', 'Añada al titular', 'Añada al interesado'] as $k) if (strpos($m, $k) !== false) return true; return false; };
      if (nx_post('modo', 12) === 'tentativa') $e2 = array_values(array_filter($e2, function ($m) use ($faltaGente) { return !$faltaGente($m); }));
      // Si falta gente porque está pendiente, se permite guardar igualmente.
      if ($pend) $e2 = array_values(array_filter($e2, function ($m) { return strpos($m, 'Debe asistir al menos una persona del equipo') === false && strpos($m, 'Añada al menos un invitado externo') === false && strpos($m, 'Añada al titular') === false; }));
      $err = array_merge($err, $e2);
    }
    // Disponibilidad de los asistentes internos antes de agendar: solo libre u ocupado, nunca el motivo.
    $dispo = null; $huecos = []; $comprobar = nx_post('modo', 12) === 'comprobar';
    if (!$err && !empty($inicios)) {
      $emInt = nx_cal_emails_internos($pid, $claves, $pend, $a); $ocup = [];
      foreach ($inicios as $iniX) { $d = nx_cal_disponibilidad(array_values($emInt), $iniX, $dur, $orig ? $rid : '', $a); foreach ($emInt as $nom => $em) if (isset($d[$em]) && !$d[$em]) $ocup[$iniX][] = $nom; }
      $dispo = ['emails' => $emInt, 'ocup' => $ocup, 'ini' => $inicios];
      if ($emInt && ($ocup || $comprobar)) $huecos = nx_cal_huecos(array_values($emInt), $inicios[0], $dur, 6, $orig ? $rid : '', $a);
      if (!$comprobar && $ocup && nx_post('forzar') !== '1')
        $err[] = 'No todos están disponibles: ' . implode(' · ', array_map(function ($k, $v) { return nx_reu_dt($k)->format('d/m/Y H:i') . ' (Madrid)' . ': ' . implode(', ', $v) . ' ocupado(s)'; }, array_keys($ocup), $ocup)) . '. Elija uno de los huecos libres propuestos o marque «Agendar aunque alguien esté ocupado».';
    }
    if (!$err && !$comprobar) {
      $asis = []; foreach ($sel as $k => $x) $asis[] = ['clave' => $k, 'email' => $x['email'], 'nombre' => $x['nombre'], 'lang' => $x['lang'], 'clase' => $x['clase'], 'abierto' => !empty($x['abierto'])];
      foreach ($ext as $x) { $prev = null; foreach ($orig['asistentes'] ?? [] as $o) if (($o['clase'] ?? '') === 'externo' && $o['email'] === $x['email']) $prev = $o;
        $asis[] = ['clave' => 'ext:' . $x['email'], 'email' => $x['email'], 'nombre' => $x['nombre'], 'empresa' => $x['empresa'], 'lang' => $x['lang'], 'clase' => 'externo', 'abierto' => false, 'ths' => $prev['ths'] ?? []]; }
      $rTmp = ['proyecto' => $pid, 'anonima' => $anon]; $nPend = 0;
      foreach ($pend as $x) { if (in_array($x['email'], array_column($asis, 'email'), true)) continue;
        $eP = nx_reu_estado_pendiente($x, $rTmp, $a);
        if ($eP['ok']) { $asis[] = ['clave' => $eP['clave'], 'email' => $eP['email'], 'nombre' => $eP['nombre'], 'lang' => $eP['lang'], 'clase' => $eP['clase'], 'abierto' => false] + ($eP['clase'] === 'externo' ? ['empresa' => $eP['empresa'], 'nda' => $eP['nda'], 'ths' => []] : []); }
        else { $asis[] = $x + ['clave' => 'pend:' . $x['email'], 'pendiente' => true, 'motivo' => $eP['motivo'], 'abierto' => false]; $nPend++; } }
      $nuevoId = $orig ? $rid : 'R-' . strtoupper(bin2hex(random_bytes(4)));
      if (!$orig && count($inicios) > 1) { // cronograma: una reunión por fecha, misma serie, un solo aviso
        $sid = 'S-' . strtoupper(bin2hex(random_bytes(3))); $ids = [];
        $tentS = nx_post('modo', 12) === 'tentativa';
        foreach ($inicios as $k => $ini2) { $id2 = 'R-' . strtoupper(bin2hex(random_bytes(4))); $ids[] = $id2;
          $reg2 = ['proyecto' => $pid, 'tipo' => $tipo, 'titulo' => $tit, 'inicio' => $ini2, 'duracion' => $dur, 'sala' => $sala, 'agenda' => $agenda, 'asistentes' => $asis, 'anonima' => $anon,
            'estado' => $tentS ? 'tentativa' : 'programada', 'por' => $u, 'originador' => nx_codigo_de($u, $a), 'creada' => date('c'), 'version' => 0, 'acta' => null, 'serie' => $sid, 'serie_n' => ($k + 1) . '/' . count($inicios)];
          nx_modificar('area', function (&$x) use ($id2, $reg2) { $x['reuniones'][$id2] = $reg2; }); }
        nx_registro($u, "crea cronograma $sid en " . ($pid ?: 'general') . ' (' . count($ids) . ' reuniones)');
        if (!$tentS) foreach ($ids as $id2) nx_zm_sincronizar($id2, $u); $n = $tentS ? 0 : nx_reu_avisar_serie($ids, $u);
        $solS = array_intersect_key(nx_cal_solapes(nx_area()['reuniones']), array_flip($ids));
        $prep = []; if ($admin) foreach ($pend as $x) if (!empty($x['docs']) && in_array('pend:' . $x['email'], array_column($asis, 'clave'), true)) $prep[] = nx_reu_preparar($x, $pid, $tit, $u);
        $_SESSION['nx_aviso_r'] = ($prep ? 'Documentos · ' . implode(' · ', $prep) . '. ' : '') . ($tentS ? 'Cronograma de ' . count($ids) . ' reuniones guardado como TENTATIVO: nadie ha sido avisado. Cuando esté confirmado, pulse «Confirmar el cronograma y avisar» en cualquiera de sus reuniones.' : 'Cronograma de ' . count($ids) . " reuniones programado. Avisados con un solo correo: $n asistente(s).") . ($solS ? ' Atención: ' . count($solS) . ' de ellas coinciden con otra reunión de algún asistente (⚠ en el calendario).' : '');
        header('Location: calendario.php?m=' . substr($inicios[0], 0, 7)); exit;
      }
      // Tentativa: se guarda sin avisar a nadie. Al confirmarla se avisa como reunión nueva.
      $tent = nx_post('modo', 12) === 'tentativa'; $eraTent = ($orig['estado'] ?? '') === 'tentativa';
      $reg = ['proyecto' => $pid, 'tipo' => $tipo, 'titulo' => $tit, 'inicio' => $ini, 'duracion' => $dur, 'sala' => $sala, 'agenda' => $agenda, 'asistentes' => $asis, 'anonima' => $anon,
        'estado' => $tent ? 'tentativa' : 'programada', 'por' => $orig['por'] ?? $u, 'originador' => $orig['originador'] ?? nx_codigo_de($u, $a), 'creada' => $orig['creada'] ?? date('c'), 'version' => ($orig['version'] ?? -1) + 1, 'acta' => $orig['acta'] ?? null, 'serie' => $orig['serie'] ?? '', 'serie_n' => $orig['serie_n'] ?? ''] + ($orig && $sala === ($orig['sala'] ?? '') ? array_intersect_key($orig, array_flip(['zm_key', 'zm_start', 'zm_fija'])) : []);
      nx_modificar('area', function (&$x) use ($nuevoId, $reg) { $x['reuniones'][$nuevoId] = $reg; });
      nx_registro($u, ($orig ? 'modifica' : 'crea') . " reunión $nuevoId en $pid ($tipo, {$reg['inicio']})");
      $zmMsg = $tent ? '' : nx_zm_sincronizar($nuevoId, $u); $n = $tent ? 0 : nx_reu_avisar($nuevoId, $orig && !$eraTent ? 'cambio' : 'nueva', $u);
      $solU = nx_cal_solapes(nx_area()['reuniones'])[$nuevoId] ?? [];
      $prep = []; if ($admin) foreach ($pend as $x) if (!empty($x['docs']) && in_array('pend:' . $x['email'], array_column($asis, 'clave'), true)) $prep[] = nx_reu_preparar($x, $pid, $tit, $u);
      $_SESSION['nx_aviso_r'] = ($prep ? 'Documentos · ' . implode(' · ', $prep) . '. ' : '') . ($nPend ? "$nPend persona(s) quedan pendientes: no se les avisa hasta que cumplan los requisitos; la plataforma las añadirá sola. " : '') . ($tent ? 'Reunión guardada como TENTATIVA: nadie ha sido avisado. Modifíquela cuantas veces haga falta y pulse «Confirmar y avisar» cuando esté cerrada.' : (($orig && !$eraTent ? 'Reunión modificada' : 'Reunión programada') . ". Avisados por correo: $n asistente(s)" . ($pid === '' ? ', y administración.' : ', y el equipo del proyecto en Novedades.'))) . ($zmMsg !== '' ? ' ' . $zmMsg : ($sala === '' ? ($tent && nx_zm_activa() ? ' La sala de Zoho Meeting se creará al confirmar.' : ' Falta el enlace de la sala de Zoho Meeting: añádalo antes de la reunión.') : '')) . ($solU ? ' Atención: coincide con otra reunión de algún asistente (⚠ en el calendario).' : '');
      header('Location: reuniones.php?r=' . rawurlencode($nuevoId)); exit;
    }
  } elseif ($acc === 'aceptar' && isset($mias[$rid]) && ($asA = $asist($mias[$rid]))) {
    // Compromiso de confidencialidad de la reunión: marcado y aceptado por el asistente antes de ver la sala.
    if (nx_post('acepto') !== '1') { $err[] = (NX_REU_COMPROMISO[$asA['lang'] ?? 'es'] ?? NX_REU_COMPROMISO['es'])['falta']; }
    else {
      $lA = nx_lang(); $txt = nx_reu_compromiso_texto($mias[$rid], $lA);
      $reg = ['fecha' => date('c'), 'ip' => nx_ip(), 'hash' => hash('sha256', $txt), 'lang' => $lA, 'ua' => substr(hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 16)];
      nx_modificar('area', function (&$x) use ($rid, $u, $reg) { $x['reuniones'][$rid]['aceptaciones'][$u] = $reg; });
      nx_registro($u, "acepta el compromiso de confidencialidad de la reunión $rid (huella {$reg['hash']})");
      header('Location: reuniones.php?r=' . rawurlencode($rid)); exit;
    }
  } elseif (($acc === 'confirmar' || $acc === 'confirmar_serie') && isset($mias[$rid]) && $mias[$rid]['estado'] === 'tentativa' && ($admin || strtolower($mias[$rid]['por']) === $u)) {
    $ids = [$rid];
    if ($acc === 'confirmar_serie' && ($mias[$rid]['serie'] ?? '') !== '') { $ids = []; foreach ($a['reuniones'] as $k => $x) if (($x['serie'] ?? '') === $mias[$rid]['serie'] && $x['estado'] === 'tentativa') $ids[] = $k; }
    $ahora = new DateTimeImmutable('now', nx_reu_tz()); $pas = array_filter($ids, function ($k) use ($a, $ahora) { return nx_reu_dt($a['reuniones'][$k]['inicio']) < $ahora; });
    foreach ($ids as $k) { $rk = $a['reuniones'][$k]; $cl = array_column(array_filter($rk['asistentes'], function ($x) { return empty($x['pendiente']) && $x['clase'] !== 'externo'; }), 'clave');
      $ex = array_values(array_filter($rk['asistentes'], function ($x) { return empty($x['pendiente']) && $x['clase'] === 'externo'; }));
      [$eC] = nx_reu_comprobar($rk['proyecto'], $rk['tipo'], $cl, $u, $a, $ex);
      if (!array_filter($rk['asistentes'], function ($x) { return empty($x['pendiente']); })) $eC[] = 'No tiene asistentes: añádalos con «Modificar».';
      foreach ($eC as $m) $err[] = 'Antes de confirmar: ' . $m; if ($eC) break; }
    if ($err) { /* se muestran abajo */ }
    elseif ($pas) { $err[] = 'Hay fechas que ya han pasado: modifíquelas antes de confirmar.'; }
    else {
      nx_modificar('area', function (&$x) use ($ids) { foreach ($ids as $k) { $x['reuniones'][$k]['estado'] = 'programada'; $x['reuniones'][$k]['version'] = ($x['reuniones'][$k]['version'] ?? 0) + 1; } });
      $zmM = ''; foreach ($ids as $k) $zmM = nx_zm_sincronizar($k, $u) ?: $zmM; $n = count($ids) > 1 ? nx_reu_avisar_serie($ids, $u) : nx_reu_avisar($rid, 'nueva', $u);
      nx_registro($u, 'confirma ' . count($ids) . ' reunión(es) tentativa(s): ' . implode(', ', $ids));
      $_SESSION['nx_aviso_r'] = (count($ids) > 1 ? 'Cronograma confirmado (' . count($ids) . ' reuniones)' : 'Reunión confirmada') . ". Avisados por correo: $n asistente(s)." . ($zmM ? ' ' . $zmM : ''); header('Location: reuniones.php?r=' . rawurlencode($rid)); exit;
    }
  } elseif ($acc === 'cancelar' && isset($mias[$rid]) && $mias[$rid]['estado'] === 'tentativa' && ($admin || strtolower($mias[$rid]['por']) === $u)) {
    nx_modificar('area', function (&$x) use ($rid) { unset($x['reuniones'][$rid]); }); nx_registro($u, "descarta la reunión tentativa $rid");
    $_SESSION['nx_aviso_r'] = 'Reunión tentativa descartada (nadie había sido avisado).'; header('Location: calendario.php'); exit;
  } elseif ($acc === 'cancelar_serie' && isset($mias[$rid]) && ($mias[$rid]['serie'] ?? '') !== '' && ($admin || strtolower($mias[$rid]['por']) === $u)) {
    $sid = $mias[$rid]['serie']; $ahora = new DateTimeImmutable('now', nx_reu_tz()); $ids = [];
    foreach ($a['reuniones'] as $k => $x) if (($x['serie'] ?? '') === $sid && $x['estado'] === 'programada' && nx_reu_dt($x['inicio']) > $ahora) $ids[] = $k;
    nx_modificar('area', function (&$x) use ($ids) { foreach ($ids as $k) { $x['reuniones'][$k]['estado'] = 'cancelada'; $x['reuniones'][$k]['version']++; } });
    foreach ($ids as $k) { nx_zm_borrar($k, $u); nx_reu_avisar($k, 'cancelada', $u); }
    nx_registro($u, "cancela el cronograma $sid (" . count($ids) . ' reuniones pendientes)');
    $_SESSION['nx_aviso_r'] = 'Cronograma cancelado: ' . count($ids) . ' reuniones pendientes.'; header('Location: calendario.php'); exit;
  } elseif ($acc === 'cancelar' && isset($mias[$rid]) && ($admin || strtolower($mias[$rid]['por']) === $u)) {
    nx_modificar('area', function (&$x) use ($rid) { $x['reuniones'][$rid]['estado'] = 'cancelada'; $x['reuniones'][$rid]['version']++; });
    nx_registro($u, "cancela reunión $rid"); nx_zm_borrar($rid, $u); $n = nx_reu_avisar($rid, 'cancelada', $u);
    $_SESSION['nx_aviso_r'] = "Reunión cancelada. Avisados: $n asistente(s)."; header('Location: reuniones.php?r=' . rawurlencode($rid)); exit;
  } elseif ($acc === 'zm_conectar' && $admin) {
    $cod = preg_replace('/[^A-Za-z0-9.]/', '', nx_post('zm_code', 200));
    [$ok, $m] = $cod !== '' ? nx_zm_conectar($cod, $u) : [false, 'Pegue el código de Zoho.'];
    if ($ok) { $_SESSION['nx_aviso_r'] = $m; header('Location: reuniones.php#zoho-meeting'); exit; } $err[] = $m;
  } elseif ($acc === 'mover' && isset($mias[$rid]) && in_array($mias[$rid]['estado'], ['programada', 'tentativa'], true) && ($admin || strtolower($mias[$rid]['por']) === $u)) {
    $ini = nx_post('inicio', 16); $dur = (int) nx_post('duracion', 3); $r0 = $mias[$rid];
    $dt = preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $ini) ? nx_reu_dt($ini) : null;
    if (!$dt) $err[] = 'Indique la nueva fecha y hora.';
    elseif ($dt < new DateTimeImmutable('-5 minutes', nx_reu_tz())) $err[] = 'La nueva fecha ya ha pasado.';
    elseif (!isset(NX_REU_DUR[$dur])) $err[] = 'Duración no válida.';
    elseif ($ini === $r0['inicio'] && $dur === (int) $r0['duracion']) $err[] = 'La fecha y la duración son las mismas.';
    else {
      nx_modificar('area', function (&$x) use ($rid, $ini, $dur) { $x['reuniones'][$rid]['inicio'] = $ini; $x['reuniones'][$rid]['duracion'] = $dur; $x['reuniones'][$rid]['version'] = ($x['reuniones'][$rid]['version'] ?? 0) + 1; });
      nx_registro($u, "cambia la hora de la reunión $rid: {$r0['inicio']} → $ini ($dur min)");
      $prog = $r0['estado'] === 'programada';
      $zmM = $prog ? nx_zm_sincronizar($rid, $u) : ''; $n = $prog ? nx_reu_avisar($rid, 'cambio', $u) : 0;
      $solM = nx_cal_solapes(nx_area()['reuniones'])[$rid] ?? [];
      $_SESSION['nx_aviso_r'] = 'Nueva hora guardada: ' . nx_reu_cuando(nx_area()['reuniones'][$rid], 'es') . '. ' . ($prog ? "Avisados del cambio: $n asistente(s)." . ($zmM ? ' ' . $zmM : '') : 'Es tentativa: nadie ha sido avisado.') . ($solM ? ' Atención: coincide con otra reunión de algún asistente (⚠ en el calendario).' : '');
      header('Location: reuniones.php?r=' . rawurlencode($rid)); exit;
    }
  } elseif ($acc === 'zm_sync' && $admin) {
    $t = nx_zm_traer($u, true); $_SESSION['nx_aviso_r'] = $t ? 'Actualizado desde Zoho Meeting: ' . implode(' · ', $t) . '.' : 'Comprobado con Zoho Meeting: no hay cambios de hora.'; header('Location: reuniones.php#zoho-meeting'); exit;
  } elseif ($acc === 'zm_importar' && $admin) {
    $nid = nx_zm_importar(preg_replace('/[^0-9A-Za-z]/', '', nx_post('key', 40)), $u);
    if ($nid) { $_SESSION['nx_aviso_r'] = 'Reunión traída de Zoho Meeting como TENTATIVA. Añada los asistentes con «Modificar» y confírmela.'; header('Location: reuniones.php?r=' . rawurlencode($nid)); exit; } $err[] = 'Esa reunión ya no está en la lista de Zoho Meeting.';
  } elseif ($acc === 'zm_sala_fija' && $admin) {
    $s = nx_post('zm_sala', 400);
    if ($s !== '' && !nx_reu_url_ok($s)) $err[] = 'La sala fija debe ser un enlace de Zoho Meeting.';
    else { nx_modificar('zoho-meeting', function (&$x) use ($s) { $x['sala_fija'] = $s; }); nx_registro($u, 'guarda la sala fija de Zoho Meeting'); $_SESSION['nx_aviso_r'] = $s === '' ? 'Sala fija eliminada.' : 'Sala fija guardada.'; header('Location: reuniones.php#zoho-meeting'); exit; }
  } elseif ($acc === 'acta' && isset($mias[$rid]) && $esEquipoR($mias[$rid])) {
    $acta = ['resumen' => nx_post('resumen', 4000), 'acuerdos' => nx_post('acuerdos', 3000), 'asistieron' => array_values(array_intersect((array) ($_POST['asistio'] ?? []), array_column($mias[$rid]['asistentes'], 'email'))),
      'revelacion' => nx_post('revelacion') === '1', 'grabada' => nx_post('grabada') === '1', 'compartir' => nx_post('compartir') === '1', 'fecha' => date('c'), 'por' => $u];
    if ($acta['grabada'] && nx_post('consentimiento') !== '1') { $err[] = 'Solo puede constar como grabada si todos los asistentes dieron su consentimiento expreso.'; }
    else {
      nx_modificar('area', function (&$x) use ($rid, $acta) { $x['reuniones'][$rid]['acta'] = $acta; $x['reuniones'][$rid]['estado'] = 'celebrada'; });
      nx_registro($u, "acta de la reunión $rid" . ($acta['revelacion'] ? ' · con revelación de identidad o Introducción: anotar en R1' : ''));
      if ($acta['revelacion']) nx_avisar("NEXBISSA · {$mias[$rid]['proyecto']} · reunión con revelación: anotar en R1", "En la reunión $rid se reveló la identidad del titular o hubo Introducción. Regístrelo en el R1 en 5 días hábiles.\n" . nx_base() . '/reuniones.php?r=' . rawurlencode($rid) . "\n");
      $_SESSION['nx_aviso_r'] = 'Acta guardada.'; header('Location: reuniones.php?r=' . rawurlencode($rid)); exit;
    }
  }
  $a = nx_area(); $mias = nx_reu_de($u, $a);
}
if (!empty($_SESSION['nx_aviso_r'])) { $msg = $_SESSION['nx_aviso_r']; unset($_SESSION['nx_aviso_r']); }

$lang = nx_lang();
nx_cabecera(nx_reu_t('reuniones'), $u);
echo '<section class="section section--hormigon ap-top"><div class="wrap stack" style="gap:28px">';
if ($msg) echo '<p class="alert" role="status">' . e($msg) . '</p>';
if ($err) echo '<div class="alert" role="alert"><b>No se ha guardado:</b><ul>' . implode('', array_map(function ($x) { return '<li>' . e($x) . '</li>'; }, $err)) . '</ul></div>';

/* ── Formulario: nueva reunión o modificar ── */
$pidN = (string) ($_GET['p'] ?? ($_POST['p'] ?? ''));
$editar = isset($_GET['editar']) && isset($mias[$rid]) && ($admin || strtolower($mias[$rid]['por']) === $u) ? $mias[$rid] : null;
$reForm = ($err || !empty($comprobar)) && in_array(nx_post('accion', 20), ['crear', 'modificar'], true);
if ($reForm && nx_post('accion', 20) === 'modificar' && isset($mias[$rid])) $editar = $mias[$rid]; // seguir modificando la misma reunión
if ((isset($_GET['nueva']) || $editar || $reForm) && ($editar || nx_reu_puede_crear($u, $pidN, $a))) {
  $gen = ($editar['proyecto'] ?? $pidN) === '';
  $pidF = $editar['proyecto'] ?? $pidN; $p = $a['proyectos'][$pidF] ?? null;
  $v = $editar && !$reForm ? $editar : ['tipo' => nx_post('tipo') ?: 'interna', 'titulo' => nx_post('titulo', 120), 'inicio' => nx_post('inicio', 16), 'duracion' => (int) (nx_post('duracion') ?: 30), 'sala' => nx_post('sala', 400), 'agenda' => nx_post('agenda', 3000), 'asistentes' => []];
  $marc = $editar && !$reForm ? array_column($editar['asistentes'], 'clave') : (array) ($_POST['asis'] ?? []);
  if ($reForm && $editar) { $v['tipo'] = $editar['tipo']; }
  echo '<div class="stack" style="gap:8px"><p class="eyebrow">' . ($gen ? 'Reunión general · sin proyecto' : e($pidF) . ' · ' . e($p['nombre'] ?? '')) . '</p><h1 class="h-section">' . ($editar ? 'Modificar reunión' : 'Programar reunión') . '</h1></div>';
  echo '<form method="post" action="reuniones.php' . ($editar ? '?r=' . e(rawurlencode($rid)) : '') . '" class="stack ap-sol" style="gap:14px">' . nx_csrf_campo()
    . '<input type="hidden" name="accion" value="' . ($editar ? 'modificar' : 'crear') . '"><input type="hidden" name="p" value="' . e($pidF) . '">';
  if ($gen && !in_array($v['tipo'], NX_REU_GENERALES, true)) $v['tipo'] = 'general';
  echo '<div class="field"><label for="tipo">Tipo</label><select name="tipo" id="tipo">'; foreach (NX_REU_TIPOS as $k => $t) if (in_array($k, NX_REU_GENERALES, true) === $gen) echo '<option value="' . $k . '"' . ($v['tipo'] === $k ? ' selected' : '') . '>' . e($t) . '</option>'; echo '</select></div>';
  echo '<div class="field"><label for="titulo">Asunto</label><input id="titulo" name="titulo" maxlength="120" required value="' . e($v['titulo']) . '" placeholder="Ej.: Seguimiento de la documentación"><span class="hint">Para los interesados antes de la Introducción se añade el título anónimo del proyecto, nunca su nombre.</span></div>';
  echo '<div class="ap-inline"><div class="field"><label for="inicio">Fecha y hora (Madrid)</label><input type="datetime-local" id="inicio" name="inicio" required value="' . e($v['inicio']) . '"></div>'
    . '<div class="field"><label for="duracion">Duración</label><select id="duracion" name="duracion">'; foreach (NX_REU_DUR as $k => $t) echo '<option value="' . $k . '"' . ((int) $v['duracion'] === $k ? ' selected' : '') . '>' . e($t) . '</option>'; echo '</select></div></div>';
  // Disponibilidad (tras «Comprobar disponibilidad» o al intentar agendar)
  if (!empty($dispo)) {
    echo '<div class="dossier" id="dispo"><p class="dossier-head"><strong>Disponibilidad del equipo y usuarios internos</strong> <span class="small">· solo libre u ocupado: nunca se muestra con qué</span></p>';
    if (!$dispo['emails']) echo '<p class="small">No hay asistentes internos que comprobar (los externos no comparten agenda).</p>';
    else { echo '<ul>'; foreach ($dispo['emails'] as $nom => $em) { $mal = array_keys(array_filter($dispo['ocup'], function ($l) use ($nom) { return in_array($nom, $l, true); }));
        echo '<li>' . ($mal ? '✖ <b>' . e($nom) . '</b> ocupado(a)' . (count($dispo['ini']) > 1 ? ' en ' . count($mal) . ' de ' . count($dispo['ini']) . ' fechas' : '') : '✔ ' . e($nom) . ' libre') . '</li>'; } echo '</ul>'; }
    if ($huecos) { echo '<p class="small">Huecos libres para todos (horario de Caracas, 09:00–18:00):</p><p class="ap-inline">';
      foreach ($huecos as $h) echo '<button type="button" class="btn btn--small" data-hueco="' . e($h) . '">' . e(nx_reu_cuando(['inicio' => $h, 'duracion' => (int) $v['duracion']])) . '</button> ';
      echo '</p>'; }
    if ($dispo['ocup']) echo '<label class="check small"><input type="checkbox" name="forzar" value="1"> <span>Agendar aunque alguien esté ocupado (se le avisará igualmente)</span></label>';
    echo '</div>';
  }
  echo '<p><button class="btn btn--small" name="modo" value="comprobar">Comprobar disponibilidad</button> <span class="small">· mira si los asistentes internos están libres a esa hora y propone huecos</span></p>';
  if (!$editar) {
    $repV = nx_post('repetir') ?: 'no';
    echo '<fieldset class="field"><legend>Cronograma (opcional)</legend><div class="ap-inline"><select name="repetir" aria-label="Repetir">';
    foreach (['no' => 'Una sola reunión', 'semanal' => 'Cada semana', 'quincenal' => 'Cada dos semanas', 'fechas' => 'Fechas concretas (abajo)'] as $k => $t) echo '<option value="' . $k . '"' . ($repV === $k ? ' selected' : '') . '>' . $t . '</option>';
    echo '</select><label class="small">Número de reuniones <input type="number" name="veces" min="2" max="12" value="' . e(nx_post('veces') ?: '4') . '" style="width:5em"></label></div>'
      . '<textarea name="fechas" rows="3" maxlength="2000" placeholder="Otras fechas, una por línea: 02/12/2026 16:00" aria-label="Fechas del cronograma">' . e(nx_post('fechas', 2000)) . '</textarea>'
      . '<span class="hint">Cada reunión del cronograma pasa las mismas comprobaciones y tiene su propio compromiso de confidencialidad. Se avisa con un solo correo. Máximo 12.</span></fieldset>';
  }
  echo '<div class="field"><label for="sala">Enlace de la sala de Zoho Meeting</label><input id="sala" name="sala" type="url" maxlength="400" value="' . e($v['sala']) . '" placeholder="https://meeting.zoho.eu/…">'
    . '<span class="hint">' . (nx_zm_activa() ? 'Déjelo vacío: la plataforma crea la sala en Zoho Meeting al confirmar la reunión (si pega un enlace, se usa el suyo).' : 'Cree la reunión en Zoho Meeting (cuenta NEXBISSA, con contraseña y sala de espera) y pegue aquí el enlace.') . ' Solo lo verán los asistentes dentro del área privada; no se envía por correo.</span></div>';
  echo '<div class="field"><label for="agenda">Orden del día</label><textarea id="agenda" name="agenda" rows="5" maxlength="3000">' . e($v['agenda']) . '</textarea></div>';
  echo '<fieldset class="field"><legend>Asistentes</legend><p class="small">La web comprueba lo firmado por cada uno: equipo con su acuerdo en Zoho; interesados sin Introducción solo en reunión anónima y sin el titular; nunca dos interesados juntos.</p>';
  $cls = ['equipo' => 'Equipo', 'titular' => 'Titular', 'interesado' => 'Interesado'];
  foreach (nx_reu_candidatos($pidF, $a) as $k => $x) {
    $extra = $x['clase'] === 'equipo' ? (!$x['ok'] ? ' — ' . $x['motivo'] : (!$x['completo'] ? ' — solo reuniones anónimas' : '')) : ($x['clase'] === 'interesado' ? ' · ' . ($x['entidad'] ?? '') . ($x['abierto'] ? ' — Introducción hecha' : ' — sin Introducción: solo anónima') : '');
    echo '<label class="check small"><input type="checkbox" name="asis[]" value="' . e($k) . '"' . (in_array($k, $marc, true) ? ' checked' : '') . ($x['clase'] === 'equipo' && !$x['ok'] ? ' disabled' : '') . '> <span><b>' . e($cls[$x['clase']]) . '</b> · ' . e($x['nombre']) . e($extra) . '</span></label>';
  }
  echo '</fieldset>';
  $pends = $editar ? array_values(array_filter($editar['asistentes'], function ($x) { return !empty($x['pendiente']); })) : array_values((array) ($_POST['pend'] ?? []));
  echo '<fieldset class="field"><legend>Personas pendientes (se añaden solas cuando cumplan)</legend><p class="small">Equipo: entra cuando tenga su usuario de NEXBISSA y su acuerdo firmado en Zoho. Externo en reunión de proyecto: entra cuando conste firmado en Zoho su acuerdo de confidencialidad (NDA o Acuerdo Marco). Mientras tanto no recibe nada ni ve nada.' . ($admin ? ' Marque «Enviar alta y documentos» y la plataforma le prepara lo que le corresponde: al equipo, la invitación de alta (se envía) y su acuerdo D3 o D7 en borrador en Zoho; a un externo de un proyecto, su NDA-IN en borrador en Zoho. Lo de Zoho lo revisa y lo envía usted. Si ya lo tiene, no se repite.' : '') . '</p>';
  for ($i = 0; $i < max(2, count($pends) + 1) && $i < 6; $i++) { $x = $pends[$i] ?? ['nombre' => '', 'email' => '', 'clase' => 'equipo', 'empresa' => '', 'lang' => 'es', 'nuevo' => true];
    echo '<div class="ap-inline"><input name="pend[' . $i . '][nombre]" placeholder="Nombre" aria-label="Nombre" value="' . e($x['nombre'] ?? '') . '"><input name="pend[' . $i . '][email]" type="email" placeholder="Correo (personal si aún no tiene el de NEXBISSA)" aria-label="Correo" value="' . e($x['email'] ?? '') . '">'
      . '<select name="pend[' . $i . '][clase]" aria-label="Tipo"><option value="equipo"' . (($x['clase'] ?? '') === 'equipo' ? ' selected' : '') . '>Equipo</option><option value="externo"' . (($x['clase'] ?? '') === 'externo' ? ' selected' : '') . '>Externo</option></select>'
      . '<input name="pend[' . $i . '][empresa]" placeholder="Empresa (externos)" aria-label="Empresa" value="' . e($x['empresa'] ?? '') . '">' . ($admin ? '<select name="pend[' . $i . '][rol]" aria-label="Papel en el equipo">' . implode('', array_map(function ($k, $t) use ($x) { return '<option value="' . $k . '"' . (($x['rol'] ?? 'colaborador') === $k ? ' selected' : '') . '>' . e($t) . '</option>'; }, array_keys(NX_REU_ROLES), NX_REU_ROLES)) . '</select><label class="check small"><input type="checkbox" name="pend[' . $i . '][docs]" value="1"' . (!empty($x['nuevo']) || !empty($x['docs']) ? ' checked' : '') . '> <span>Enviar alta y documentos</span></label>' : '') . '</div>'
      . (!empty($x['motivo']) ? '<p class="small">· ' . e($x['nombre'] . ': ' . $x['motivo']) . '</p>' : ''); }
  echo '</fieldset>';
  if ($gen) {
    $exts = $editar ? array_values(array_filter($editar['asistentes'], function ($x) { return ($x['clase'] ?? '') === 'externo'; })) : array_values((array) ($_POST['ext'] ?? []));
    echo '<fieldset class="field"><legend>Invitados externos (inversor, fondo, socio o quien presenta un proyecto)</legend><p class="small">' . e(NX_REU_GENERAL['es']) . ' Cada invitado recibe un enlace personal: ve la agenda y, después de aceptar el compromiso de confidencialidad, la sala. No necesita cuenta.</p>';
    for ($i = 0; $i < max(3, count($exts) + 1) && $i < NX_REU_MAX_EXT; $i++) { $x = $exts[$i] ?? ['nombre' => '', 'email' => '', 'empresa' => '', 'lang' => 'es'];
      echo '<div class="ap-inline"><input name="ext[' . $i . '][nombre]" placeholder="Nombre y apellidos" aria-label="Nombre" value="' . e($x['nombre'] ?? '') . '"><input name="ext[' . $i . '][email]" type="email" placeholder="Correo" aria-label="Correo" value="' . e($x['email'] ?? '') . '">'
        . '<input name="ext[' . $i . '][empresa]" placeholder="Empresa o fondo" aria-label="Empresa" value="' . e($x['empresa'] ?? '') . '"><select name="ext[' . $i . '][lang]" aria-label="Idioma">';
      foreach (['es' => 'Español', 'pt' => 'Português', 'en' => 'English'] as $lk => $lt) echo '<option value="' . $lk . '"' . (($x['lang'] ?? 'es') === $lk ? ' selected' : '') . '>' . $lt . '</option>';
      echo '</select></div>'; }
    echo '</fieldset>';
  }
  echo '<p class="small">' . e(NX_REU_AVISO['es']) . '</p><div class="ap-inline"><button class="btn btn--dark" name="modo" value="avisar">' . ($editar ? (($editar['estado'] ?? '') === 'tentativa' ? 'Guardar, confirmar y avisar' : 'Guardar y avisar') : 'Programar y avisar a todos') . '</button> <button class="btn" name="modo" value="tentativa">Guardar como tentativa (no avisa a nadie)</button> <a class="btn" href="reuniones.php' . ($editar ? '?r=' . e(rawurlencode($rid)) : '') . '">Cancelar</a></div></form>';
}
/* ── Detalle de una reunión ── */
elseif ($rid !== '' && isset($mias[$rid])) {
  $r = $mias[$rid]; $as = $asist($r) ?: ['lang' => $lang, 'clase' => 'equipo', 'abierto' => true]; $eqR = $esEquipoR($r);
  $fin = nx_reu_dt($r['inicio'])->modify('+' . (int) $r['duracion'] . ' minutes'); $pasada = $fin < new DateTimeImmutable('now', nx_reu_tz());
  echo '<p><a href="reuniones.php">← ' . e(nx_reu_t('volver')) . '</a></p>';
  echo '<div class="stack" style="gap:8px"><p class="eyebrow">' . ($eqR ? e(NX_REU_TIPOS[$r['tipo']]) . ($r['proyecto'] !== '' ? ' · ' . e($r['proyecto']) : '') : 'NEXBISSA') . '</p><h1 class="h-section">' . e(nx_reu_titulo($r, $as, $a)) . '</h1>'
    . '<p><b>' . e(nx_reu_cuando($r, $lang)) . '</b>' . (($r['serie_n'] ?? '') !== '' ? ' · <span class="small">' . e($r['serie_n']) . '</span>' : '') . ($r['estado'] === 'cancelada' ? ' · <span class="state state--off">' . e(nx_reu_t('cancelada')) . '</span>' : '') . '</p></div>';
  if (($r['proyecto'] ?? '') === '') echo '<p class="alert">' . e(nx_reu_txt_gen($r, $lang)) . '</p>';
  elseif (!empty($r['anonima'])) echo '<p class="alert">' . e(NX_REU_ANON[$lang] ?? NX_REU_ANON['es']) . '</p>';
  echo '<p class="small">' . e(NX_REU_AVISO[$lang] ?? NX_REU_AVISO['es']) . '</p>';
  echo '<div class="ap-inline">';
  // Cada asistente acepta su compromiso de confidencialidad antes de ver la sala (el organizador que no asiste la ve directamente).
  $miAs = $asist($r); $cm = NX_REU_COMPROMISO[$lang] ?? NX_REU_COMPROMISO['es'];
  $acept = $r['aceptaciones'][$u] ?? null; $aceptOk = $acept && $acept['hash'] === hash('sha256', nx_reu_compromiso_texto($r, $acept['lang']));
  $verSala = !$miAs || $aceptOk;
  if ($r['estado'] !== 'cancelada' && !$pasada) {
    if ($verSala) echo $r['sala'] !== '' ? '<a class="btn btn--dark" href="' . e($r['sala']) . '" target="_blank" rel="noopener noreferrer">' . e(nx_reu_t('entrar')) . ' ↗</a>' : '<span class="small">' . e(nx_reu_t('sala_pronto')) . '</span>';
    else echo '<span class="small">' . e($cm['falta']) . '</span>';
  }
  if (!empty($r['zm_start']) && ($admin || strtolower($r['por']) === $u) && $r['estado'] === 'programada' && !$pasada) echo ' <a class="btn" href="' . e($r['zm_start']) . '" target="_blank" rel="noopener noreferrer">Iniciar como anfitrión ↗</a>'; if (!empty($r['zm_error']) && $eqR) echo ' <span class="small">Zoho Meeting: ' . e($r['zm_error']) . '</span>'; echo ' <a class="btn" href="reuniones.php?r=' . e(rawurlencode($rid)) . '&amp;ics=1">' . e(nx_reu_t('ics')) . '</a>';
  if ($eqR && $r['estado'] !== 'cancelada' && !$pasada) { // Compartir (WhatsApp, correo, copiar): nunca lleva el enlace de la sala
    $nxShT = nx_reu_titulo($r, $as, $a);
    $nxShX = "\u{1F4C5} " . $nxShT . "\n" . nx_reu_cuando($r, $lang) . ($r['estado'] === 'tentativa' ? "\n(Por confirmar)" : '') . "\nEntra desde tu área privada: https://nexbissa.com/area-privada/reuniones.php?r=" . rawurlencode($rid);
    echo ' <a class="btn" href="https://wa.me/?text=' . e(rawurlencode($nxShX)) . '" target="_blank" rel="noopener noreferrer">Compartir por WhatsApp</a>'
      . ' <a class="btn" href="mailto:?subject=' . e(rawurlencode($nxShT)) . '&amp;body=' . e(rawurlencode($nxShX)) . '">Por correo</a>'
      . ' <details style="display:inline-block;vertical-align:top"><summary class="btn">Copiar texto</summary><textarea readonly rows="5" style="display:block;width:min(100%,34rem);margin-top:6px">' . e($nxShX) . '</textarea><p class="small">No incluye el enlace de la sala: cada asistente entra desde su área privada y acepta antes la confidencialidad.</p></details>';
  }
  if ($r['estado'] === 'tentativa' && ($admin || strtolower($r['por']) === $u)) echo '<span class="state state--wait">Tentativa: nadie ha sido avisado</span> <form method="post" class="ap-inline-form">' . nx_csrf_campo() . '<input type="hidden" name="accion" value="confirmar"><button class="btn btn--dark">Confirmar y avisar</button></form>'
    . (($r['serie'] ?? '') !== '' ? ' <form method="post" class="ap-inline-form">' . nx_csrf_campo() . '<input type="hidden" name="accion" value="confirmar_serie"><button class="btn">Confirmar el cronograma y avisar</button></form>' : '');
  if (($admin || strtolower($r['por']) === $u) && in_array($r['estado'], ['programada', 'tentativa'], true) && (!$pasada || $r['estado'] === 'tentativa')) echo ' <a class="btn" href="reuniones.php?r=' . e(rawurlencode($rid)) . '&amp;editar=1">Modificar</a> <form method="post" class="ap-inline-form">' . nx_csrf_campo() . '<input type="hidden" name="accion" value="cancelar"><button class="btn">Cancelar reunión</button></form>'
    . (($r['serie'] ?? '') !== '' ? ' <form method="post" class="ap-inline-form">' . nx_csrf_campo() . '<input type="hidden" name="accion" value="cancelar_serie"><button class="btn">Cancelar el cronograma (pendientes)</button></form>' : '');  echo '</div>';
  if (($admin || strtolower($r['por']) === $u) && in_array($r['estado'], ['programada', 'tentativa'], true)) {
    echo '<form method="post" class="ap-inline ap-sol" style="gap:8px;align-items:end">' . nx_csrf_campo() . '<input type="hidden" name="accion" value="mover">'
      . '<div class="field"><label for="mv_ini">' . ($pasada ? 'Reprogramar' : 'Cambiar fecha y hora') . ' (hora de Madrid)</label><input id="mv_ini" name="inicio" type="datetime-local" required value="' . e($r['inicio']) . '"></div>'
      . '<div class="field"><label for="mv_dur">Duración</label><select id="mv_dur" name="duracion">' . implode('', array_map(function ($k, $t) use ($r) { return '<option value="' . $k . '"' . ((int) $r['duracion'] === $k ? ' selected' : '') . '>' . e($t) . '</option>'; }, array_keys(NX_REU_DUR), NX_REU_DUR)) . '</select></div>'
      . '<div><button class="btn btn--dark">Guardar nueva hora</button></div>'
      . '<p class="small" style="flex-basis:100%">' . ($r['estado'] === 'programada' ? 'Se cambia también en Zoho Meeting y se avisa a los asistentes. Los asistentes, la sala y el orden del día no cambian.' : 'Es tentativa: no se avisa a nadie.') . '</p></form>';
  }
  if ($miAs && $r['estado'] !== 'cancelada') {
    echo '<div class="dossier" id="compromiso"><p class="dossier-head"><strong>' . e($cm['titulo']) . '</strong></p><ul>';
    foreach (nx_reu_compromiso_puntos($r, $lang) as $pt) echo '<li>' . e($pt) . '</li>';
    echo '</ul>';
    if ($aceptOk) echo '<p class="small"><span class="state state--ok">' . e(sprintf($cm['ok'], nx_reu_dt($acept['fecha'])->setTimezone(nx_reu_tz())->format('d/m/Y H:i'))) . '</span></p>';
    elseif (!$pasada) echo '<form method="post" class="stack" style="gap:8px">' . nx_csrf_campo() . '<input type="hidden" name="accion" value="aceptar"><label class="check"><input type="checkbox" name="acepto" value="1" required> <span>' . e($cm['titulo']) . '</span></label><div><button class="btn btn--dark">' . e($cm['boton']) . '</button></div></form>';
    echo '</div>';
  }
  if ($r['agenda'] !== '') echo '<div class="dossier"><p class="dossier-head"><strong>' . e(nx_reu_t('agenda')) . '</strong></p><p style="white-space:pre-line">' . e($r['agenda']) . '</p></div>';
  // Asistentes: los externos solo ven nombres; nunca ven a otros interesados (no los hay en la misma reunión).
  $pendR = array_filter($r['asistentes'], function ($x) { return !empty($x['pendiente']); });
  if ($pendR && $eqR) echo '<p class="small"><b>Pendientes (no avisados):</b> ' . e(implode(' · ', array_map(function ($x) { return $x['nombre'] . ' — ' . $x['motivo']; }, $pendR))) . '</p>';
  $r['asistentes'] = array_values(array_filter($r['asistentes'], function ($x) { return empty($x['pendiente']); }));
  echo '<p><b>' . e(nx_reu_t('asisten')) . ':</b> ' . e(implode(', ', array_map(function ($x) use ($eqR, $r) { return $x['nombre'] . ($eqR ? ' (' . $x['clase'] . (isset($r['aceptaciones'][$x['email']]) ? ', confidencialidad aceptada ' . nx_reu_dt($r['aceptaciones'][$x['email']]['fecha'])->setTimezone(nx_reu_tz())->format('d/m H:i') : ', confidencialidad pendiente') . ')' : ''); }, $r['asistentes']))) . '</p>';
  if ($admin && ($r['tipo'] ?? '') === 'promotor') echo '<p class="alert"><b>¿Interesa el proyecto?</b> Créelo en <a href="admin.php#nuevo-proyecto">Administración → Nuevo proyecto</a> y, desde su ficha, use «Enviar al titular lo que debe firmar»: su Acuerdo Marco, la Ficha y la Carta de autorización quedan en borrador en Zoho para que usted los revise y los envíe.</p>';
  // Acta
  $ac = $r['acta'] ?? null;
  if ($ac && ($eqR || !empty($ac['compartir']))) {
    echo '<div class="dossier"><p class="dossier-head"><strong>' . e(nx_reu_t('acta')) . '</strong> <span class="small">· ' . e(nx_fecha(substr($ac['fecha'], 0, 10))) . '</span></p><p style="white-space:pre-line">' . e($ac['resumen']) . '</p>'
      . ($ac['acuerdos'] !== '' ? '<p style="white-space:pre-line"><b>Acuerdos y próximos pasos:</b> ' . e($ac['acuerdos']) . '</p>' : '')
      . ($eqR ? '<p class="small">Asistieron: ' . e(implode(', ', $ac['asistieron'])) . ($ac['revelacion'] ? ' · Hubo revelación de identidad o Introducción (R1)' : '') . ($ac['grabada'] ? ' · Grabada con consentimiento de todos' : ' · No grabada') . ($ac['compartir'] ? ' · Acta compartida con los asistentes' : ' · Acta solo para el equipo') . '</p>' : '') . '</div>';
  }
  if ($eqR && $r['estado'] !== 'cancelada' && nx_reu_dt($r['inicio']) < new DateTimeImmutable('now', nx_reu_tz())) {
    echo '<form method="post" class="stack ap-sol" style="gap:10px">' . nx_csrf_campo() . '<input type="hidden" name="accion" value="acta"><p><b>' . ($ac ? 'Corregir el acta' : 'Registrar el acta') . '</b></p>'
      . '<textarea name="resumen" rows="5" maxlength="4000" placeholder="Qué se trató" aria-label="Resumen">' . e($ac['resumen'] ?? '') . '</textarea>'
      . '<textarea name="acuerdos" rows="3" maxlength="3000" placeholder="Acuerdos y próximos pasos (quién y cuándo)" aria-label="Acuerdos">' . e($ac['acuerdos'] ?? '') . '</textarea><p class="small">Asistieron:</p>';
    foreach ($r['asistentes'] as $x) echo '<label class="check small"><input type="checkbox" name="asistio[]" value="' . e($x['email']) . '"' . (in_array($x['email'], $ac['asistieron'] ?? array_column($r['asistentes'], 'email'), true) ? ' checked' : '') . '> <span>' . e($x['nombre']) . '</span></label>';
    echo '<label class="check small"><input type="checkbox" name="revelacion" value="1"' . (!empty($ac['revelacion']) ? ' checked' : '') . '> <span>Se reveló la identidad del titular o hubo Introducción (hay que anotarlo en el R1)</span></label>'
      . '<label class="check small"><input type="checkbox" name="grabada" value="1"' . (!empty($ac['grabada']) ? ' checked' : '') . '> <span>Se grabó</span></label>'
      . '<label class="check small"><input type="checkbox" name="consentimiento" value="1"> <span>Todos los asistentes dieron su consentimiento expreso a la grabación, al empezar</span></label>'
      . '<label class="check small"><input type="checkbox" name="compartir" value="1"' . (!empty($ac['compartir']) ? ' checked' : '') . '> <span>Compartir el acta con los asistentes externos</span></label>'
      . '<div><button class="btn btn--dark">Guardar acta</button></div></form>';
  }
}
/* ── Lista ── */
else {
  echo '<div class="stack" style="gap:8px"><h1 class="h-section">' . e(nx_reu_t('reuniones')) . '</h1><p><a class="btn btn--small" href="calendario.php">📅 ' . e(nx_reu_t('calendario')) . '</a></p></div>';
  $puede = array_filter(array_keys($a['proyectos']), function ($pid) use ($u, $a) { return nx_reu_puede_crear($u, $pid, $a); });
  $puedeGen = nx_reu_puede_crear($u, '', $a);
  if ($puede || $puedeGen) {
    echo '<form method="get" class="ap-inline"><input type="hidden" name="nueva" value="1"><select name="p" aria-label="Proyecto">' . ($puedeGen ? '<option value="">Reunión general (sin proyecto: inversor, fondo, socio o quien presenta un proyecto)</option>' : '');
    foreach ($puede as $pid) echo '<option value="' . e($pid) . '"' . ($pid === $pidN ? ' selected' : '') . '>' . e($pid . ' · ' . ($a['proyectos'][$pid]['nombre'] ?? '')) . '</option>';
    echo '</select><button class="btn btn--dark">Programar reunión</button></form>';
  }
  $ahora = new DateTimeImmutable('-2 hours', nx_reu_tz());
  foreach (['proximas' => function ($r) use ($ahora) { return nx_reu_dt($r['inicio']) >= $ahora; }, 'pasadas' => function ($r) use ($ahora) { return nx_reu_dt($r['inicio']) < $ahora; }] as $k => $f) {
    $lista = array_filter($mias, $f); if ($k === 'pasadas') $lista = array_reverse($lista, true);
    echo '<div class="dossier"><p class="dossier-head"><strong>' . e(nx_reu_t($k)) . '</strong></p>';
    if (!$lista) { echo '<p class="small">' . e(nx_reu_t('ninguna')) . '</p>'; }
    else {
      echo '<ul class="stack" style="gap:6px">';
      foreach ($lista as $id => $r) { $as = $asist($r) ?: ['clase' => 'equipo', 'abierto' => true];
        echo '<li><a href="reuniones.php?r=' . e(rawurlencode($id)) . '"><b>' . e(nx_reu_titulo($r, $as, $a)) . '</b></a> · ' . e(nx_reu_cuando($r, $lang)) . ($r['estado'] === 'cancelada' ? ' · <span class="state state--off">' . e(nx_reu_t('cancelada')) . '</span>' : '') . ($k === 'pasadas' && $esEquipoR($r) && empty($r['acta']) && $r['estado'] !== 'cancelada' ? ' · <span class="state state--wait">falta el acta</span>' : '') . '</li>'; }
      echo '</ul>';
    }
    echo '</div>';
  }
  if ($admin) { $zm = nx_zm_cfg();
    echo '<div class="dossier" id="zoho-meeting"><p class="dossier-head"><strong>Zoho Meeting</strong></p>'
      . (nx_zm_activa() ? '<p><span class="state state--ok">Conectado</span> desde ' . e(nx_fecha(substr($zm['conectado'], 0, 10))) . '. Al confirmar una reunión sin enlace, la plataforma crea su sala en Zoho Meeting; al modificarla o cancelarla, la cambia o la borra. Las tentativas no crean nada.</p>' : '<p><span class="state state--wait">Sin conectar</span> · Hasta conectarlo, pegue el enlace de la sala en cada reunión o guarde una sala fija.</p>')
      . '<form method="post" class="ap-inline">' . nx_csrf_campo() . '<input type="hidden" name="accion" value="zm_sync"><button class="btn btn--small">↻ Traer cambios de Zoho Meeting</button> <span class="small">Si cambia la hora en Zoho Meeting, la plataforma se actualiza sola (en menos de ' . NX_ZM_SYNC_MIN . ' minuto, al abrir Reuniones o el Calendario) y avisa a los asistentes de las reuniones confirmadas.</span></form>'
      . (!empty($zm['sin_enlazar']) ? '<p class="small"><b>Reuniones creadas en Zoho Meeting que no están en la plataforma:</b></p><ul class="stack" style="gap:6px">' . implode('', array_map(function ($k, $s) { return '<li class="small">' . e($s['topic'] ?: '(sin título)') . ' · ' . e(nx_reu_dt($s['inicio'])->format('d/m/Y H:i')) . ' (Madrid) · ' . (int) $s['duracion'] . ' min <form method="post" class="ap-inline-form">' . nx_csrf_campo() . '<input type="hidden" name="accion" value="zm_importar"><input type="hidden" name="key" value="' . e($k) . '"><button class="btn btn--small">Traer a la plataforma</button></form></li>'; }, array_keys($zm['sin_enlazar']), $zm['sin_enlazar'])) . '</ul>' : '')
      . (!empty($zm['ultimo_error']) ? '<p class="small">Último error: ' . e($zm['ultimo_error']) . '</p>' : '')      . (nx_zm_activa() ? '<details><summary class="small">Ajustes de la conexión (solo si deja de funcionar)</summary>' : '') . '<form method="post" class="stack" style="gap:8px">' . nx_csrf_campo() . '<input type="hidden" name="accion" value="zm_conectar"><p class="small">' . (nx_zm_activa() ? 'Volver a conectar: ' : '') . '1) En api-console.zoho.eu abra «Self Client» → pestaña «Generate Code». 2) En «Scope» pegue <code>' . NX_ZM_SCOPES . '</code>, duración 10 minutos, descripción «NEXBISSA Meeting», y pulse «Create». 3) Copie el código y péguelo aquí (caduca en minutos y solo vale una vez):</p><input name="zm_code" maxlength="200" autocomplete="off" aria-label="Código de Zoho"><div><button class="btn btn--dark">Conectar Zoho Meeting</button></div></form>'
      . '<form method="post" class="stack" style="gap:8px">' . nx_csrf_campo() . '<input type="hidden" name="accion" value="zm_sala_fija"><label class="small" for="zm_sala">Plan B · sala fija: enlace de su sala personal de Zoho Meeting. Se usa en las reuniones confirmadas sin sala si la conexión no está disponible.</label><input id="zm_sala" name="zm_sala" type="url" maxlength="400" value="' . e($zm['sala_fija'] ?? '') . '" placeholder="https://meeting.zoho.eu/…"><div><button class="btn">Guardar sala fija</button></div></form>' . (nx_zm_activa() ? '</details>' : '') . '</div>';
  }
  if ($admin || nx_codigo_de($u, $a)) echo '<p class="small">Primera reunión con quien todavía no ha firmado nada: la reserva pública de la web (Zoho Bookings, «Reunión con NEXBISSA»). En ella no se comparte información de ningún proyecto.</p>';
}
echo '</div></section>';
nx_pie();
