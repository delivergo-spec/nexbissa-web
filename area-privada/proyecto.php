<?php
/* NEXBISSA — expediente de un proyecto: estado (etapa de INVSTIA), siguientes pasos y documentos. */
require __DIR__ . '/../privado/area/nucleo.php';
$u = nx_exigir();
if (isset($_GET['lang'])) $_SESSION['nx_lang'] = nx_lang();
$id = (string) ($_GET['id'] ?? '');
$lista = nx_proyectos_de($u);
$p = $lista[$id] ?? null;
$admin = nx_es_admin($u);
$rol = $p ? nx_rol_en($u, $id) : null;
$contraparte = $rol === 'contraparte';
$msgP = '';
/* Equipo: nivel según su participación (completo, anonimo o interesado). Sin el documento de su forma de cobro
 * firmado, ve el proyecto como ficha anónima: sin nombre, empresa, resumen completo ni documentos. */
$miCod = nx_codigo_de($u);
$nivel = $rol === 'equipo' ? (nx_proyectos_equipo($u)[$id] ?? '') : ($admin ? 'completo' : '');
$pReal = $p;
if ($rol === 'equipo' && $nivel !== 'completo') {
  $p = ['nombre' => $p['titulo_anonimo'] ?: ('Proyecto ' . $id), 'promotor' => '—', 'resumen' => $p['resumen_anonimo'] ?? '', 'pasos' => '', 'documentos' => []] + $p;
  $p['nombre'] = $pReal['titulo_anonimo'] ?: ('Proyecto ' . $id); $p['promotor'] = '—'; $p['resumen'] = $pReal['resumen_anonimo'] ?? ''; $p['pasos'] = ''; $p['documentos'] = [];
}
/* Seguimiento interno: notas y tareas del equipo. Escriben administración y quien tiene acceso completo. */
if ($p && ($admin || $rol === 'equipo') && $_SERVER['REQUEST_METHOD'] === 'POST' && nx_csrf_ok() && in_array(nx_post('accion', 20), ['nota', 'tarea', 'tarea_hecha', 'invitacion', 'doc_papel'], true)) {
  $acc = nx_post('accion', 20); $quien = $admin ? 'Administración' : ($miCod ? (nx_area()['equipo'][$miCod]['nombre'] ?? $u) : $u);
  if ($acc === 'invitacion' && $rol === 'equipo') {
    $resp = nx_post('respuesta', 10) === 'si' ? 'activo' : 'rechazado';
    nx_modificar('area', function (&$a) use ($id, $miCod, $resp, $u) {
      if (($a['proyectos'][$id]['participantes'][$miCod]['estado'] ?? '') !== 'invitado') return;
      $a['proyectos'][$id]['participantes'][$miCod]['estado'] = $resp;
      $a['proyectos'][$id]['historial'][] = ['fecha' => date('Y-m-d'), 'de' => '', 'a' => $a['proyectos'][$id]['etapa'], 'motivo' => "$miCod " . ($resp === 'activo' ? 'acepta' : 'rechaza') . ' la invitación', 'ref' => '', 'por' => $u];
    });
    if ($resp === 'activo') nx_evento($id, 'cambio en el equipo', "$quien acepta participar en $id.", $u, ['admin' => false, 'anon' => "$quien acepta participar en el proyecto $id."]);
    nx_avisar("NEXBISSA · $id · $quien " . ($resp === 'activo' ? 'acepta' : 'rechaza') . ' participar', "$quien ($miCod) " . ($resp === 'activo' ? 'ha aceptado participar. Prepare su O3 o inclúyalo en la D6 y marque «Firmado» en Administración para darle acceso completo.' : 'ha rechazado participar. Busque a otra persona o un especialista externo.') . "\n" . nx_base() . '/admin.php?p=' . rawurlencode($id) . "#participantes\n");
    $msgP = $resp === 'activo' ? 'Gracias. Verá el proyecto completo cuando conste firmado el documento que fija su retribución.' : 'Hemos registrado que no participa en este proyecto.';
  } elseif ($admin || $nivel === 'completo') {
    if ($acc === 'nota' && ($tx = nx_post('texto', 2000)) !== '') {
      nx_modificar('area', function (&$a) use ($id, $tx, $quien, $u) { $a['proyectos'][$id]['notas'][] = ['fecha' => date('c'), 'por' => $quien, 'email' => $u, 'texto' => $tx]; });
      nx_avisar_proyecto($id, "nota de $quien", "$quien ha añadido una nota en $id:\n\n$tx", $u);
      $msgP = 'Nota guardada y avisado el equipo del proyecto.';
    } elseif ($acc === 'tarea' && ($tx = nx_post('texto', 400)) !== '') {
      $resp = nx_post('responsable', 7); $fe = preg_match('/^\d{4}-\d{2}-\d{2}$/', nx_post('fecha', 10)) ? nx_post('fecha', 10) : '';
      nx_modificar('area', function (&$a) use ($id, $tx, $resp, $fe, $quien) { $a['proyectos'][$id]['tareas']['T' . strtoupper(bin2hex(random_bytes(3)))] = ['texto' => $tx, 'responsable' => $resp, 'fecha' => $fe, 'hecha' => '', 'creada' => date('c'), 'por' => $quien]; });
      $eq = nx_area()['equipo'][$resp] ?? null;
      if ($eq) nx_mail($eq['email'], "NEXBISSA · $id · nueva tarea para usted", "$quien le ha asignado una tarea en $id:\n\n$tx" . ($fe ? "\nFecha: " . nx_fecha($fe) : '') . "\n\n" . nx_base() . '/proyecto.php?id=' . rawurlencode($id) . "\n");
      $msgP = 'Tarea creada' . ($eq ? ' y avisado su responsable.' : '.');
    } elseif ($acc === 'doc_papel') {
      /* Documento recibido en papel por una persona del equipo: queda «recibido» hasta que administración lo valida y lo registra en OP2. */
      $tipo = array_key_exists(nx_post('tipo'), NX_TIPOS_DOC) ? nx_post('tipo') : 'OTRO'; $fe = preg_match('/^\d{4}-\d{2}-\d{2}$/', nx_post('fecha', 10)) ? nx_post('fecha', 10) : date('Y-m-d');
      $orig = nx_post('original', 200); $forma = in_array(nx_post('forma'), ['papel', 'escaneado', 'otro'], true) ? nx_post('forma') : 'papel';
      [$escOk, $esc] = nx_esc_subir('escaneo', $u);
      if ($orig === '' && $forma === 'papel') { $msgP = 'Indique dónde se guarda el original.'; }
      elseif ($escOk !== true) { $msgP = $escOk === false ? $esc : 'Suba el escaneo o una foto legible del documento firmado (PDF, JPG o PNG).'; }
      else {
        $d = ['tipo' => $tipo, 'titulo' => nx_post('titulo', 200) ?: NX_TIPOS_DOC[$tipo], 'estado' => 'recibido', 'fecha' => $fe, 'version' => nx_post('version', 20), 'enlace' => '', 'contrapartes' => false,
              'forma' => $forma, 'original' => $orig, 'op2' => '', 'entregado_por' => $miCod ?: '', 'entregado' => date('c'), 'acuse' => nx_post('acuse', 200), 'nota' => nx_post('nota', 300), 'escaneo' => $esc];
        nx_modificar('area', function (&$a) use ($id, $d) { $a['proyectos'][$id]['documentos'][] = $d; $a['proyectos'][$id]['actualizado'] = date('Y-m-d'); });
        nx_registro($u, "documento en papel $id: {$d['tipo']} · {$d['titulo']} · original: $orig");
        nx_avisar("NEXBISSA · $id · documento en papel para validar", "$quien ha registrado un documento recibido en papel en $id:\n\n{$d['titulo']} (" . NX_TIPOS_DOC[$tipo] . ")\nFirmado el " . nx_fecha($fe) . "\nOriginal: $orig\nAcuse de entrega: {$d['acuse']}\n{$d['nota']}\n\nCompruébelo, márquelo «firmado» y regístrelo en OP2 (5 días hábiles): " . nx_base() . '/admin.php?p=' . rawurlencode($id) . "#documentos\n");
        nx_evento($id, 'documento en papel recibido', "$quien ha registrado, con su escaneo, «{$d['titulo']}» firmado en papel el " . nx_fecha($fe) . '. Pendiente de validar.', $u, ['admin' => false, 'anon' => "Se ha registrado un documento firmado en papel en el proyecto $id."]);
        $msgP = 'Documento y escaneo registrados. Administración lo comprobará y lo registrará en OP2; hasta entonces figura como «recibido».';
      }
    } elseif ($acc === 'tarea_hecha') {
      $tid = nx_post('tid', 10);
      nx_modificar('area', function (&$a) use ($id, $tid, $quien, $admin, $miCod) {
        $t = $a['proyectos'][$id]['tareas'][$tid] ?? null;
        if ($t && ($admin || $t['responsable'] === $miCod)) $a['proyectos'][$id]['tareas'][$tid]['hecha'] = date('c') . ' · ' . $quien;
      });
      nx_avisar_proyecto($id, "tarea hecha", "$quien ha marcado como hecha una tarea en $id.", $u);
      $msgP = 'Tarea marcada como hecha.';
    }
  }
  $a2 = nx_area(); $pReal = $a2['proyectos'][$id];
  if ($nivel === 'completo' || $admin) $p = $pReal;
}
$presentado = '';
$msgP = $msgP ?? '';
/* El titular aprueba el texto anónimo o retira la difusión (OP1, CB6). Solo el promotor del proyecto. */
if ($p && $rol === 'promotor' && $_SERVER['REQUEST_METHOD'] === 'POST' && nx_csrf_ok()) {
  $acc = nx_post('accion', 20);
  if ($acc === 'aprobar_anonimo' && !empty($p['titulo_anonimo'])) {
    $h = nx_hash_anonimo($p);
    nx_modificar('area', function (&$a) use ($id, $h, $u) {
      $a['proyectos'][$id]['anonimo_ok'] = ['hash' => $h, 'fecha' => date('c'), 'por' => $u];
      $a['proyectos'][$id]['historial'][] = ['fecha' => date('Y-m-d'), 'de' => '', 'a' => $a['proyectos'][$id]['etapa'], 'motivo' => 'El titular aprueba el texto anónimo del escaparate', 'ref' => substr($h, 0, 12), 'por' => $u];
    });
    nx_registro($u, "aprueba texto anónimo de $id");
    nx_evento($id, 'ficha anónima aprobada por el titular', "$u ha aprobado el texto anónimo de $id.", $u, ['hito' => true, 'anon' => "El titular ha aprobado la ficha anónima del proyecto $id."]);
    $msgP = t('anon_ok');
  } elseif ($acc === 'retirar' && nx_post('conf') === '1') {
    nx_modificar('area', function (&$a) use ($id, $u) {
      $a['proyectos'][$id]['publicar'] = false;
      $a['proyectos'][$id]['retirado'] = ['fecha' => date('c'), 'por' => $u];
      $a['proyectos'][$id]['historial'][] = ['fecha' => date('Y-m-d'), 'de' => '', 'a' => $a['proyectos'][$id]['etapa'], 'motivo' => 'El titular retira la autorización de difusión (OP1, CB6)', 'ref' => '', 'por' => $u];
    });
    nx_registro($u, "retira la difusión de $id");
    nx_avisar("NEXBISSA · $id · el titular retira la difusión", "$u ha retirado la autorización de difusión de $id. La ficha ya no se muestra en el escaparate.\nAnotarlo en el expediente y avisar a los interesados en curso si procede.\n" . nx_base() . '/admin.php?p=' . rawurlencode($id) . "\n");
    $msgP = t('retirado_ok');
  }
  elseif ($acc === 'pedido_enviado') {
    $k = nx_post('k', 12); $tituloK = '';
    $ok = nx_modificar('area', function (&$a) use ($id, $k, $u, &$tituloK) {
      $it = $a['proyectos'][$id]['pedidos'][$k] ?? null;
      if (!$it || ($it['e'] ?? '') !== 'pendiente') return false;
      $a['proyectos'][$id]['pedidos'][$k]['e'] = 'enviado'; $a['proyectos'][$id]['pedidos'][$k]['f'] = date('c');
      $tituloK = nx_pedido_titulo($k, $it);
      $a['proyectos'][$id]['historial'][] = ['fecha' => date('Y-m-d'), 'de' => '', 'a' => $a['proyectos'][$id]['etapa'], 'motivo' => "El titular indica que ha enviado: $tituloK", 'ref' => '', 'por' => $u];
      return true;
    });
    if ($ok) {
      nx_registro($u, "indica que ha enviado documento $k de $id");
      nx_evento($id, 'documento enviado por el titular', "El titular indica que ha enviado: $tituloK. Compruébelo y márquelo como recibido.", $u, ['anon' => "El titular del proyecto $id ha enviado un documento pedido."]);
    }
  }
  elseif ($acc === 'alta' && nx_post('conf') === '1' && in_array(nx_post('respuesta', 10), ['ACEPTADA', 'RECHAZADA'], true)) {
    $iid = nx_post('iid', 20); $resp = nx_post('respuesta', 10);
    $hecho = nx_modificar('area', function (&$a) use ($iid, $id, $resp, $u) {
      $i = $a['intereses'][$iid] ?? null;
      if (!$i || $i['proyecto'] !== $id || nx_interes_norm($i['estado']) !== 'alta_pedida') return false;
      $nuevo = $resp === 'ACEPTADA' ? 'alta_aceptada' : 'alta_rechazada';
      $a['intereses'][$iid]['estado'] = $nuevo;
      $a['intereses'][$iid]['alta'] = ['respuesta' => $resp, 'fecha' => date('c'), 'por' => $u, 'doc' => 'Respuesta en el área privada'];
      $a['intereses'][$iid]['historial'][] = [date('c'), $nuevo, $u, 'Respuesta del titular en el área privada'];
      return true;
    });
    if ($hecho) {
      nx_registro($u, "responde $resp a la Solicitud de Alta $iid de $id");
      nx_evento($id, "Alta $resp por el titular", "El titular ha respondido $resp a la Solicitud de Alta $iid.", $u, ['hito' => true, 'admin' => false, 'anon' => "El titular ha respondido a una Solicitud de Alta en el proyecto $id: $resp."]);
      nx_avisar("NEXBISSA · $id · Alta $resp por el titular", "$u ha respondido $resp a la Solicitud de Alta $iid.\nSiguiente paso: enviarle el Acta parte 1 (plantilla 03b) para dejarla firmada" . ($resp === 'ACEPTADA' ? ', y preparar la Introducción (compromiso del interesado, C5 y D6).' : '.') . "\n" . nx_base() . '/admin.php?p=' . rawurlencode($id) . "#interesados\n");
      $msgP = t('alta_ok');
    }
  }
  $lista = nx_proyectos_de($u); $p = $lista[$id] ?? $p; $pReal = $p;
}
if ($contraparte) { foreach (nx_area()['intereses'] as $i) if ($i['email'] === $u && $i['proyecto'] === $id) $presentado = $i['abierto'] ?? $i['fecha']; }
nx_cabecera($p['nombre'] ?? t('titulo'), $u);
if (!$p) { echo '<section class="section"><div class="wrap stack"><p class="alert alert--stop">' . e(t('no_existe')) . '</p><p><a href="panel.php">' . e(t('volver')) . '</a></p></div></section>'; nx_pie(); exit; }
$et = $p['etapa'] ?? 'IDEA';
$pos = array_search($et, NX_ETAPAS, true);
$est = t('est');
?>
<section class="section section--hormigon ap-top"><div class="wrap stack" style="gap:32px">
<p><a href="panel.php">← <?= e(t('volver')) ?></a><?php if ($admin): ?> · <a href="admin.php?p=<?= e(rawurlencode($id)) ?>">Editar en Administración</a><?php endif; ?><?php if (function_exists('nx_sala_acceso') && nx_sala_acceso($u, $id)): ?> · <a href="sala.php?id=<?= e(rawurlencode($id)) ?>"><b>Sala de datos</b></a><?php endif; ?></p>
<div class="stack" style="gap:10px">
<p class="eyebrow"><?= e($id) ?></p>
<h1 class="h-section"><?= e($p['nombre']) ?></h1>
<?php $reuP = array_filter(nx_reu_de($u), function ($r) use ($id) { return $r['proyecto'] === $id && $r['estado'] !== 'cancelada' && nx_reu_dt($r['inicio']) >= new DateTimeImmutable('-2 hours', nx_reu_tz()); });
if ($reuP || nx_reu_puede_crear($u, $id)): ?><p class="ap-inline small"><?php foreach ($reuP as $rk => $rv): ?><a class="btn btn--small" href="reuniones.php?r=<?= e(rawurlencode($rk)) ?>">📅 <?= e($rv['titulo']) ?> · <?= e(nx_reu_cuando($rv)) ?></a> <?php endforeach; ?><?php if (nx_reu_puede_crear($u, $id)): ?><a class="btn btn--small btn--dark" href="reuniones.php?nueva=1&amp;p=<?= e(rawurlencode($id)) ?>">Programar reunión</a><?php endif; ?></p><?php endif; ?>
<p class="ap-facts"><?php if (($p['promotor'] ?? '—') !== '—'): ?><span><b><?= e(t('promotor')) ?></b> <?= e($p['promotor']) ?></span><?php endif; ?><span><b><?= e(t('sector')) ?></b> <?= e(nx_sector($p['sector'] ?? 'OTROS')) ?></span><span><b><?= e(t('pais')) ?></b> <?= e($p['pais'] ?? '—') ?></span></p>
</div>

