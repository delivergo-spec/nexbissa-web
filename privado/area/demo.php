<?php
/* NEXBISSA — Usuario de demostración: una sola cuenta, de solo lectura, que solo ve la presentación (demo.php).
 * La clave la pone administración (se guarda cifrada en claves.json). Al entrar acepta un compromiso de confidencialidad
 * en cada sesión. No ve proyectos reales, documentos, plantillas ni el sistema de firma. */
const NX_DEMO_EMAIL = 'demo@nexbissa.com';
function nx_es_demo($email) { return strtolower((string) $email) === NX_DEMO_EMAIL; }
function nx_demo_cfg() { return nx_leer('demo', []) + ['proyecto' => '', 'actualizado' => '', 'por' => '', 'hasta' => '', 'tok' => '']; }
function nx_demo_ahora($fmt = 'd/m/Y H:i') { return (new DateTime('now', new DateTimeZone('Europe/Madrid')))->format($fmt); }
/* Caducidad: pasada la fecha «válido hasta», el usuario de demostración no puede entrar y su sesión se cierra. */
function nx_demo_caducado() { $c = nx_demo_cfg(); return $c['hasta'] !== '' && time() > strtotime($c['hasta']); }
/* Se llama en cada clic del usuario de demostración: true = cerrar la sesión (caducado, o ha entrado otro dispositivo después). */
function nx_demo_control() {
  if (nx_demo_caducado()) return true;
  $c = nx_demo_cfg();
  return !empty($_SESSION['nx_demo_tok']) && !hash_equals((string) $c['tok'], (string) $_SESSION['nx_demo_tok']);
}
/* Primera página de una sesión nueva: esta pasa a ser la única válida (la anterior se cierra) y se avisa a administración por correo. */
function nx_demo_nueva_sesion($u) {
  $t = bin2hex(random_bytes(12)); $_SESSION['nx_demo_tok'] = $t;
  nx_modificar('demo', function (&$d) use ($t) { $d['tok'] = $t; $d['ultima'] = date('c'); });
  $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? ''); $nav = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 160);
  nx_registro($u, 'demostración · nueva sesión (IP ' . $ip . ')');
  $cuerpo = "Alguien acaba de entrar con el usuario de demostración (" . NX_DEMO_EMAIL . ").\n\nFecha y hora (Madrid): " . nx_demo_ahora() . "\nIP: " . $ip . "\nNavegador: " . $nav . "\n\nSi no lo esperaba, desactívelo o cambie la clave en Administración > Usuario de demostración. Cualquier otra sesión abierta con este usuario se ha cerrado.\n";
  foreach ((array) nx_cfg('admins') as $ad) nx_mail($ad, 'NEXBISSA · Acceso a la demostración · ' . nx_demo_ahora(), $cuerpo);
}
/* Solo se pueden enseñar proyectos cuyo nombre empiece por «DEMOSTRACIÓN» (datos ficticios), nunca uno real. */
function nx_demo_es_proyecto_demo($pid) { $a = nx_area(); return isset($a['proyectos'][$pid]) && stripos($a['proyectos'][$pid]['nombre'] ?? '', 'DEMOSTRACI') === 0; }
function nx_demo_proyecto() { $c = nx_demo_cfg(); if ($c['proyecto'] !== '' && nx_demo_es_proyecto_demo($c['proyecto'])) return $c['proyecto']; foreach (nx_area()['proyectos'] as $k => $v) if (nx_demo_es_proyecto_demo($k)) return $k; return ''; }
function nx_demo_activo() { $a = nx_area(); return !empty($a['usuarios'][NX_DEMO_EMAIL]['activo']); }
const NX_DEMO_COMPROMISO = [
  'Esta es una demostración con datos ficticios. Trataré como confidencial lo que vea sobre la forma de trabajar de NEXBISSA, sus procesos, sus documentos y su plataforma.',
  'No copiaré, reproduciré ni usaré esta operativa, ni total ni parcialmente, al margen de NEXBISSA, ni la facilitaré a terceros.',
  'No grabaré, fotografiaré ni capturaré la pantalla, y no compartiré la clave de acceso con nadie.',
  'Entiendo que esta demostración no es una oferta ni crea obligaciones: si quiero trabajar con NEXBISSA, firmaré antes los documentos que correspondan.',
];
/* Pasos del recorrido: qué documento, para qué, cuándo se genera, cómo se envía y qué protege. Sin textos ni plantillas. */
const NX_DEMO_PASOS = [
  ['Primer contacto y confidencialidad', 'Acuerdo de confidencialidad y no elusión',
   'Protege, en los dos sentidos, la información que se intercambia desde el primer momento: ni el titular ni NEXBISSA pueden usarla para otra cosa ni saltarse a la otra parte.',
   'Al iniciar la conversación, antes de compartir información detallada del proyecto.',
   'Le llega por correo para firma electrónica, con un código de verificación. Firma usted y después NEXBISSA. La copia firmada queda en su área privada.'],
  ['Encargo', 'Carta de autorización para presentar el proyecto',
   'Autoriza a NEXBISSA a presentar el proyecto a interesados, sin exclusividad y sin poder para negociar, firmar ni cobrar en su nombre: cada decisión es suya.',
   'Cuando NEXBISSA acepta el encargo, ya completada con los datos de su proyecto.',
   'Por correo, para firma electrónica. NEXBISSA puede mostrarla a los interesados como prueba de que usted la autoriza.'],
  ['Condiciones de la operación', 'Acuerdo Marco y Ficha de encargo',
   'Fijan las reglas generales y las condiciones de esta operación: qué se encarga, la protección de las contrapartes presentadas y el honorario, que solo se paga si hay éxito.',
   'Se preparan a medida de cada operación, antes de presentar a cualquier interesado.',
   'En un único envío para firma electrónica. Son confidenciales: la otra parte no ve sus condiciones.'],
  ['Ficha anónima', 'Resumen anónimo del proyecto',
   'Permite dar a conocer la oportunidad sin revelar su identidad, su nombre ni su ubicación exacta.',
   'NEXBISSA la redacta con usted; no se muestra hasta que usted la aprueba.',
   'Solo la ven interesados registrados y verificados, que han aceptado sus propios compromisos.'],
['Su biblioteca privada', 'Documentación del proyecto',
'Guarda su documentación cifrada y ordenada. Usted decide qué es «reservado» (por ejemplo, el pitch deck) y qué es «confidencial» (estudios, cifras, planos). Las escrituras, los contratos y las cuentas no se suben: se enseñan solo en reunión.',
'Desde que firma la carta de autorización. Puede subirla usted mismo; NEXBISSA la revisa antes de que nadie pueda verla.',
'Nunca se entrega el archivo: quien tiene permiso lo ve en pantalla, con su nombre, empresa, fecha y hora en cada página, sin descarga ni impresión. Usted ve quién abrió cada documento y cada página.'],
  ['Interesados', 'Compromiso de confidencialidad y reconocimiento de la introducción',
   'Cada interesado reconoce que conoció la oportunidad a través de NEXBISSA y se compromete a no utilizarla al margen. Así queda protegido el titular.',
   'Antes de conocer la identidad del titular o datos que lo identifiquen.',
   'El interesado lo firma electrónicamente; mientras tanto, solo hay reuniones anónimas, sin el titular.'],
['Compartir información', 'Acceso protegido a la documentación',
'Cuando alguien pide información, se le da acceso sin entregarle nada. Quien ya tiene acuerdo con NEXBISSA la ve en su área privada; quien llega referido y sin acuerdo recibe un acceso blindado: verifica su identidad con un código, acepta un compromiso de confidencialidad y no elusión, y solo ve material reservado, durante pocos días.',
'Cuando un interesado o un tercero referido pide más información.',
'Amparado por su carta de autorización. Usted recibe aviso de cada acceso y de cada apertura, y puede cortar cualquier acceso al instante.'],
  ['Introducción', 'Acta de alta e introducción',
   'Deja constancia de quién presentó a quién y cuándo. Desde ahí, la protección de esa contraparte dura 24 meses.',
   'En el momento en que las partes se conocen.',
   'Firman las partes implicadas, y queda registrada en el expediente.'],
  ['Seguimiento y cierre', 'Reuniones, actas e hitos',
   'Las reuniones se hacen en salas privadas: cada asistente acepta su compromiso de confidencialidad antes de entrar. Cada reunión deja su acta, y los hitos quedan registrados.',
   'Durante toda la negociación, hasta el cierre.',
   'Todo queda en su área privada. El honorario solo se devenga cuando se cobra efectivamente la operación.'],
];
