<?php
/* NEXBISSA · Implicación, novedades, avisos y documentación pendiente (v1.0 · 16/11/2026)
 *
 * 1. Nivel de implicación de cada persona del equipo en un proyecto: lidera, participa o informado.
 *    Decide qué avisos recibe: quien está «Informado» solo recibe los hitos.
 * 2. Novedades: cada cambio de un proyecto queda como novedad (panel «Novedades» de cada persona) y se avisa por correo.
 *    Quien no tiene firmado cómo cobra en el proyecto recibe el aviso sin identidades ni importes.
 * 3. Documentación pendiente: lo que falta para terminar la ficha (firmas y documentos pedidos al titular),
 *    con recordatorio manual y otro automático cada 7 días mientras falte algo. */

const NX_NIVELES = ['lidera' => 'Lidera', 'participa' => 'Participa', 'informado' => 'Informado'];
const NX_NIVELES_AYUDA = ['lidera' => 'lleva el proyecto: recibe todos los avisos', 'participa' => 'tiene tarea: recibe todos los avisos',
  'informado' => 'solo sigue: recibe los hitos'];
function nx_nivel_de(array $pt) {
  $n = $pt['nivel'] ?? '';
  if (isset(NX_NIVELES[$n])) return $n;
  return ($pt['papel'] ?? '') === 'responsable' ? 'lidera' : 'participa';
}

/* Textos para el titular (ES, PT y EN). */
function nx_tx($k, $lang = null) {
  static $T = [
    'es' => ['falta_t' => 'Lo que falta para completar su ficha', 'falta_i' => 'Cuando esté todo, el comité revisa el proyecto y usted aprueba la ficha anónima antes de que nadie la vea.',
      'nada' => 'No falta nada por su parte. Le avisaremos del siguiente paso.', 'autorizacion' => 'Firmar la Carta de autorización para presentar su proyecto a los interesados (le llega por correo junto con la Ficha)', 'marco' => 'Firmar el Acuerdo Marco (le llega por correo para firma electrónica)', 'ficha' => 'Firmar la Ficha de encargo, con la autorización de difusión',
      'anon' => 'Aprobar el texto de su ficha anónima (en esta página, cuando esté listo)', 'enviado' => 'Ya lo he enviado', 'enviado_ok' => 'Enviado, pendiente de revisar',
      'como' => 'Envíe los documentos a access@nexbissa.com o entréguelos a la persona de NEXBISSA que le atiende. No envíe documentos de identidad.',
      'mail_asunto' => 'NEXBISSA · %s · lo que falta para completar su ficha', 'mail' => "Hola %s:\n\nPara avanzar con su proyecto %s nos falta:\n\n%s\n\nPuede verlo y marcar lo que ya ha enviado en su área privada: %s\nEnvíe los documentos a access@nexbissa.com o entréguelos a la persona de NEXBISSA que le atiende. No envíe documentos de identidad.\n\nNEXBISSA\n",
      'nov_asunto' => 'NEXBISSA · %s · novedades en su proyecto', 'nov' => "Hola %s:\n\n%s\n\nVer su proyecto: %s\n\nNEXBISSA\n", 'novedades' => 'Novedades', 'sin_nov' => 'No hay novedades.', 'nuevas' => '%d nueva(s)'],
    'pt' => ['falta_t' => 'O que falta para completar sua ficha', 'falta_i' => 'Quando estiver tudo pronto, o comitê revisa o projeto e você aprova a ficha anônima antes que alguém a veja.',
      'nada' => 'Não falta nada da sua parte. Avisaremos sobre o próximo passo.', 'autorizacion' => 'Assinar a Carta de autorização para apresentar o seu projeto aos interessados (chega por e-mail junto com a Ficha)', 'marco' => 'Assinar o Acordo-Quadro (chega por e-mail para assinatura eletrônica)', 'ficha' => 'Assinar a Ficha de encargo, com a autorização de divulgação',
      'anon' => 'Aprovar o texto da sua ficha anônima (nesta página, quando estiver pronto)', 'enviado' => 'Já enviei', 'enviado_ok' => 'Enviado, pendente de revisão',
      'como' => 'Envie os documentos para access@nexbissa.com ou entregue-os à pessoa da NEXBISSA que o atende. Não envie documentos de identidade.',
      'mail_asunto' => 'NEXBISSA · %s · o que falta para completar sua ficha', 'mail' => "Olá %s:\n\nPara avançar com o seu projeto %s ainda falta:\n\n%s\n\nVocê pode ver e marcar o que já enviou na sua área privada: %s\nEnvie os documentos para access@nexbissa.com ou entregue-os à pessoa da NEXBISSA que o atende. Não envie documentos de identidade.\n\nNEXBISSA\n",
      'nov_asunto' => 'NEXBISSA · %s · novidades no seu projeto', 'nov' => "Olá %s:\n\n%s\n\nVer o seu projeto: %s\n\nNEXBISSA\n", 'novedades' => 'Novidades', 'sin_nov' => 'Não há novidades.', 'nuevas' => '%d nova(s)'],
    'en' => ['falta_t' => 'What is still needed to complete your listing', 'falta_i' => 'Once everything is in, the committee reviews the project and you approve the anonymous listing before anyone sees it.',
      'nada' => 'Nothing is pending on your side. We will let you know the next step.', 'autorizacion' => 'Sign the Authorisation Letter to present your project to interested parties (sent by email with the Engagement Sheet)', 'marco' => 'Sign the Framework Agreement (sent by email for electronic signature)', 'ficha' => 'Sign the Engagement Sheet, including the disclosure authorisation',
      'anon' => 'Approve the text of your anonymous listing (on this page, once it is ready)', 'enviado' => 'I have sent it', 'enviado_ok' => 'Sent, pending review',
      'como' => 'Send the documents to access@nexbissa.com or hand them to your NEXBISSA contact. Do not send identity documents.',
      'mail_asunto' => 'NEXBISSA · %s · what is still needed for your listing', 'mail' => "Hello %s,\n\nTo move your project %s forward we still need:\n\n%s\n\nYou can see the list and mark what you have already sent in your private area: %s\nSend the documents to access@nexbissa.com or hand them to your NEXBISSA contact. Do not send identity documents.\n\nNEXBISSA\n",
      'nov_asunto' => 'NEXBISSA · %s · updates on your project', 'nov' => "Hello %s,\n\n%s\n\nSee your project: %s\n\nNEXBISSA\n", 'novedades' => 'Updates', 'sin_nov' => 'No updates.', 'nuevas' => '%d new'],
  ];
  $l = $lang ?: nx_lang();
  return $T[$l][$k] ?? $T['es'][$k] ?? $k;
}
function nx_tx_l($k, $lang) { return nx_tx($k, $lang); }
/* t() de nucleo en otro idioma (por ejemplo, el del titular). */
function nx_t_l($k, $lang) { $antes = nx_lang(); nx_lang($lang); $r = t($k); nx_lang($antes); return $r; }

