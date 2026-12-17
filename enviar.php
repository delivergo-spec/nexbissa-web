<?php
/* NEXBISSA — recepción de solicitudes de acceso (empresas y oportunidades de negocio).
 *
 * Qué hace: valida los requisitos, filtra spam y envía la solicitud por correo.
 * Qué NO hace: no guarda nada en el servidor, no da acceso automático.
 * Si Zoho Sign está configurado (privado/config-zoho.php), el correo incluye un enlace para aprobar con un clic.
 * El acceso al área privada se concede a mano, tras revisar cada solicitud.
 *
 * CONFIGURAR ANTES DE PUBLICAR:
 *   1. $DESTINO  — buzón que recibe las solicitudes (debe ser del dominio, p. ej. acceso@nexbissa.com).
 *   2. $REMITENTE — dirección del propio dominio creada en Strato (Strato no envía en nombre de otros dominios).
 */

$DESTINO   = 'access@nexbissa.com';    // buzón que recibe las solicitudes
$REMITENTE = 'web@nexbissa.com';       // remitente del propio dominio
$TIEMPO_MINIMO = 4;                    // segundos: un humano no rellena el formulario más rápido
$TIEMPO_MAXIMO = 60 * 60 * 6;          // el formulario caduca a las 6 horas

$PAGINAS = [
  'es' => ['ok' => 'es/gracias.html',     'error' => 'es/acceso.html'],
  'en' => ['ok' => 'en/thanks.html',      'error' => 'en/access.html'],
  'pt' => ['ok' => 'pt-br/obrigado.html', 'error' => 'pt-br/acesso.html'],
];

function volver($ruta, $motivo = '') {
  $q = $motivo !== '' ? '?error=' . rawurlencode($motivo) : '';
  header('Location: ' . $ruta . $q, true, 303);
  exit;
}
function campo($nombre, $max = 200) {
  $v = isset($_POST[$nombre]) && is_string($_POST[$nombre]) ? $_POST[$nombre] : '';
  $v = trim(str_replace(["\r", "\0"], '', $v));
  return function_exists('mb_substr') ? mb_substr($v, 0, $max) : substr($v, 0, $max);
}
function linea($v) { return trim(preg_replace('/[\r\n]+/', ' ', $v)); } // evita inyección de cabeceras
function lista($nombre, $permitidos) {
  $v = isset($_POST[$nombre]) && is_array($_POST[$nombre]) ? $_POST[$nombre] : [];
  return array_values(array_intersect($permitidos, array_map('strval', $v)));
}
function marcado($nombre) { return isset($_POST[$nombre]) && $_POST[$nombre] === '1'; }
function en($v, $permitidos) { return in_array($v, $permitidos, true); }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { volver('index.html'); }

$lang = campo('lang', 4);
if (!isset($PAGINAS[$lang])) { $lang = 'es'; }
$ok = $PAGINAS[$lang]['ok'];
$error = $PAGINAS[$lang]['error'];

// Antispam: campo trampa vacío y tiempo de relleno razonable. Al spam se le responde "ok" sin enviar nada.
if (campo('website') !== '') { volver($ok); }
$ts = (int) campo('ts', 12);
$pasado = time() - $ts;
if ($ts <= 0 || $pasado < $TIEMPO_MINIMO || $pasado > $TIEMPO_MAXIMO) { volver($error, 'tiempo'); }

if ($DESTINO === '' || $REMITENTE === '') { volver($error, 'config'); }

$tipo = campo('tipo', 20);
$datos = [];
$faltan = false;

// Comunes
$nombre  = linea(campo('nombre', 120));
$entidad = linea(campo('entidad', 160));
$pais    = linea(campo('pais', 80));
$email   = linea(campo('email', 160));
$tel     = linea(campo('telefono', 40));
if ($nombre === '' || $entidad === '' || $pais === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) { $faltan = true; }

$sectoresOk = ['energia','infraestructura','tecnologia','logistica','startups','crecimiento','otro'];

