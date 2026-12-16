<?php
/**
 * NEXBISSA Suministro y comercio — recepción del formulario de cotización / oferta de suministro. v1.0 · 16/12/2026
 *
 * - Mismas defensas que digital-assets-enviar.php: solo POST desde nexbissa.com, campo trampa, tiempo mínimo,
 *   Cloudflare Turnstile y 5 envíos por hora por IP (se guarda solo un hash).
 * - Crea la operación en la plataforma (Operaciones, naturaleza «comercial», etapa IDEA, sin publicar), con los
 *   datos de producto marcados como «declarado» por el formulario web, y avisa por correo al buzón de contacto.
 * - Recibir la solicitud no implica aceptación ni compromiso de suministro.
 */

declare(strict_types=1);

const SU_MAX_HORA = 5;
const SU_PAGINAS  = ['es' => 'suministro.html', 'en' => 'supply.html', 'pt-br' => 'suprimento.html'];
const SU_PRODUCTOS = [
    'gasoleo'      => ['Gasóleo A, B o C', 'PETROLEO_GAS'],
    'metanol'      => ['Metanol', 'INDUSTRIA_MANUFACTURA'],
    'fertilizantes'=> ['Fertilizantes nitrogenados', 'AGROINDUSTRIA_ALIMENTACION'],
    'otro'         => ['Otro producto', 'COMERCIO_DISTRIBUCION'],
];
const SU_TIPOS = ['demanda' => 'Solicitud de cotización (comprador)', 'oferta' => 'Oferta de suministro (proveedor)'];
const SU_UNIDADES = ['litros', 'm3', 'toneladas', 'barriles'];
const SU_FRECUENCIAS = ['puntual' => 'Compra puntual', 'mensual' => 'Mensual', 'trimestral' => 'Trimestral', 'anual' => 'Contrato anual'];

function su_volver(string $lang, string $estado): void
{
    $lang = isset(SU_PAGINAS[$lang]) ? $lang : 'es';
    $query = $estado === 'ok' ? 'enviado=1' : 'error=' . rawurlencode($estado);
    header('Location: /' . $lang . '/' . SU_PAGINAS[$lang] . '?' . $query . '#form', true, 303);
    exit;
}

function su_texto(string $clave, int $max, bool $multilinea = false): string
{
    $v = isset($_POST[$clave]) && is_string($_POST[$clave]) ? trim($_POST[$clave]) : '';
    if (!$multilinea) {
        $v = preg_replace('/[\r\n\t]+/', ' ', $v) ?? '';
    }
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
    return function_exists('mb_substr') ? mb_substr($v, 0, $max, 'UTF-8') : substr($v, 0, $max);
}

header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

$lang = isset($_POST['lang']) && is_string($_POST['lang']) ? $_POST['lang'] : 'es';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST', true, 405);
    exit('Método no permitido.');
}

$origen = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
if ($origen !== '') {
    $host = strtolower((string) parse_url($origen, PHP_URL_HOST));
    if ($host !== 'nexbissa.com' && $host !== 'www.nexbissa.com') {
        su_volver($lang, 'origen');
    }
}

if (!empty($_POST['web'])) {
    su_volver($lang, 'ok'); // se finge éxito ante robots
}
$ts = isset($_POST['ts']) && ctype_digit((string) $_POST['ts']) ? (int) $_POST['ts'] : 0;
if ($ts > 0 && (time() - $ts) < 3) {
    su_volver($lang, 'ok');
}

require_once __DIR__ . '/privado/turnstile.php';
if (!nx_ts_ok()) {
    su_volver($lang, 'verificacion');
}

$ipHash = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|nexbissa-su');
$fichero = rtrim(sys_get_temp_dir(), '/') . '/nexbissa-su-' . substr($ipHash, 0, 32);
$ahora = time();
$marcas = [];
if (is_file($fichero)) {
    $marcas = array_filter(
        array_map('intval', explode(',', (string) @file_get_contents($fichero))),
        static fn (int $t): bool => $t > $ahora - 3600
    );
}
if (count($marcas) >= SU_MAX_HORA) {
    su_volver($lang, 'limite');
}

