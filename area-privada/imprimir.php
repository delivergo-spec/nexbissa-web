<?php
/* NEXBISSA — impresos para el trabajo en papel y en persona. Se abren en una pestaña y se imprimen o se guardan en PDF.
 *   doc=alta      formulario de alta (titular o partner), en blanco o relleno con una solicitud (sid). ES · PT · EN
 *   doc=anonima   ficha anónima para que el titular la apruebe y firme. ES · PT · EN
 *   doc=entrega   acuse de entrega y recepción de documentos en papel. ES · PT · EN
 *   doc=visita    hoja de visita interna del expediente (solo equipo). ES
 * Acceso: administración y equipo; los impresos de un expediente, solo quien tiene acceso completo a él. */
require_once __DIR__ . '/../privado/area/nucleo.php';
$EMB = !empty($GLOBALS['NX_EMBED']); // dentro de firma.php: sin barra de idiomas
$u = nx_exigir();
$a = nx_area();
$admin = nx_es_admin($u);
$miCod = $admin ? '' : nx_codigo_de($u, $a);
if (!$admin && !$miCod) { http_response_code(403); exit('Sin acceso.'); }
$doc = $_GET['doc'] ?? 'alta';
$id = (string) ($_GET['id'] ?? '');
$p = $a['proyectos'][$id] ?? null;
if (in_array($doc, ['anonima', 'entrega', 'visita', 'autorizacion'], true)) {
  if (!$p || (!$admin && (nx_proyectos_equipo($u, $a)[$id] ?? '') !== 'completo')) { http_response_code(403); exit('Sin acceso a este expediente.'); }
}
$sol = null;
if ($doc === 'alta' && !empty($_GET['sid'])) {
  $sol = $a['solicitudes'][(string) $_GET['sid']] ?? null;
  if (!$sol || (!$admin && (($sol['presencial']['por'] ?? '') !== $u))) { http_response_code(403); exit('Sin acceso a esta solicitud.'); }
}
$puerta = $sol ? $sol['puerta'] : ((($_GET['puerta'] ?? '') === 'valorar') ? 'valorar' : 'presentar');
$langP = 'es'; if ($p) foreach ($a['usuarios'] as $x) if (in_array($id, $x['proyectos'] ?? [], true)) { $langP = $x['lang'] ?? 'es'; break; }
$lang = in_array($_GET['lang'] ?? '', ['es', 'en', 'pt'], true) ? $_GET['lang'] : ($sol['lang'] ?? $langP);
if ($doc === 'visita') $lang = 'es';
nx_lang($lang);