<?php if ($msgP): ?><p class="alert" role="status"><?= e($msgP) ?></p><?php endif; ?>
<?php if ($rol === 'promotor' || $admin || $rol === 'equipo'): $en = nx_etapa_nexbissa($pReal); $rpos = array_search($en, NX_RECORRIDO, true); $rec = t('rec'); ?>
<div class="ap-box">
<h2 class="ap-h"><?= e($rol === 'equipo' ? 'Recorrido del proyecto' : t('rec_titulo')) ?><?= ($rol === 'equipo' || $admin) ? nx_q('recorrido') : '' ?></h2>
<?php if ($en === 'DESCARTADO'): ?><p class="alert"><b><?= e($rec['DESCARTADO'][0]) ?>.</b> <?= e($rec['DESCARTADO'][1]) ?></p>
<?php else: ?>
<ol class="ap-steps ap-steps--5">
<?php foreach (NX_RECORRIDO as $i => $x): ?>
<li class="<?= $i < $rpos ? 'done' : ($i === $rpos ? 'now' : '') ?>"<?= $i === $rpos ? ' aria-current="step"' : '' ?>><span><?= e($rec[$x][0]) ?></span></li>
<?php endforeach; ?>
</ol>
<?php if ($rol !== 'equipo'): ?><p class="ap-text"><b><?= e(t('rec_ahora')) ?>:</b> <?= e($rec[$en][1]) ?></p><?php endif; ?>
<?php if ($rol === 'promotor'): $usP = nx_area()['usuarios'][$u] ?? []; ?><p class="ap-citas"><?= nx_citas_botones('titular', ['nombre' => $usP['nombre'] ?? '', 'email' => $u, 'empresa' => $usP['empresa'] ?? '', 'ref' => $id], array_keys(array_filter(nx_participantes($pReal), function ($x) { return ($x['estado'] ?? 'activo') === 'activo'; })), t('cita_titular')) ?></p><?php endif; ?>
<?php $nInt = count(array_filter(nx_area()['intereses'], function ($i) use ($id) { return $i['proyecto'] === $id; })); if ($nInt): ?><p class="small"><?= e(sprintf(t('interesados_n'), $nInt)) ?></p><?php endif; ?>
<?php endif; ?>
</div>
<?php $aRep = nx_area(); if ($rol === 'equipo' && !$admin && nx_rep_puede_ver($u, $id, $aRep)): $rep = $aRep['proyectos'][$id]['reparto']; [, $repEnt] = nx_rep_revisar($rep, $aRep['proyectos'][$id], $aRep); $miC = nx_codigo_de($u, $aRep); ?>
<div class="ap-box" id="reparto">
<h2 class="ap-h">Reparto propuesto para la Hoja de reparto (D6)</h2>
<p class="small">Es la propuesta que se llevará a la D6 de esta operación (<?= e(NX_REP_MODELOS[$rep['modelo']] ?? '') ?>), actualizada el <?= e(nx_fecha(substr($rep['fecha'] ?? '', 0, 10))) ?>. Los porcentajes se aplican a la base efectivamente cobrada. Obliga solo la D6 firmada; si algo no le cuadra, coméntelo antes de firmar.</p>
<?php foreach (nx_rep_cuadros($rep['modelo']) as $q): ?>
<p class="small"><b>Cuadro <?= $q ?> · <?= e(nx_rep_entidad($q)) ?></b></p>
<table><tbody><tr><td><?= e(nx_rep_entidad($q)) ?> (entidad que paga)</td><td>Parte de la entidad</td><td><b><?= nx_rep_pct($repEnt[$q]) ?> %</b></td></tr>
<?php foreach ($rep['filas'] as $x): if ((float) ($x[$q] ?? 0) <= 0) continue; ?>
<tr<?= $x['c'] === $miC ? ' style="font-weight:600"' : '' ?>><td><?= e($aRep['equipo'][$x['c']]['nombre'] ?? $x['c']) ?><?= $x['c'] === $miC ? ' (usted)' : '' ?></td><td><?= e(NX_FUNCIONES[$x['f']] ?? $x['f']) ?><?= ($x['d'] ?? '') !== '' ? ': ' . e($x['d']) : '' ?></td><td><?= nx_rep_pct($x[$q]) ?> %</td></tr>
<?php endforeach; ?><tr><td><b>Total</b></td><td></td><td><b>100 %</b></td></tr></tbody></table>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php if ($rol === 'promotor' || $admin): $faltaT = nx_faltas($pReal, true, nx_lang()); $pedT = $pReal['pedidos'] ?? []; ?>
<div class="ap-box" id="falta">
<h2 class="ap-h"><?= e(nx_tx('falta_t')) ?></h2>
<?php if (!$faltaT): ?><p class="ap-text"><?= e(nx_tx('nada')) ?></p><?php else: ?>
<p class="small"><?= e(nx_tx('falta_i')) ?></p>
<ul class="ap-faltas">
<?php $fd = nx_docs_firmados($pReal); if (empty($fd['NDA'])): ?><li><?= e(nx_tx('marco')) ?></li><?php endif; ?>
<?php if (empty($fd['FICHA']) || empty($fd['DIFUSION'])): ?><li><?= e(nx_tx('ficha')) ?></li><?php endif; ?>
<?php if (empty($fd['AUTORIZACION'])): ?><li><?= e(nx_tx('autorizacion')) ?></li><?php endif; ?>
<?php foreach ($pedT as $k => $it): if (nx_pedido_hecho($it)) continue; ?><li><?= e(nx_pedido_titulo($k, $it, nx_lang())) ?>
<?php if (($it['e'] ?? '') === 'enviado'): ?> <span class="small state state--wait"><?= e(nx_tx('enviado_ok')) ?></span>
<?php elseif ($rol === 'promotor'): ?> <form method="post" action="proyecto.php?id=<?= e(rawurlencode($id)) ?>#falta" class="ap-inl-form"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="pedido_enviado"><input type="hidden" name="k" value="<?= e($k) ?>"><button class="btn btn--small"><?= e(nx_tx('enviado')) ?></button></form><?php endif; ?></li>
<?php endforeach; ?>
<?php if (!empty($pReal['titulo_anonimo']) && !nx_anonimo_aprobado($pReal) && !empty($fd['FICHA'])): ?><li><?= e(nx_tx('anon')) ?></li><?php endif; ?>
</ul>
<?php if ($pedT): ?><p class="small"><?= e(nx_tx('como')) ?></p><?php endif; ?>
<?php endif; ?>
</div>
<?php endif; ?>
<?php $altas = $rol === 'equipo' ? [] : array_filter(nx_area()['intereses'], function ($i) use ($id) { return $i['proyecto'] === $id && (nx_interes_norm($i['estado']) === 'alta_pedida' || !empty($i['alta'])); }); if ($altas): ?>
<div class="ap-box">
<h2 class="ap-h"><?= e(t('alta_titulo')) ?></h2>
<p class="small"><?= e(t('alta_intro')) ?></p>
<?php foreach ($altas as $iid => $i): ?>
<div class="ap-sol">
<p class="ap-meta"><?= e($iid) ?> · <?= e(nx_fecha($i['fecha'])) ?></p>
<p class="ap-text"><?= nl2br(e($i['resumen_alta'] ?? '')) ?></p>
<?php if (!empty($i['alta'])): ?><p class="small"><?= e(sprintf(t('alta_respondida'), nx_fecha($i['alta']['fecha']), $i['alta']['respuesta'] === 'ACEPTADA' ? t('alta_acepto') : t('alta_rechazo'))) ?></p>
<?php elseif ($rol === 'promotor'): ?>
<form method="post" action="proyecto.php?id=<?= e(rawurlencode($id)) ?>" class="stack" style="gap:8px"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="alta"><input type="hidden" name="iid" value="<?= e($iid) ?>">
<label class="check small"><input type="checkbox" name="conf" value="1" required> <span><?= e(t('alta_conf')) ?></span></label>
<div class="ap-inline"><button class="btn btn--small btn--dark" name="respuesta" value="ACEPTADA"><?= e(t('alta_acepto')) ?></button> <button class="btn btn--small ap-btn-x" name="respuesta" value="RECHAZADA"><?= e(t('alta_rechazo')) ?></button></div>
</form>
<?php endif; ?>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php if (!empty($p['titulo_anonimo']) && in_array($en, ['PROYECTO', 'ESCAPARATE'], true)): $busca = array_map(function ($k) { return t('participaciones')[$k] ?? $k; }, $p['busca'] ?? []); ?>
<div class="ap-box">
<h2 class="ap-h"><?= e(t('anon_titulo')) ?></h2>
<p class="small"><?= e(t('anon_intro')) ?></p>
<article class="ap-card ap-opo">
<span class="ap-meta"><?= e($id) ?> · <?= e(nx_sector($p['sector'] ?? 'OTROS')) ?> · <?= e($p['pais'] ?? '') ?></span>
<strong class="ap-card-t"><?= e($p['titulo_anonimo']) ?></strong>
<?php if (!empty($p['resumen_anonimo'])): ?><p class="ap-text small"><?= nl2br(e($p['resumen_anonimo'])) ?></p><?php endif; ?>
<dl class="ap-dl"><?php if (!empty($p['rango'])): ?><dt><?= e(t('tamano')) ?></dt><dd><?= e(t('rangos')[$p['rango']] ?? '') ?></dd><?php endif; ?>
<?php if ($busca): ?><dt><?= e(t('busca')) ?></dt><dd><?= e(implode(' · ', $busca)) ?></dd><?php endif; ?>
<?php if (!empty($p['fase_escaparate'])): ?><dt><?= e(t('fase_esc')) ?></dt><dd><?= e(t('fases_esc')[$p['fase_escaparate']] ?? '') ?></dd><?php endif; ?></dl>
<p class="small ap-aviso"><?= e(t('aviso_ficha')) ?></p>
</article>
<?php if ($rol === 'equipo'): ?><p class="small"><?= nx_anonimo_aprobado($pReal) ? 'Texto aprobado por el titular.' : 'Pendiente de aprobación del titular.' ?></p>
<?php elseif (nx_anonimo_aprobado($p)): ?><p class="small"><?= e(sprintf(t('anon_aprobado'), nx_fecha($p['anonimo_ok']['fecha']))) ?></p>
<?php else: ?><p class="alert small"><?= e(t('anon_pendiente')) ?></p>
<?php if ($rol === 'promotor'): ?><form method="post" action="proyecto.php?id=<?= e(rawurlencode($id)) ?>"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="aprobar_anonimo"><button class="btn btn--dark btn--small" type="submit"><?= e(t('anon_aprobar')) ?></button></form><?php endif; ?>
<?php endif; ?>
<?php if ($rol === 'promotor' && $en === 'ESCAPARATE'): ?>
<form method="post" action="proyecto.php?id=<?= e(rawurlencode($id)) ?>" class="stack" style="gap:8px;margin-top:16px"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="retirar">
<label class="check small"><input type="checkbox" name="conf" value="1" required> <span><?= e(t('retirar_conf')) ?></span></label>
<button class="btn btn--small ap-btn-x" type="submit"><?= e(t('retirar')) ?></button></form>
<?php endif; ?>
</div>
<?php endif; ?>
<?php endif; ?>

