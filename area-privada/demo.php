<?php
/* NEXBISSA — Presentación para el usuario de demostración (y vista previa para administración). */
require __DIR__ . '/../privado/area/nucleo.php';
$u = strtolower(nx_exigir());
$admin = nx_es_admin($u);
if (!$admin && !nx_es_demo($u)) { header('Location: panel.php', true, 303); exit; }
$demo = nx_es_demo($u);
$txtC = "Compromiso de confidencialidad · demostración NEXBISSA\n- " . implode("\n- ", NX_DEMO_COMPROMISO);
$huella = hash('sha256', $txtC);
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && nx_csrf_ok() && nx_post('accion', 20) === 'aceptar') {
  if (nx_post('acepto') !== '1') $err = 'Para continuar, marque la casilla y acepte el compromiso.';
  else { $_SESSION['nx_demo_ok'] = $huella; nx_registro($u, 'demostración · acepta el compromiso de confidencialidad (huella ' . $huella . ')'); header('Location: demo.php', true, 303); exit; }
}
if ($demo && empty($_SESSION['nx_demo_tok'])) nx_demo_nueva_sesion($u);
$ok = !$demo || (($_SESSION['nx_demo_ok'] ?? '') === $huella);
$a = nx_area(); $cfg = nx_demo_cfg(); $cfg['proyecto'] = nx_demo_proyecto(); $p = $cfg['proyecto'] !== '' ? ($a['proyectos'][$cfg['proyecto']] ?? null) : null;
if ($ok && $demo && empty($_SESSION['nx_demo_visto'])) { $_SESSION['nx_demo_visto'] = 1; nx_registro($u, 'demostración · ve la presentación'); }
nx_cabecera('Demostración', $u);
// Marca de agua con fecha y hora (toda foto lleva el origen) + sin selección, copia, arrastre ni impresión.
$wm = 'DEMOSTRACIÓN NEXBISSA · CONFIDENCIAL · ' . nx_demo_ahora();
$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="460" height="230"><text x="20" y="130" transform="rotate(-20 230 115)" font-family="Arial,sans-serif" font-size="15" fill="#122238" fill-opacity="0.09">' . htmlspecialchars($wm, ENT_XML1) . '</text></svg>';
echo '<style>.demo-wm{position:fixed;inset:0;z-index:9999;pointer-events:none;background-image:url("data:image/svg+xml;base64,' . base64_encode($svg) . '")}body{-webkit-user-select:none;user-select:none;-webkit-touch-callout:none}input,textarea{-webkit-user-select:text;user-select:text}@media print{body *{visibility:hidden!important}body::after{content:"Documento no imprimible · demostración confidencial de NEXBISSA";visibility:visible}}</style><div class="demo-wm" aria-hidden="true"></div><script src="demo.js?v=1" defer></script>';
echo '<div style="background:#C6A875;color:#122238;text-align:center;font-weight:700;padding:8px 16px;letter-spacing:.04em">DEMOSTRACIÓN · DATOS FICTICIOS · SOLO LECTURA' . ($admin ? ' · vista previa de administración' : '') . '</div>';
echo '<section class="section section--hormigon ap-top"><div class="wrap stack" style="gap:28px;max-width:900px">';
if (!$ok) {
  echo '<div class="stack" style="gap:8px"><p class="eyebrow">NEXBISSA</p><h1 class="h-section">Antes de empezar</h1><p>Va a ver cómo trabaja NEXBISSA con un proyecto, paso a paso, con un ejemplo ficticio. Para continuar, acepte este compromiso.</p></div>';
  if ($err) echo '<p class="alert alert--stop" role="alert">' . e($err) . '</p>';
  echo '<div class="dossier"><p class="dossier-head"><strong>Compromiso de confidencialidad · demostración</strong></p><ul>';
  foreach (NX_DEMO_COMPROMISO as $x) echo '<li>' . e($x) . '</li>';
  echo '</ul><form method="post" class="stack" style="gap:10px;padding:0 20px 18px">' . nx_csrf_campo() . '<input type="hidden" name="accion" value="aceptar"><label class="check"><input type="checkbox" name="acepto" value="1" required> <span>Acepto el compromiso de confidencialidad</span></label><div><button class="btn btn--dark">Acepto y quiero ver la demostración</button></div></form></div>';
  echo '<p class="small">Queda constancia de la aceptación, con su fecha y la huella del texto.</p>';
} else {
  echo '<div class="stack" style="gap:8px"><p class="eyebrow">NEXBISSA · cómo trabajamos</p><h1 class="h-section">Así acompañamos un proyecto, paso a paso</h1><p>Este es un ejemplo con datos ficticios. Verá qué se firma en cada momento, para qué sirve, cuándo se genera y cómo le llega. Los documentos reales se preparan a medida de cada proyecto y solo los recibe quien trabaja con NEXBISSA.</p></div>';
  if ($p) {
    $busca = ['socio' => 'Socio industrial o estratégico', 'coinversion' => 'Coinversión o entrada en capital', 'financiacion' => 'Financiación', 'compra' => 'Comprador', 'comercial' => 'Acuerdo comercial', 'tecnico' => 'Operador técnico'];
    $rangos = ['R1' => 'Menos de 1 M USD', 'R2' => '1 – 5 M USD', 'R3' => '5 – 20 M USD', 'R4' => '20 – 50 M USD', 'R5' => '50 – 100 M USD', 'R6' => 'Más de 100 M USD'];
    echo '<div class="dossier"><p class="dossier-head"><strong>El proyecto de ejemplo</strong> <span class="small">· ' . e($cfg['proyecto']) . ' · datos ficticios</span></p><div class="stack" style="gap:8px;padding:14px 20px">';
    echo '<p><b>' . e($p['titulo_anonimo'] ?? $p['nombre']) . '</b></p><p style="white-space:pre-line">' . e($p['resumen_anonimo'] ?? '') . '</p>';
    echo '<p class="small">Sector: ' . e(nx_sector($p['sector'] ?? 'OTROS')) . ' · País: ' . e($p['pais'] ?? '') . (isset($rangos[$p['rango'] ?? '']) ? ' · Tamaño: ' . e($rangos[$p['rango']]) : '') . (!empty($p['busca']) ? ' · Busca: ' . e(implode(', ', array_map(function ($b) use ($busca) { return $busca[$b] ?? $b; }, (array) $p['busca']))) : '') . '</p>';
    echo '<p class="small">Así lo ven los interesados en el escaparate: sin nombre, sin ubicación exacta y sin datos del titular.</p></div></div>';
  }
  echo '<div class="stack" style="gap:16px">';
  foreach (NX_DEMO_PASOS as $i => $s) {
    echo '<div class="dossier"><p class="dossier-head"><strong>' . ($i + 1) . '. ' . e($s[0]) . '</strong></p><div class="stack" style="gap:6px;padding:14px 20px">'
      . '<p><b>Documento:</b> ' . e($s[1]) . '</p><p><b>Para qué sirve:</b> ' . e($s[2]) . '</p><p><b>Cuándo se genera:</b> ' . e($s[3]) . '</p><p><b>Cómo le llega:</b> ' . e($s[4]) . '</p>'
      . '<p class="small"><span class="state state--wait">Documento disponible solo para quien trabaja con NEXBISSA</span></p></div></div>';
  }
  echo '</div>';
  echo '<div class="dossier"><p class="dossier-head"><strong>Su área privada</strong></p><ul><li>Ve solo su proyecto, sus documentos firmados y lo que falta en cada paso.</li><li>Biblioteca privada de su proyecto: documentación cifrada, que se ve en pantalla con la identidad de quien la mira y nunca se descarga.</li><li>Trazabilidad completa: quién pidió información, a quién se compartió, quién la abrió y qué páginas vio.</li><li>Reuniones privadas con sala propia: cada asistente acepta su compromiso de confidencialidad antes de entrar.</li><li>Calendario de reuniones y avisos de cada novedad.</li><li>Registro de actividad: queda constancia de cada acceso, presentación y firma.</li></ul></div>';
  echo '<div class="dossier"><p class="dossier-head"><strong>¿Quiere presentar su proyecto?</strong></p><div style="padding:14px 20px"><p>Escríbanos a <b>access@nexbissa.com</b> o hable con la persona de NEXBISSA que le facilitó este acceso. Empezamos por un acuerdo de confidencialidad que le protege desde el primer momento.</p></div></div>';
}
echo '</div></section>';
nx_pie();
