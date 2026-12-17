<?php
/**
 * NEXBISSA Digital Assets — recepción del formulario B2B.
 *
 * - Solo acepta POST desde nexbissa.com.
 * - Valida y limita cada campo; descarta envíos automáticos (campo trampa y tiempo mínimo).
 * - Limita a 5 envíos por hora y dirección IP (se guarda solo un hash, no la IP).
 * - No guarda los datos en el servidor: los envía por correo a DA_DESTINO y redirige.
 */

declare(strict_types=1);

const DA_DESTINO   = 'access@nexbissa.com';   // buzón que recibe las solicitudes
const DA_REMITENTE = 'web@nexbissa.com';      // buzón del dominio que envía el aviso
const DA_MAX_HORA  = 5;
const DA_IDIOMAS   = ['es', 'en', 'pt-br'];

function da_volver(string $lang, string $estado): void
{
    $lang = in_array($lang, DA_IDIOMAS, true) ? $lang : 'es';
    $query = $estado === 'ok' ? 'enviado=1' : 'error=' . rawurlencode($estado);
    $ancla = $lang === 'en' ? 'contact-form' : 'formulario';
    header('Location: /' . $lang . '/digital-assets.html?' . $query . '#' . $ancla, true, 303);
    exit;
}

function da_texto(string $clave, int $max, bool $multilinea = false): string
{
    $v = isset($_POST[$clave]) && is_string($_POST[$clave]) ? $_POST[$clave] : '';
    $v = trim($v);
    if (!$multilinea) {
        $v = preg_replace('/[\r\n\t]+/', ' ', $v) ?? '';
    }
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
    if (function_exists('mb_substr')) {
        $v = mb_substr($v, 0, $max, 'UTF-8');
    } else {
        $v = substr($v, 0, $max);
    }
    return $v;
}

header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

$lang = isset($_POST['lang']) && is_string($_POST['lang']) ? $_POST['lang'] : 'es';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST', true, 405);
    exit('Método no permitido.');
}

// Origen: si el navegador lo indica, debe ser nexbissa.com.
$origen = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
if ($origen !== '') {
    $host = strtolower((string) parse_url($origen, PHP_URL_HOST));
    if ($host !== 'nexbissa.com' && $host !== 'www.nexbissa.com') {
        da_volver($lang, 'origen');
    }
}

// Campo trampa y tiempo mínimo de 3 s entre cargar la página y enviar.
if (!empty($_POST['web'])) {
    da_volver($lang, 'ok'); // se finge éxito ante robots
}
$ts = isset($_POST['ts']) && ctype_digit((string) $_POST['ts']) ? (int) $_POST['ts'] : 0;
if ($ts > 0 && (time() - $ts) < 3) {
    da_volver($lang, 'ok');
}

// Verificación anti-robots (Cloudflare Turnstile).
require_once __DIR__ . '/privado/turnstile.php';
if (!nx_ts_ok()) {
    da_volver($lang, 'verificacion');
}

// Límite de envíos por hora (hash de la IP, sin guardar la IP).
$ipHash = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|nexbissa-da');
$fichero = rtrim(sys_get_temp_dir(), '/') . '/nexbissa-da-' . substr($ipHash, 0, 32);
$ahora = time();
$marcas = [];
if (is_file($fichero)) {
    $marcas = array_filter(
        array_map('intval', explode(',', (string) @file_get_contents($fichero))),
        static fn (int $t): bool => $t > $ahora - 3600
    );
}
if (count($marcas) >= DA_MAX_HORA) {
    da_volver($lang, 'limite');
}

// Campos.
$d = [
    'nombre'      => da_texto('nombre', 120),
    'empresa'     => da_texto('empresa', 160),
    'cargo'       => da_texto('cargo', 120),
    'email'       => da_texto('email', 160),
    'telefono'    => da_texto('telefono', 40),
    'pais'        => da_texto('pais', 80),
    'sector'      => da_texto('sector', 80),
    'tipo'        => da_texto('tipo', 20),
    'descripcion' => da_texto('descripcion', 3000, true),
];

$tipos = ['consulta', 'necesidades', 'alianza', 'socio', 'proveedor', 'otro'];
$intereses_validos = ['infraestructura', 'tesoreria', 'stablecoins', 'integracion', 'alianzas', 'internacional', 'otros'];
$intereses = [];
if (isset($_POST['interes']) && is_array($_POST['interes'])) {
    foreach ($_POST['interes'] as $i) {
        if (is_string($i) && in_array($i, $intereses_validos, true)) {
            $intereses[] = $i;
        }
    }
}
$intereses = array_values(array_unique($intereses));