$L = [
 'es' => ['ent' => 'GO2RING, S.L. · NIF B09664772 · Calle Nieremberg 18, 4.º G, 28002 Madrid (España) · access@nexbissa.com', 'uso' => 'Para uso de NEXBISSA',
  'alta_p' => 'Formulario de alta · Presentar un proyecto', 'alta_v' => 'Formulario de alta · Valorar proyectos',
  'alta_intro' => 'Rellene este formulario con letra clara. Entregarlo no supone la aceptación del proyecto ni ningún compromiso: NEXBISSA lo revisará y le responderá por el medio que indique.',
  'persona' => 'Datos de contacto', 'nombre' => 'Nombre', 'apellidos' => 'Apellidos', 'cargo' => 'Cargo', 'email' => 'Correo electrónico (si tiene)', 'tel' => 'Teléfono o WhatsApp',
  'entidad' => 'Empresa o entidad', 'pais_ent' => 'País de la entidad', 'web' => 'Web', 'perfil' => 'Usted es', 'proyecto' => 'El proyecto', 'sector' => 'Sector', 'pais_p' => 'País del proyecto',
  'tamano' => 'Tamaño aproximado', 'busca' => 'Qué busca', 'desc' => 'Descripción breve (sin información confidencial)', 'mandato' => 'Si es intermediario: ¿tiene mandato escrito del titular?', 'si' => 'Sí', 'no' => 'No',
  'sectores' => 'Sectores de interés', 'partic' => 'Forma de participación', 'paises' => 'Países de interés', 'decl' => 'Declaraciones',
  'acceso' => 'Comunicación', 'acceso_si' => 'Quiero acceder a la plataforma de NEXBISSA con mi correo.', 'acceso_no' => 'Prefiero que me contacten por:',
  'privacidad' => 'Protección de datos', 'priv' => 'Responsable: GO2RING, S.L. (NIF B09664772), que opera con la marca NEXBISSA. Finalidad: gestionar su registro, valorar su proyecto o su interés y mantener la relación comercial. Base: su solicitud y su consentimiento. No cedemos sus datos a terceros salvo obligación legal o con su autorización para presentarle a otras partes. Puede ejercer sus derechos de acceso, rectificación, supresión, oposición, limitación y portabilidad escribiendo a access@nexbissa.com. Más información: nexbissa.com/es/privacidad.html',
  'consiento' => 'He leído esta información y acepto el tratamiento de mis datos para gestionar mi registro.',
  'firma' => 'Firma', 'lugar' => 'Lugar y fecha', 'nomfirma' => 'Nombre de quien firma',
  'r_codigo' => 'Código de quien lo trae', 'r_recibe' => 'Recibido por', 'r_fecha' => 'Fecha de recepción', 'r_original' => 'Original guardado en', 'r_sol' => 'Solicitud',
  'anon' => 'Aprobación de la ficha anónima', 'anon_intro' => 'Este es el texto que NEXBISSA mostrará, sin su nombre ni el de su empresa, a usuarios registrados y aprobados.',
  'titulo' => 'Título', 'resumen' => 'Resumen', 'fase' => 'Fase', 'expediente' => 'Expediente', 'huella' => 'Huella del texto',
  'anon_decl' => 'Apruebo este texto. Sé que nadie conocerá mi identidad ni la de mi empresa hasta que yo acepte cada solicitud de Alta, y que si el texto cambia me pedirán una nueva aprobación.',
  'ent_t' => 'Acuse de entrega y recepción de documentos', 'ent_intro' => 'La persona del equipo recibe los documentos siguientes para entregarlos a NEXBISSA, que los registra en su sistema de firma electrónica y guarda el original o la copia en el lugar indicado. La entrega no supone ningún compromiso más allá de lo que digan los documentos firmados.',
  'doc' => 'Documento', 'version' => 'Versión', 'paginas' => 'Páginas', 'orig_copia' => 'Original o copia', 'obs' => 'Observaciones', 'entrega' => 'Entrega', 'recibe' => 'Recibe (equipo NEXBISSA)', 'copia' => 'Cada parte se queda con una copia de este acuse.',
  'imprimir' => 'Imprimir o guardar en PDF'],
 'pt' => ['ent' => 'GO2RING, S.L. · NIF B09664772 · Calle Nieremberg 18, 4.º G, 28002 Madri (Espanha) · access@nexbissa.com', 'uso' => 'Para uso da NEXBISSA',
  'alta_p' => 'Formulário de cadastro · Apresentar um projeto', 'alta_v' => 'Formulário de cadastro · Avaliar projetos',
  'alta_intro' => 'Preencha este formulário com letra legível. Entregá-lo não significa a aceitação do projeto nem qualquer compromisso: a NEXBISSA vai analisá-lo e responder pelo meio que indicar.',
  'persona' => 'Dados de contato', 'nombre' => 'Nome', 'apellidos' => 'Sobrenome', 'cargo' => 'Cargo', 'email' => 'E-mail (se tiver)', 'tel' => 'Telefone ou WhatsApp',
  'entidad' => 'Empresa ou entidade', 'pais_ent' => 'País da entidade', 'web' => 'Site', 'perfil' => 'Você é', 'proyecto' => 'O projeto', 'sector' => 'Setor', 'pais_p' => 'País do projeto',
  'tamano' => 'Tamanho aproximado', 'busca' => 'O que busca', 'desc' => 'Descrição breve (sem informações confidenciais)', 'mandato' => 'Se for intermediário: tem mandato escrito do titular?', 'si' => 'Sim', 'no' => 'Não',
  'sectores' => 'Setores de interesse', 'partic' => 'Forma de participação', 'paises' => 'Países de interesse', 'decl' => 'Declarações',
  'acceso' => 'Comunicação', 'acceso_si' => 'Quero acessar a plataforma da NEXBISSA com meu e-mail.', 'acceso_no' => 'Prefiro ser contatado por:',
  'privacidad' => 'Proteção de dados', 'priv' => 'Controlador: GO2RING, S.L. (NIF B09664772), que opera com a marca NEXBISSA. Finalidade: gerenciar seu cadastro, avaliar seu projeto ou seu interesse e manter a relação comercial. Base: sua solicitação e seu consentimento. Não compartilhamos seus dados com terceiros, salvo obrigação legal ou com sua autorização para apresentá-lo a outras partes. Você pode exercer seus direitos de acesso, retificação, eliminação, oposição, limitação e portabilidade escrevendo para access@nexbissa.com. Mais informações: nexbissa.com/pt-br/privacidade.html',
  'consiento' => 'Li estas informações e autorizo o tratamento dos meus dados para gerenciar meu cadastro.',
  'firma' => 'Assinatura', 'lugar' => 'Local e data', 'nomfirma' => 'Nome de quem assina',
  'r_codigo' => 'Código de quem o indicou', 'r_recibe' => 'Recebido por', 'r_fecha' => 'Data de recebimento', 'r_original' => 'Original guardado em', 'r_sol' => 'Solicitação',
  'anon' => 'Aprovação da ficha anônima', 'anon_intro' => 'Este é o texto que a NEXBISSA mostrará, sem o seu nome nem o da sua empresa, a usuários cadastrados e aprovados.',
  'titulo' => 'Título', 'resumen' => 'Resumo', 'fase' => 'Fase', 'expediente' => 'Processo', 'huella' => 'Código do texto',
  'anon_decl' => 'Aprovo este texto. Sei que ninguém conhecerá minha identidade nem a da minha empresa até que eu aceite cada solicitação de Alta, e que, se o texto mudar, pedirão uma nova aprovação.',
  'ent_t' => 'Comprovante de entrega e recebimento de documentos', 'ent_intro' => 'A pessoa da equipe recebe os documentos abaixo para entregá-los à NEXBISSA, que os registra no seu sistema de assinatura eletrônica e guarda o original ou a cópia no local indicado. A entrega não implica nenhum compromisso além do que dizem os documentos assinados.',
  'doc' => 'Documento', 'version' => 'Versão', 'paginas' => 'Páginas', 'orig_copia' => 'Original ou cópia', 'obs' => 'Observações', 'entrega' => 'Entrega', 'recibe' => 'Recebe (equipe NEXBISSA)', 'copia' => 'Cada parte fica com uma cópia deste comprovante.',
  'imprimir' => 'Imprimir ou salvar em PDF'],
 'en' => ['ent' => 'GO2RING, S.L. · Tax ID B09664772 · Calle Nieremberg 18, 4.º G, 28002 Madrid (Spain) · access@nexbissa.com', 'uso' => 'For NEXBISSA use',
  'alta_p' => 'Registration form · Submit a project', 'alta_v' => 'Registration form · Review projects',
  'alta_intro' => 'Please fill in this form clearly. Handing it in does not mean the project is accepted or create any commitment: NEXBISSA will review it and reply through the channel you indicate.',
  'persona' => 'Contact details', 'nombre' => 'First name', 'apellidos' => 'Last name', 'cargo' => 'Position', 'email' => 'Email (if any)', 'tel' => 'Phone or WhatsApp',
  'entidad' => 'Company or entity', 'pais_ent' => 'Country of the entity', 'web' => 'Website', 'perfil' => 'You are', 'proyecto' => 'The project', 'sector' => 'Sector', 'pais_p' => 'Country of the project',
  'tamano' => 'Approximate size', 'busca' => 'What you are looking for', 'desc' => 'Short description (no confidential information)', 'mandato' => 'If you are an intermediary: do you hold the owner\'s written mandate?', 'si' => 'Yes', 'no' => 'No',
  'sectores' => 'Sectors of interest', 'partic' => 'Form of participation', 'paises' => 'Countries of interest', 'decl' => 'Statements',
  'acceso' => 'Communication', 'acceso_si' => 'I want to access the NEXBISSA platform with my email.', 'acceso_no' => 'I prefer to be contacted by:',
  'privacidad' => 'Data protection', 'priv' => 'Controller: GO2RING, S.L. (Tax ID B09664772), operating under the NEXBISSA brand. Purpose: to handle your registration, review your project or interest and maintain the business relationship. Legal basis: your request and your consent. We do not share your data with third parties except where required by law or with your authorisation to introduce you to other parties. You may exercise your rights of access, rectification, erasure, objection, restriction and portability by writing to access@nexbissa.com. More information: nexbissa.com/en/privacy.html',
  'consiento' => 'I have read this information and agree to the processing of my data to handle my registration.',
  'firma' => 'Signature', 'lugar' => 'Place and date', 'nomfirma' => 'Name of signatory',
  'r_codigo' => 'Referrer code', 'r_recibe' => 'Received by', 'r_fecha' => 'Date received', 'r_original' => 'Original kept at', 'r_sol' => 'Request',
  'anon' => 'Approval of the anonymous profile', 'anon_intro' => 'This is the text NEXBISSA will show, without your name or your company\'s, to registered and approved users.',
  'titulo' => 'Title', 'resumen' => 'Summary', 'fase' => 'Stage', 'expediente' => 'File', 'huella' => 'Text fingerprint',
  'anon_decl' => 'I approve this text. I understand that no one will know my identity or my company\'s until I accept each Admission request, and that if the text changes I will be asked to approve it again.',
  'ent_t' => 'Receipt for documents handed over', 'ent_intro' => 'The team member receives the documents below to hand them to NEXBISSA, which records them in its electronic signature system and keeps the original or copy at the place indicated. Handing them over creates no commitment beyond what the signed documents say.',
  'doc' => 'Document', 'version' => 'Version', 'paginas' => 'Pages', 'orig_copia' => 'Original or copy', 'obs' => 'Notes', 'entrega' => 'Handed over by', 'recibe' => 'Received by (NEXBISSA team)', 'copia' => 'Each party keeps a copy of this receipt.',
  'imprimir' => 'Print or save as PDF'],
][$lang];
$d = $sol['datos'] ?? [];
$val = function ($k) use ($d) { $x = $d[$k] ?? ''; return is_array($x) ? '' : (string) $x; };
$linea = function ($label, $valor = '', $ancho = '') { return '<div class="pr-f' . ($ancho ? ' pr-f--' . $ancho : '') . '"><span>' . e($label) . '</span><b>' . ($valor !== '' ? e($valor) : '&nbsp;') . '</b></div>'; };
$cajas = function ($ops, $marcadas = []) { $h = '<div class="pr-cajas">'; foreach ($ops as $k => $l) $h .= '<span><i>' . (in_array($k, (array) $marcadas, true) ? '✕' : '') . '</i>' . e($l) . '</span>'; return $h . '</div>'; };
$firma = function ($quien = '') use ($L) { return '<div class="pr-firma"><div><span>' . e($L['firma']) . ($quien ? ' · ' . e($quien) : '') . '</span></div><div><span>' . e($L['nomfirma']) . '</span></div><div><span>' . e($L['lugar']) . '</span></div></div>'; };
$titulos = ['alta' => $puerta === 'presentar' ? $L['alta_p'] : $L['alta_v'], 'anonima' => $L['anon'], 'entrega' => $L['ent_t'], 'visita' => 'Hoja de visita', 'autorizacion' => nx_aut_textos($lang)['t']];
nx_cabeceras();
?><!doctype html><html lang="<?= e(['es' => 'es', 'en' => 'en', 'pt' => 'pt-BR'][$lang]) ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title><?= e($titulos[$doc] ?? 'NEXBISSA') ?> — NEXBISSA</title><script src="firma.js?v=20261115a" defer></script>
<style>
:root { --tx: #14202E; --gr: #4A5868; --ln: #9AA7B5; --az: #0E2A47; }
* { box-sizing: border-box; }
body { margin: 0; background: #E9EDF2; color: var(--tx); font: 13px/1.45 Arial, Helvetica, sans-serif; }
.pr-bar { position: sticky; top: 0; background: var(--az); color: #fff; padding: 10px 16px; display: flex; gap: 12px; align-items: center; flex-wrap: wrap; }
.pr-bar button { font: inherit; font-weight: 700; padding: 8px 14px; border: 0; background: #fff; color: var(--az); cursor: pointer; }
.pr-bar a { color: #C9D6E5; }
.pr-page { width: 210mm; max-width: 100%; min-height: 297mm; margin: 16px auto; background: #fff; padding: 16mm 16mm 14mm; }
.pr-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; border-bottom: 2px solid var(--az); padding-bottom: 8px; margin-bottom: 14px; }
.pr-brand { display: flex; align-items: center; gap: 8px; font-weight: 700; letter-spacing: .12em; color: var(--az); font-size: 15px; }
.pr-ent { font-size: 9.5px; color: var(--gr); text-align: right; max-width: 105mm; }
h1 { font-size: 18px; margin: 0 0 6px; color: var(--az); }
h2 { font-size: 11px; letter-spacing: .14em; text-transform: uppercase; color: var(--az); margin: 16px 0 6px; border-bottom: 1px solid var(--ln); padding-bottom: 3px; }
p { margin: 0 0 8px; }
.pr-small { font-size: 10.5px; color: var(--gr); }
.pr-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 14px; }
.pr-f { display: flex; flex-direction: column; }
.pr-f--full { grid-column: 1 / -1; }
.pr-f span { font-size: 9.5px; color: var(--gr); text-transform: uppercase; letter-spacing: .06em; }
.pr-f b { font-weight: 400; min-height: 22px; border-bottom: 1px solid var(--ln); padding: 3px 0 2px; }
.pr-lines div { height: 22px; border-bottom: 1px solid var(--ln); }
.pr-cajas { display: flex; flex-wrap: wrap; gap: 4px 14px; margin: 2px 0 6px; }
.pr-cajas span { display: inline-flex; align-items: center; gap: 6px; }
.pr-cajas i { display: inline-flex; width: 13px; height: 13px; border: 1.2px solid var(--tx); font-style: normal; font-size: 10px; align-items: center; justify-content: center; }
.pr-decl { display: flex; gap: 8px; margin-bottom: 6px; }
.pr-decl i { flex: 0 0 13px; height: 13px; border: 1.2px solid var(--tx); margin-top: 2px; }
.pr-firma { display: grid; grid-template-columns: 1.3fr 1fr 1fr; gap: 14px; margin-top: 22px; }
.pr-firma div { border-top: 1px solid var(--tx); padding-top: 4px; height: 56px; display: flex; align-items: flex-end; }
.pr-firma div { align-items: flex-start; }
.pr-firma span { font-size: 9.5px; color: var(--gr); text-transform: uppercase; letter-spacing: .06em; }
.pr-uso { margin-top: 18px; border: 1px dashed var(--gr); padding: 8px 10px; }
.pr-uso p { font-size: 9.5px; text-transform: uppercase; letter-spacing: .1em; color: var(--gr); margin-bottom: 4px; }
table { width: 100%; border-collapse: collapse; }
th, td { border: 1px solid var(--ln); padding: 5px 6px; text-align: left; vertical-align: top; }
th { font-size: 9.5px; text-transform: uppercase; letter-spacing: .06em; color: var(--gr); background: #F3F5F8; }
td.pr-vac { height: 28px; }
.pr-box { border: 1px solid var(--ln); padding: 10px 12px; margin-bottom: 8px; }
.pr-box b { color: var(--az); }
.pr-chk li { list-style: none; position: relative; padding-left: 20px; margin-bottom: 4px; }
.pr-chk li::before { content: ""; position: absolute; left: 0; top: 2px; width: 11px; height: 11px; border: 1.2px solid var(--tx); }
.pr-chk { padding: 0; margin: 0; }
.pr-pie { margin-top: 14px; font-size: 9px; color: var(--gr); border-top: 1px solid var(--ln); padding-top: 4px; display: flex; justify-content: space-between; }
@page { size: A4; margin: 0; }
@media print { body { background: #fff; } .pr-bar { display: none; } .pr-page { margin: 0; width: auto; min-height: 0; padding: 14mm 15mm 12mm; } h2 { break-after: avoid; } .pr-firma, .pr-uso, tr { break-inside: avoid; } }
@media (max-width: 800px) { .pr-page { padding: 18px; min-height: 0; } .pr-grid { grid-template-columns: 1fr; } .pr-firma { grid-template-columns: 1fr; } }
</style></head><body>
<div class="pr-bar"><button type="button" data-imprimir><?= e($L['imprimir']) ?></button>
<?php if ($doc !== 'visita' && !$EMB): foreach (['es' => 'ES', 'pt' => 'PT', 'en' => 'EN'] as $k => $v): $q = $_GET; $q['lang'] = $k; ?><a href="?<?= e(http_build_query($q)) ?>"<?= $k === $lang ? ' aria-current="page" style="color:#fff;font-weight:700"' : '' ?>><?= $v ?></a><?php endforeach; endif; ?>
<span style="opacity:.75;font-size:12px"><?= $EMB ? 'Lea el documento y firme abajo.' : 'Imprima a doble cara si es posible. Entregue siempre una copia a la persona.' ?></span></div>
<div class="pr-page">
<div class="pr-head"><div class="pr-brand"><svg width="22" height="22" viewBox="0 0 100 100" aria-hidden="true"><polygon points="18,82 31,82 43,18 30,18" fill="#0E2A47"/><polygon points="30,18 44,18 66,82 52,82" fill="#0E2A47"/><polygon points="56,82 69,82 81,18 68,18" fill="#4A86C5"/></svg>NEXBISSA</div><div class="pr-ent"><?= e($doc === 'autorizacion' && ($p['modelo'] ?? '') === '2' ? 'GO2RING, C.A. · RIF J-50293723-4 · Caracas (Venezuela) · access@nexbissa.com' : $L['ent']) ?></div></div>
<?php if ($doc === 'alta'): ?>
<h1><?= e($titulos['alta']) ?></h1>
<p class="pr-small"><?= e($L['alta_intro']) ?></p>
<h2><?= e($L['persona']) ?></h2>
<div class="pr-grid"><?= $linea($L['nombre'], $val('nombre')) ?><?= $linea($L['apellidos'], $val('apellidos')) ?><?= $linea($L['cargo'], $val('cargo')) ?><?= $linea($L['tel'], $val('telefono')) ?><?= $linea($L['email'], nx_sin_correo($val('email')) ? '' : $val('email'), 'full') ?></div>
<h2><?= e($L['entidad']) ?></h2>
<div class="pr-grid"><?= $linea($L['entidad'], $val('entidad')) ?><?= $linea($L['pais_ent'], $val('pais_entidad')) ?><?= $linea($L['web'], $val('web'), 'full') ?></div>
<p class="pr-small" style="margin-top:8px"><?= e($L['perfil']) ?></p>
<?php $perf = $puerta === 'presentar' ? ['promotor', 'empresa', 'intermediario'] : ['inversor_profesional', 'family_office', 'fondo', 'banco', 'empresa_partner', 'operador']; ?>
<?= $cajas(array_intersect_key(t('perfiles'), array_flip($perf)), [$val('perfil')]) ?>
<?php if ($puerta === 'presentar'): ?>
<h2><?= e($L['proyecto']) ?></h2>
<p class="pr-small"><?= e($L['sector']) ?></p><?= $cajas(array_map('nx_sector', array_combine(array_keys(NX_SECTORES), array_keys(NX_SECTORES))), [$val('sector')]) ?>
<div class="pr-grid"><?= $linea($L['pais_p'], $val('pais_proyecto'), 'full') ?></div>
<p class="pr-small" style="margin-top:6px"><?= e($L['tamano']) ?></p><?= $cajas(t('rangos'), [$val('rango')]) ?>
<p class="pr-small"><?= e($L['busca']) ?></p><?= $cajas(t('participaciones'), $d['busca'] ?? []) ?>
<p class="pr-small"><?= e($L['mandato']) ?></p><?= $cajas(['si' => $L['si'], 'no' => $L['no']], [$val('mandato')]) ?>
<p class="pr-small"><?= e($L['desc']) ?></p>
<?php if ($val('descripcion') !== ''): ?><div class="pr-box"><?= nl2br(e($val('descripcion'))) ?></div><?php else: ?><div class="pr-lines"><div></div><div></div><div></div><div></div></div><?php endif; ?>
<?php $decl = ['decl_titular', 'decl_no_confidencial']; else: ?>
<h2><?= e($L['sectores']) ?></h2><?= $cajas(array_map('nx_sector', array_combine(array_keys(NX_SECTORES), array_keys(NX_SECTORES))), $d['sectores'] ?? []) ?>
<p class="pr-small"><?= e($L['partic']) ?></p><?= $cajas(t('participaciones'), $d['participaciones'] ?? []) ?>
<p class="pr-small"><?= e($L['tamano']) ?></p><?= $cajas(t('rangos'), $d['rangos'] ?? []) ?>
<div class="pr-grid"><?= $linea($L['paises'], $val('paises'), 'full') ?></div>
<?php $decl = ['decl_profesional', 'decl_no_financiero']; endif; ?>
<?php if (!$EMB): ?>
<h2><?= e($L['decl']) ?></h2>
<?php foreach ($decl as $k): ?><div class="pr-decl"><i></i><span><?= e(t($k)) ?></span></div><?php endforeach; ?>
<h2><?= e($L['acceso']) ?></h2>
<div class="pr-decl"><i></i><span><?= e($L['acceso_si']) ?></span></div>
<div class="pr-decl"><i></i><span><?= e($L['acceso_no']) ?> ______________________________________________</span></div>
<?php endif; ?>
<h2><?= e($L['privacidad']) ?></h2>
<p class="pr-small"><?= e($L['priv']) ?></p>
<?php if (!$EMB): ?><div class="pr-decl"><i></i><span><?= e($L['consiento']) ?></span></div>
<?= $firma() ?>
<div class="pr-uso"><p><?= e($L['uso']) ?></p><div class="pr-grid"><?= $linea($L['r_sol'], $sol ? (string) $_GET['sid'] : '') ?><?= $linea($L['r_codigo'], $val('originador')) ?><?= $linea($L['r_recibe']) ?><?= $linea($L['r_fecha'], $sol['presencial']['fecha'] ?? '' ? nx_fecha($sol['presencial']['fecha']) : '') ?><?= $linea($L['r_original'], $sol['presencial']['original'] ?? '', 'full') ?></div></div>
<?php endif; ?>

<?php elseif ($doc === 'anonima'): $busca = array_map(function ($k) { return t('participaciones')[$k] ?? $k; }, $p['busca'] ?? []); ?>
<h1><?= e($L['anon']) ?></h1>
<p class="pr-small"><?= e($L['expediente']) ?>: <b><?= e($id) ?></b> · <?= e($L['huella']) ?>: <b><?= e(strtoupper(substr(nx_hash_anonimo($p), 0, 8))) ?></b></p>
<p><?= e($L['anon_intro']) ?></p>
<table><tbody>
<tr><th style="width:28%"><?= e($L['titulo']) ?></th><td><b><?= e($p['titulo_anonimo'] ?? '') ?></b></td></tr>
<tr><th><?= e($L['sector']) ?></th><td><?= e(nx_sector($p['sector'] ?? 'OTROS')) ?> · <?= e($p['pais'] ?? '') ?></td></tr>
<tr><th><?= e($L['resumen']) ?></th><td><?= nl2br(e($p['resumen_anonimo'] ?? '')) ?></td></tr>
<tr><th><?= e($L['tamano']) ?></th><td><?= e(t('rangos')[$p['rango'] ?? ''] ?? '—') ?></td></tr>
<tr><th><?= e($L['busca']) ?></th><td><?= e(implode(' · ', $busca) ?: '—') ?></td></tr>
<tr><th><?= e($L['fase']) ?></th><td><?= e(t('fases_esc')[$p['fase_escaparate'] ?? ''] ?? '—') ?></td></tr>
</tbody></table>
<p class="pr-small" style="margin-top:8px"><?= e(t('aviso_ficha')) ?></p>
<?php if ($EMB): ?><p style="margin-top:14px"><b><?= e($L['anon_decl']) ?></b></p><?php else: ?><div class="pr-decl" style="margin-top:14px"><i></i><span><b><?= e($L['anon_decl']) ?></b></span></div>
<?= $firma() ?><?php endif; ?>

<?php elseif ($doc === 'autorizacion'): $AT = nx_aut_textos($lang, $p['modelo'] ?? ''); $AV = $GLOBALS['NX_AUT'] ?? []; $ex = 'no'; ?>
<h1><?= e($AT['t']) ?></h1>
<p class="pr-small"><?= e($L['expediente']) ?>: <b><?= e($id) ?></b> · <?= e($AT['meta']) ?></p>
<table><tbody>
<?php foreach ($AT['campos'] as $k => $lab): if ($k === 'exclusiva') continue; ?><tr><th style="width:34%"><?= e($lab) ?></th><td><?= ($AV[$k] ?? '') !== '' ? e($AV[$k]) : '&nbsp;' ?></td></tr><?php endforeach; ?>
<tr><th><?= e($AT['campos']['exclusiva']) ?></th><td><?= e($AT['excl'][$ex]) ?></td></tr>
</tbody></table>
<?php foreach ($AT['cl'] as $h => $tx): $tx = str_replace(['%EXCL%', '%CL2%'], [$AT['excl_txt'][$ex], $AT['cl2_' . $ex]], $tx); ?><p><b><?= e($h) ?></b> <?= e($tx) ?></p><?php endforeach; ?>
<?php if (!$EMB): ?><div class="pr-firma" style="grid-template-columns:1fr 1fr"><div><span><?= e($AT['tit']) ?> · <?= e($L['firma']) ?> · <?= e($L['nomfirma']) ?></span></div><div><span><?= e($AT['nexb']) ?> · <?= e($L['firma']) ?></span></div></div>
<div class="pr-grid" style="margin-top:6px"><?= $linea($L['lugar']) ?></div><?php endif; ?>

<?php elseif ($doc === 'entrega'): ?>
<h1><?= e($L['ent_t']) ?></h1>
<p class="pr-small"><?= e($L['expediente']) ?>: <b><?= e($id) ?></b></p>
<p><?= e($L['ent_intro']) ?></p>
<table><thead><tr><th style="width:34%"><?= e($L['doc']) ?></th><th><?= e($L['version']) ?></th><th><?= e($L['paginas']) ?></th><th><?= e($L['orig_copia']) ?></th><th style="width:28%"><?= e($L['obs']) ?></th></tr></thead><tbody>
<?php $FIL = $GLOBALS['NX_FILAS'] ?? []; foreach ($FIL as $fl): ?><tr><td><?= e($fl[0]) ?></td><td><?= e($fl[1]) ?></td><td><?= e($fl[2]) ?></td><td><?= e($fl[3]) ?></td><td><?= e($fl[4]) ?></td></tr><?php endforeach; ?>
<?php if (!$FIL) for ($i = 0; $i < 8; $i++): ?><tr><td class="pr-vac"></td><td></td><td></td><td></td><td></td></tr><?php endfor; ?>
</tbody></table>
<?php if (!$EMB): ?><div class="pr-firma" style="grid-template-columns:1fr 1fr"><div><span><?= e($L['entrega']) ?> · <?= e($L['firma']) ?> · <?= e($L['nomfirma']) ?></span></div><div><span><?= e($L['recibe']) ?> · <?= e($L['firma']) ?> · <?= e($L['nomfirma']) ?></span></div></div>
<div class="pr-grid" style="margin-top:6px"><?= $linea($L['lugar']) ?><?= $linea($L['r_original']) ?></div><?php endif; ?>
<p class="pr-small" style="margin-top:10px"><?= e($L['copia']) ?></p>

<?php elseif ($doc === 'visita'):
  $tit = null; foreach ($a['usuarios'] as $em => $us) if (in_array($id, $us['proyectos'] ?? [], true) && in_array('promotor', $us['roles'] ?? [], true)) { $tit = $us + ['email' => $em]; break; }
  $en = nx_etapa_nexbissa($p); $f = nx_docs_firmados($p);
  $sig = ['REGISTRADO' => 'Acuerdo Marco (2 copias)', 'MARCO' => 'Ficha de encargo, Anexo A (2 copias)', 'FILTRO' => 'Nada que firmar: el comité revisa el proyecto', 'PROYECTO' => 'Ficha anónima para que la apruebe y firme', 'ESCAPARATE' => 'Solicitud de Alta (Acta parte 1) si hay un interesado', 'DESCARTADO' => '—'][$en] ?? '';
  $tareas = array_filter($p['tareas'] ?? [], function ($t) { return empty($t['hecha']); }); ?>
<h1>Hoja de visita · <?= e($id) ?></h1>
<p class="pr-small">Uso interno del equipo. No la deje en manos del cliente: contiene el estado del expediente.</p>
<div class="pr-grid">
<?= $linea('Proyecto', $p['nombre'] ?? '') ?><?= $linea('Titular', ($tit['nombre'] ?? '') . ' · ' . ($p['promotor'] ?? '')) ?>
<?= $linea('Contacto', $tit ? ((nx_sin_correo($tit['email']) ? 'sin correo' : $tit['email']) . (!empty($tit['telefono']) ? ' · ' . $tit['telefono'] : '')) : '') ?><?= $linea('Canal preferido', NX_CANALES[$tit['canal'] ?? ($p['canal'] ?? 'web')] ?? '') ?>
<?= $linea('Situación', t('rec')[$en][0] ?? $en) ?><?= $linea('Originador', (nx_originador($p['originador'] ?? '', $a) ?: [])['nombre'] ?? '—') ?>
</div>
<h2>Qué llevar y qué firmar en esta visita</h2>
<div class="pr-box"><b>Siguiente documento:</b> <?= e($sig) ?>. Pídalo a administración, en la versión vigente.</div>
<ul class="pr-chk">
<li>Comprobar la identidad de quien firma y que tiene facultades para firmar por su empresa (copia de poderes si firma por otro).</li>
<li>Firma en el bloque final y rúbrica en cada página; anexos firmados también. Sin tachones; si cambia algo del texto, anotarlo.</li>
<li>Sin papel: si lleva tablet o móvil con conexión, el alta, la aprobación de la ficha anónima y el acuse se pueden firmar en pantalla. Los contratos, por firma electrónica en el móvil de la persona (si tiene correo) o en papel.</li>
<li>Dejar a la persona una copia firmada o una foto de lo firmado.</li>
<li>Rellenar y firmar el acuse de entrega con lo que se lleva.</li>
<li>Escanear o fotografiar todas las páginas y registrar el documento en la plataforma el mismo día, subiendo el escaneo (Seguimiento interno → «Registrar un documento recibido en papel»).</li>
<li>Guardar el original donde se indicó; administración lo valida y lo registra con el OP2 en 5 días hábiles.</li>
<li>No hablar de rentabilidades ni garantías; no dar datos de otras partes.</li>
</ul>
<h2>Documentos del expediente</h2>
<table><thead><tr><th>Documento</th><th>Estado</th><th>Forma</th><th>Original</th><th>OP2</th></tr></thead><tbody>
<?php foreach ($p['documentos'] ?? [] as $dd): ?><tr><td><?= e($dd['titulo']) ?></td><td><?= e($dd['estado']) ?><?= $dd['fecha'] ? ' · ' . e(nx_fecha($dd['fecha'])) : '' ?></td><td><?= e(NX_FORMAS[$dd['forma'] ?? 'zoho'] ?? '') ?></td><td><?= e($dd['original'] ?? '') ?></td><td><?= nx_es_fisico($dd) ? (empty($dd['op2']) ? 'pendiente' : 'sí') : '—' ?></td></tr><?php endforeach; ?>
</tbody></table>
<?php if ($tareas): ?><h2>Tareas pendientes</h2><ul class="pr-chk"><?php foreach ($tareas as $t): ?><li><?= e($t['texto']) ?><?= $t['fecha'] ? ' · ' . e(nx_fecha($t['fecha'])) : '' ?></li><?php endforeach; ?></ul><?php endif; ?>
<h2>Notas de la visita</h2>
<div class="pr-grid"><?= $linea('Fecha y lugar') ?><?= $linea('Asistentes') ?></div>
<div class="pr-lines"><div></div><div></div><div></div><div></div><div></div><div></div></div>
<?php endif; ?>
<div class="pr-pie"><span>NEXBISSA · <?= e($titulos[$doc] ?? '') ?><?= $id ? ' · ' . e($id) : '' ?></span><span><?= e(date('d/m/Y')) ?></span></div>
</div>
</body></html>