/* ── Documentos que se piden al titular ── */
const NX_PEDIDOS = [
  'resumen' => ['Resumen del proyecto (2 o 3 páginas)', 'Resumo do projeto (2 ou 3 páginas)', 'Project summary (2 or 3 pages)'],
  'poder' => ['Poder o documento que acredita que puede actuar por los dueños', 'Procuração ou documento que comprova que pode atuar pelos donos', 'Power of attorney or document proving authority to act for the owners'],
  'titularidad' => ['Documento que acredita que es titular o tiene mandato escrito', 'Documento que comprova a titularidade ou o mandato escrito', 'Document proving ownership or a written mandate'],
  'empresa' => ['Datos registrales de la empresa titular (registro mercantil, RIF o CNPJ)', 'Dados registrais da empresa titular (junta comercial, RIF ou CNPJ)', 'Registration details of the owning company (company register, RIF or CNPJ)'],
  'propiedad' => ['Título de propiedad o documento registral del inmueble', 'Título de propriedade ou matrícula do imóvel', 'Title deed or land registry document'],
  'superficie' => ['Planos o documento que acredite la superficie', 'Plantas ou documento que comprove a área', 'Plans or document confirming the surface area'],
  'licencias' => ['Licencias y permisos vigentes', 'Licenças e alvarás vigentes', 'Current licences and permits'],
  'fotos' => ['Fotografías actuales (uso interno, no se publican)', 'Fotografias atuais (uso interno, não são publicadas)', 'Current photographs (internal use, never published)'],
  'financieros' => ['Estados financieros de los dos últimos ejercicios', 'Demonstrações financeiras dos dois últimos exercícios', 'Financial statements for the last two years'],
  'presentacion' => ['Presentación de la empresa o del producto', 'Apresentação da empresa ou do produto', 'Company or product presentation'],
  'clientes' => ['Resumen de los principales contratos o clientes', 'Resumo dos principais contratos ou clientes', 'Summary of main contracts or clients'],
  'plan' => ['Plan de negocio o presupuesto del proyecto', 'Plano de negócios ou orçamento do projeto', 'Business plan or project budget'],
];
const NX_PEDIDO_ESTADOS = ['pendiente' => 'Pendiente', 'enviado' => 'El titular dice que lo ha enviado', 'recibido' => 'Recibido', 'validado' => 'Revisado y válido', 'no_aplica' => 'No aplica'];
function nx_pedidos_propuestos($sector) {
  $base = ['resumen', 'titularidad', 'empresa'];
  if (in_array($sector, ['INMOBILIARIO', 'TURISMO_HOSTELERIA'], true)) return array_merge($base, ['propiedad', 'superficie', 'licencias', 'fotos']);
  $x = array_merge($base, ['presentacion', 'financieros', 'licencias', 'clientes']);
  if (in_array($sector, ['SALUD', 'TECNOLOGIA_SOFTWARE', 'ENERGIA_RENOVABLE', 'EDUCACION'], true)) $x[] = 'plan';
  return $x;
}
function nx_pedido_titulo($k, array $it, $lang = 'es') {
  if (!empty($it['t'])) return $it['t'];
  $i = ['es' => 0, 'pt' => 1, 'en' => 2][$lang] ?? 0;
  return NX_PEDIDOS[$k][$i] ?? $k;
}
function nx_pedido_hecho(array $it) { return in_array($it['e'] ?? 'pendiente', ['recibido', 'validado', 'no_aplica'], true); }

