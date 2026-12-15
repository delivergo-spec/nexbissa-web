<?php
/* NEXBISSA — Invitar desde una reunión: prepara a cada persona pendiente lo que le corresponde.
 * Equipo: invitación de alta (correo de la plataforma) y su acuerdo en BORRADOR en Zoho (D3 Partner o D7 jurídico; el socio no firma).
 * Externo en reunión de proyecto: su NDA-IN en BORRADOR en Zoho. Nada de Zoho se envía: administración lo revisa y lo envía.
 * Es idempotente: si ya tiene invitación o documento en Zoho, no se repite. */

const NX_REU_TPL = [
  'colaborador' => ['plantilla' => '120757000000088271', 'accion' => '120757000000088307', 'doc' => 'D3 · Acuerdo de colaboración comercial · Partner NEXBISSA v3.3', 'cod' => 'D3'],
  'juridico' => ['plantilla' => '120757000000088215', 'accion' => '120757000000088251', 'doc' => 'D7 · Colaboración comercial de profesional jurídico v1.5', 'cod' => 'D7'],
];
const NX_REU_ROLES = ['colaborador' => 'Partner (D3)', 'juridico' => 'Abogado (D7)', 'socio' => 'Socio (sin acuerdo)'];

function nx_reu_preparar(array $p, $pid, $titulo, $quien) {
  require_once __DIR__ . '/../aprobacion.php';
  $a = nx_area(); $em = strtolower($p['email']); $out = [];
  $vivo = ['completed', 'inprogress', 'draft'];
  if (($p['clase'] ?? 'equipo') === 'equipo') {
    $rol = isset(NX_REU_ROLES[$p['rol'] ?? '']) ? $p['rol'] : 'colaborador';
    $inv = '';
    foreach ($a['invitaciones'] ?? [] as $k => $x) if (strtolower($x['email']) === $em && in_array($x['estado'], ['enviada', 'completada', 'verificada', 'incorporada'], true)) $inv = $k;
    if ($inv !== '') $out[] = 'ya tenía invitación de alta (' . (NX_INV_ESTADOS[$a['invitaciones'][$inv]['estado']] ?? $a['invitaciones'][$inv]['estado']) . ')';
    else {
      $d = ['tipo' => 'equipo', 'nombre' => $p['nombre'], 'email' => $em, 'lang' => $p['lang'] ?? 'es', 'proyecto' => (string) $pid, 'papel' => 'especialista', 'nivel' => 'participa', 'cobro' => 'd6', 'rol' => $rol, 'tarea' => '',
        'mensaje' => 'Le invitamos también a la reunión «' . $titulo . '». Cuando complete su alta y firme su acuerdo, la verá en su área privada.'];
      [$iid, $tk] = nx_inv_crear($d, $quien);
      $out[] = nx_inv_mail($iid, $tk) ? 'invitación de alta enviada' : 'invitación creada, pero no se pudo enviar el correo (reenvíela desde Administración)';
    }
    if ($rol !== 'socio') {
      $tp = NX_REU_TPL[$rol]; $z = nx_zoho_acuerdo_de([$em], [$tp['cod']]);
      if (in_array($z['estado'], $vivo, true)) $out[] = 'su ' . $tp['cod'] . ' ya está en Zoho (' . (NX_ZS_ESTADOS[$z['estado']] ?? $z['estado']) . ')';
      else {
        $r = nx_zoho_borrador($tp, $tp['doc'] . ' · ' . $p['nombre'], $p['nombre'], $em);
        $out[] = is_array($r) ? 'no se pudo preparar su ' . $tp['cod'] . ': ' . $r['error'] : 'su ' . $tp['cod'] . ' queda en borrador en Zoho: revíselo y envíelo';
        if (!is_array($r)) nx_zoho_envios(true);
      }
    }
  } else {
    $z = nx_zoho_acuerdo_de([$em], NX_REU_NDA);
    if (in_array($z['estado'], $vivo, true)) $out[] = 'su ' . $z['doc'] . ' ya está en Zoho (' . (NX_ZS_ESTADOS[$z['estado']] ?? $z['estado']) . ')';
    elseif ((string) $pid === '') $out[] = 'en una reunión general entra con su enlace personal, sin documentos';
    else {
      $pr = $a['proyectos'][$pid] ?? [];
      $op = ($pr['titulo_anonimo'] ?? '') ?: (function_exists('nx_sector') ? nx_sector($pr['sector'] ?? 'OTROS') : ($pr['sector'] ?? ''));
      $r = nx_borradores_interesado(['nombre' => $p['nombre'], 'email' => $em, 'entidad' => ($p['empresa'] ?? '') ?: $p['nombre'], 'ref' => $pid, 'oportunidad' => $op, 'ficha' => false]);
      $out[] = $r['nda'] ? 'su NDA-IN queda en borrador en Zoho: revíselo y envíelo' . ($r['error'] ? ' (' . $r['error'] . ')' : '') : 'no se pudo preparar su NDA-IN: ' . $r['error'];
      if ($r['nda']) nx_zoho_envios(true);
    }
  }
  nx_registro($quien, 'reunión · documentos de ' . $em . ': ' . implode('; ', $out));
  return $p['nombre'] . ': ' . implode('; ', $out);
}