$d = [
    'nombre'      => su_texto('nombre', 120),
    'empresa'     => su_texto('empresa', 160),
    'cargo'       => su_texto('cargo', 120),
    'email'       => su_texto('email', 160),
    'telefono'    => su_texto('telefono', 40),
    'pais'        => su_texto('pais', 80),
    'tipo'        => su_texto('tipo', 20),
    'producto'    => su_texto('producto', 20),
    'producto_otro' => su_texto('producto_otro', 120),
    'volumen'     => su_texto('volumen', 60),
    'unidad'      => su_texto('unidad', 20),
    'frecuencia'  => su_texto('frecuencia', 20),
    'zona'        => su_texto('zona', 200),
    'habilitaciones' => su_texto('habilitaciones', 300),
    'comentarios' => su_texto('comentarios', 2000, true),
];

$faltan = $d['nombre'] === '' || $d['empresa'] === '' || $d['cargo'] === '' || $d['pais'] === ''
    || !isset(SU_TIPOS[$d['tipo']]) || !isset(SU_PRODUCTOS[$d['producto']])
    || $d['volumen'] === '' || $d['zona'] === ''
    || empty($_POST['privacidad']) || empty($_POST['profesional'])
    || !filter_var($d['email'], FILTER_VALIDATE_EMAIL);
if ($faltan) {
    su_volver($lang, 'campos');
}
if (!in_array($d['unidad'], SU_UNIDADES, true)) {
    $d['unidad'] = '';
}
if (!isset(SU_FRECUENCIAS[$d['frecuencia']])) {
    $d['frecuencia'] = '';
}

$prodNombre = SU_PRODUCTOS[$d['producto']][0] . ($d['producto'] === 'otro' && $d['producto_otro'] !== '' ? ': ' . $d['producto_otro'] : '');
$esDemanda = $d['tipo'] === 'demanda';

// Aviso interno si el texto pide pagos anticipados o incluye datos bancarios (señal típica de fraude).
$alertas = [];
if (preg_match('/\b(IBAN|SWIFT|BIC|MT ?103|MT ?760|SBLC|LC ?irrevocable|prepago|pago por adelantado|advance payment|pagamento antecipado)\b/i', $d['comentarios'] . ' ' . $d['habilitaciones'])) {
    $alertas[] = 'El texto menciona instrumentos de pago, datos bancarios o pagos anticipados. Verificar con especial cuidado antes de avanzar.';
}

// 1) Alta en Operaciones (sin publicar). Si la plataforma falla, el correo se envía igualmente.
$ref = '';
try {
    require_once __DIR__ . '/privado/area/nucleo.php';
    $hoy = date('Y-m-d');
    $decl = static fn (string $v): array => ['v' => $v, 'e' => 'declarado', 'f' => 'Formulario web', 'd' => $hoy, 'por' => 'web'];
    $commodity = ['producto' => $decl($prodNombre)];
    if ($d['volumen'] !== '') $commodity['cantidad'] = $decl($d['volumen']);
    if ($d['unidad'] !== '') $commodity['unidad'] = $decl($d['unidad']);
    if ($d['frecuencia'] !== '') $commodity['frecuencia'] = $decl(SU_FRECUENCIAS[$d['frecuencia']]);
    if ($esDemanda) $commodity['puerto_descarga'] = $decl($d['zona']);
    else $commodity['puerto_carga'] = $decl($d['zona']);
    if ($d['habilitaciones'] !== '') $commodity['permisos'] = $decl($d['habilitaciones']);
    $resumen = ($esDemanda ? 'Solicitud de cotización' : 'Oferta de suministro') . " recibida por la web ({$lang}).\n"
        . "Contacto: {$d['nombre']} · {$d['cargo']} · {$d['email']}" . ($d['telefono'] !== '' ? " · {$d['telefono']}" : '') . "\n"
        . "Producto: {$prodNombre}. Volumen: {$d['volumen']} {$d['unidad']}. Frecuencia: " . ($d['frecuencia'] !== '' ? SU_FRECUENCIAS[$d['frecuencia']] : '—') . ".\n"
        . ($esDemanda ? 'Zona o punto de entrega: ' : 'Origen o punto de carga: ') . $d['zona'] . "\n"
        . ($d['comentarios'] !== '' ? "\nComentarios:\n{$d['comentarios']}\n" : '')
        . ($alertas ? "\nAVISO: " . implode(' ', $alertas) . "\n" : '');
    $ref = nx_modificar('area', function (&$a) use ($d, $prodNombre, $esDemanda, $commodity, $resumen, $hoy) {
        $ref = nx_nueva_ref($a);
        $a['proyectos'][$ref] = [
            'nombre' => ($esDemanda ? 'Demanda' : 'Oferta') . ' · ' . $prodNombre . ' · ' . $d['empresa'],
            'promotor' => $d['empresa'], 'sector' => SU_PRODUCTOS[$d['producto']][1], 'pais' => $d['pais'],
            'resumen' => $resumen,
            'pasos' => "Verificar identidad, poderes y sanciones de la contraparte\nConfirmar los datos declarados (producto, volumen, zona)\nFirmar NDA-IN y acuerdo de honorarios con quien paga\n" . ($esDemanda ? 'Pedir ofertas a proveedores verificados' : 'Pedir prueba de producto y titularidad'),
            'responsable' => '', 'titulo_anonimo' => '', 'resumen_anonimo' => '', 'rango' => '', 'busca' => [], 'publicar' => false, 'fase_escaparate' => '',
            'originador' => '', 'equipo_proyecto' => [], 'etapa' => 'IDEA', 'documentos' => [],
            'historial' => [['fecha' => $hoy, 'de' => '', 'a' => 'IDEA', 'motivo' => 'Alta desde el formulario web de Suministro', 'ref' => '', 'por' => 'web']],
            'actualizado' => $hoy, 'naturaleza' => 'comercial', 'subtipo' => $d['frecuencia'] === 'puntual' || $d['frecuencia'] === '' ? 'puntual' : 'recurrente',
            'origen_op' => $esDemanda ? 'demanda' : 'oferta', 'necesidades' => [$esDemanda ? 'proveedor' : 'comprador'],
            'commodity' => $commodity, 'entregas' => [], 'canal' => 'web',
        ];
        return $ref;
    }, []);
    nx_registro('web', 'operación creada desde el formulario de Suministro ' . $ref);
} catch (\Throwable $e) {
    $ref = '';
}

