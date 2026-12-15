<?php
require_once __DIR__ . '/privado/ip-real.php'; // IP real tras Cloudflare
/* NEXBISSA — punto de entrada del chat de la web. Recibe la conversación en JSON y devuelve la respuesta.
 * No guarda el contenido de las conversaciones. */
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
require __DIR__ . '/privado/ia.php';

$avisos = [
  'es' => ['off' => 'El asistente no está disponible ahora mismo. Puede escribirnos a access@nexbissa.com o reservar una reunión en https://nexbissa.com/reunion/.',
           'limite' => 'Hemos alcanzado el límite de mensajes por hoy. Puede continuar mañana o escribirnos a access@nexbissa.com o reservar una reunión en https://nexbissa.com/reunion/.',
           'turnos' => 'Esta conversación ha llegado a su límite. Para seguir, solicite acceso, escríbanos a access@nexbissa.com o agende una reunión en https://nexbissa.com/reunion/.'],
  'en' => ['off' => 'The assistant is not available right now. You can write to us at access@nexbissa.com or book a meeting at https://nexbissa.com/reunion/.',
           'limite' => 'We have reached today\'s message limit. You can continue tomorrow or write to access@nexbissa.com or book a meeting at https://nexbissa.com/reunion/.',
           'turnos' => 'This conversation has reached its limit. To continue, request access or write to access@nexbissa.com or book a meeting at https://nexbissa.com/reunion/.'],
  'pt' => ['off' => 'O assistente não está disponível agora. Você pode nos escrever em access@nexbissa.com ou agendar uma reunião em https://nexbissa.com/reunion/.',
           'limite' => 'Atingimos o limite de mensagens de hoje. Você pode continuar amanhã ou escrever para access@nexbissa.com ou agendar uma reunião em https://nexbissa.com/reunion/.',
           'turnos' => 'Esta conversa chegou ao limite. Para continuar, solicite acesso, escreva para access@nexbissa.com ou agende uma reunião em https://nexbissa.com/reunion/.'],
];
function salir($codigo, $datos) { http_response_code($codigo); echo json_encode($datos, JSON_UNESCAPED_UNICODE); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') salir(405, ['error' => 'metodo']);

// Solo peticiones desde la propia web.
$origen = $_SERVER['HTTP_ORIGIN'] ?? '';
$host = preg_replace('/:\d+$/', '', strtolower($_SERVER['HTTP_HOST'] ?? ''));
if ($origen !== '' && strtolower((string) parse_url($origen, PHP_URL_HOST)) !== $host) salir(403, ['error' => 'origen']);

$entrada = json_decode((string) file_get_contents('php://input', false, null, 0, 40000), true);
$lang = (is_array($entrada) && in_array($entrada['lang'] ?? '', ['es', 'en', 'pt'], true)) ? $entrada['lang'] : 'es';
$t = $avisos[$lang];

$c = ia_config();
if (empty($c['api_key'])) salir(200, ['texto' => $t['off'], 'fin' => true]);
if (!is_array($entrada) || !is_array($entrada['mensajes'] ?? null)) salir(400, ['error' => 'formato']);

// Limpia la conversación: solo user/assistant, texto plano, longitud acotada, últimos 24 mensajes.
$mensajes = [];
foreach (array_slice($entrada['mensajes'], -24) as $m) {
  if (!is_array($m) || !in_array($m['role'] ?? '', ['user', 'assistant'], true) || !is_string($m['content'] ?? null)) continue;
  $max = $m['role'] === 'user' ? (int) $c['max_caracteres'] : 2000;
  $texto = trim(mb_substr(str_replace("\0", '', $m['content']), 0, $max));
  if ($texto !== '') $mensajes[] = ['role' => $m['role'], 'content' => $texto];
}
if (!$mensajes || end($mensajes)['role'] !== 'user') salir(400, ['error' => 'formato']);

$turnos = count(array_filter($mensajes, function ($m) { return $m['role'] === 'user'; }));
if ($turnos > (int) $c['max_turnos']) salir(200, ['texto' => $t['turnos'], 'fin' => true]);

$bloqueo = ia_limite($_SERVER['REMOTE_ADDR'] ?? '');
if ($bloqueo !== '') salir(200, ['texto' => $t['limite'], 'fin' => true]);

$r = ia_responder($lang, $mensajes);
if (!$r['ok']) salir(200, ['texto' => $t['off'], 'fin' => false]);
salir(200, ['texto' => $r['texto']]);
