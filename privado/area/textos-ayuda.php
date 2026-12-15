<?php
/* NEXBISSA — Guía del equipo («Cómo funciona») y ayudas breves de cada pantalla.
 * Fuente: Manual de usuario y Política de honorarios y participaciones. Si cambian, se actualiza aquí.
 * Solo en español por ahora, como el resto de pantallas del equipo. */
return [
  'esencial' => [
    ['Solo ve lo que le corresponde', 'Ve únicamente los proyectos en los que participa. Hasta que conste firmado el documento que fija cómo cobra en ese proyecto, ve la ficha anónima y su tarea, sin nombres ni documentos.'],
    ['Todo pasa por NEXBISSA', 'No contacte directamente con titulares ni interesados que conozca por un proyecto, ni haga negocios con ellos al margen de NEXBISSA. La no elusión dura 24 meses.'],
    ['Confidencialidad', 'La información de un proyecto se queda en el área privada. No la reenvíe, no la comparta con terceros y úsela solo para su tarea.'],
    ['Sin promesas financieras', 'No hable de rentabilidad, intereses, retornos, dividendos ni garantías. NEXBISSA no capta fondos, no ofrece inversiones y no asesora sobre ellas.'],
    ['Cobra lo que esté firmado', 'Solo existe retribución si consta en un documento firmado (Hoja de reparto D6, orden O3 u otro). Los porcentajes se cobran al cierre y solo sobre lo que NEXBISSA cobra de verdad. No hay anticipos.'],
  ],

  /* Papel en cada proyecto: [nombre, qué hace, qué ve, qué firma, cómo cobra] */
  'papeles' => [
    'originador' => ['Originador', 'Trae al titular de un proyecto o a un interesado con su enlace de invitación. Así consta en el expediente quién lo trajo.',
      'El proyecto completo cuando su D3 está firmado y su aportación aceptada en el registro R1. De los interesados, solo los que usted trajo.',
      'Acuerdo de Partner NEXBISSA (D3, colaboración comercial) y su aportación en el registro de originación (R1).',
      'Porcentaje en la Hoja de reparto (D6) de cada operación. Referencia: 25 % de lo que cobra NEXBISSA para quien trae el proyecto y 25 % para quien trae al interesado. La D6 firmada decide.'],
    'responsable' => ['Responsable del expediente', 'Coordina el proyecto: tareas, plazos, documentos e interesados. Es el punto de contacto del equipo.',
      'Todo el proyecto y todos sus interesados.',
      'D3 o cargo en GO2RING.',
      'La parte de gestión y cierre en la D6 (referencia 20 %) o, si es de GO2RING, dentro de la parte de la entidad.'],
    'socio' => ['Socio · comité de filtro', 'Decide si un proyecto SIGUE o se DESCARTA, y aprueba casos especiales como honorarios en participaciones (equity). Cada decisión necesita dos personas distintas del comité.',
      'Todo el proyecto y todos sus interesados.',
      'Cargo o condición de socio de GO2RING, con compromiso de confidencialidad.',
      'Dentro de la parte de la entidad (referencia 30 %), sin cobro propio salvo que conste en la D6.'],
    'especialista' => ['Especialista interno', 'Hace una tarea concreta que el proyecto necesita (técnica, de mercado, documental) aunque no lo haya traído.',
      'La ficha anónima y su tarea hasta que firma su documento; después, el proyecto completo.',
      'Orden de encargo O3 (importe fijo) o Hoja de reparto D6 (porcentaje). Los encargos jurídicos van por Carta de encargo D5 y orden O2.',
      'Importe fijo de la O3, que se paga aunque la operación no cierre salvo pacto distinto, o el porcentaje que figure en la D6.'],
    'externo' => ['Especialista externo', 'Profesional de fuera del equipo al que se llama cuando nadie del equipo cubre un área.',
      'La ficha anónima y su tarea hasta que firma; después, solo lo necesario para su tarea.',
      'Acuerdo de confidencialidad (NDA-ES o NDA-VE) y orden de encargo O3.',
      'Lo que diga su O3. No recibe fondos ni cobra directamente de las partes.'],
  ],

  /* Recorrido de un proyecto: [qué pasa, quién actúa] */
  'recorrido' => [
    'REGISTRADO' => ['Administración aprueba la solicitud. El titular firma el Acuerdo Marco, que no genera honorarios: solo fija las reglas.', 'Titular · administración'],
    'MARCO' => ['El titular firma la Ficha de encargo (Anexo A): confirma que es titular o tiene mandato, fija honorario y duración, y decide si autoriza la difusión anónima. Firma también la Carta de autorización para presentar (02b), obligatoria: sin ella no se propone ni se presenta ningún interesado.', 'Titular · responsable'],
    'FILTRO' => ['El comité revisa en un máximo de 2 días hábiles que el proyecto sea legal, encaje en nuestros sectores y mercados, y sea real y ejecutable. Decide SIGUE o DESCARTADO.', 'Comité (2 personas)'],
    'PROYECTO' => ['Se prepara la ficha anónima: título, resumen, rango, qué busca y fase. El titular la aprueba en su área antes de publicarla.', 'Responsable · titular'],
    'ESCAPARATE' => ['La ficha se muestra de forma anónima solo a usuarios registrados y aprobados. Nadie conoce la identidad del titular hasta que acepta cada Alta.', 'Interesados · responsable'],
  ],

  /* Interesados: [estado, qué se hace] */
  'interesados' => [
    ['Recibido', 'Alguien pulsa «Me interesa». Hay que responder en 3 días hábiles: SIGUE o NO SIGUE.'],
    ['SIGUE', 'Se le pide prueba de capacidad (referencias, carta de su entidad, operaciones similares) y que firme su compromiso.'],
    ['Capacidad acreditada', 'Se revisa lo aportado y se deja nota de qué se ha comprobado.'],
    ['Alta pedida al titular', 'Se envía al titular un resumen del interesado, sin datos de contacto. El titular decide.'],
    ['Alta aceptada', 'El titular acepta. Antes de presentar a las partes hay que tener cuatro cosas: compromiso firmado, verificaciones hechas, reparto (D6) previsto y, si el interesado también paga, su Ficha firmada y la aceptación escrita del doble honorario por ambas partes.'],
    ['Introducción', 'NEXBISSA presenta a las partes y se abre el expediente de la operación.'],
  ],

  /* Del cierre al cobro: [título, texto] */
  'cobro' => [
    ['Negociación', 'Tras la Introducción, las partes negocian con sus propios asesores. El responsable del expediente deja tareas y notas, y administración marca la operación «En negociación».'],
    ['Cierre', 'Cuando se firma la operación, administración la marca «Cerrada», con la fecha y lo que se firmó. Si no se cierra, «No se cerró»: la protección sigue vigente.'],
    ['Factura y cobro', 'GO2RING factura a cada parte el honorario de su Ficha, por tramos si la operación se paga por tramos. Solo cuenta lo cobrado y conciliado en la cuenta, sin IVA.'],
    ['Reparto', 'De cada cobro se descuentan primero los costes aprobados (como una O3 de importe fijo) y el resto se reparte según la Hoja de reparto (D6) firmada. Cada persona ve en el proyecto su parte, lo pagado y lo pendiente.'],
    ['Pago al equipo', 'Cada persona presenta su factura y se le paga en 10 días hábiles. Administración lo marca como pagado.'],
    ['Plazos', 'La plataforma avisa cuando termina la protección de 24 meses tras una Introducción, cuando una Ficha llega a sus 6 meses, cuando un honorario vence sin cobrar y cuando hay pagos al equipo pendientes.'],
  ],

  'honorarios' => [
    'NEXBISSA cobra un honorario de éxito según el tipo de operación. Lo que obliga es la Ficha de encargo firmada por cada parte que paga.',
    'Mínimo por parte que paga: 10.000 USD o EUR.',
    'No se cobran adelantos por presentar a nadie. Solo cabe un honorario fijo opcional por un trabajo concreto, que se descuenta del de éxito.',
    'El honorario se devenga al cierre y se cobra con el pago de la operación; si se paga por tramos, en proporción a cada tramo.',
    'Cobrar a las dos partes solo es posible si se comunica por escrito a ambas antes de la Introducción, las dos lo aceptan (cláusula 3.4) y cada una firma su Ficha.',
    'En financiación o entrada de inversores, el lado inversor no paga nunca.',
    'En proyectos grandes, una parte puede cobrarse en participaciones (Anexo D v1.2) si lo decide el comité. Las recibe la entidad; cada persona del equipo cobra su parte en dinero cuando la entidad las venda o liquide.',
    'El reparto interno lo fija la Hoja de reparto (D6) de cada operación. Referencia: entidad 30 %, originación del proyecto 25 %, originación del interesado 25 %, gestión y cierre 20 %.',
  ],


  /* Ejemplo ficticio de un proyecto de principio a fin. Personas, empresas y cifras inventadas, con la tarifa de referencia.
   * Actores: T titular · N NEXBISSA (administración, comité, responsable) · E equipo (colaboradores, especialista) · I interesado.
   * Cada paso: [día, fase, título, actores, texto, estado en la plataforma, documento] */
  'ejemplo' => [
    'intro' => 'Empresa A tiene una planta de reciclaje de plásticos en España y quiere ampliarla. Busca un socio industrial que aporte 2 M€ en dos tramos y gestión técnica. Su objetivo: cerrar ese acuerdo y empezar la ampliación.',
    'aviso' => 'Ejemplo inventado para formación. Las personas, las empresas y las cifras no son reales; los porcentajes son los de la tarifa de referencia y cada operación los fija en su Ficha de encargo.',
    'fases' => ['contacto' => 'Contacto y registro', 'encargo' => 'Encargo y filtro', 'escaparate' => 'Escaparate', 'interes' => 'Interesado', 'operacion' => 'Introducción y negociación', 'cierre' => 'Cierre y cobro'],
    'pasos' => [
      ['Día 0', 'contacto', 'Primer contacto', 'E T', 'Ana, colaboradora del equipo, conoce a Empresa A y le envía su enlace de invitación. Empresa A se registra con él en «Presentar un proyecto»: queda constancia de que la trajo Ana.', 'Solicitud pendiente', ''],
      ['Día 1', 'contacto', 'Reunión y aprobación', 'T N', 'Empresa A agenda 30 minutos con el equipo para resolver dudas. Administración aprueba la solicitud y crea el expediente NXB-2026-014.', 'Registrado', ''],
      ['Día 2', 'encargo', 'Reglas de la relación', 'T', 'Empresa A firma el Acuerdo Marco por firma electrónica. No genera honorarios.', 'Acuerdo Marco firmado', 'Acuerdo Marco'],
      ['Día 4', 'encargo', 'Encargo concreto', 'T E', 'Empresa A firma su Ficha de encargo: busca socio industrial, 12 meses, honorario del 2,5 % de lo que aporte el socio y autoriza la difusión anónima. Ana firma su D3 y su aportación queda en el R1: desde ahora ve el proyecto completo.', 'Ficha de encargo firmada', 'Ficha (Anexo A) · D3 · R1'],
      ['Día 6', 'encargo', 'Filtro', 'N', 'Dos personas del comité revisan que sea legal, encaje en nuestros sectores y sea real y ejecutable. Deciden SIGUE y nombran a la persona responsable del expediente.', 'Proyecto NEXBISSA', ''],
      ['Día 8', 'escaparate', 'Ficha anónima', 'N T', 'Se prepara la ficha sin nombres: «Planta de reciclaje en España busca socio industrial · 1 a 3 M€ · en operación». Empresa A la aprueba en su área.', 'En el escaparate', ''],
      ['Día 20', 'interes', 'Me interesa', 'I E', 'Grupo B, que se registró con el enlace de Carlos (otro colaborador), pulsa «Me interesa». Carlos ve solo el estado de Grupo B; no ve a Empresa A.', 'Interesado · Recibido', ''],
      ['Día 22', 'interes', 'SIGUE y capacidad', 'N I', 'En menos de 3 días hábiles se responde SIGUE. Grupo B firma su compromiso de confidencialidad y aporta referencias de tres plantas que opera.', 'Interesado · Capacidad acreditada', 'NDA'],
      ['Día 25', 'interes', 'Se llama a un especialista', 'N E', 'Hace falta una revisión técnica de la planta y nadie del equipo cubre esa área. Se encarga a un ingeniero externo con NDA y orden O3 por 3.000 € fijos. Ve solo lo necesario para su tarea.', 'Seguimiento interno · tarea', 'NDA · O3'],
      ['Día 30', 'interes', 'Alta al titular', 'N T', 'Se envía a Empresa A un resumen de Grupo B, sin datos de contacto. Empresa A acepta el Alta en su área.', 'Interesado · Alta aceptada', ''],
      ['Día 32', 'operacion', 'Doble honorario e introducción', 'I N', 'Grupo B también pagará un 1 %: firma su propia Ficha y ambas partes aceptan por escrito el doble honorario. Con las cuatro comprobaciones hechas, NEXBISSA presenta a las partes.', 'Interesado · Introducción hecha', 'Ficha de Grupo B'],
      ['Días 33 a 120', 'operacion', 'Negociación', 'T I N E', 'Reuniones, revisión de documentos y acuerdo. Cada parte negocia con sus propios abogados; NEXBISSA coordina, fija tareas y deja notas en el seguimiento interno. No asesora ni certifica.', 'Expediente de la operación', ''],
      ['Día 120', 'cierre', 'Cierre', 'T I', 'Empresa A y Grupo B firman la entrada como socio: 1 M€ al cierre y 1 M€ al año siguiente. Se devenga el honorario del primer tramo.', 'Operación cerrada', 'Contrato de las partes'],
      ['Día 130', 'cierre', 'Cobro y reparto', 'N E', 'GO2RING factura a cada parte su honorario del tramo. Con el cobro conciliado, cada miembro del equipo factura su parte según la Hoja de reparto y cobra en 10 días hábiles.', 'Liquidación del tramo 1', 'D6'],
      ['Mes 12', 'cierre', 'Objetivo cumplido', 'T I N E', 'Grupo B aporta el segundo millón y Empresa A completa la ampliación. Se cobra y reparte el segundo tramo. La no elusión sigue vigente 24 meses.', 'Liquidación del tramo 2 · cerrado', ''],
    ],
    /* Cifras del ejemplo (en euros, sin IVA) */
    'honorario' => [['Empresa A · 2,5 % de 2 M€', 50000], ['Grupo B · 1 % de 2 M€', 20000]],
    'costes' => [['Ingeniero externo (O3)', 3000]],
    'reparto' => [['entidad', 'GO2RING (entidad)', 30], ['originador', 'Ana · trajo el proyecto', 25], ['interesado', 'Carlos · trajo al interesado', 25], ['gestion', 'Gestión y cierre · responsable', 20]],
  ],

  /* Papel y en persona: el mismo recorrido, con otro canal. [título, texto] */
  'papel' => [
    ['Alta en persona', 'Quien atiende a la persona rellena con ella el formulario de alta en papel (en español, portugués o inglés) y le pide que firme las declaraciones y el consentimiento de privacidad. Después lo registra en «Alta presencial». Si no tiene correo, se deja vacío y se anota su teléfono.'],
    ['Sin papel: firma en pantalla', 'Si la persona no se maneja con lo digital pero usted lleva tablet o móvil con conexión, rellene usted el alta y que ella solo lea y firme con el dedo en su pantalla. Sirve para el formulario de alta con el consentimiento, la aprobación de la ficha anónima y el acuse de entrega. Queda un certificado con el texto exacto, la firma, la hora y quién asistió.'],
    ['Contratos por firma electrónica', 'El Acuerdo Marco, la Ficha de encargo y los NDA no se firman en pantalla: si la persona tiene correo, prepárelos con todo relleno en el sistema de firma electrónica y que firme en su propio móvil durante la visita; si no tiene correo, en papel.'],
    ['Aprobación', 'Administración aprueba el alta igual que las de la web. Quien no tiene correo, o prefiere no usar la plataforma, queda como «gestionado fuera de la plataforma»: se le comunica todo por su canal (teléfono, WhatsApp o en persona).'],
    ['Documentos en papel', 'Se llevan impresos en su versión vigente, se firman al final y se rubrica cada página. Se deja copia a la persona y se firma el acuse de entrega con lo que se recoge.'],
    ['Registro el mismo día', 'Quien recoge el papel lo registra en el expediente («Registrar un documento recibido en papel») subiendo su escaneo o foto (PDF, JPG o PNG; sin escaneo no se puede registrar) e indicando dónde guarda el original. Queda como «recibido» hasta que administración lo comprueba. El escaneo queda en el servidor, cerrado a internet, y solo lo ven administración, el equipo con acceso completo y el titular.'],
    ['OP2 en 5 días hábiles', 'Administración lo marca «firmado» y lo registra con el modelo OP2, con el escaneo subido o el certificado de la firma en pantalla. Desde ese momento el expediente es igual que si se hubiera firmado electrónicamente.'],
    ['Aprobaciones sin plataforma', 'Cuando el titular aprueba la ficha anónima o acepta un Alta en papel, por correo o por mensaje, administración lo registra con el documento que lo acredita.'],
    ['Pasar a digital', 'Cuando la persona tenga correo y quiera usar la plataforma, administración pulsa «Dar acceso digital»: conserva todo su historial y recibe el enlace de acceso.'],
  ],

  /* Documentos: [código, nombre, para qué] */
  'documentos' => [
    ['Acuerdo Marco', 'Acuerdo Marco con el titular', 'Reglas generales de la relación. No genera honorarios.'],
    ['Anexo A', 'Ficha de encargo', 'Encargo concreto de cada operación: honorario, duración, difusión anónima. También la firma el interesado si paga.'],
    ['Anexo D', 'Honorario en participaciones', 'Cuando parte del honorario se cobra en acciones o participaciones.'],
    ['D3', 'Acuerdo de Partner NEXBISSA (colaboración comercial)', 'Relación con quien trae proyectos o interesados.'],
    ['D5 · O2', 'Carta y orden de encargo profesional', 'Encargos jurídicos.'],
    ['D6', 'Hoja de reparto', 'Quién cobra qué en cada operación. La firma la sociedad que paga: GO2RING, S.L., GO2RING, C.A. o las dos.'],
    ['O3', 'Orden de encargo a especialista', 'Tarea concreta con importe fijo o porcentaje.'],
    ['NDA-ES · NDA-VE', 'Acuerdos de confidencialidad', 'Para quien recibe información sin otro documento que la cubra.'],
    ['R1 · R2', 'Registros de originación y de equipo', 'Constancia de quién trajo cada proyecto o interesado y de los códigos del equipo.'],
    ['OP2', 'Registro de lo firmado fuera de la firma electrónica', 'Deja en el sistema de firma la copia de lo firmado en papel o el certificado de una firma en pantalla, en 5 días hábiles.'],
  ],

  'faq' => [
    ['¿Cómo se da de alta a alguien en un proyecto?', 'Administración lo invita desde el proyecto: titular, equipo, especialista o interesado. Le llega un solo correo en su idioma con la explicación y su enlace personal (14 días). Completa sus datos, acepta las declaraciones (veracidad, confidencialidad y no elusión hasta firmar, sanciones, firma electrónica y privacidad) y entra al momento con acceso limitado. Queda la prueba de la aceptación y recibe copia. Después administración verifica sanciones y le envía su contrato. Si no completa el alta, se le recuerda a los 3 días y se avisa a los 7.'],
    ['¿Qué avisos recibo?', 'Cada cambio de sus proyectos aparece en «Novedades» (arriba, con el número de nuevas) y le llega por correo. Su nivel en cada proyecto decide los correos: «Lidera» y «Participa» reciben todos; «Informado», solo los hitos (cambio de etapa, firmas, filtro, interesados y cambios en el equipo). Mientras no conste firmado cómo cobra, el aviso llega sin nombres ni importes. Administración cambia su nivel cuando se lo pida.'],
    ['¿Cómo se pide la documentación al titular?', 'Administración carga en el expediente la lista de documentos, con una propuesta según el sector. El titular la ve en «Lo que falta para completar su ficha», marca lo que ya ha enviado y recibe un recordatorio cada 7 días mientras falte algo. Quien lidera el proyecto recibe el mismo recordatorio. Nunca se piden documentos de identidad.'],
    ['¿Por qué veo un proyecto sin nombre?', 'Porque todavía no consta firmado el documento que fija su retribución en ese proyecto. Cuando administración lo registre, verá el proyecto completo y recibirá un correo.'],
    ['¿Cómo invito a un titular o a un interesado?', 'Envíele su enlace de invitación (está en «Mis proyectos y tareas»). Si se registra con él, queda constancia de que lo trajo usted.'],
    ['Me han invitado a un proyecto, ¿qué hago?', 'Abra el proyecto, lea el papel, la tarea y la forma de cobro propuestos, y pulse «Acepto participar» o «No puedo».'],
    ['¿Quién ve las notas y tareas?', 'Solo el equipo del proyecto con acceso completo y administración. El titular y los interesados no las ven.'],
    ['¿Puedo hablar directamente con el titular?', 'Solo si su tarea lo requiere y lo coordina el responsable del expediente. Nunca al margen de NEXBISSA.'],
    ['Un interesado pregunta por la rentabilidad, ¿qué contesto?', 'Que NEXBISSA no da información de rentabilidad ni garantías, y que esos datos los aporta el titular cuando se abre el expediente, con sus propios asesores.'],
    ['¿Qué firma el titular para que NEXBISSA presente su proyecto?', 'Tres documentos, juntos: el Acuerdo Marco (con el Anexo C), la Ficha de encargo (Anexo A) y la Carta de autorización para presentar (02b). La Ficha es confidencial y lleva el honorario. La Carta se puede enseñar al interesado como prueba del encargo: no lleva importes, dice que NEXBISSA es intermediaria sin poder para firmar ni cobrar por el titular y, salvo que el titular elija exclusividad, le deja libre de vender a otros; solo protege a los interesados que NEXBISSA le presente. Sin la Carta firmada, la plataforma no deja proponer ni presentar ningún interesado. La Carta se puede firmar por firma electrónica, en papel (con escaneo) o en pantalla con el titular. Mientras tanto vale una autorización provisional por WhatsApp o correo, con el texto modelo de la ficha del proyecto: dura 15 días y solo permite preparar la ficha anónima y el NDA-IN del interesado, nunca revelar la identidad del titular ni presentar.'],
    ['¿Con qué sociedad firmo y por qué?', 'Su acuerdo general (Partner D3, o D7 si es del área jurídica) se firma una sola vez con GO2RING, C.A., la sociedad venezolana que genera y cobra los negocios de NEXBISSA; la firman dos de sus directores. GO2RING, S.L. (España) es la titular de la marca NEXBISSA y de la plataforma, que la C.A. usa con licencia, y no es parte de ese acuerdo. Así todo el equipo tiene el mismo contrato, esté donde esté, y nadie se obliga por adelantado con dos sociedades. Los socios no firman acuerdo de Partner.'],
    ['¿Y en cada proyecto?', 'Se firman dos documentos. La Ficha de Operación (Anexo A), que firma el cliente, dice qué sociedad contrata y cobra: Modelo 1, GO2RING, S.L.; Modelo 2, GO2RING, C.A. (Venezuela); Modelo 3, las dos por servicios distintos. La Hoja de reparto (D6), que el cliente no ve, fija el porcentaje de cada uno. La firman quienes participan y la sociedad que paga cada parte; si es GO2RING, C.A., firman dos de sus directores. Debe estar firmada antes de revelar ninguna identidad, y sin ella no se presume ningún porcentaje.'],
    ['¿Qué correo uso?', 'Para todo lo de la marca y para entrar a la plataforma, su buzón nombre_apellido@nexbissa.com (webmail.strato.com). Su correo personal es el que usamos para enviarle su acuerdo y las comunicaciones del contrato. Si un día deja el equipo, se cierra el buzón de NEXBISSA, pero su acuerdo y lo que ya le corresponde siguen y le llegan a su correo personal. Clientes, interesados y especialistas externos usan su propio correo.'],
    ['¿Quién me paga?', 'GO2RING, C.A., con quien firmó su acuerdo, según la Hoja de reparto de ese proyecto y con la protección de 24 meses. Si en un caso concreto cobrara GO2RING, S.L., la S.L. tiene que firmar antes la Hoja de reparto y asumir su pago; si no lo hiciera, responde la C.A. de lo que le correspondía. Si firmó antes el NDA con GO2RING, S.L. (NDA-ES), sigue vigente para lo que comparta la S.L.'],
    ['¿Cuándo cobro?','Si su forma de cobro es un porcentaje, cuando NEXBISSA cobra al cierre de la operación. Si es un importe fijo (O3), en los plazos de su orden.'],
    ['El cliente no usa correo ni internet, ¿puede trabajar con nosotros?', 'Sí. Se le da de alta en persona, firma en papel y se le comunica todo por teléfono o en persona. En la plataforma figura igual que los demás; solo cambia el canal.'],
    ['No quiero imprimir, ¿cómo firma un cliente que no es digital?', 'Con la firma en pantalla: usted rellena el documento en su tablet o móvil y el cliente solo firma con el dedo. Necesita conexión en su dispositivo. Para contratos, firma electrónica en el móvil del cliente o papel.'],
    ['He recogido un documento firmado en papel, ¿qué hago?', 'Escanéelo o fotografíe todas las páginas y regístrelo ese mismo día en el seguimiento interno del proyecto, subiendo el escaneo (obligatorio) e indicando dónde guarda el original. Administración lo valida y lo registra con el OP2. No envíe fotos por WhatsApp a terceros.'],
    ['No encuentro algo o tengo una duda', 'Agende una reunión con el equipo o escriba a access@nexbissa.com.'],
  ],

  /* Ayudas breves de cada pantalla: [texto, ancla de la guía] */
  'q' => [
    'seguimiento' => ['Espacio interno del equipo de este proyecto. El titular y los interesados no lo ven.', 'seguimiento'],
    'tareas' => ['Cada tarea tiene un responsable y una fecha. Márquela como hecha cuando la termine; las vencidas se marcan en rojo.', 'seguimiento'],
    'notas' => ['Deje constancia de llamadas, acuerdos y dudas. Al guardar, se avisa por correo a quien tiene acceso completo. No incluya datos personales que no hagan falta.', 'seguimiento'],
    'interesados' => ['Personas o empresas que han pedido conocer el proyecto. Si es originador, solo ve a los que trajo usted.', 'interesados'],
    'invitacion' => ['Al aceptar, ve el proyecto completo cuando conste firmado el documento de su forma de cobro. Si no puede, pulse «No puedo» y se buscará a otra persona.', 'papeles'],
    'anonimo' => ['Ve la ficha anónima porque todavía no consta firmado el documento que fija su retribución en este proyecto.', 'papeles'],
    'recorrido' => ['Las cinco etapas por las que pasa un proyecto, desde el registro hasta el escaparate.', 'recorrido'],
    'equipo' => ['Personas del equipo en este proyecto, con su papel y su tarea.', 'papeles'],
    'fisico' => ['Lo que se ha firmado en papel o se ha hablado en persona y todavía falta registrar: documentos por validar, registros OP2 en 5 días hábiles, originales sin ubicar y altas presenciales por aprobar.', 'papel'],
    'papel_doc' => ['Cada documento indica cómo se firmó. Si es en papel, anote dónde está el original y regístrelo con el modelo OP2 (copia en el sistema de firma) en 5 días hábiles. El papel firmado vale desde que se firma.', 'papel'],
    'anonimo_fuera' => ['Si el titular no usa la plataforma, imprima la ficha anónima, que la firme o la apruebe por mensaje, y registre aquí cómo y con qué documento.', 'papel'],
    'papel_equipo' => ['Impresos para la visita y registro de lo que le entreguen en papel. Administración lo valida y lo registra en OP2.', 'papel'],
    'operacion' => ['Después de la Introducción: estado de la negociación, cierre, honorarios de cada Ficha, cobros conciliados, costes aprobados y reparto de la Hoja de reparto (D6). Cada persona ve solo su parte.', 'cobro'],
    'plazos' => ['Lo que vence pronto: fin de la protección de 24 meses tras cada Introducción, Fichas que llegan a sus 6 meses, honorarios vencidos sin cobrar y pagos pendientes al equipo.', 'cobro'],
    'alta_equipo' => ['Al crear un código, la persona recibe un correo de bienvenida con el acceso, la guía «Cómo funciona», y sus enlaces de invitación. Puede reenviarlo desde la tabla.', 'papeles'],
  ],
];