// 2) Aviso por correo al buzón de contacto.
$asunto = 'NEXBISSA Suministro · ' . ($esDemanda ? 'Cotización' : 'Oferta') . ' · ' . $prodNombre . ' · ' . $d['empresa'] . ($ref !== '' ? ' · ' . $ref : '');
$cuerpo = "Nueva solicitud del formulario de Suministro y comercio\n"
    . 'Tipo: ' . SU_TIPOS[$d['tipo']] . "\n"
    . 'Operación en la plataforma: ' . ($ref !== '' ? $ref . ' (Operaciones, sin publicar)' : 'NO CREADA, darla de alta a mano') . "\n"
    . 'Idioma de la página: ' . (isset(SU_PAGINAS[$lang]) ? $lang : 'es') . "\n"
    . 'Fecha: ' . gmdate('Y-m-d H:i') . " UTC\n\n"
    . "Nombre: {$d['nombre']}\nEmpresa: {$d['empresa']}\nCargo: {$d['cargo']}\n"
    . "Correo: {$d['email']}\nTeléfono: {$d['telefono']}\nPaís: {$d['pais']}\n\n"
    . "Producto: {$prodNombre}\nVolumen: {$d['volumen']} {$d['unidad']}\n"
    . 'Frecuencia: ' . ($d['frecuencia'] !== '' ? SU_FRECUENCIAS[$d['frecuencia']] : '—') . "\n"
    . ($esDemanda ? 'Zona o punto de entrega: ' : 'Origen o punto de carga: ') . $d['zona'] . "\n"
    . 'Habilitaciones: ' . ($d['habilitaciones'] !== '' ? $d['habilitaciones'] : '—') . "\n\n"
    . "Comentarios:\n" . ($d['comentarios'] !== '' ? $d['comentarios'] : '—') . "\n"
    . ($alertas ? "\n--- AVISO INTERNO ---\n" . implode("\n", $alertas) . "\n" : '')
    . "\nDeclara actuar en nombre de una empresa: sí. Acepta la política de privacidad: sí.\n"
    . "Recibir esta solicitud no implica aceptación ni compromiso de suministro. Responder desde un buzón @nexbissa.com.\n";

$enviado = false;
if (function_exists('nx_avisar')) {
    $enviado = nx_avisar($asunto, $cuerpo);
}
if (!$enviado) {
    $cab = "From: NEXBISSA <web@nexbissa.com>\r\nReply-To: {$d['email']}\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
    $enviado = @mail('access@nexbissa.com', '=?UTF-8?B?' . base64_encode($asunto) . '?=', $cuerpo, $cab, '-fweb@nexbissa.com');
}
if (!$enviado && $ref === '') {
    su_volver($lang, 'envio');
}

$marcas[] = $ahora;
@file_put_contents($fichero, implode(',', $marcas), LOCK_EX);

su_volver($lang, 'ok');