$faltan = $d['nombre'] === '' || $d['empresa'] === '' || $d['cargo'] === '' || $d['pais'] === ''
    || $d['sector'] === '' || !in_array($d['tipo'], $tipos, true)
    || (function_exists('mb_strlen') ? mb_strlen($d['descripcion'], 'UTF-8') : strlen($d['descripcion'])) < 20
    || empty($_POST['privacidad']) || empty($_POST['profesional'])
    || !filter_var($d['email'], FILTER_VALIDATE_EMAIL);
if ($faltan) {
    da_volver($lang, 'campos');
}

// Aviso interno si el texto parece contener datos que el formulario prohíbe pedir.
$alertas = [];
if (preg_match('/\b(0x[a-fA-F0-9]{40}|[13][a-km-zA-HJ-NP-Z1-9]{25,34}|bc1[a-z0-9]{25,62}|T[1-9A-HJ-NP-Za-km-z]{33})\b/', $d['descripcion'])) {
    $alertas[] = 'El texto parece incluir una dirección de wallet. No responder pidiendo más datos de este tipo.';
}
if (preg_match('/\b(seed|semilla|semente|private key|clave privada|chave privada|mnemonic)\b/i', $d['descripcion'])) {
    $alertas[] = 'El texto menciona claves privadas o frases semilla. No solicitarlas ni almacenarlas.';
}

// Correo.
$etTipo = [
    'consulta' => 'Consulta empresarial', 'necesidades' => 'Necesidad empresarial', 'alianza' => 'Alianza institucional',
    'socio' => 'Socio estratégico', 'proveedor' => 'Proveedor tecnológico', 'otro' => 'Otro',
];
$asunto = 'NEXBISSA Digital Assets · ' . $etTipo[$d['tipo']] . ' · ' . $d['empresa'];
$cuerpo = "Nueva solicitud del formulario B2B de NEXBISSA Digital Assets\n"
    . "Idioma de la página: " . (in_array($lang, DA_IDIOMAS, true) ? $lang : 'es') . "\n"
    . "Fecha: " . gmdate('Y-m-d H:i') . " UTC\n\n"
    . "Nombre: {$d['nombre']}\nEmpresa: {$d['empresa']}\nCargo: {$d['cargo']}\n"
    . "Correo: {$d['email']}\nTeléfono: {$d['telefono']}\nPaís: {$d['pais']}\n"
    . "Sector: {$d['sector']}\nTipo de colaboración: {$etTipo[$d['tipo']]}\n"
    . "Áreas de interés: " . ($intereses ? implode(', ', $intereses) : '—') . "\n"
    . "Declara actuar en nombre de una empresa: sí\nAcepta la política de privacidad: sí\n\n"
    . "Descripción:\n{$d['descripcion']}\n";
if ($alertas) {
    $cuerpo .= "\n--- AVISO INTERNO ---\n" . implode("\n", $alertas) . "\n";
}
$cuerpo .= "\nRecibir esta solicitud no implica aceptación ni relación contractual. Responder desde un buzón @nexbissa.com.\n";

$cabeceras = [
    'From: NEXBISSA Digital Assets <' . DA_REMITENTE . '>',
    'Reply-To: ' . $d['email'],
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
];
$asuntoCod = function_exists('mb_encode_mimeheader')
    ? mb_encode_mimeheader($asunto, 'UTF-8', 'B', "\r\n")
    : '=?UTF-8?B?' . base64_encode($asunto) . '?=';

$enviado = @mail(DA_DESTINO, $asuntoCod, $cuerpo, implode("\r\n", $cabeceras), '-f' . DA_REMITENTE);
// Centro de alertas: aviso a la persona encargada; los datos van solo en el correo (esta página no guarda datos en el servidor).
try { require_once __DIR__ . '/privado/area/nucleo.php'; nx_alerta('importante', 'digital', 'Nueva consulta de Digital Assets', 'Consulta recibida desde el formulario de Digital Assets. Los datos están en el correo enviado a ' . DA_DESTINO . '.', ['texto_correo' => $cuerpo, 'excluir' => [DA_DESTINO]]); } catch (Throwable $e) { error_log('NEXBISSA alerta: ' . $e->getMessage()); }
if (!$enviado) {
    da_volver($lang, 'envio');
}

$marcas[] = $ahora;
@file_put_contents($fichero, implode(',', $marcas), LOCK_EX);

da_volver($lang, 'ok');
