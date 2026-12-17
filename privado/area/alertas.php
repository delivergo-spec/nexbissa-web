<?php
/* NEXBISSA · Centro de alertas (v1.0 · 17/12/2026)
 *
 * Todo lo que pasa en la plataforma y requiere atención entra aquí como una alerta:
 *   - nivel: urgente (correo inmediato, asunto marcado), importante (correo inmediato) o info (solo panel; resumen diario en una fase posterior);
 *   - área: para filtrar y, más adelante, repartir por persona;
 *   - estado: pendiente → atendiendo (quién la lleva) → resuelta.
 * nx_avisar() de nucleo.php pasa por aquí, así que los avisos existentes quedan registrados sin cambiar cada llamada.
 * Si la misma alerta se repite antes de 30 minutos y sigue abierta, se cuenta (veces) pero no se vuelve a enviar el correo. */

const NX_AL_NIVELES = ['urgente' => 'Urgente', 'importante' => 'Importante', 'info' => 'Informativo'];
const NX_AL_AREAS = ['seguridad' => 'Seguridad', 'solicitudes' => 'Solicitudes y altas', 'proyectos' => 'Proyectos y salas', 'firmas' => 'Firmas',
  'reuniones' => 'Reuniones', 'oportunidades' => 'Oportunidades', 'suministro' => 'Suministro', 'digital' => 'Digital Assets',
  'asistente' => 'Asistente de la web', 'tecnico' => 'Técnico', 'general' => 'General'];
const NX_AL_ESTADOS = ['pendiente' => 'Pendiente', 'atendiendo' => 'Atendiendo', 'resuelta' => 'Resuelta'];
const NX_AL_REPETIR = 1800;   // segundos en los que una alerta igual y abierta no se reenvía
const NX_AL_MAX = 3000;       // alertas guardadas como máximo
const NX_AL_PURGA = 180;      // días tras los que se borran las resueltas

/* Quién recibe los correos. Por ahora, el buzón de contacto y Luis.
 * Más adelante (reparto por participación): las personas del equipo que lideran o participan en el proyecto de la alerta. */
const NX_AL_DESTINOS_FIJOS = ['luis_lopez@nexbissa.com'];
function nx_alerta_destinos(array $a) {
  $d = array_merge([nx_cfg('contacto')], NX_AL_DESTINOS_FIJOS);
  return array_values(array_unique(array_filter(array_map('strtolower', array_map('trim', $d)))));
}

function nx_alerta_url($id = '') {
  $host = preg_replace('/[^a-z0-9.\-:]/i', '', $_SERVER['HTTP_HOST'] ?? 'nexbissa.com') ?: 'nexbissa.com';
  return 'https://' . $host . '/area-privada/alertas.php' . ($id !== '' ? '?a=' . rawurlencode($id) . '#' . rawurlencode($id) : '');
}

/* Crea (o cuenta, si se repite) una alerta y envía el correo si toca.
 * $o: enlace, proyecto, texto_correo (se envía pero no se guarda), clave (para agrupar repeticiones), excluir (correos que ya recibieron este aviso por otra vía), correo (false = no enviar).
 * Devuelve true si el correo salió (o no hacía falta), false si falló. Nunca lanza excepciones. */
function nx_alerta($nivel, $area, $titulo, $texto = '', array $o = []) {
  try {
    if (!isset(NX_AL_NIVELES[$nivel])) $nivel = 'importante';
    if (!isset(NX_AL_AREAS[$area])) $area = 'general';
    $titulo = mb_substr(trim(str_replace(["\r", "\n"], ' ', (string) $titulo)), 0, 200);
    $texto = mb_substr((string) $texto, 0, 6000);
    $proyecto = (string) ($o['proyecto'] ?? '');
    if ($proyecto === '' && preg_match('/\bNXB-\d{4}-\d{3}\b/', $titulo, $m)) $proyecto = $m[0];
    $clave = substr(hash('sha256', (string) ($o['clave'] ?? ($area . '|' . $titulo))), 0, 16);
    $ahora = time();
    $res = nx_modificar('alertas', function (&$d) use ($nivel, $area, $titulo, $texto, $proyecto, $clave, $ahora, $o) {
      $d += ['n' => 0, 'a' => []];
      foreach ($d['a'] as $id => &$x) {   // ¿se repite una abierta y reciente?
        if (($x['clave'] ?? '') === $clave && $x['estado'] !== 'resuelta' && $ahora - strtotime($x['ult']) < NX_AL_REPETIR) {
          $x['veces'] = (int) ($x['veces'] ?? 1) + 1; $x['ult'] = gmdate('c', $ahora);
          if ($texto !== '') $x['texto'] = $texto;
          return ['id' => $id, 'nueva' => false];
        }
      }
      unset($x);
      $d['n']++;
      $id = 'AL-' . date('ymd', $ahora) . '-' . str_pad((string) $d['n'], 4, '0', STR_PAD_LEFT);
      $d['a'][$id] = ['id' => $id, 'f' => gmdate('c', $ahora), 'ult' => gmdate('c', $ahora), 'nivel' => $nivel, 'area' => $area, 'titulo' => $titulo,
        'texto' => $texto, 'enlace' => (string) ($o['enlace'] ?? ''), 'proyecto' => $proyecto, 'clave' => $clave, 'veces' => 1,
        'estado' => 'pendiente', 'quien' => '', 'f_estado' => '', 'nota' => '', 'correo' => ''];
      // Limpieza: resueltas antiguas y exceso.
      $lim = $ahora - NX_AL_PURGA * 86400;
      foreach ($d['a'] as $k => $x) if ($x['estado'] === 'resuelta' && strtotime($x['f_estado'] ?: $x['f']) < $lim) unset($d['a'][$k]);
      if (count($d['a']) > NX_AL_MAX) $d['a'] = array_slice($d['a'], -NX_AL_MAX, null, true);
      return ['id' => $id, 'nueva' => true];
    }, ['n' => 0, 'a' => []]);
    nx_alerta_contar();
    if (!$res['nueva'] || $nivel === 'info' || ($o['correo'] ?? true) === false) return true;

    // Correo inmediato a los destinatarios que no lo hayan recibido ya.
    $excluir = array_map('strtolower', (array) ($o['excluir'] ?? []));
    $para = array_values(array_diff(nx_alerta_destinos(['proyecto' => $proyecto, 'area' => $area]), $excluir));
    if (!$para) { nx_alerta_marca($res['id'], 'ok'); return true; }
    $c = nx_cfg();
    $asunto = ($nivel === 'urgente' ? '[URGENTE] ' : '') . $titulo;
    $tc = (string) ($o['texto_correo'] ?? $texto);   // texto solo para el correo (no se guarda), p. ej. datos de un formulario público
    $cuerpo = ($tc !== '' ? $tc . "\n\n" : '') . str_repeat('-', 40) . "\n" . NX_AL_NIVELES[$nivel] . ' · ' . NX_AL_AREAS[$area] . ' · ' . $res['id']
      . "\nGestionar esta alerta: " . nx_alerta_url($res['id']) . "\n";
    $cab = 'From: ' . $c['nombre_remitente'] . ' <' . $c['remitente'] . ">\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n"
      . ($nivel === 'urgente' ? "X-Priority: 1\r\nImportance: High\r\n" : '');
    $ok = true;
    foreach ($para as $p) $ok = @mail($p, '=?UTF-8?B?' . base64_encode($asunto) . '?=', $cuerpo, $cab, '-f' . $c['remitente']) && $ok;
    nx_alerta_marca($res['id'], $ok ? 'ok' : 'fallo');
    return $ok;
  } catch (Throwable $e) {
    error_log('NEXBISSA alerta: ' . $e->getMessage());
    return false;
  }
}

