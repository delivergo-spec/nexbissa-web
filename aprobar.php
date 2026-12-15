<?php
/* NEXBISSA — aprobación de una solicitud con un clic.
 * GET  muestra la solicitud y un botón de confirmación (así los filtros de correo que abren enlaces no envían nada).
 * POST envía por Zoho Sign el Acuerdo Marco NEXBISSA v1.3.1 (con su Anexo C) ya relleno con los datos de la empresa. */
require __DIR__ . '/privado/aprobacion.php';
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

$s = isset($_REQUEST['s']) ? (string) $_REQUEST['s'] : '';
$d = nx_leer_aprobacion($s);
$h = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };

$estado = 'confirmar'; $mensaje = '';
if (!$d) {
  $estado = 'invalido';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $r = nx_enviar_acuerdos($d);
  $estado = $r['ok'] ? 'enviado' : 'error';
  $mensaje = $r['ok'] ? ('Referencia Zoho: ' . $r['request_id']) : $r['error'];
}
?><!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow"><title>Aprobar solicitud — NEXBISSA</title>
<link rel="stylesheet" href="assets/styles.css"></head>
<body><main id="main"><section class="section section--hormigon"><div class="wrap stack" style="gap:20px;max-width:760px">
<p class="eyebrow">Equipo NEXBISSA · aprobación</p>
<?php if ($estado === 'invalido'): ?>
  <h1 class="h-section">Enlace no válido o caducado</h1>
  <p>El enlace se ha modificado o ha superado su plazo. Revise la solicitud en el correo original y envíe el Acuerdo Marco desde Zoho Sign.</p>
<?php elseif ($estado === 'confirmar'): ?>
  <h1 class="h-section">¿Aprobar esta solicitud?</h1>
  <ul class="reqs">
    <li><strong>Empresa</strong><?= $h($d['entidad']) ?></li>
    <li><strong>Contacto</strong><?= $h($d['nombre']) ?> · <?= $h($d['email']) ?></li>
    <li><strong>País</strong><?= $h($d['pais']) ?></li>
    <li><strong>Tipo</strong><?= $h($d['tipo']) ?></li>
  </ul>
  <p>Al aprobar, Zoho Sign envía a esta empresa el Acuerdo Marco NEXBISSA (con su Anexo C) para firma electrónica. Firmarlo no genera honorarios: estos solo se pactan en una Ficha de Operación. Después firma NEXBISSA y el documento firmado queda archivado en Zoho Sign.</p>
  <p class="small">Antes de aprobar: requisitos revisados, identidad comprobada y listas de sanciones consultadas.</p>
  <form method="post"><input type="hidden" name="s" value="<?= $h($s) ?>">
    <button class="btn btn--dark" type="submit">Aprobar y enviar el Acuerdo Marco</button></form>
<?php elseif ($estado === 'enviado'): ?>
  <h1 class="h-section">Acuerdo Marco enviado</h1>
  <p><?= $h($d['entidad']) ?> recibirá ahora el correo de Zoho Sign para firmar. Usted recibirá el suyo cuando la empresa haya firmado.</p>
  <p class="small"><?= $h($mensaje) ?></p>
<?php else: ?>
  <h1 class="h-section">No se pudo enviar</h1>
  <p><?= $h($mensaje) ?></p>
  <p class="small">Puede enviarlo a mano desde Zoho Sign con la plantilla «Acuerdo Marco NEXBISSA v1.3.1 + Anexo C - GO2RING SL (ES-PT-EN)».</p>
<?php endif; ?>
</div></section></main></body></html>