/* Lo que falta. Para el titular: sus firmas y sus documentos, en su idioma. Para el equipo: además, filtro y ficha anónima. */
function nx_faltas(array $p, $paraTitular, $lang = 'es') {
  $f = nx_docs_firmados($p); $x = [];
  $tx = function ($k) use ($lang) { return nx_tx_l($k, $lang); };
  if ($paraTitular) {
    if (empty($f['NDA'])) $x[] = $tx('marco');
    if (empty($f['FICHA']) || empty($f['DIFUSION'])) $x[] = $tx('ficha');
    if (empty($f['AUTORIZACION'])) $x[] = $tx('autorizacion');
    foreach ($p['pedidos'] ?? [] as $k => $it) if (!nx_pedido_hecho($it)) $x[] = nx_pedido_titulo($k, $it, $lang) . (($it['e'] ?? '') === 'enviado' ? ' · ' . $tx('enviado_ok') : '');
    if (!empty($p['titulo_anonimo']) && !nx_anonimo_aprobado($p) && !empty($f['FICHA'])) $x[] = $tx('anon');
    return $x;
  }
  foreach (nx_falta_escaparate($p) as $s) $x[] = $s;
  foreach ($p['pedidos'] ?? [] as $k => $it) if (!nx_pedido_hecho($it)) $x[] = 'Documento: ' . nx_pedido_titulo($k, $it) . ' · ' . NX_PEDIDO_ESTADOS[$it['e'] ?? 'pendiente'];
  return $x;
}
/* Titulares con acceso al proyecto: usuarios activos que lo tienen asignado (nx_rol_en: promotor). */
function nx_titulares($id, $a = null) {
  $a = $a ?: nx_area(); $r = [];
  foreach ($a['usuarios'] as $em => $us) if (!empty($us['activo']) && in_array($id, $us['proyectos'] ?? [], true)) $r[$em] = $us;
  return $r;
}

/* ── Novedades y avisos ──
 * $o: 'hito' (true: también a «Informado»), 'anon' (texto sin identidades para quien no tiene acceso completo),
 *     'titular' (texto para el titular: string en español o ['es'=>…,'pt'=>…,'en'=>…]; vacío = no se le avisa),
 *     'admin' (false: no avisar a administración aunque el cambio lo haga otra persona), 'correo' (false: solo novedad). */