if ($tipo === 'empresa') {
  $perfil = campo('perfil', 30);     $capacidad = campo('capacidad', 20);
  $colaboracion = campo('colaboracion', 20); $horizonte = campo('horizonte', 20);
  $experiencia = campo('experiencia', 4);   $cargo = linea(campo('cargo', 120));
  if ($cargo === '') $faltan = true;
  if (!en($perfil, ['grupo','empresa','family-office','operador','otro'])) $faltan = true;
  if (!en($capacidad, ['menos-1m','1-5m','5-25m','25-100m','mas-100m'])) $faltan = true;
  if (!en($colaboracion, ['alianza','distribucion','jv','entrada','operador'])) $faltan = true;
  if (!en($horizonte, ['menos-3m','3-12m','mas-12m'])) $faltan = true;
  if (!en($experiencia, ['si','no'])) $faltan = true;
  foreach (['decl_representacion','decl_no_oferta','decl_verificacion','decl_privacidad'] as $d) { if (!marcado($d)) $faltan = true; }
  if ($faltan) volver($error, 'campos');
  if ($capacidad === 'menos-1m') volver($error, 'capacidad');   // capacidad empresarial mínima: 1 M USD de facturación o volumen anual

  $asunto = 'Solicitud de acceso — EMPRESA — ' . $entidad;
  $datos = [
    'Tipo' => 'Empresa o grupo', 'Nombre' => $nombre, 'Empresa/grupo' => $entidad, 'Cargo' => $cargo,
    'País de la sede' => $pais, 'Correo' => $email, 'Teléfono' => $tel,
    'Tipo de empresa' => $perfil, 'Facturación o volumen anual' => $capacidad,
    'Colaboración buscada' => $colaboracion, 'Plazo de decisión' => $horizonte,
    'Opera fuera de su país' => $experiencia,
    'Sectores' => implode(', ', lista('sectores', $sectoresOk)),
    'Mercados' => implode(', ', lista('mercados', ['brasil','venezuela','otros'])),
    'Declaraciones' => 'representación, no oferta, verificación, privacidad: aceptadas',
  ];

} elseif ($tipo === 'proyecto') {
  $rol = campo('rol', 20);      $sector = campo('sector', 20);   $fase = campo('fase', 20);
  $mercado = campo('mercado', 20); $fuente = campo('fuente_mercado', 20);
  $busca = campo('busca', 20);  $plazo = campo('plazo', 20);
  $descripcion = campo('descripcion', 1200);
  $docs = lista('documentos', ['resumen','presentacion','plan','mercado','financieros','societaria']);
  if (!en($rol, ['promotor','directivo','intermediario'])) $faltan = true;
  if (!en($sector, $sectoresOk)) $faltan = true;
  if (!en($fase, ['idea','piloto','ingresos','crecimiento','industrial'])) $faltan = true;
  if (!en($mercado, ['menos-10m','10-100m','100m-1b','mas-1b'])) $faltan = true;
  if (!en($fuente, ['terceros','propio','estimacion'])) $faltan = true;
  if (!en($busca, ['socio','industrial','distribucion','clientes','expansion'])) $faltan = true;
  if ($plazo !== '' && !en($plazo, ['menos-6m','6-12m','mas-12m'])) $faltan = true;
  if ($descripcion === '') $faltan = true;
  foreach (['decl_veraz','decl_no_oferta','decl_verificacion','decl_privacidad'] as $d) { if (!marcado($d)) $faltan = true; }
  if ($faltan) volver($error, 'campos');
  if ($rol === 'intermediario' && !marcado('mandato')) volver($error, 'mandato');
  if (!array_intersect(['resumen','presentacion'], $docs)) volver($error, 'documentos');

  $prioridad = in_array($mercado, ['100m-1b','mas-1b'], true) ? 'ALTA' : ($mercado === '10-100m' ? 'MEDIA' : 'BAJA');
  $asunto = 'Solicitud de acceso — PROYECTO [' . $prioridad . '] — ' . $entidad;
  $datos = [
    'Tipo' => 'Proyecto', 'Prioridad por mercado' => $prioridad, 'Nombre' => $nombre, 'Empresa/proyecto' => $entidad,
    'País' => $pais, 'Correo' => $email, 'Teléfono' => $tel,
    'Rol' => $rol . ($rol === 'intermediario' ? ' (declara mandato escrito)' : ''),
    'Sector' => $sector, 'Fase' => $fase, 'Mercado potencial' => $mercado, 'Fuente del dato' => $fuente,
    'Busca' => $busca, 'Plazo orientativo' => $plazo !== '' ? $plazo : 'no indicado',
    'Documentación disponible' => implode(', ', $docs),
    'Descripción' => "\n" . $descripcion,
    'Declaraciones' => 'veracidad, no oferta, verificación, privacidad: aceptadas',
  ];

} else {
  volver($error, 'campos');
}