function nx_alerta_marca($id, $correo) {
  nx_modificar('alertas', function (&$d) use ($id, $correo) { if (isset($d['a'][$id])) $d['a'][$id]['correo'] = $correo; }, ['n' => 0, 'a' => []]);
}

/* Contador pequeño para el menú (evita leer todas las alertas en cada página). */
function nx_alerta_contar() {
  $d = nx_leer('alertas', ['a' => []]);
  $n = ['urgente' => 0, 'importante' => 0, 'info' => 0];
  foreach ($d['a'] as $x) if ($x['estado'] !== 'resuelta') $n[$x['nivel']] = ($n[$x['nivel']] ?? 0) + 1;
  nx_modificar('alertas-n', function (&$c) use ($n) { $c = $n; });
  return $n;
}
function nx_alerta_abiertas() { return nx_leer('alertas-n', ['urgente' => 0, 'importante' => 0, 'info' => 0]); }

/* Cambia el estado: atender (la lleva $quien), resolver (con nota opcional) o reabrir. */
function nx_alerta_estado($id, $accion, $quien, $nota = '') {
  $ok = nx_modificar('alertas', function (&$d) use ($id, $accion, $quien, $nota) {
    if (!isset($d['a'][$id])) return false;
    $x = &$d['a'][$id];
    if ($accion === 'atender') { $x['estado'] = 'atendiendo'; $x['quien'] = $quien; }
    elseif ($accion === 'resolver') { $x['estado'] = 'resuelta'; if ($x['quien'] === '') $x['quien'] = $quien; if ($nota !== '') $x['nota'] = $nota; }
    elseif ($accion === 'reabrir') { $x['estado'] = 'pendiente'; $x['quien'] = ''; }
    else return false;
    $x['f_estado'] = gmdate('c');
    return true;
  }, ['n' => 0, 'a' => []]);
  if ($ok) { nx_alerta_contar(); nx_registro($quien, "alerta $id: $accion"); }
  return $ok;
}

/* Clasifica los avisos antiguos de nx_avisar() por su asunto. */
function nx_alerta_clasificar($asunto) {
  $s = mb_strtolower($asunto);
  $tiene = function (array $w) use ($s) { foreach ($w as $p) if (mb_strpos($s, $p) !== false) return true; return false; };
  $nivel = $tiene(['alerta', 'retira la difusión', 'rechaza']) ? 'urgente' : 'importante';
  if ($tiene(['alerta', 'códigos de acceso', 'otro dispositivo', 'lectura anómala'])) $area = 'seguridad';
  elseif ($tiene(['suministro', 'gasóleo', 'gasoleo', 'metanol', 'fertiliz', 'oferta ·', 'demanda ·', 'cotización'])) $area = 'suministro';
  elseif ($tiene(['digital assets'])) $area = 'digital';
  elseif ($tiene(['solicitud', 'alta ', 'alta·', 'invitación'])) $area = 'solicitudes';
  elseif ($tiene(['firma'])) $area = 'firmas';
  elseif ($tiene(['reunión', 'reunion', 'cronograma'])) $area = 'reuniones';
  elseif ($tiene(['me interesa'])) $area = 'oportunidades';
  elseif ($tiene(['sala', 'documenta', 'envío', 'nxb-'])) $area = 'proyectos';
  else $area = 'general';
  return [$nivel, $area];
}