function nx_evento($id, $asunto, $texto, $quien, array $o = []) {
  $o += ['hito' => false, 'anon' => '', 'titular' => '', 'admin' => true, 'correo' => true];
  $anon = $o['anon'] !== '' ? $o['anon'] : "Hay novedades en el proyecto $id ($asunto). Entre en su área privada para verlas.";
  $tit = $o['titular'];
  nx_modificar('area', function (&$a) use ($id, $asunto, $texto, $anon, $tit, $quien, $o) {
    $a += ['novedades' => []];
    $a['novedades'][] = ['t' => date('c'), 'p' => $id, 's' => $asunto, 'x' => $texto, 'a' => $anon, 'ti' => $tit, 'h' => $o['hito'] ? 1 : 0, 'por' => $quien];
    if (count($a['novedades']) > 1000) $a['novedades'] = array_slice($a['novedades'], -1000);
  });
  if (!$o['correo']) return;
  $a = nx_area(); $p = $a['proyectos'][$id] ?? null; if (!$p) return;
  $enl = nx_base() . '/proyecto.php?id=' . rawurlencode($id);
  foreach (nx_participantes($p) as $c => $pt) {
    $eq = $a['equipo'][$c] ?? null;
    if (!$eq || empty($eq['activo']) || ($pt['estado'] ?? '') !== 'activo' || strtolower($eq['email']) === strtolower($quien)) continue;
    if (nx_nivel_de($pt) === 'informado' && !$o['hito']) continue;
    $completo = !empty($pt['doc_ok']);
    nx_mail($eq['email'], "NEXBISSA · $id · $asunto", ($completo ? $texto : $anon) . "\n\nVer el proyecto: $enl\n\nPuede cambiar qué avisos recibe pidiendo a administración su nivel en el proyecto (Lidera, Participa o Informado).\n");
  }
  if ($tit) {
    foreach (nx_titulares($id, $a) as $em => $us) {
      if (strtolower($em) === strtolower($quien)) continue;
      $l = $us['lang'] ?? 'es'; $msg = is_array($tit) ? ($tit[$l] ?? $tit['es'] ?? '') : $tit;
      if ($msg !== '') nx_mail($em, sprintf(nx_tx_l('nov_asunto', $l), $id), sprintf(nx_tx_l('nov', $l), $us['nombre'] ?? '', $msg, $enl));
    }
  }
  if ($o['admin'] && !nx_es_admin($quien)) nx_avisar("NEXBISSA · $id · $asunto", $texto . "\n\n" . nx_base() . '/admin.php?p=' . rawurlencode($id) . "\n");
}

/* Novedades que ve una persona (las más recientes primero) con el texto que le corresponde. */
function nx_novedades_de($email, $a = null, $max = 30) {
  $a = $a ?: nx_area(); $email = strtolower($email);
  $admin = nx_es_admin($email);
  $c = $admin ? '' : nx_codigo_de($email, $a);
  $suyos = $admin ? [] : ($a['usuarios'][$email]['proyectos'] ?? []);
  $lang = $a['usuarios'][$email]['lang'] ?? nx_lang();
  $r = [];
  foreach (array_reverse($a['novedades'] ?? []) as $n) {
    $p = $a['proyectos'][$n['p']] ?? null; if (!$p) continue;
    $txt = null;
    if ($admin) $txt = $n['x'];
    else {
      $pt = $c ? (nx_participantes($p)[$c] ?? null) : null;
      if ($pt && in_array($pt['estado'] ?? '', ['activo', 'invitado'], true)) $txt = (($pt['estado'] ?? '') === 'activo' && !empty($pt['doc_ok'])) ? $n['x'] : $n['a'];
      elseif (in_array($n['p'], $suyos, true) && !empty($n['ti'])) $txt = is_array($n['ti']) ? ($n['ti'][$lang] ?? $n['ti']['es'] ?? '') : $n['ti'];
    }
    if ($txt === null || $txt === '' || strtolower($n['por'] ?? '') === $email) continue;
    $r[] = ['t' => $n['t'], 'p' => $n['p'], 's' => $n['s'], 'x' => $txt, 'h' => $n['h']];
    if (count($r) >= $max) break;
  }
  return $r;
}
function nx_novedades_nuevas($email, $a = null) {
  $a = $a ?: nx_area();
  $visto = $a['usuarios'][strtolower($email)]['nov_visto'] ?? ($_SESSION['nx_nov_visto'] ?? '');
  return count(array_filter(nx_novedades_de($email, $a, 99), function ($n) use ($visto) { return $n['t'] > $visto; }));
}
function nx_novedades_vistas($email) {
  $email = strtolower($email); $ahora = date('c');
  if (nx_es_admin($email)) { $_SESSION['nx_nov_visto'] = $ahora; return; }
  nx_modificar('area', function (&$a) use ($email, $ahora) { if (isset($a['usuarios'][$email])) $a['usuarios'][$email]['nov_visto'] = $ahora; });
}