$cuerpo = "Nueva solicitud recibida desde la web (idioma: $lang)\n";
$cuerpo .= "Fecha: " . gmdate('Y-m-d H:i') . " UTC\n";
$cuerpo .= str_repeat('-', 48) . "\n";
foreach ($datos as $k => $v) { $cuerpo .= $k . ': ' . $v . "\n"; }
$cuerpo .= str_repeat('-', 48) . "\n";
// Enlace de aprobación con un clic (solo si la integración con Zoho Sign está configurada).
require_once __DIR__ . '/privado/aprobacion.php';
$base = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
$enlace = nx_enlace_aprobacion($base, ['tipo' => $tipo, 'nombre' => $nombre, 'entidad' => $entidad, 'email' => $email, 'pais' => $pais, 'lang' => $lang]);
if ($enlace !== '') {
  $cuerpo .= "APROBAR Y ENVIAR ACUERDO MARCO NEXBISSA v1.4 (Zoho Sign):\n" . $enlace . "\n";
  $cuerpo .= str_repeat('-', 48) . "\n";
}
$cuerpo .= "Recordatorio: revisar requisitos y verificar identidad; después, firmar el Acuerdo Marco NEXBISSA v1.4\n(registrar quién presenta a quién y qué socios de NEXBISSA intervienen) antes de dar acceso.\n";
$cuerpo .= "Este correo contiene datos personales: no reenviar fuera del equipo y borrar si la solicitud se descarta.\n";

$cabeceras  = 'From: NEXBISSA web <' . linea($REMITENTE) . ">\r\n";
$cabeceras .= 'Reply-To: ' . $email . "\r\n";
$cabeceras .= "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n";
$asuntoCod = '=?UTF-8?B?' . base64_encode(linea($asunto)) . '?=';

$enviado = @mail($DESTINO, $asuntoCod, $cuerpo, $cabeceras, '-f' . linea($REMITENTE));
if (is_file(__DIR__ . '/nexbissa_hoja.php')) { try { require_once __DIR__ . '/nexbissa_hoja.php'; nxb_reenviar_a_hoja($_POST); } catch (Throwable $e) { error_log('NEXBISSA hoja: ' . $e->getMessage()); } } // registra la solicitud en la hoja Expedientes
// Centro de alertas: aviso a la persona encargada (el buzón ya lo ha recibido). Los datos van solo en el correo, no se guardan en la alerta.
try { require_once __DIR__ . '/privado/area/nucleo.php'; nx_alerta('importante', 'solicitudes', $asunto, 'Nueva solicitud desde el formulario de la web (' . $tipo . ', ' . $pais . '). Los datos están en el correo enviado a ' . $DESTINO . '.', ['texto_correo' => $cuerpo, 'excluir' => [$DESTINO], 'enlace' => '/area-privada/admin.php']); } catch (Throwable $e) { error_log('NEXBISSA alerta: ' . $e->getMessage()); }
if (!$enviado) volver($error, 'envio');
// NEXBISSA 07/11/2026 · acuse de recibo al solicitante (no bloquea si falla)
$acuses = [
  'es' => ['NEXBISSA · Hemos recibido su solicitud', "Hola %s:\n\nHemos recibido su solicitud de acceso a NEXBISSA. La revisaremos y le escribiremos a este correo.\n\nRecibir la solicitud no supone aceptarla ni ningún compromiso por ninguna de las partes.\n\nNEXBISSA Global Partners\naccess@nexbissa.com\n"],
  'en' => ['NEXBISSA · We have received your request', "Hello %s,\n\nWe have received your request for access to NEXBISSA. We will review it and write to you at this address.\n\nReceiving the request does not mean it has been accepted, nor does it create any commitment for either party.\n\nNEXBISSA Global Partners\naccess@nexbissa.com\n"],
  'pt' => ['NEXBISSA · Recebemos sua solicitação', "Olá, %s.\n\nRecebemos sua solicitação de acesso à NEXBISSA. Vamos analisá-la e responderemos neste e-mail.\n\nO recebimento da solicitação não significa que ela foi aceita nem cria compromisso para nenhuma das partes.\n\nNEXBISSA Global Partners\naccess@nexbissa.com\n"],
];
$acuse = $acuses[$lang] ?? $acuses['es'];
$cabAcuse = 'From: NEXBISSA <' . linea($REMITENTE) . ">\r\nReply-To: " . linea($DESTINO) . "\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n";
@mail($email, '=?UTF-8?B?' . base64_encode($acuse[0]) . '?=', sprintf($acuse[1], $nombre), $cabAcuse, '-f' . linea($REMITENTE));
volver($ok);
