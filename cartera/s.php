<?php
/* NEXBISSA · Selección privada por cliente (ES / PT / EN) — cartera/s.php?k=ID
 * Cada destinatario entra con su propio código (hash en privado/datos/selecciones.json, gestionado en area-privada/selecciones.php).
 * Lee las fichas privadas de selecciones.json y «lo que falta» de cada proyecto en area.json. Registra accesos y peticiones de información.
 * v1.0 · 15/12/2026 */
declare(strict_types=1);
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
session_name('nxsel');
session_set_cookie_params(['lifetime' => 0, 'path' => '/cartera/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
session_start();

$DIRD = __DIR__ . '/../privado/datos';
function sx_leer(string $f): array { if (!is_file($f)) return []; $h = fopen($f, 'r'); flock($h, LOCK_SH); $j = json_decode((string) stream_get_contents($h), true); flock($h, LOCK_UN); fclose($h); return is_array($j) ? $j : []; }
function sx_modificar(string $dir, callable $fn): void {
  $lock = fopen($dir . '/selecciones.lock', 'c'); flock($lock, LOCK_EX);
  $f = $dir . '/selecciones.json'; $d = is_file($f) ? json_decode((string) file_get_contents($f), true) : null; if (!is_array($d)) $d = [];
  $fn($d);
  $tmp = $f . '.' . bin2hex(random_bytes(4)) . '.tmp';
  file_put_contents($tmp, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); @chmod($tmp, 0600); rename($tmp, $f);
  flock($lock, LOCK_UN); fclose($lock);
}
function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

$k = isset($_GET['k']) && is_string($_GET['k']) ? preg_replace('/[^A-Za-z0-9]/', '', $_GET['k']) : '';
$D = sx_leer($DIRD . '/selecciones.json');
$S = $D['sel'][$k] ?? null;
$disponible = $S && !empty($S['activa']) && (($S['caduca'] ?? '') === '' || $S['caduca'] >= date('Y-m-d'));

if (isset($_GET['lang']) && in_array($_GET['lang'], ['es', 'pt', 'en'], true)) $_SESSION['lang'] = $_GET['lang'];
$L = $_SESSION['lang'] ?? ($S['lang'] ?? 'en');
if (!in_array($L, ['es', 'pt', 'en'], true)) $L = 'en';

$T = [
 'es' => [
  'band' => 'SELECCIÓN PRIVADA · ACCESO RESTRINGIDO · INFORMACIÓN PRELIMINAR Y CONFIDENCIAL',
  'title' => 'Selección privada — NEXBISSA',
  'noconf' => 'Acceso no configurado', 'noconf2' => 'Esta sección todavía no tiene clave.',
  'acceso' => 'Acceso privado', 'reservada' => 'Sección reservada a contactos invitados por NEXBISSA.',
  'clave' => 'Clave de acceso', 'ver' => 'Mostrar clave', 'ocultar' => 'Ocultar clave', 'entrar' => 'Entrar',
  'sinclave' => '¿No tiene clave? Escriba a access@nexbissa.com', 'error' => 'Clave incorrecta.', 'salir' => 'Salir',
  'eyebrow' => 'Selección privada · Diciembre 2026',
  'h1' => 'Oportunidades seleccionadas en Venezuela',
  'lead' => 'Una selección breve de activos reales y oportunidades industriales que llegan a través de nuestra red. Cada ficha indica qué se ha recibido y qué está pendiente, para decidir rápido dónde profundizar.',
  'about_h' => 'Quiénes somos',
  'about' => 'NEXBISSA es una firma internacional de desarrollo de negocio que identifica, estructura y coordina oportunidades entre empresas y socios estratégicos, con foco inicial en España, Brasil y Venezuela. No es un banco, un fondo ni un intermediario de valores, y esta selección no es una oferta de valores ni de productos financieros.',
  'how_h' => 'Cómo trabajamos',
  'how' => [
   ['Confidencialidad', 'Acuerdo de confidencialidad antes de revelar cualquier identidad.'],
   ['Verificación', 'Revisión documental y comprobación de identidad y sanciones de cada parte.'],
   ['Sala de datos', 'Documentos con datos sensibles tachados y marca de agua personal; los completos, cuando el titular acepta la introducción.'],
   ['Introducción', 'Presentación directa al titular. NEXBISSA no recibe fondos de la operación.'],
  ],
  'sel_h' => 'La selección',
  'g_energia' => 'Energía', 'g_hoteles' => 'Hotelería y turismo', 'g_suelo' => 'Suelo',
  'highlights' => 'Puntos clave', 'cifras' => 'Cifras', 'estado' => 'Estado de la información', 'busca' => 'Se busca', 'siguiente' => 'Siguiente paso',
  'recibido' => 'Recibido', 'pendiente' => 'Pendiente', 'encurso' => 'En curso',
  'prep' => 'Ficha en preparación', 'prep_txt' => 'Estamos reuniendo la información. Disponible a petición en cuanto esté completa.',
  'interes' => 'Para pedir más información, escriba a access@nexbissa.com indicando la referencia',
  'aviso' => 'Las cifras son las comunicadas por titulares o intermediarios y están pendientes de verificación. Las oportunidades del sector energético venezolano se revisan frente a las sanciones vigentes de EE. UU. (OFAC), la UE y el Reino Unido antes de cualquier introducción. Esta página presenta oportunidades de negocio entre empresas; no es una oferta de inversión, de valores ni de productos financieros, ni una recomendación.',
  'incompleta' => 'Información incompleta: %d datos pendientes de recibir o confirmar. La ficha se actualizará en cuanto lleguen.',
  'pais' => 'Venezuela',
 ],
 'pt' => [
  'band' => 'SELEÇÃO PRIVADA · ACESSO RESTRITO · INFORMAÇÃO PRELIMINAR E CONFIDENCIAL',
  'title' => 'Seleção privada — NEXBISSA',
  'noconf' => 'Acesso não configurado', 'noconf2' => 'Esta seção ainda não tem senha.',
  'acceso' => 'Acesso privado', 'reservada' => 'Seção reservada a contatos convidados pela NEXBISSA.',
  'clave' => 'Senha de acesso', 'ver' => 'Mostrar senha', 'ocultar' => 'Ocultar senha', 'entrar' => 'Entrar',
  'sinclave' => 'Não tem senha? Escreva para access@nexbissa.com', 'error' => 'Senha incorreta.', 'salir' => 'Sair',
  'eyebrow' => 'Seleção privada · Dezembro de 2026',
  'h1' => 'Oportunidades selecionadas na Venezuela',
  'lead' => 'Uma seleção curta de ativos reais e oportunidades industriais que chegam pela nossa rede. Cada ficha indica o que foi recebido e o que está pendente, para decidir rapidamente onde aprofundar.',
  'about_h' => 'Quem somos',
  'about' => 'A NEXBISSA é uma empresa internacional de desenvolvimento de negócios que identifica, estrutura e coordena oportunidades entre empresas e parceiros estratégicos, com foco inicial na Espanha, no Brasil e na Venezuela. Não é um banco, um fundo nem uma corretora de valores, e esta seleção não é uma oferta de valores mobiliários nem de produtos financeiros.',
  'how_h' => 'Como trabalhamos',
  'how' => [
   ['Confidencialidade', 'Acordo de confidencialidade antes de revelar qualquer identidade.'],
   ['Verificação', 'Análise documental e checagem de identidade e de sanções de cada parte.'],
   ['Sala de dados', 'Documentos com dados sensíveis ocultados e marca d’água pessoal; os completos, quando o titular aceita a apresentação.'],
   ['Apresentação', 'Apresentação direta ao titular. A NEXBISSA não recebe recursos da operação.'],
  ],
  'sel_h' => 'A seleção',
  'g_energia' => 'Energia', 'g_hoteles' => 'Hotelaria e turismo', 'g_suelo' => 'Terrenos',
  'highlights' => 'Destaques', 'cifras' => 'Números', 'estado' => 'Status da informação', 'busca' => 'Busca-se', 'siguiente' => 'Próximo passo',
  'recibido' => 'Recebido', 'pendiente' => 'Pendente', 'encurso' => 'Em andamento',
  'prep' => 'Ficha em preparação', 'prep_txt' => 'Estamos reunindo as informações. Disponível mediante solicitação assim que estiver completa.',
  'interes' => 'Para pedir mais informações, escreva para access@nexbissa.com indicando a referência',
  'aviso' => 'Os números são os informados por titulares ou intermediários e estão pendentes de verificação. As oportunidades do setor de energia venezuelano são analisadas frente às sanções vigentes dos EUA (OFAC), da UE e do Reino Unido antes de qualquer apresentação. Esta página apresenta oportunidades de negócio entre empresas; não é uma oferta de investimento, de valores mobiliários nem de produtos financeiros, nem uma recomendação.',
  'incompleta' => 'Informação incompleta: %d dados pendentes de recebimento ou confirmação. A ficha será atualizada assim que chegarem.',
  'pais' => 'Venezuela',
 ],
 'en' => [
  'band' => 'PRIVATE SELECTION · RESTRICTED ACCESS · PRELIMINARY AND CONFIDENTIAL INFORMATION',
  'title' => 'Private selection — NEXBISSA',
  'noconf' => 'Access not configured', 'noconf2' => 'This section has no password yet.',
  'acceso' => 'Private access', 'reservada' => 'Reserved for contacts invited by NEXBISSA.',
  'clave' => 'Access password', 'ver' => 'Show password', 'ocultar' => 'Hide password', 'entrar' => 'Enter',
  'sinclave' => 'No password? Write to access@nexbissa.com', 'error' => 'Incorrect password.', 'salir' => 'Sign out',
  'eyebrow' => 'Private selection · December 2026',
  'h1' => 'Selected opportunities in Venezuela',
  'lead' => 'A short selection of real assets and industrial opportunities introduced through our network. Each listing states what has been received and what is still pending, so you can decide quickly where to look deeper.',
  'about_h' => 'About us',
  'about' => 'NEXBISSA is an international business development firm that identifies, structures and coordinates opportunities between companies and strategic partners, with an initial focus on Spain, Brazil and Venezuela. It is not a bank, a fund or a broker-dealer, and this selection is not an offer of securities or financial products.',
  'how_h' => 'How we work',
  'how' => [
   ['Confidentiality', 'A non-disclosure agreement before any identity is disclosed.'],
   ['Verification', 'Document review plus identity and sanctions screening of every party.'],
   ['Data room', 'Documents with sensitive data redacted and a personal watermark; full documents once the owner accepts the introduction.'],
   ['Introduction', 'Direct introduction to the owner. NEXBISSA receives no transaction funds.'],
  ],
  'sel_h' => 'The selection',
  'g_energia' => 'Energy', 'g_hoteles' => 'Hospitality and tourism', 'g_suelo' => 'Land',
  'highlights' => 'Highlights', 'cifras' => 'Key figures', 'estado' => 'Information status', 'busca' => 'Seeking', 'siguiente' => 'Next step',
  'recibido' => 'Received', 'pendiente' => 'Pending', 'encurso' => 'In progress',
  'prep' => 'Listing in preparation', 'prep_txt' => 'Information is being compiled. Available on request as soon as it is complete.',
  'interes' => 'To request more information, write to access@nexbissa.com quoting reference',
  'aviso' => 'Figures are as reported by owners or intermediaries and are pending verification. Opportunities in the Venezuelan energy sector are reviewed against current U.S. (OFAC), EU and UK sanctions before any introduction. This page presents business opportunities between companies; it is not an offer of investment, securities or financial products, nor a recommendation.',
  'incompleta' => 'Incomplete information: %d items pending receipt or confirmation. This listing will be updated as soon as they arrive.',
  'pais' => 'Venezuela',
 ],
][$L];
$T += [
 'es' => ['preparado' => 'Preparado para', 'nodisp' => 'Este enlace no está disponible. Escriba a access@nexbissa.com si necesita acceso.', 'quiero' => 'Quiero más información', 'gracias' => 'Recibido. Le contactaremos sobre esta referencia.'],
 'pt' => ['preparado' => 'Preparado para', 'nodisp' => 'Este link não está disponível. Escreva para access@nexbissa.com se precisar de acesso.', 'quiero' => 'Quero mais informações', 'gracias' => 'Recebido. Entraremos em contato sobre esta referência.'],
 'en' => ['preparado' => 'Prepared for', 'nodisp' => 'This link is not available. Write to access@nexbissa.com if you need access.', 'quiero' => 'Request more information', 'gracias' => 'Received. We will contact you about this reference.'],
][$L];
$PED = [
 'resumen' => ['es' => 'Resumen del proyecto', 'pt' => 'Resumo do projeto', 'en' => 'Project summary'],
 'titularidad' => ['es' => 'Titularidad o mandato del titular', 'pt' => 'Titularidade ou mandato do titular', 'en' => 'Ownership or owner mandate'],
 'empresa' => ['es' => 'Datos registrales de la empresa titular', 'pt' => 'Dados registrais da empresa titular', 'en' => 'Owner company registry records'],
 'propiedad' => ['es' => 'Título de propiedad', 'pt' => 'Título de propriedade', 'en' => 'Title deed'],
 'superficie' => ['es' => 'Planos o acreditación de la superficie', 'pt' => 'Plantas ou comprovação da área', 'en' => 'Plans or proof of area'],
 'licencias' => ['es' => 'Licencias y permisos vigentes', 'pt' => 'Licenças e permissões vigentes', 'en' => 'Current licences and permits'],
 'fotos' => ['es' => 'Fotografías actuales', 'pt' => 'Fotografias atuais', 'en' => 'Current photographs'],
 'presentacion' => ['es' => 'Presentación de la empresa', 'pt' => 'Apresentação da empresa', 'en' => 'Company presentation'],
 'financieros' => ['es' => 'Estados financieros', 'pt' => 'Demonstrações financeiras', 'en' => 'Financial statements'],
 'clientes' => ['es' => 'Cartera de clientes o contratos', 'pt' => 'Carteira de clientes ou contratos', 'en' => 'Customer or contract portfolio'],
 'plan' => ['es' => 'Plan de negocio', 'pt' => 'Plano de negócios', 'en' => 'Business plan'],
 'poder' => ['es' => 'Poder de representación', 'pt' => 'Procuração', 'en' => 'Power of attorney'],
];

$sesK = 'sel_' . $k;
$did = $_SESSION[$sesK]['did'] ?? '';
$dentro = $disponible && $did !== '' && !empty($S['dest'][$did]['activo']) && time() - (int) ($_SESSION[$sesK]['t'] ?? 0) < 8 * 3600;
$error = ''; $gracias = '';

if ($disponible && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clave']) && is_string($_POST['clave'])) {
  usleep(800000);
  $c = strtoupper(trim($_POST['clave']));
  foreach ($S['dest'] as $id => $d) {
    if (!empty($d['activo']) && !empty($d['hash']) && password_verify($c, $d['hash'])) {
      session_regenerate_id(true);
      $_SESSION[$sesK] = ['did' => $id, 't' => time(), 'tok' => bin2hex(random_bytes(16))];
      sx_modificar($DIRD, function (&$x) use ($k, $id) {
        if (!isset($x['sel'][$k]['dest'][$id])) return;
        $x['sel'][$k]['dest'][$id]['accesos'] = (int) ($x['sel'][$k]['dest'][$id]['accesos'] ?? 0) + 1;
        $x['sel'][$k]['dest'][$id]['ultimo'] = date('c');
        $x['log'][] = ['t' => date('c'), 'sel' => $k, 'did' => $id, 'ev' => 'abre'];
      });
      header('Location: s.php?k=' . rawurlencode($k), true, 303); exit;
    }
  }
  $error = $T['error'];
}
if (isset($_GET['salir'])) { unset($_SESSION[$sesK]); header('Location: s.php?k=' . rawurlencode($k), true, 303); exit; }

if ($dentro && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['interes'], $_POST['tok']) && hash_equals($_SESSION[$sesK]['tok'] ?? '', (string) $_POST['tok'])) {
  $pid = (string) $_POST['interes'];
  if (in_array($pid, $S['proyectos'], true)) {
    $ya = $_SESSION[$sesK]['int'][$pid] ?? false;
    if (!$ya) {
      $_SESSION[$sesK]['int'][$pid] = true;
      sx_modificar($DIRD, function (&$x) use ($k, $did, $pid) { $x['log'][] = ['t' => date('c'), 'sel' => $k, 'did' => $did, 'ev' => 'interes', 'p' => $pid]; });
      $cfg = @require __DIR__ . '/../privado/area/config-area.php';
      if (is_array($cfg) && !empty($cfg['contacto'])) {
        $asunto = 'Selección privada: piden información de ' . $pid;
        $cuerpo = ($S['dest'][$did]['nombre'] ?? '') . ' (selección «' . ($S['nombre'] ?? '') . '») pide más información sobre ' . $pid . ".\n\nVer actividad: https://nexbissa.com/area-privada/selecciones.php?s=" . rawurlencode($k) . "\n";
        $cab = 'From: ' . ($cfg['nombre_remitente'] ?? 'NEXBISSA') . ' <' . ($cfg['remitente'] ?? 'web@nexbissa.com') . ">\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n";
        @mail($cfg['contacto'], '=?UTF-8?B?' . base64_encode($asunto) . '?=', $cuerpo, $cab);
      }
    }
    $gracias = $pid;
  }
}

$F = $D['fichas'] ?? [];
$A = $dentro ? sx_leer($DIRD . '/area.json') : [];
$stLabel = ['r' => $T['recibido'], 'p' => $T['pendiente'], 'c' => $T['encurso']];
$grupos = ['g_energia' => [], 'g_hoteles' => [], 'g_suelo' => []];
if ($dentro) {
  foreach ($S['proyectos'] as $pid) {
    $sec = $A['proyectos'][$pid]['sector'] ?? '';
    $g = in_array($sec, ['PETROLEO_GAS', 'ENERGIA_RENOVABLE', 'MINERIA_METALES'], true) ? 'g_energia' : ($sec === 'TURISMO_HOSTELERIA' ? 'g_hoteles' : 'g_suelo');
    $grupos[$g][] = $pid;
  }
}
$htmlLang = ['es' => 'es', 'pt' => 'pt-BR', 'en' => 'en'][$L];
$self = 's.php?k=' . rawurlencode($k);
?><!doctype html>
<html lang="<?= $htmlLang ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($T['title']) ?></title>
<link rel="icon" href="../favicon.ico">
<link rel="stylesheet" href="../assets/styles.css">
<style>
.c-band{background:#FFF3CD;color:#5C4400;font-size:12px;font-weight:600;letter-spacing:.06em;text-align:center;padding:8px 16px}
.c-login{max-width:440px;margin:72px auto;padding:0 16px}
.c-field{position:relative;margin-top:6px}.c-field input{width:100%;padding:12px 46px 12px 12px;font-size:16px;border:1px solid #C9D6E5;background:#fff;box-sizing:border-box}
.c-eye{position:absolute;right:6px;top:50%;transform:translateY(-50%);background:none;border:0;padding:6px;cursor:pointer;color:#5A6B7D}.c-eye .off{display:none}.c-eye.on .on{display:none}.c-eye.on .off{display:inline}
.c-err{color:#8A1F1F;font-size:14px;margin:10px 0}
.s-hero{padding:56px 0 28px}.s-hero h1{font-family:var(--serif,Georgia,serif);font-weight:400;font-size:clamp(32px,5vw,48px);line-height:1.08;margin:8px 0 0;text-wrap:balance}
.s-hero .lead{max-width:740px;margin-top:16px;font-size:18px;color:var(--texto-2,#5A6B7D)}
.s-top{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
.s-out{font-size:14px;color:var(--texto-2,#5A6B7D)}
.s-intro{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.6fr);gap:32px;padding:28px 0 40px;border-top:1px solid #C9D6E5}
.s-intro h2,.s-sec h2{font-size:12px;font-weight:600;letter-spacing:.14em;text-transform:uppercase;color:var(--senal-texto,#4A6E96);margin:0 0 12px}
.s-intro p{font-size:15px;color:var(--texto-2,#5A6B7D);margin:0}
.s-steps{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px 24px;counter-reset:s;list-style:none;margin:0;padding:0}
.s-steps li{counter-increment:s;font-size:14px;color:var(--texto-2,#5A6B7D);padding-left:34px;position:relative}
.s-steps li:before{content:counter(s,decimal-leading-zero);position:absolute;left:0;top:1px;font-size:12px;font-weight:600;color:#4A86C5}
.s-steps b{display:block;color:var(--texto,#0E2A47);font-size:15px;margin-bottom:2px}
.s-sec{padding:40px 0 8px}
.s-group{margin:28px 0 12px;font-family:var(--serif,Georgia,serif);font-size:26px;font-weight:400}
.s-card{background:#fff;border:1px solid #C9D6E5;padding:28px;margin-bottom:16px}
.s-tag{font-size:12px;font-weight:600;letter-spacing:.12em;text-transform:uppercase;color:var(--senal-texto,#4A6E96)}
.s-card h3{font-family:var(--serif,Georgia,serif);font-weight:400;font-size:clamp(22px,3vw,28px);line-height:1.15;margin:6px 0 18px;text-wrap:balance}
.s-cols{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(0,1fr);gap:28px}
.s-lbl{font-size:12px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:#7F93A8;margin:0 0 8px}
.s-hl{margin:0;padding-left:18px}.s-hl li{font-size:15px;line-height:1.5;margin-bottom:8px;color:var(--texto,#0E2A47)}
.s-fig{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px;margin-bottom:18px}
.s-fig div{background:#F7F9FB;padding:12px 14px}.s-fig span{display:block;font-size:12px;color:#7F93A8}.s-fig b{display:block;font-size:15px;font-weight:600;color:var(--texto,#0E2A47);margin-top:2px}
.s-st{list-style:none;margin:0;padding:0}.s-st li{display:flex;justify-content:space-between;gap:12px;font-size:14px;padding:7px 0;border-bottom:1px solid #EEF2F6;color:var(--texto-2,#5A6B7D)}
.s-chip{flex:none;font-size:11px;font-weight:600;letter-spacing:.06em;text-transform:uppercase;padding:2px 8px;border-radius:2px}
.s-chip.r{background:#E3EEF8;color:#2D5F93}.s-chip.p{background:#FFF3CD;color:#5C4400}.s-chip.c{background:#E6F2EA;color:#2E6B45}
.s-meta{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin-top:20px;padding-top:16px;border-top:1px solid #EEF2F6;font-size:14px}
.s-meta b{display:block;font-size:12px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:#7F93A8;margin-bottom:4px}
.s-ref{font-size:13px;color:#7F93A8;margin:14px 0 0}
.s-prep{background:#F7F9FB;border:1px dashed #B9C6D4;padding:22px 28px;margin-bottom:16px}
.s-prep h3{font-family:var(--serif,Georgia,serif);font-weight:400;font-size:22px;margin:6px 0 6px}.s-prep p{font-size:14px;color:var(--texto-2,#5A6B7D);margin:0}
.s-warn{display:flex;gap:10px;align-items:flex-start;background:#FFF3CD;color:#5C4400;font-size:14px;padding:10px 14px;margin:0 0 18px;border-left:3px solid #C9A227}.s-warn svg{flex:none;margin-top:1px}
.s-aviso{font-size:13px;color:#7F93A8;max-width:860px;padding:28px 0 56px;border-top:1px solid #C9D6E5;margin-top:24px}
@media (max-width:760px){.s-intro,.s-cols,.s-meta,.s-steps{grid-template-columns:1fr}.s-card{padding:20px}}
</style>
<style>
.s-prep-for{background:#0E2A47;color:#fff;font-size:13px;letter-spacing:.04em;text-align:center;padding:7px 16px}
.s-ask{margin-top:14px;display:flex;gap:12px;align-items:center;flex-wrap:wrap}.s-ask button{font-size:14px}
.s-ok{font-size:14px;color:#2E6B45;background:#E6F2EA;padding:6px 10px}
</style>
</head>
<body>
<div class="c-band"><?= e($T['band']) ?></div>
<?php if ($dentro): ?><div class="s-prep-for"><?= e($T['preparado']) ?>: <?= e($S['nombre'] ?? '') ?> · <?= e($S['dest'][$did]['nombre'] ?? '') ?></div><?php endif; ?>
<header class="header"><div class="wrap">
<a class="brand" href="../" aria-label="NEXBISSA"><svg width="34" height="34" viewBox="0 0 100 100" aria-hidden="true"><polygon points="18,82 31,82 43,18 30,18" fill="#FFFFFF"/><polygon points="30,18 44,18 66,82 52,82" fill="#FFFFFF"/><polygon points="56,82 69,82 81,18 68,18" fill="#4A86C5"/></svg><span class="brand-name">NEXBISSA</span></a>
<div class="header-actions"><div class="lang c-lang">
<?php $i = 0; foreach (['es' => 'ES', 'pt' => 'PT', 'en' => 'EN'] as $kk => $lab): ?><?= $i++ ? '<span aria-hidden="true">|</span>' : '' ?><a href="<?= e($self) ?>&amp;lang=<?= $kk ?>" lang="<?= ['es' => 'es', 'pt' => 'pt-BR', 'en' => 'en'][$kk] ?>"<?= $kk === $L ? ' aria-current="page"' : '' ?>><?= $lab ?></a><?php endforeach; ?>
</div></div>
</div></header>
<main id="main">
<?php if (!$disponible): ?>
  <div class="wrap"><div class="c-login"><h1 class="h-section" style="font-size:28px"><?= e($T['acceso']) ?></h1><p class="small" style="margin-top:10px"><?= e($T['nodisp']) ?></p></div></div>
<?php elseif (!$dentro): ?>

  <div class="wrap"><form class="c-login" method="post" action="s.php?k=<?= e(rawurlencode($k)) ?>" autocomplete="off">
    <p class="eyebrow"><?= e($T['eyebrow']) ?></p>
    <h1 class="h-section" style="font-size:32px"><?= e($T['acceso']) ?></h1>
    <p class="small" style="margin-top:10px"><?= e($T['reservada']) ?></p>
    <label for="clave" class="small" style="display:block;margin-top:22px"><?= e($T['clave']) ?></label>
    <div class="c-field">
      <input type="password" id="clave" name="clave" required autofocus>
      <button type="button" class="c-eye" aria-label="<?= e($T['ver']) ?>" data-ver="<?= e($T['ver']) ?>" data-ocultar="<?= e($T['ocultar']) ?>">
        <svg class="on" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
        <svg class="off" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.9 17.9A10.4 10.4 0 0 1 12 19c-7 0-11-7-11-7a19.8 19.8 0 0 1 5.1-5.9M9.9 5.2A9.9 9.9 0 0 1 12 5c7 0 11 7 11 7a19.6 19.6 0 0 1-2.4 3.4M14.1 14.1a3 3 0 1 1-4.2-4.2"/><path d="M1 1l22 22"/></svg>
      </button>
    </div>
    <?php if ($error): ?><p class="c-err"><?= e($error) ?></p><?php endif; ?>
    <button class="btn btn--dark" type="submit" style="margin-top:16px"><?= e($T['entrar']) ?></button>
    <p class="small" style="margin-top:18px"><?= e($T['sinclave']) ?></p>
  </form></div>
  <script>
  document.querySelectorAll('.c-eye').forEach(function (b) { b.addEventListener('click', function () {
    var i = document.getElementById('clave'), v = i.type === 'password'; i.type = v ? 'text' : 'password';
    b.classList.toggle('on', v); b.setAttribute('aria-label', v ? b.dataset.ocultar : b.dataset.ver); }); });
  </script>

<?php else: ?>
  <section class="wrap s-hero">
    <div class="s-top"><p class="eyebrow"><?= e($T['eyebrow']) ?></p><a class="s-out" href="<?= e($self) ?>&amp;salir=1"><?= e($T['salir']) ?></a></div>
    <h1><?= e($T['h1']) ?></h1>
    <p class="lead"><?= e($T['lead']) ?></p>
  </section>
  <section class="wrap">
    <div class="s-intro">
      <div><h2><?= e($T['about_h']) ?></h2><p><?= e($T['about']) ?></p></div>
      <div><h2><?= e($T['how_h']) ?></h2>
        <ol class="s-steps"><?php foreach ($T['how'] as [$a1, $b1]): ?><li><b><?= e($a1) ?></b><?= e($b1) ?></li><?php endforeach; ?></ol>
      </div>
    </div>
  </section>
  <section class="hormigon s-sec"><div class="wrap">
    <h2><?= e($T['sel_h']) ?></h2>
    <?php foreach ($grupos as $gk => $pids): if (!$pids) continue; ?>
      <h3 class="s-group"><?= e($T[$gk]) ?></h3>
      <?php foreach ($pids as $pid):
        $f = $F[$pid] ?? ['prep' => true];
        $x = $f[$L] ?? ($f['en'] ?? ($f['es'] ?? []));
        $tit = ($x['tit'] ?? '') !== '' ? $x['tit'] : ($A['proyectos'][$pid]['titulo_anonimo'] ?? $pid);
        $sector = $x['sector'] ?? '';
        $ref = preg_replace('/^NXB-\d{4}-/', 'NX-', $pid);
      ?>
        <?php if (!empty($f['prep']) || empty($x['hl'])): ?>
        <article class="s-prep">
          <span class="s-tag"><?= e($ref) ?><?= $sector !== '' ? ' · ' . e($sector) : '' ?> · <?= e($T['pais']) ?></span>
          <h3><?= e($tit) ?></h3>
          <p><b><?= e($T['prep']) ?>.</b> <?= e($T['prep_txt']) ?></p>
        </article>
        <?php else:
          $st = $x['st'] ?? [];
          if (!empty($f['auto'])) foreach (($A['proyectos'][$pid]['pedidos'] ?? []) as $pk => $pv) if (($pv['e'] ?? '') === 'pendiente') $st[] = [$PED[$pk][$L] ?? $pk, 'p'];
          $np = count(array_filter($st, function ($r) { return $r[1] === 'p'; }));
        ?>
        <article class="s-card" id="<?= e($ref) ?>">
          <span class="s-tag"><?= e($ref) ?> · <?= e($sector) ?> · <?= e($T['pais']) ?></span>
          <h3><?= e($tit) ?></h3>
          <?php if ($np): ?><p class="s-warn" role="note"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/></svg><span><?= e(sprintf($T['incompleta'], $np)) ?></span></p><?php endif; ?>
          <div class="s-cols">
            <div><p class="s-lbl"><?= e($T['highlights']) ?></p><ul class="s-hl"><?php foreach ($x['hl'] as $h): ?><li><?= e($h) ?></li><?php endforeach; ?></ul></div>
            <div>
              <?php if (!empty($x['cf'])): ?><p class="s-lbl"><?= e($T['cifras']) ?></p>
              <div class="s-fig"><?php foreach ($x['cf'] as [$kk, $v]): ?><div><span><?= e($kk) ?></span><b><?= e($v) ?></b></div><?php endforeach; ?></div><?php endif; ?>
              <?php if ($st): ?><p class="s-lbl"><?= e($T['estado']) ?></p>
              <ul class="s-st"><?php foreach ($st as [$kk, $s]): ?><li><span><?= e($kk) ?></span><span class="s-chip <?= e($s) ?>"><?= e($stLabel[$s] ?? '') ?></span></li><?php endforeach; ?></ul><?php endif; ?>
            </div>
          </div>
          <div class="s-meta"><div><b><?= e($T['busca']) ?></b><?= e($x['busca'] ?? '') ?></div><div><b><?= e($T['siguiente']) ?></b><?= e($x['sig'] ?? '') ?></div></div>
          <form class="s-ask" method="post" action="<?= e($self) ?>#<?= e($ref) ?>">
            <input type="hidden" name="tok" value="<?= e($_SESSION[$sesK]['tok'] ?? '') ?>"><input type="hidden" name="interes" value="<?= e($pid) ?>">
            <?php if ($gracias === $pid || !empty($_SESSION[$sesK]['int'][$pid])): ?><span class="s-ok"><?= e($T['gracias']) ?></span>
            <?php else: ?><button class="btn btn--dark" type="submit"><?= e($T['quiero']) ?></button><?php endif; ?>
          </form>
        </article>
        <?php endif; ?>
      <?php endforeach; ?>
    <?php endforeach; ?>
    <p class="s-aviso"><?= e($T['aviso']) ?></p>
  </div></section>
<?php endif; ?>
</main>
</body>
</html>
