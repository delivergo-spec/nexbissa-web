<?php
/* NEXBISSA · Cartera de oportunidades · Negocio privado (ES / PT / EN)
 * Acceso independiente del área privada: una clave compartida que fija Luis en configurar.php.
 * La clave solo se guarda cifrada (password_hash) en privado/datos/cartera.json, fuera de la web pública.
 * Versión 1.2 · 09/11/2026
 */
declare(strict_types=1);
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
session_name('nxcartera');
session_set_cookie_params(['lifetime' => 0, 'path' => '/cartera/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
session_start();

if (isset($_GET['lang']) && in_array($_GET['lang'], ['es', 'pt', 'en'], true)) $_SESSION['lang'] = $_GET['lang'];
if (empty($_SESSION['lang'])) {
  $al = strtolower($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');
  $_SESSION['lang'] = strpos($al, 'pt') === 0 ? 'pt' : (strpos($al, 'en') === 0 ? 'en' : 'es');
}
$L = $_SESSION['lang'];

$T = [
 'es' => ['band' => 'NEGOCIO PRIVADO · ACCESO RESTRINGIDO · INFORMACIÓN PRELIMINAR Y CONFIDENCIAL', 'title' => 'Negocio privado · Cartera de oportunidades — NEXBISSA',
  'noconf' => 'Acceso no configurado', 'noconf2' => 'Esta sección todavía no tiene clave.', 'eyebrow' => 'Negocio privado', 'acceso' => 'Acceso privado',
  'reservada' => 'Sección reservada a contactos invitados por NEXBISSA.', 'clave' => 'Clave de acceso', 'ver' => 'Mostrar clave', 'ocultar' => 'Ocultar clave', 'entrar' => 'Entrar',
  'sinclave' => '¿No tiene clave? Escriba a access@nexbissa.com', 'error' => 'Clave incorrecta.', 'salir' => 'Salir', 'fecha' => 'Negocio privado · Noviembre 2026',
  'h1' => 'Cartera de oportunidades', 'lead' => 'Primer lote de oportunidades en evaluación. Se muestran sin nombres ni ubicación exacta; los valores indicados son los comunicados por titulares o intermediarios y están pendientes de verificación. Los detalles se comparten tras firmar un acuerdo de confidencialidad con NEXBISSA.', 'valor' => 'Valor', 'pordefinir' => 'Por definir', 'nota_valor' => 'Valor comunicado, sujeto a confirmación y debida diligencia.',
  'busca' => 'Busca', 'interes' => 'Interés: escriba a access@nexbissa.com con la referencia', 'pais' => 'Venezuela', 'pronto' => 'Próximamente',
  'pronto_t' => 'Oportunidad del sector petrolero', 'pronto_p' => 'Ficha en preparación. La información se publicará cuando esté verificada.', 'petroleo' => 'Petróleo y gas',
  'foot' => 'Información preliminar y confidencial, comunicada por titulares o intermediarios y pendiente de verificación. Disponibilidad y condiciones sujetas a confirmación. No constituye oferta de inversión, solicitud de capital ni asesoramiento financiero. NEXBISSA es la denominación comercial de GO2RING, S.L. (NIF B09664772) y no es una entidad financiera.'],
 'pt' => ['band' => 'NEGÓCIO PRIVADO · ACESSO RESTRITO · INFORMAÇÃO PRELIMINAR E CONFIDENCIAL', 'title' => 'Negócio privado · Carteira de oportunidades — NEXBISSA',
  'noconf' => 'Acesso não configurado', 'noconf2' => 'Esta seção ainda não tem senha.', 'eyebrow' => 'Negócio privado', 'acceso' => 'Acesso privado',
  'reservada' => 'Seção reservada a contatos convidados pela NEXBISSA.', 'clave' => 'Senha de acesso', 'ver' => 'Mostrar senha', 'ocultar' => 'Ocultar senha', 'entrar' => 'Entrar',
  'sinclave' => 'Não tem senha? Escreva para access@nexbissa.com', 'error' => 'Senha incorreta.', 'salir' => 'Sair', 'fecha' => 'Negócio privado · Novembro de 2026',
  'h1' => 'Carteira de oportunidades', 'lead' => 'Primeiro lote de oportunidades em avaliação. São apresentadas sem nomes nem localização exata; os valores indicados foram comunicados por titulares ou intermediários e estão pendentes de verificação. Os detalhes são compartilhados após a assinatura de um acordo de confidencialidade com a NEXBISSA.', 'valor' => 'Valor', 'pordefinir' => 'A definir', 'nota_valor' => 'Valor comunicado, sujeito a confirmação e due diligence.',
  'busca' => 'Busca', 'interes' => 'Interesse: escreva para access@nexbissa.com com a referência', 'pais' => 'Venezuela', 'pronto' => 'Em breve',
  'pronto_t' => 'Oportunidade do setor de petróleo', 'pronto_p' => 'Ficha em preparação. As informações serão publicadas quando estiverem verificadas.', 'petroleo' => 'Petróleo e gás',
  'foot' => 'Informação preliminar e confidencial, comunicada por titulares ou intermediários e pendente de verificação. Disponibilidade e condições sujeitas a confirmação. Não constitui oferta de investimento, captação de recursos nem assessoria financeira. NEXBISSA é o nome comercial da GO2RING, S.L. (NIF B09664772) e não é uma instituição financeira.'],
 'en' => ['band' => 'PRIVATE BUSINESS · RESTRICTED ACCESS · PRELIMINARY AND CONFIDENTIAL INFORMATION', 'title' => 'Private business · Opportunity portfolio — NEXBISSA',
  'noconf' => 'Access not configured', 'noconf2' => 'This section does not have a password yet.', 'eyebrow' => 'Private business', 'acceso' => 'Private access',
  'reservada' => 'Section reserved for contacts invited by NEXBISSA.', 'clave' => 'Access password', 'ver' => 'Show password', 'ocultar' => 'Hide password', 'entrar' => 'Enter',
  'sinclave' => "Don't have a password? Write to access@nexbissa.com", 'error' => 'Incorrect password.', 'salir' => 'Log out', 'fecha' => 'Private business · November 2026',
  'h1' => 'Opportunity portfolio', 'lead' => 'First set of opportunities under review. They are shown without names or exact locations; the values given are those reported by owners or intermediaries and are pending verification. Details are shared after signing a confidentiality agreement with NEXBISSA.', 'valor' => 'Value', 'pordefinir' => 'To be defined', 'nota_valor' => 'Reported value, subject to confirmation and due diligence.',
  'busca' => 'Seeking', 'interes' => 'Interested? Write to access@nexbissa.com quoting reference', 'pais' => 'Venezuela', 'pronto' => 'Coming soon',
  'pronto_t' => 'Oil sector opportunity', 'pronto_p' => 'Profile in preparation. Information will be published once verified.', 'petroleo' => 'Oil and gas',
  'foot' => 'Preliminary and confidential information, provided by owners or intermediaries and pending verification. Availability and terms subject to confirmation. This is not an investment offer, a solicitation of capital or financial advice. NEXBISSA is the trade name of GO2RING, S.L. (Tax ID B09664772) and is not a financial institution.'],
];
$t = $T[$L];

$F = [
 'es' => [
  ['001','Hotelería','Proyecto hotelero frente al mar','Hotel de 23 habitaciones en fase de terminación, con restaurante, áreas sociales, terraza y estacionamiento.',['23 habitaciones','3.720 m² de terreno','Avance declarado: 70 %'],'Comprador del activo','US$ 2.500.000 · venta'],
  ['002','Turismo y hospitalidad','Posada turística de playa','Posada con 18 unidades de alojamiento, capacidad para 45 huéspedes, piscina y áreas recreativas.',['18 unidades','45 huéspedes','2.200 m² de terreno'],'Comprador del activo','US$ 1.500.000 · venta'],
  ['003','Energía','Empresa del sector energético','Empresa abierta a alianzas y al desarrollo de proyectos industriales.',['Sector energético','Actividad empresarial'],'Socio industrial o alianza',''],
  ['004','Industria alimentaria','Elaboración de productos cárnicos','Fabricación y comercialización de embutidos y productos cárnicos.',['Producción alimentaria','Comercialización'],'Comprador o socio inversor (por confirmar)',['Precio solicitado','US$ 10.000.000 · pedido por el propietario','Pendiente de valoración independiente y debida diligencia.']],
  ['005A','Inmobiliario comercial · Entretenimiento','Superficie comercial de entretenimiento','Superficie comercial ocupada por un negocio operativo de entretenimiento y gastronomía.',['2.483 m²','Negocio en funcionamiento','Entretenimiento y gastronomía'],'Comprador u operador (por confirmar)','US$ 4,35–6,83 millones · valoración preliminar'],
  ['005B','Inmobiliario comercial · Comercio','Superficie comercial en funcionamiento','Superficie comercial ocupada por un establecimiento en funcionamiento.',['≈ 1.000 m²','Establecimiento en funcionamiento','Uso comercial'],'Comprador u operador (por confirmar)','US$ 1,75–2,75 millones · valoración preliminar'],
  ['006','Tecnología y datos','Plataforma de inteligencia de consumo','Comparación de precios y análisis del comportamiento de compra, con aplicaciones para comercios y marcas.',['Comparación de precios','Datos de consumo','Servicios B2B'],'Socio estratégico y clientes B2B',''],
  ['007','Servicios petroleros e industriales','Servicios técnicos industriales','Mantenimiento industrial, instrumentación, inspección técnica y servicios petroleros.',['Mantenimiento','Instrumentación','Servicios petroleros'],'Contratos y alianzas industriales',''],
  ['008','Construcción e infraestructura','Ingeniería y construcción','Obras civiles, infraestructura, rehabilitación y mantenimiento electromecánico.',['Ingeniería','Obras civiles','Mantenimiento'],'Alianzas para proyectos de infraestructura',''],
  ['009','Salud y diagnóstico','Red de centros médicos y de diagnóstico','Desarrollo por fases de diez centros de atención ambulatoria: laboratorio, diagnóstico por imagen, consultas especializadas y medicina ocupacional.',['10 centros previstos','Particulares y empresas','Despliegue por fases'],'Socio operador sanitario','US$ 2.500.000 · presupuesto estimado del promotor (≈ US$ 250.000 por centro)'],
  ['010','Turismo · Desarrollo inmobiliario','Terrenos costeros para desarrollo turístico','Tres parcelas en zona costera (723.672, 60.000 y 62.350 m²) con agua, electricidad y gas, aptas para hoteles, residencias vacacionales y usos recreativos. Una parte de la parcela mayor tiene protección ambiental. Venta conjunta o por parcelas.',['3 parcelas · 846.022 m²','84,6 hectáreas','Venta conjunta o individual'],'Comprador o desarrollador',['Valor de referencia','US$ 25.380.660 · a US$ 30/m², abierto a ofertas','Comunicado por la propiedad, sujeto a verificación documental y negociación.']],
 ],
 'pt' => [
  ['001','Hotelaria','Projeto hoteleiro de frente para o mar','Hotel de 23 quartos em fase de conclusão, com restaurante, áreas sociais, terraço e estacionamento.',['23 quartos','3.720 m² de terreno','Avanço declarado: 70 %'],'Comprador do ativo','US$ 2.500.000 · venda'],
  ['002','Turismo e hospitalidade','Pousada turística de praia','Pousada com 18 unidades de hospedagem, capacidade para 45 hóspedes, piscina e áreas de lazer.',['18 unidades','45 hóspedes','2.200 m² de terreno'],'Comprador do ativo','US$ 1.500.000 · venda'],
  ['003','Energia','Empresa do setor de energia','Empresa aberta a parcerias e ao desenvolvimento de projetos industriais.',['Setor de energia','Atividade empresarial'],'Sócio industrial ou parceria',''],
  ['004','Indústria alimentícia','Produção de derivados de carne','Fabricação e comercialização de embutidos e produtos cárneos.',['Produção de alimentos','Comercialização'],'Comprador ou sócio investidor (a confirmar)',['Preço pedido','US$ 10.000.000 · solicitado pelo proprietário','Sujeito a avaliação independente e due diligence.']],
  ['005A','Imobiliário comercial · Entretenimento','Espaço comercial de entretenimento','Espaço comercial ocupado por um negócio em operação de entretenimento e gastronomia.',['2.483 m²','Negócio em operação','Entretenimento e gastronomia'],'Comprador ou operador (a confirmar)','US$ 4,35–6,83 milhões · avaliação preliminar'],
  ['005B','Imobiliário comercial · Comércio','Espaço comercial em operação','Espaço comercial ocupado por um estabelecimento em funcionamento.',['≈ 1.000 m²','Estabelecimento em funcionamento','Uso comercial'],'Comprador ou operador (a confirmar)','US$ 1,75–2,75 milhões · avaliação preliminar'],
  ['006','Tecnologia e dados','Plataforma de inteligência de consumo','Comparação de preços e análise do comportamento de compra, com aplicações para varejo e marcas.',['Comparação de preços','Dados de consumo','Serviços B2B'],'Sócio estratégico e clientes B2B',''],
  ['007','Serviços petrolíferos e industriais','Serviços técnicos industriais','Manutenção industrial, instrumentação, inspeção técnica e serviços petrolíferos.',['Manutenção','Instrumentação','Serviços petrolíferos'],'Contratos e parcerias industriais',''],
  ['008','Construção e infraestrutura','Engenharia e construção','Obras civis, infraestrutura, reabilitação e manutenção eletromecânica.',['Engenharia','Obras civis','Manutenção'],'Parcerias para projetos de infraestrutura',''],
  ['009','Saúde e diagnóstico','Rede de centros médicos e de diagnóstico','Implantação em fases de dez centros de atendimento ambulatorial: laboratório, diagnóstico por imagem, consultas especializadas e medicina do trabalho.',['10 centros previstos','Pacientes e empresas','Implantação em fases'],'Sócio operador de saúde','US$ 2.500.000 · orçamento estimado pelo promotor (≈ US$ 250.000 por centro)'],
  ['010','Turismo · Desenvolvimento imobiliário','Terrenos costeiros para desenvolvimento turístico','Três lotes em zona costeira (723.672, 60.000 e 62.350 m²) com água, eletricidade e gás, adequados para hotéis, residências de férias e usos recreativos. Parte do lote maior tem proteção ambiental. Venda conjunta ou por lote.',['3 lotes · 846.022 m²','84,6 hectares','Venda conjunta ou individual'],'Comprador ou incorporador',['Valor de referência','US$ 25.380.660 · a US$ 30/m², aberto a propostas','Informado pelo proprietário, sujeito a verificação documental e negociação.']],
 ],
 'en' => [
  ['001','Hospitality','Beachfront hotel project','23-room hotel in its final construction phase, with restaurant, social areas, terrace and parking.',['23 rooms','3,720 m² plot','Reported progress: 70%'],'Buyer for the asset','US$ 2,500,000 · sale'],
  ['002','Tourism and hospitality','Beach guesthouse','Guesthouse with 18 units, capacity for 45 guests, swimming pool and recreational areas.',['18 units','45 guests','2,200 m² plot'],'Buyer for the asset','US$ 1,500,000 · sale'],
  ['003','Energy','Energy sector company','Company open to partnerships and the development of industrial projects.',['Energy sector','Operating business'],'Industrial partner or alliance',''],
  ['004','Food industry','Meat products manufacturer','Production and sale of cured meats and meat products.',['Food production','Distribution'],'Buyer or investment partner (to be confirmed)',['Asking price','US$ 10,000,000 · set by the owner','Subject to independent valuation and due diligence.']],
  ['005A','Commercial real estate · Entertainment','Entertainment commercial space','Commercial space occupied by an operating entertainment and food & beverage business.',['2,483 m²','Operating business','Entertainment and F&B'],'Buyer or operator (to be confirmed)','US$ 4.35–6.83 million · preliminary valuation'],
  ['005B','Commercial real estate · Retail','Operating retail space','Commercial space occupied by an operating retail establishment.',['≈ 1,000 m²','Operating establishment','Retail use'],'Buyer or operator (to be confirmed)','US$ 1.75–2.75 million · preliminary valuation'],
  ['006','Technology and data','Consumer intelligence platform','Price comparison and analysis of purchasing behaviour, with applications for retailers and brands.',['Price comparison','Consumer data','B2B services'],'Strategic partner and B2B clients',''],
  ['007','Oilfield and industrial services','Industrial technical services','Industrial maintenance, instrumentation, technical inspection and oilfield services.',['Maintenance','Instrumentation','Oilfield services'],'Contracts and industrial partnerships',''],
  ['008','Construction and infrastructure','Engineering and construction','Civil works, infrastructure, rehabilitation and electromechanical maintenance.',['Engineering','Civil works','Maintenance'],'Partnerships for infrastructure projects',''],
  ['009','Health and diagnostics','Network of medical and diagnostic centres','Phased roll-out of ten outpatient centres: laboratory, diagnostic imaging, specialist consultations and occupational medicine.',['10 centres planned','Patients and companies','Phased roll-out'],'Healthcare operating partner','US$ 2,500,000 · promoter\'s estimated budget (≈ US$ 250,000 per centre)'],
  ['010','Tourism · Real estate development','Coastal land for tourism development','Three coastal plots (723,672, 60,000 and 62,350 m²) with water, electricity and gas, suitable for hotels, holiday residences and leisure use. Part of the largest plot is environmentally protected. Sold together or individually.',['3 plots · 846,022 m²','84.6 hectares','Joint or individual sale'],'Buyer or developer',['Reference value','US$ 25,380,660 · at US$ 30/m², open to offers','Reported by the owner, subject to document verification and negotiation.']],
 ],
][$L];

$fichero = __DIR__ . '/../privado/datos/cartera.json';
$cfg = is_file($fichero) ? (json_decode((string) file_get_contents($fichero), true) ?: []) : [];
$hash = $cfg['hash'] ?? '';
$error = '';

if (isset($_GET['salir'])) { unset($_SESSION['ok']); header('Location: negocioprivado.php'); exit; }

if ($hash && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clave'])) {
  usleep(800000); // frena los intentos por fuerza bruta
  if (password_verify((string) $_POST['clave'], $hash)) {
    session_regenerate_id(true);
    $_SESSION['ok'] = time();
    header('Location: negocioprivado.php'); exit;
  }
  $error = $t['error'];
}
$dentro = $hash && !empty($_SESSION['ok']) && time() - (int) $_SESSION['ok'] < 8 * 3600;

function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
$htmlLang = ['es' => 'es', 'pt' => 'pt-BR', 'en' => 'en'][$L];
?><!doctype html>
<html lang="<?= $htmlLang ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="nx-cartera" content="v1.4 · 13 fichas">
<title><?= e($t['title']) ?></title>
<link rel="icon" href="../assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="../assets/styles.css">
<style>
.c-band{background:#FFF3CD;color:#5C4400;font-size:13px;font-weight:600;letter-spacing:.06em;text-align:center;padding:8px 16px}
.c-hero{padding:56px 0 36px}.c-hero .lead{max-width:760px;margin-top:14px;color:var(--texto-2)}
.c-grid{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(300px,1fr))}
.c-card{background:var(--blanco);border:1px solid var(--borde);padding:24px;display:flex;flex-direction:column;gap:10px}
.c-tag{font-size:12px;font-weight:600;letter-spacing:.12em;color:var(--senal-texto);text-transform:uppercase}
.c-card h2{font-family:var(--serif);font-weight:400;font-size:27px;line-height:1.15;margin:0}
.c-card p{font-size:15px;color:var(--texto-2)}
.c-chips{display:flex;flex-wrap:wrap;gap:6px}.c-chips span{font-size:12px;background:var(--hormigon);color:var(--azul);padding:4px 8px}
.c-busca{font-size:14.5px}.c-busca b{color:var(--grafito)}
.c-valor{font-size:17px;font-weight:700;color:var(--grafito);border-top:1px solid var(--borde);padding-top:10px}.c-valor span{display:block;font-size:12px;font-weight:400;color:var(--acero-texto);margin-top:2px}.c-valor--nd{font-size:14.5px;font-weight:400;color:var(--acero-texto)}
.c-ref{font-size:13px;color:var(--acero-texto);margin-top:auto}
.c-login{max-width:420px;margin:72px auto;background:var(--blanco);border:1px solid var(--borde);padding:32px}
.c-pass{position:relative;margin:10px 0 14px}
.c-pass input{width:100%;padding:12px 48px 12px 12px;border:1px solid var(--borde);font:inherit;margin:0}
.c-eye{position:absolute;right:4px;top:50%;transform:translateY(-50%);border:0;background:none;padding:8px;cursor:pointer;color:var(--acero-texto);line-height:0}
.c-eye:hover,.c-eye:focus-visible{color:var(--grafito)}
.c-eye .off{display:none}.c-eye[aria-pressed=true] .on{display:none}.c-eye[aria-pressed=true] .off{display:inline}
.c-err{color:#8A1F1F;font-size:14px}
.c-foot{margin-top:36px;padding-top:20px;border-top:1px solid var(--borde)}
.c-out{float:right;font-size:14px}
.c-soon{background:#F7F9FB;border:1px dashed #B9C6D4;color:var(--acero-texto)}
.c-soon h2{color:#5A6B7D}
.c-soon .c-tag{color:#7F93A8}
.c-soon-badge{align-self:flex-start;font-size:12px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;background:#E3EEF8;color:var(--azul);padding:4px 10px;border-radius:999px}
.c-lang a{color:var(--texto-claro,#C9D6E5);text-decoration:none;font-size:14px;font-weight:600;padding:2px 4px}
.c-lang a[aria-current=page]{color:#fff;text-decoration:underline}
.c-lang span{color:#6E86A3}
</style>
</head>
<body>
<div class="c-band"><?= e($t['band']) ?></div>
<header class="header"><div class="wrap">
<a class="brand" href="../" aria-label="NEXBISSA"><svg width="34" height="34" viewBox="0 0 100 100" aria-hidden="true"><polygon points="18,82 31,82 43,18 30,18" fill="#FFFFFF"/><polygon points="30,18 44,18 66,82 52,82" fill="#FFFFFF"/><polygon points="56,82 69,82 81,18 68,18" fill="#4A86C5"/></svg><span class="brand-name">NEXBISSA</span></a>
<div class="header-actions"><div class="lang c-lang">
<?php $i = 0; foreach (['es' => 'ES', 'pt' => 'PT', 'en' => 'EN'] as $k => $lab): ?><?= $i++ ? '<span aria-hidden="true">|</span>' : '' ?><a href="negocioprivado.php?lang=<?= $k ?>" lang="<?= ['es' => 'es', 'pt' => 'pt-BR', 'en' => 'en'][$k] ?>"<?= $k === $L ? ' aria-current="page"' : '' ?>><?= $lab ?></a><?php endforeach; ?>
</div></div>
</div></header>
<main id="main">
<?php if (!$hash): ?>
  <div class="wrap"><div class="c-login"><h1 class="h-section" style="font-size:30px"><?= e($t['noconf']) ?></h1><p class="small" style="margin-top:10px"><?= e($t['noconf2']) ?></p></div></div>
<?php elseif (!$dentro): ?>
  <div class="wrap"><form class="c-login" method="post" action="negocioprivado.php" autocomplete="off">
    <p class="eyebrow"><?= e($t['eyebrow']) ?></p>
    <h1 class="h-section" style="font-size:32px"><?= e($t['acceso']) ?></h1>
    <p class="small" style="margin-top:10px"><?= e($t['reservada']) ?></p>
    <label for="clave" class="small" style="display:block;margin-top:18px"><?= e($t['clave']) ?></label>
    <div class="c-pass">
      <input id="clave" name="clave" type="password" required autofocus>
      <button type="button" class="c-eye" id="ojo" aria-pressed="false" aria-controls="clave" aria-label="<?= e($t['ver']) ?>" title="<?= e($t['ver']) ?>" data-ver="<?= e($t['ver']) ?>" data-ocultar="<?= e($t['ocultar']) ?>">
        <svg class="on" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
        <svg class="off" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.9 17.9A10.4 10.4 0 0 1 12 19c-7 0-11-7-11-7a19.8 19.8 0 0 1 5.1-5.9M9.9 5.2A9.9 9.9 0 0 1 12 5c7 0 11 7 11 7a19.6 19.6 0 0 1-2.4 3.4M14.1 14.1a3 3 0 1 1-4.2-4.2"/><path d="M1 1l22 22"/></svg>
      </button>
    </div>
    <?php if ($error): ?><p class="c-err"><?= e($error) ?></p><?php endif; ?>
    <button class="btn btn--dark" type="submit"><?= e($t['entrar']) ?></button>
    <p class="small" style="margin-top:18px"><?= e($t['sinclave']) ?></p>
  </form></div>
  <script>
  (function(){var b=document.getElementById('ojo'),i=document.getElementById('clave');if(!b||!i)return;
  b.addEventListener('click',function(){var v=i.type==='password';i.type=v?'text':'password';b.setAttribute('aria-pressed',v?'true':'false');var l=v?b.dataset.ocultar:b.dataset.ver;b.setAttribute('aria-label',l);b.title=l;i.focus();});})();
  </script>
<?php else: ?>
  <section class="c-hero"><div class="wrap">
    <a class="c-out" href="negocioprivado.php?salir=1"><?= e($t['salir']) ?></a>
    <p class="eyebrow"><?= e($t['fecha']) ?></p>
    <h1 class="h-section"><?= e($t['h1']) ?></h1>
    <p class="lead"><?= e($t['lead']) ?></p>
  </div></section>
  <section class="section section--hormigon" style="padding-top:40px"><div class="wrap">
    <div class="c-grid">
    <?php foreach ($F as [$cod, $sector, $tit, $desc, $ind, $busca, $valor]): ?>
      <article class="c-card">
        <span class="c-tag">NV-<?= e($cod) ?> · <?= e($sector) ?> · <?= e($t['pais']) ?></span>
        <h2><?= e($tit) ?></h2>
        <p><?= e($desc) ?></p>
        <div class="c-chips"><?php foreach ($ind as $x): ?><span><?= e($x) ?></span><?php endforeach; ?></div>
        <p class="c-busca"><b><?= e($t['busca']) ?>:</b> <?= e($busca) ?></p>
        <?php [$vEt, $vTx, $vNota] = is_array($valor) ? $valor : [$t['valor'], $valor, $t['nota_valor']]; ?>
        <p class="c-valor<?= $vTx ? '' : ' c-valor--nd' ?>"><b><?= e($vEt) ?>:</b> <?= e($vTx ?: $t['pordefinir']) ?><?php if ($vTx): ?><span><?= e($vNota) ?></span><?php endif; ?></p>
        <p class="c-ref"><?= e($t['interes']) ?> NV-<?= e($cod) ?>.</p>
      </article>
    <?php endforeach; ?>
    <?php foreach (['011', '012'] as $cod): ?>
      <article class="c-card c-soon">
        <span class="c-soon-badge"><?= e($t['pronto']) ?></span>
        <span class="c-tag">NV-<?= e($cod) ?> · <?= e($t['petroleo']) ?> · <?= e($t['pais']) ?></span>
        <h2><?= e($t['pronto_t']) ?></h2>
        <p><?= e($t['pronto_p']) ?></p>
      </article>
    <?php endforeach; ?>
    </div>
    <div class="c-foot small"><?= e($t['foot']) ?></div>
  </div></section>
<?php endif; ?>
</main>
</body>
</html>