<div class="ap-box">
<h2 class="ap-h"><?= e(t('estado')) ?></h2>
<ol class="ap-steps">
<?php foreach (NX_ETAPAS as $i => $x): ?>
<li class="<?= $i < $pos ? 'done' : ($i === $pos ? 'now' : '') ?>"<?= $i === $pos ? ' aria-current="step"' : '' ?>><span><?= e(t('etapas')[$x]) ?></span></li>
<?php endforeach; ?>
</ol>
<?php if ($pos <= 1): ?><p class="alert"><?= e(t('fase_inicial')) ?></p><?php endif; ?>
<?php if ($contraparte): ?><p class="small"><?= e(sprintf(t('presentado_el'), nx_fecha($presentado))) ?></p><?php endif; ?>
<p class="small"><?= e(sprintf(t('actualizado'), nx_fecha($p['actualizado'] ?? ''))) ?></p>
</div>

<div class="ap-two">
<?php if (!empty($p['resumen'])): ?>
<div class="ap-box"><h2 class="ap-h"><?= e(t('resumen')) ?></h2><p class="ap-text"><?= nl2br(e($p['resumen'])) ?></p></div>
<?php endif; ?>
<?php if (!$contraparte && $rol !== 'equipo'): ?><div class="ap-box"><h2 class="ap-h"><?= e(t('siguientes')) ?></h2>
<?php $pasos = array_filter(array_map('trim', explode("\n", $p['pasos'] ?? ''))); ?>
<?php if ($pasos): ?><ul class="ap-list"><?php foreach ($pasos as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ul>
<?php else: ?><p class="small"><?= e(t('sin_pasos')) ?></p><?php endif; ?>
<?php if (!empty($p['responsable'])): ?><p class="small" style="margin-top:16px"><b><?= e(t('responsable')) ?>:</b> <?= e($p['responsable']) ?></p><?php endif; ?>
</div><?php elseif (!empty($p['responsable'])): ?><div class="ap-box"><p class="small"><b><?= e(t('responsable')) ?>:</b> <?= e($p['responsable']) ?></p></div><?php endif; ?>
</div>

<div class="dossier" role="region" aria-label="<?= e(t('documentos')) ?>" tabindex="0">
<p class="dossier-head"><strong><?= e(t('documentos')) ?></strong></p>
<?php $docs = $p['documentos'] ?? []; if ($contraparte) $docs = array_filter($docs, function ($d) { return !empty($d['contrapartes']); }); if (!$docs): ?><p class="ap-empty small"><?= e(t('sin_docs')) ?></p><?php else: ?>
<table><thead><tr><th scope="col"><?= e(t('doc')) ?></th><th scope="col"><?= e(t('doc_estado')) ?></th><th scope="col"><?= e(t('doc_fecha')) ?></th><th scope="col"><?= e(t('doc_version')) ?></th><th scope="col"></th></tr></thead><tbody>
<?php foreach ($docs as $dn => $d): $cls = ['firmado' => 'state--ok', 'recibido' => 'state--ok', 'pendiente' => 'state--wait'][$d['estado']] ?? 'state--off'; ?>
<tr><td><?= e($d['titulo']) ?></td><td><span class="state <?= $cls ?>"><?= e($est[$d['estado']] ?? $d['estado']) ?></span></td><td><?= e(nx_fecha($d['fecha'] ?? '')) ?></td><td><?= e($d['version'] ?: '—') ?></td>
<td><?php if (!empty($d['enlace']) && $d['estado'] !== 'no_emitido'): ?><a href="<?= e($d['enlace']) ?>" target="_blank" rel="noopener noreferrer"><?= e($d['estado'] === 'pendiente' ? t('firmar') : t('abrir')) ?></a><?php endif; ?><?php if (!empty($d['escaneo']) && !$contraparte): ?> <a href="<?= e(nx_esc_url($id, $dn)) ?>" target="_blank">Escaneo ↗</a><?php endif; ?></td></tr>
<?php endforeach; ?>
</tbody></table><?php endif; ?>
</div>

<?php if ($admin || $rol === 'equipo'): $A = nx_area(); $parts = nx_participantes($pReal); $tareas = $pReal['tareas'] ?? []; $notas = $pReal['notas'] ?? []; $miPt = $parts[$miCod] ?? null; ?>
<div class="dossier" id="seguimiento">
<p class="dossier-head"><strong>Seguimiento interno del equipo</strong><?= nx_q('seguimiento') ?> <span class="small">· no lo ven el titular ni los interesados</span></p>
<?php if ($rol === 'equipo' && ($miPt['estado'] ?? '') === 'invitado'): ?>
<div class="ap-sol"><p><b>Le proponemos participar como <?= e(NX_PAPELES[$miPt['papel']] ?? '') ?>.</b><?= nx_q('invitacion') ?> Tarea: <?= e($miPt['tarea'] ?? '') ?> · Forma de cobro: <?= e(NX_COBROS[$miPt['cobro']] ?? '') ?></p>
<p class="small">Si acepta, verá el proyecto completo cuando conste firmado <?= e(NX_DOC_PAPEL[$miPt['papel']] ?? 'su documento') ?>.</p>
<form method="post" action="proyecto.php?id=<?= e(rawurlencode($id)) ?>" class="ap-inline"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="invitacion"><button class="btn btn--small btn--dark" name="respuesta" value="si">Acepto participar</button> <button class="btn btn--small ap-btn-x" name="respuesta" value="no">No puedo</button></form></div>
<?php elseif ($rol === 'equipo' && $nivel !== 'completo'): ?>
<p class="alert small"><?= $nivel === 'interesado' ? 'Usted trajo a un interesado en este proyecto: ve solo su estado.' : 'Ve la ficha anónima. El proyecto completo se abre cuando conste firmado ' . e(NX_DOC_PAPEL[$miPt['papel'] ?? ''] ?? 'el documento que fija su retribución') . '.' ?><?= $nivel === 'interesado' ? '' : nx_q('anonimo') ?></p>
<?php endif; ?>
<?php if ($miPt && !empty($miPt['tarea'])): ?><p class="small" style="padding:12px 20px 0"><b>Su papel:</b> <?= e(NX_PAPELES[$miPt['papel']] ?? '') ?> · <?= e($miPt['tarea']) ?></p><?php endif; ?>

<?php if ($admin || $nivel === 'completo'): ?>
<table><thead><tr><th>Equipo del proyecto<?= nx_q('equipo') ?></th><th>Papel</th><th>Tarea</th></tr></thead><tbody>
<?php foreach ($parts as $c => $pt): if (in_array($pt['estado'] ?? 'activo', ['cerrado', 'rechazado'], true)) continue; ?><tr><td><?= e($A['equipo'][$c]['nombre'] ?? $c) ?><?= ($pt['estado'] ?? '') === 'invitado' ? ' <span class="small">(invitado)</span>' : '' ?></td><td><?= e(NX_PAPELES[$pt['papel'] ?? ''] ?? '') ?></td><td class="small"><?= e($pt['tarea'] ?? '') ?></td></tr><?php endforeach; ?>
</tbody></table>
<?php endif; ?>

<?php $vis = $admin ? array_filter($A['intereses'], function ($i) use ($id) { return $i['proyecto'] === $id; }) : nx_intereses_visibles($u, $id, $A); if ($vis): ?>
<table><thead><tr><th>Interesado<?= nx_q('interesados') ?></th><th>Estado</th><th>Desde</th></tr></thead><tbody>
<?php foreach ($vis as $iid => $i): ?><tr><td><?= e($i['entidad']) ?> <span class="small">· <?= e($iid) ?></span></td><td><?= e(NX_INTERES_ESTADOS[nx_interes_norm($i['estado'])] ?? $i['estado']) ?></td><td><?= e(nx_fecha($i['fecha'])) ?></td></tr><?php endforeach; ?>
</tbody></table>
<?php endif; ?>

<?php $misT = ($admin || $nivel === 'completo') ? $tareas : array_filter($tareas, function ($t) use ($miCod) { return $t['responsable'] === $miCod; }); ?>
<p class="dossier-head"><strong>Tareas</strong><?= nx_q('tareas') ?></p>
<?php if (!$misT): ?><p class="ap-empty small">Sin tareas.</p><?php else: ?><table><tbody>
<?php uasort($misT, function ($x, $y) { return strcmp((string) !empty($x['hecha']) . $x['fecha'], (string) !empty($y['hecha']) . $y['fecha']); }); foreach ($misT as $tid => $t): ?>
<tr><td><?= !empty($t['hecha']) ? '<s>' . e($t['texto']) . '</s>' : e($t['texto']) ?></td><td class="small"><?= e($A['equipo'][$t['responsable']]['nombre'] ?? 'Administración') ?></td><td class="small"><?= $t['fecha'] ? e(nx_fecha($t['fecha'])) : '' ?><?= (!$t['hecha'] && $t['fecha'] && $t['fecha'] < date('Y-m-d')) ? ' <span class="ap-vencido">vencida</span>' : '' ?></td>
<td><?php if (empty($t['hecha']) && ($admin || $t['responsable'] === $miCod)): ?><form method="post" action="proyecto.php?id=<?= e(rawurlencode($id)) ?>#seguimiento"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="tarea_hecha"><input type="hidden" name="tid" value="<?= e($tid) ?>"><button class="btn btn--small btn--dark">Hecha</button></form><?php elseif (!empty($t['hecha'])): ?><span class="small">✓ <?= e(nx_fecha(substr($t['hecha'], 0, 25))) ?></span><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table><?php endif; ?>

<?php if ($admin || $nivel === 'completo'): ?>
<form method="post" action="proyecto.php?id=<?= e(rawurlencode($id)) ?>#seguimiento" class="ap-inline ap-newdoc"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="tarea">
<input name="texto" placeholder="Nueva tarea" aria-label="Nueva tarea" required>
<?php $resps = ['' => 'Administración']; foreach ($parts as $c => $pt) if (($pt['estado'] ?? '') === 'activo') $resps[$c] = $A['equipo'][$c]['nombre'] ?? $c; ?>
<select name="responsable" aria-label="Responsable"><?php foreach ($resps as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select>
<input type="date" name="fecha" aria-label="Fecha"><button class="btn btn--small btn--dark">Crear tarea</button></form>

<?php $Ko = nx_op_calculo($pReal); $Oo = $Ko['op']; if ($Oo['estado'] || $Oo['honorarios'] || $Oo['cobros']): $mi = $miCod ? nx_op_persona($pReal, $miCod) : null; ?>
<p class="dossier-head"><strong>Operación y cobro</strong><?= nx_q('operacion') ?></p>
<div class="stack" style="gap:8px;padding:14px 20px">
<div class="ap-op-res"><div><span>Estado</span><b><?= e(NX_OP_ESTADOS[$Oo['estado']] ?? 'Sin empezar') ?></b></div><?php if ($Oo['fecha_cierre']): ?><div><span>Cierre</span><b><?= e(nx_fecha($Oo['fecha_cierre'])) ?></b></div><?php endif; ?><div><span>Cobrado por NEXBISSA</span><b><?= e(nx_dinero($Ko['cobrado'], $Oo['moneda'])) ?></b></div>
<?php if ($mi && $mi['pct'] > 0): ?><div><span>Su parte (D6 · <?= e($mi['pct']) ?> %)</span><b><?= e(nx_dinero($mi['devengado'], $mi['moneda'])) ?></b></div><div><span>Pagado a usted</span><b><?= e(nx_dinero($mi['pagado'], $mi['moneda'])) ?></b></div><div><span>Pendiente de pago</span><b><?= e(nx_dinero($mi['pendiente'], $mi['moneda'])) ?></b></div><?php endif; ?></div>
<?php if ($mi && $mi['pendiente'] > 0): ?><p class="small">Presente su factura por la parte pendiente a administración: se paga en los 10 días hábiles siguientes (D6, cl. 5.2).</p><?php elseif ($mi && !$mi['pct']): ?><p class="small">No figura con porcentaje en la Hoja de reparto de este proyecto<?= ($miPt['cobro'] ?? '') === 'coste' ? ': cobra el importe fijo de su orden O3.' : '.' ?></p><?php endif; ?>
</div>
<?php endif; ?>
<p class="dossier-head"><strong>Papel y en persona</strong><?= nx_q('papel_equipo') ?></p>
<div class="stack" style="gap:10px;padding:14px 20px">
<p class="small">Firmar en pantalla con el cliente: <?= empty(nx_docs_firmados($pReal)['AUTORIZACION']) ? '<a href="firma.php?doc=autorizacion&amp;id=' . e(rawurlencode($id)) . '" target="_blank">carta de autorización ↗</a> · ' : '' ?><a href="firma.php?doc=entrega&amp;id=<?= e(rawurlencode($id)) ?>" target="_blank">acuse de entrega ↗</a><?= (!empty($pReal['titulo_anonimo']) && !nx_anonimo_aprobado($pReal)) ? ' · <a href="firma.php?doc=anonima&amp;id=' . e(rawurlencode($id)) . '" target="_blank">aprobación de la ficha anónima ↗</a>' : '' ?></p>
<p class="small">Imprimir: <a href="imprimir.php?doc=visita&amp;id=<?= e(rawurlencode($id)) ?>" target="_blank">hoja de visita ↗</a> · <a href="imprimir.php?doc=entrega&amp;id=<?= e(rawurlencode($id)) ?>" target="_blank">acuse de entrega de documentos ↗</a><?= !empty($pReal['titulo_anonimo']) ? ' · <a href="imprimir.php?doc=anonima&amp;id=' . e(rawurlencode($id)) . '" target="_blank">ficha anónima para que la firme el titular ↗</a>' : '' ?></p>
<?php $papel = array_filter($pReal['documentos'] ?? [], 'nx_es_fisico'); if ($papel): ?><ul class="ap-list small"><?php foreach ($papel as $d): ?><li><?= e($d['titulo']) ?> · <?= e(NX_FORMAS[$d['forma']] ?? '') ?> · <?= e(nx_fecha($d['fecha'])) ?> · original: <?= e($d['original'] ?: '—') ?> · <?= !empty($d['escaneo']) ? '<a href="' . e(nx_esc_url($id, array_search($d, $pReal['documentos'], true))) . '" target="_blank">escaneo ↗</a>' : '<span class="ap-vencido">sin escaneo</span>' ?> · <?= ($d['estado'] ?? '') === 'recibido' ? 'pendiente de validar' : (empty($d['op2']) ? 'firmado, falta OP2' : 'registrado') ?></li><?php endforeach; ?></ul><?php endif; ?>
<details><summary class="small"><b>Registrar un documento recibido en papel</b></summary>
<form method="post" action="proyecto.php?id=<?= e(rawurlencode($id)) ?>#seguimiento" class="stack" style="gap:8px;margin-top:10px" enctype="multipart/form-data"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="doc_papel">
<div class="ap-inline"><select name="tipo" aria-label="Tipo"><?php foreach (NX_TIPOS_DOC as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select><input name="titulo" placeholder="Título (p. ej. Acuerdo Marco v1.4.1)" aria-label="Título"><input name="version" placeholder="Versión" size="6" aria-label="Versión"><input type="date" name="fecha" aria-label="Fecha de la firma"></div>
<div class="ap-inline"><select name="forma" aria-label="Forma"><option value="papel">Papel (original)</option><option value="escaneado">Copia escaneada o foto</option><option value="otro">Otro sistema de firma</option></select><input name="original" placeholder="Dónde se guarda el original" aria-label="Dónde se guarda el original" style="min-width:260px"><input name="acuse" placeholder="Acuse de entrega: fecha y quién firmó" aria-label="Acuse de entrega"></div>
<input name="nota" placeholder="Observaciones: páginas, anexos, si el texto cambia respecto a la versión del sistema" aria-label="Observaciones">
<label class="small"><b>Escaneo o foto del documento firmado</b> (obligatorio · PDF, JPG o PNG, hasta 10 MB) <input type="file" name="escaneo" accept="application/pdf,image/jpeg,image/png" required></label>
<div><button class="btn btn--small btn--dark">Registrar documento</button></div>
<p class="small">Escanee todas las páginas, con la firma y la rúbrica legibles. Con el móvil sirve una foto nítida o una app de escáner en PDF. Nunca suba documentos de identidad. El original se guarda donde indique.</p>
</form></details>
</div>

<p class="dossier-head"><strong>Notas internas</strong><?= nx_q('notas') ?></p>
<?php if (!$notas): ?><p class="ap-empty small">Sin notas todavía.</p><?php else: ?><table><tbody>
<?php foreach (array_reverse($notas) as $n): ?><tr><td class="small" style="white-space:nowrap"><?= e(date('d/m/Y H:i', strtotime($n['fecha']))) ?><br><?= e($n['por']) ?></td><td><?= nl2br(e($n['texto'])) ?></td></tr><?php endforeach; ?>
</tbody></table><?php endif; ?>
<form method="post" action="proyecto.php?id=<?= e(rawurlencode($id)) ?>#seguimiento" class="stack" style="gap:8px;padding:16px 20px"><?= nx_csrf_campo() ?><input type="hidden" name="accion" value="nota">
<div class="field"><label for="texto_nota">Nueva nota (llamadas, acuerdos, dudas)</label><textarea id="texto_nota" name="texto" style="min-height:80px" required></textarea><span class="hint">Se avisa por correo a quien tiene acceso completo al proyecto.</span></div>
<div><button class="btn btn--small btn--dark">Guardar nota</button></div></form>
<?php endif; ?>
</div>
<?php endif; ?>
</div></section>
<?php nx_pie();