/* ── Recordatorio de lo que falta ── */
function nx_recordar_faltas($id, $quien, $manual = true) {
  $a = nx_area(); $p = $a['proyectos'][$id] ?? null; if (!$p) return [0, []];
  $enl = nx_base() . '/proyecto.php?id=' . rawurlencode($id); $env = 0; $a_quien = [];
  foreach (nx_titulares($id, $a) as $em => $us) {
    $l = $us['lang'] ?? 'es'; $f = nx_faltas($p, true, $l);
    if (!$f) continue;
    if (nx_mail($em, sprintf(nx_tx_l('mail_asunto', $l), $id), sprintf(nx_tx_l('mail', $l), $us['nombre'] ?? '', $id, '- ' . implode("\n- ", $f), $enl))) { $env++; $a_quien[] = $em; }
  }
  $fe = nx_faltas($p, false);
  if ($fe) {
    foreach (nx_participantes($p) as $c => $pt) {
      $eq = $a['equipo'][$c] ?? null;
      if (!$eq || empty($eq['activo']) || ($pt['estado'] ?? '') !== 'activo' || nx_nivel_de($pt) !== 'lidera') continue;
      if (nx_mail($eq['email'], "NEXBISSA · $id · lo que falta para terminar la ficha", "Hola {$eq['nombre']}:\n\nEn $id falta:\n\n- " . implode("\n- ", $fe) . "\n\n$enl\n\nNEXBISSA\n")) { $env++; $a_quien[] = $eq['email']; }
    }
  }
  nx_modificar('area', function (&$a) use ($id, $manual, $quien, $a_quien) {
    if (!isset($a['proyectos'][$id])) return;
    $a['proyectos'][$id]['recordado'] = date('c');
    $a['proyectos'][$id]['historial'][] = ['fecha' => date('Y-m-d'), 'de' => '', 'a' => $a['proyectos'][$id]['etapa'], 'motivo' => ($manual ? 'Recordatorio enviado' : 'Recordatorio semanal automático') . ' de lo que falta' . ($a_quien ? ' a ' . implode(', ', $a_quien) : ' (nadie con correo)'), 'ref' => '', 'por' => $quien];
  });
  nx_registro($quien, "recordatorio de faltas $id: " . ($a_quien ? implode(',', $a_quien) : 'sin destinatarios'));
  return [$env, $a_quien];
}
/* Una vez al día: recuerda lo que falta en cada proyecto si pasaron 7 días desde el último recordatorio
 * (o desde que se pidieron los documentos). No recuerda nada en proyectos descartados. */
function nx_recordatorios_semanales() {
  $marca = nx_dir() . '/recordatorios.txt'; $hoy = date('Y-m-d');
  if (@file_get_contents($marca) === $hoy) return;
  @file_put_contents($marca, $hoy, LOCK_EX);
  $a = nx_area(); $limite = date('c', strtotime('-7 days'));
  foreach ($a['proyectos'] as $id => $p) {
    if (nx_etapa_nexbissa($p) === 'DESCARTADO' || !empty($p['sin_recordatorios'])) continue;
    $desde = $p['recordado'] ?? ($p['pedidos_desde'] ?? '');
    if ($desde === '' || $desde > $limite || !nx_faltas($p, false)) continue;
    nx_recordar_faltas($id, 'sistema', false);
  }
}
