<?php
/* NEXBISSA · Invitaciones y alta exprés de involucrados (v1.0 · 16/11/2026)
 *
 * Administración invita desde un proyecto (o al equipo) a un titular, una persona del equipo, un especialista externo
 * o un interesado. Sale UN correo en su idioma con lo que se espera de esa persona y un enlace personal (14 días).
 * El enlace abre el alta exprés (area-privada/alta.php): datos ya rellenos y declaraciones que la persona acepta.
 * Queda la prueba (fecha, IP, navegador, huella SHA-256 del texto aceptado y de sus datos) y se le envía copia.
 * El correo queda verificado porque el enlace solo llegó a esa dirección. Entra al instante con acceso limitado
 * (titular: su expediente; equipo: ficha anónima y guía) y administración verifica sanciones y envía su contrato.
 * Seguimiento: recordatorio a los 3 días, aviso a administración y a quien invitó a los 7 y caducidad a los 14. */

const NX_INV_TIPOS = ['titular' => 'Titular del proyecto', 'equipo' => 'Partner o equipo NEXBISSA (colaborador, jurídico o socio)',
  'especialista' => 'Especialista externo (NDA y O3)', 'interesado' => 'Interesado (comprador, socio u operador)'];
const NX_INV_ESTADOS = ['enviada' => 'Enviada, pendiente de alta', 'completada' => 'Alta completada, falta verificar', 'verificada' => 'Verificada, documentos enviados', 'incorporada' => 'Incorporado al equipo',
  'caducada' => 'Caducada', 'anulada' => 'Anulada'];
const NX_INV_DIAS = 14;
/* Dónde abre el equipo su buzón @nexbissa.com (Webmail de STRATO). */
const NX_WEBMAIL_URL = 'https://webmail.strato.com';

function nx_inv_tx($k, $l = 'es') {
  static $T = [
  'es' => [
    'ventajas' => "Qué le ofrece la plataforma del equipo:\n- Sus proyectos en tiempo real: etapa, lo que falta, quién lo tiene y cada cambio, con aviso por correo en cuanto ocurre.\n- Todo integrado en un solo sitio: fichas, documentos, firmas electrónicas, notas y tareas de cada proyecto, sin perseguir correos ni archivos sueltos.\n- Reuniones en un clic: con el equipo, titulares o interesados, reservadas y por videollamada desde la propia plataforma.\n- Lo que aporta queda registrado y protegido: cada oportunidad, presentación y documento con su fecha, y su parte del reparto a la vista en cada proyecto.\n- Desde cualquier lugar y dispositivo, entra con su correo de NEXBISSA y un enlace de acceso, o con la contraseña que cree en «Mi cuenta».\n\n",
    'pasos_pre' => "Así es el proceso:\n\n1. Complete su preingreso (unos 5 minutos): %s\n   El enlace es personal y vale %d días. Todavía no le da acceso a la plataforma.\n2. Firme %s. Le llegará a este correo para firma electrónica, con un código de verificación.\n3. Cuando esté todo firmado, le enviaremos a este mismo correo su cuenta de correo de NEXBISSA y el acceso a la plataforma del equipo, con todas las instrucciones.\n\n",
    'pasos_pre_socio' => "Así es el proceso:\n\n1. Complete su preingreso (unos 5 minutos): %s\n   El enlace es personal y vale %d días.\n2. Después le enviaremos a este mismo correo su cuenta de correo de NEXBISSA y el acceso a la plataforma, con todas las instrucciones. Como socio no tiene que firmar ningún acuerdo nuevo.\n\n",
    'doc_pre' => 'el acuerdo de confidencialidad con GO2RING, C.A., si aún no lo tiene, y %s',
    'hecho_pre' => 'Preingreso completado. Le hemos enviado por correo una copia de lo que ha aceptado. Ahora revisamos sus datos y le enviaremos a su correo los documentos para firmar. Cuando estén firmados, recibirá su correo de NEXBISSA y el acceso a la plataforma.',
    'hecho_pre_socio' => 'Preingreso completado. Le hemos enviado por correo una copia de lo que ha aceptado. En breve recibirá su correo de NEXBISSA y el acceso a la plataforma.',
    'inc_asunto' => 'Bienvenido al equipo NEXBISSA · su correo y su acceso',
    'inc' => "Hola %s:\n\nYa forma parte del equipo NEXBISSA%s.\n\n1. Su correo de NEXBISSA: %s\n   Es su usuario de la plataforma y el que usará para todo lo relacionado con la marca. Ábralo en {WEBMAIL} (Webmail de STRATO). En el móvil, Outlook u otro programa: IMAP imap.strato.de, puerto 993 (SSL) · SMTP smtp.strato.de, puerto 465 (SSL) · usuario: su correo completo. La contraseña se la enviamos aparte, por WhatsApp o en persona; cámbiela al entrar por primera vez.\n\n2. La plataforma del equipo: %s\n   Escriba su correo de NEXBISSA y le llegará a ese buzón el enlace de acceso. Después, si quiere, puede crear una contraseña de la plataforma en «Mi cuenta» (es distinta de la del buzón).\n\n3. Primeros pasos: lea la guía «Cómo funciona» en su panel. Las reuniones del equipo y de cada proyecto se las convocaremos nosotros, con su enlace.\n\n4. Este correo personal sigue siendo el de sus contratos: aquí le llegan los documentos para firmar y las comunicaciones de su acuerdo.\n\n{VENTAJAS}Recuerde: no verá la identidad de las partes de un proyecto hasta que conste firmado el documento que fija cómo cobra en él (Hoja de reparto u orden de encargo).\n\nSi tiene cualquier duda, escriba a access@nexbissa.com.\n\nNEXBISSA Global Partners\n",
    'nx_bloque' => "Su correo de NEXBISSA es %s. Es su usuario de la plataforma y el que usará para todo lo relacionado con la marca. Se abre en https://webmail.strato.com o en su programa de correo; la contraseña se la enviamos aparte (WhatsApp o en persona). Cámbiela al entrar por primera vez. Más adelante, para entrar al área privada, escriba ese correo y le llegará el enlace de acceso a ese buzón.\n\n%s",
    'nx_personal' => "Le escribimos a este correo personal porque es al que le enviaremos su acuerdo para firma y las comunicaciones del contrato.\n\n",
    'asunto' => '%s le invita a NEXBISSA · %s',
    'hola' => "Hola %s:\n\n",
    'nuevo_asunto' => ' · enlace nuevo n.º %d (%s)',
    'nuevo' => "Este correo sustituye a los anteriores: su enlace es el único válido. Los de correos anteriores ya no sirven.\n\n",
    'intro_titular' => "%s le invita a gestionar con NEXBISSA su proyecto «%s». NEXBISSA busca, verifica y presenta a quien pueda comprar, ejecutar o sumarse a su proyecto, y le acompaña hasta el cierre. No es una entidad financiera y solo cobra si la operación se cierra.\n\n",
    'intro_equipo' => "%s le invita a ser Partner de NEXBISSA%s. Hemos preparado una forma de trabajar pensada para que lo que aporte cada persona quede registrado, protegido y bien pagado.\n\n",
    'intro_especialista' => "%s le propone colaborar con NEXBISSA como especialista%s.\n\nTarea: %s\n\n",
    'intro_interesado' => "%s le invita a conocer en NEXBISSA la oportunidad %s: %s. NEXBISSA presenta oportunidades de negocio entre empresas; no es una oferta de inversión ni una entidad financiera.\n\n",
    'pasos' => "Tres pasos:\n\n1. Complete su alta (unos 5 minutos): %s\n   El enlace es personal y vale %d días.\n2. Firme %s. Le llegará por correo para firma electrónica, con un código de verificación.\n3. %s\n\n",
    'paso3_titular' => 'Envíenos la documentación que le pediremos en su área privada. Al darse de alta nos autoriza a presentar su proyecto de forma anónima mientras firma; nadie conocerá su identidad sin su firma.',
    'paso3_equipo' => 'Lea la guía «Cómo funciona» en su panel. Al entrar verá las oportunidades del equipo.',
    'paso3_especialista' => 'Revise la tarea en su área privada y acepte o rechace la propuesta.',
    'paso3_interesado' => 'Acredite su capacidad para la operación cuando se la pidamos. Después le compartiremos más información.',
    'doc_titular' => 'el Acuerdo Marco, la Ficha de encargo y la Carta de autorización para presentar su proyecto (sin exclusividad: usted sigue libre de vender a otros)', 'doc_equipo' => 'su acuerdo de Partner NEXBISSA (colaboración comercial), que reconoce lo que aporte y fija cómo cobra',
    'doc_especialista' => 'el acuerdo de confidencialidad y la orden de encargo', 'doc_interesado' => 'el Acuerdo Marco (no genera honorarios: solo fija las reglas)',
    'mensaje' => "Mensaje de %s:\n%s\n\n", 'cierre' => "Si tiene cualquier duda, responda a este correo o escriba a access@nexbissa.com.\n\nNEXBISSA Global Partners\n",
    'recordatorio' => 'Recordatorio: ',
    't_titulo' => 'Complete su alta en NEXBISSA', 't_intro' => 'Revise sus datos, acepte las declaraciones y pulse «Completar mi alta». Entrará a su área privada al momento.',
    't_datos' => 'Sus datos', 'nombre' => 'Nombre y apellidos', 'correo' => 'Correo', 'empresa' => 'Empresa o entidad', 'cargo' => 'Cargo', 'pais' => 'País', 'telefono' => 'Teléfono (con prefijo)',
    'obs' => 'Observaciones (opcional)', 'obs_h' => 'Por ejemplo, si ocupa un cargo público o actúa con mandato de otra empresa.',
    't_decl' => 'Declaraciones', 't_decl_i' => 'Valen desde hoy y hasta que firme el acuerdo que corresponda, que las sustituye.',
    'd_veraz' => 'Los datos son veraces y tengo facultades para actuar en nombre de la empresa que indico. Si no las tengo, respondo personalmente.',
    'd_conf' => 'Trataré como confidencial la información que reciba de NEXBISSA y no contactaré ni negociaré al margen de NEXBISSA con las partes que conozca a través de ella.',
    'd_sanc' => 'Ni yo ni la empresa que represento figuramos en listas de sanciones (OFAC, UE, ONU) ni ocupo un cargo público, o lo indico en observaciones.',
    'd_firma' => 'Acepto recibir por correo los documentos de NEXBISSA para firma electrónica, y que las comunicaciones a este correo son válidas.',
    'd_priv' => 'He leído la política de privacidad: GO2RING, S.L. (NEXBISSA) trata mis datos para gestionar mi alta y mi participación.',
    'd_titular' => 'Soy titular del proyecto, actúo en nombre de la empresa titular o tengo su mandato escrito.',
    'd_autprov' => 'Autorizo a NEXBISSA (GO2RING, S.L.) a presentar mi proyecto de forma anónima a posibles inversores, sin exclusividad, mientras firmo los documentos. No autorizo a revelar mi identidad ni la ubicación exacta sin mi firma. Esta autorización provisional vale 15 días.',
    'como' => 'Firmo como', 'como_d' => 'Dueño o titular', 'como_r' => 'Representante con poder de los dueños',
    'd_finan' => 'Entiendo que NEXBISSA no es un banco ni un intermediario financiero, no ofrece inversiones y que la información de proyectos no es una oferta ni una recomendación.',
    'd_prof' => 'Actúo en nombre de una entidad o como inversor profesional, no como particular.',
    'd_equipo' => 'Entiendo que, hasta que firme mi acuerdo y el documento que fija cómo cobro en cada proyecto, no tengo derecho a honorarios ni acceso a la identidad de las partes.',
    'privacidad' => 'Política de privacidad', 'boton' => 'Completar mi alta', 'falta' => 'Complete los campos obligatorios y marque todas las declaraciones.',
    'invalido' => 'Este enlace ya no es válido: se usó, caducó o se anuló. Si necesita uno nuevo, escriba a access@nexbissa.com.',
    'sig' => 'El siguiente paso es firmar su acuerdo, que le llegará por correo para firma electrónica.',
    'sig_socio' => 'Ya puede usar su panel. Como socio no tiene que firmar ningún acuerdo nuevo.',
    'hecho_socio' => 'Alta completada. Le hemos enviado por correo una copia de lo que ha aceptado. Ya puede usar su panel: como socio no tiene que firmar ningún acuerdo nuevo.',
    't_decl_i_socio' => 'Valen desde hoy mientras forme parte del equipo de NEXBISSA.',
    'intro_socio' => "%s le invita, como socio, a la plataforma del equipo de NEXBISSA%s. Desde ella seguirá los proyectos, el filtro y los cobros, con todo registrado en un mismo sitio.\n\n",
    'pasos_socio' => "Dos pasos:\n\n1. Complete su alta (unos 5 minutos): %s\n   El enlace es personal y vale %d días.\n2. %s\n\nComo socio no tiene que firmar ningún acuerdo nuevo.\n\n",
    'paso3_socio' => 'Entre en su panel, lea la guía «Cómo funciona» y revise los proyectos en curso. Si quiere, reserve 30 minutos con nosotros para verlo juntos.',
    'intro_juridico' => "%s le invita a colaborar con NEXBISSA como profesional jurídico%s. Hemos preparado una forma de trabajar pensada para que lo que aporte cada persona quede registrado, protegido y bien pagado.\n\n",
    'doc_juridico' => 'su acuerdo de colaboración comercial para profesionales jurídicos (D7), que reconoce los negocios que aporte y fija cómo cobra, y, solo si además presta servicios jurídicos a NEXBISSA, su encargo profesional (D5)',
    'hecho' => 'Alta completada. Le hemos enviado por correo una copia de lo que ha aceptado. El siguiente paso es firmar su acuerdo: le llegará por correo para firma electrónica.',
    'copia_asunto' => 'NEXBISSA · copia de su alta (%s)', 'copia' => "Hola %s:\n\nQueda registrada su alta en NEXBISSA el %s.\nReferencia: %s · huella %s\n\nDatos:\n%s\n\nHa aceptado:\n- %s\n\n%s\nSi algo no es correcto, responda a este correo.\n\nNEXBISSA\n",
    'invita' => 'Le invita', 'proyecto' => 'Proyecto',
  ],
  'pt' => [
    'ventajas' => "O que a plataforma da equipe lhe oferece:\n- Os seus projetos em tempo real: etapa, o que falta, quem está com cada tarefa e cada mudança, com aviso por e-mail assim que acontece.\n- Tudo integrado num só lugar: fichas, documentos, assinaturas eletrônicas, notas e tarefas de cada projeto, sem correr atrás de e-mails nem arquivos soltos.\n- Reuniões num clique: com a equipe, titulares ou interessados, agendadas e por videochamada a partir da própria plataforma.\n- O que você aporta fica registrado e protegido: cada oportunidade, apresentação e documento com a sua data, e a sua parte da repartição à vista em cada projeto.\n- De qualquer lugar e dispositivo, entra com o seu e-mail NEXBISSA e um link de acesso, ou com a senha que criar em «Minha conta».\n\n",
    'pasos_pre' => "O processo é assim:\n\n1. Complete o seu pré-cadastro (uns 5 minutos): %s\n   O link é pessoal e vale %d dias. Ainda não dá acesso à plataforma.\n2. Assine %s. Chegará a este e-mail para assinatura eletrônica, com um código de verificação.\n3. Quando estiver tudo assinado, enviaremos para este mesmo e-mail a sua conta de e-mail NEXBISSA e o acesso à plataforma da equipe, com todas as instruções.\n\n",
    'pasos_pre_socio' => "O processo é assim:\n\n1. Complete o seu pré-cadastro (uns 5 minutos): %s\n   O link é pessoal e vale %d dias.\n2. Depois enviaremos para este mesmo e-mail a sua conta de e-mail NEXBISSA e o acesso à plataforma, com todas as instruções. Como sócio, não precisa assinar nenhum acordo novo.\n\n",
    'doc_pre' => 'o acordo de confidencialidade com a GO2RING, C.A., se ainda não o tiver, e %s',
    'hecho_pre' => 'Pré-cadastro concluído. Enviamos por e-mail uma cópia do que aceitou. Agora revisamos os seus dados e enviaremos para o seu e-mail os documentos para assinar. Quando estiverem assinados, receberá o seu e-mail NEXBISSA e o acesso à plataforma.',
    'hecho_pre_socio' => 'Pré-cadastro concluído. Enviamos por e-mail uma cópia do que aceitou. Em breve receberá o seu e-mail NEXBISSA e o acesso à plataforma.',
    'inc_asunto' => 'Bem-vindo à equipe NEXBISSA · o seu e-mail e o seu acesso',
    'inc' => "Olá, %s:\n\nVocê já faz parte da equipe NEXBISSA%s.\n\n1. O seu e-mail NEXBISSA: %s\n   É o seu usuário da plataforma e o que usará para tudo o que se refere à marca. Abra em {WEBMAIL} (Webmail da STRATO). No celular, Outlook ou outro programa: IMAP imap.strato.de, porta 993 (SSL) · SMTP smtp.strato.de, porta 465 (SSL) · usuário: o seu e-mail completo. A senha enviamos à parte, por WhatsApp ou pessoalmente; altere-a no primeiro acesso.\n\n2. A plataforma da equipe: %s\n   Escreva o seu e-mail NEXBISSA e receberá nessa caixa o link de acesso. Depois, se quiser, pode criar uma senha da plataforma em «Minha conta» (é diferente da senha da caixa de e-mail).\n\n3. Primeiros passos: leia o guia «Como funciona» no seu painel. As reuniões da equipe e de cada projeto serão convocadas por nós, com o respetivo link.\n\n4. Este e-mail pessoal continua sendo o dos seus contratos: aqui chegam os documentos para assinar e as comunicações do seu acordo.\n\n{VENTAJAS}Lembre-se: não verá a identidade das partes de um projeto até constar assinado o documento que fixa como recebe nele (Folha de repartição ou ordem de encargo).\n\nSe tiver qualquer dúvida, escreva para access@nexbissa.com.\n\nNEXBISSA Global Partners\n",
    'nx_bloque' => "O seu e-mail NEXBISSA é %s. É o seu usuário da plataforma e o que usará para tudo o que se refere à marca. Abre em https://webmail.strato.com ou no seu programa de e-mail; a senha enviamos à parte (WhatsApp ou pessoalmente). Altere-a no primeiro acesso. Depois, para entrar na área privada, escreva esse e-mail e receberá o link de acesso nessa caixa.\n\n%s",
    'nx_personal' => "Escrevemos para este e-mail pessoal porque é para ele que enviaremos o seu acordo para assinatura e as comunicações do contrato.\n\n",
    'asunto' => '%s convida você para a NEXBISSA · %s',
    'hola' => "Olá, %s.\n\n",
    'nuevo_asunto' => ' · novo link n.º %d (%s)',
    'nuevo' => "Este e-mail substitui os anteriores: o link dele é o único válido. Os links de e-mails anteriores não funcionam mais.\n\n",
    'intro_titular' => "%s convida você a gerir com a NEXBISSA o seu projeto «%s». A NEXBISSA busca, verifica e apresenta quem possa comprar, executar ou participar do seu projeto, e acompanha você até o fechamento. Não é uma instituição financeira e só cobra se a operação for concluída.\n\n",
    'intro_equipo' => "%s convida você a ser Partner da NEXBISSA%s. Preparamos uma forma de trabalhar pensada para que o que cada pessoa traz fique registrado, protegido e bem remunerado.\n\n",
    'intro_especialista' => "%s propõe que você colabore com a NEXBISSA como especialista%s.\n\nTarefa: %s\n\n",
    'intro_interesado' => "%s convida você a conhecer na NEXBISSA a oportunidade %s: %s. A NEXBISSA apresenta oportunidades de negócio entre empresas; não é uma oferta de investimento nem uma instituição financeira.\n\n",
    'pasos' => "Três passos:\n\n1. Conclua o seu cadastro (uns 5 minutos): %s\n   O link é pessoal e vale %d dias.\n2. Assine %s. Ele chegará por e-mail para assinatura eletrônica, com um código de verificação.\n3. %s\n\n",
    'paso3_titular' => 'Envie a documentação que pediremos na sua área privada. Ao se cadastrar, você nos autoriza a apresentar o seu projeto de forma anônima enquanto assina; ninguém conhecerá a sua identidade sem a sua assinatura.',
    'paso3_equipo' => 'Leia o guia «Como funciona» no seu painel. Ao entrar, verá as oportunidades da equipe.',
    'paso3_especialista' => 'Revise a tarefa na sua área privada e aceite ou recuse a proposta.',
    'paso3_interesado' => 'Comprove a sua capacidade para a operação quando pedirmos. Depois compartilharemos mais informações.',
    'doc_titular' => 'o Acordo-Quadro, a Ficha de encargo e a Carta de autorização para apresentar o seu projeto (sem exclusividade: você continua livre para vender a outros)', 'doc_equipo' => 'o seu acordo de Partner NEXBISSA (colaboração comercial), que reconhece o que você trouxer e define como você recebe',
    'doc_especialista' => 'o acordo de confidencialidade e a ordem de serviço', 'doc_interesado' => 'o Acordo-Quadro (não gera honorários: apenas define as regras)',
    'mensaje' => "Mensagem de %s:\n%s\n\n", 'cierre' => "Se tiver qualquer dúvida, responda a este e-mail ou escreva para access@nexbissa.com.\n\nNEXBISSA Global Partners\n",
    'recordatorio' => 'Lembrete: ',
    't_titulo' => 'Conclua o seu cadastro na NEXBISSA', 't_intro' => 'Revise os seus dados, aceite as declarações e clique em «Concluir meu cadastro». Você entrará na sua área privada na hora.',
    't_datos' => 'Seus dados', 'nombre' => 'Nome completo', 'correo' => 'E-mail', 'empresa' => 'Empresa ou entidade', 'cargo' => 'Cargo', 'pais' => 'País', 'telefono' => 'Telefone (com DDI)',
    'obs' => 'Observações (opcional)', 'obs_h' => 'Por exemplo, se ocupa um cargo público ou atua com mandato de outra empresa.',
    't_decl' => 'Declarações', 't_decl_i' => 'Valem a partir de hoje e até que você assine o acordo correspondente, que as substitui.',
    'd_veraz' => 'Os dados são verdadeiros e tenho poderes para atuar em nome da empresa que indico. Se não os tiver, respondo pessoalmente.',
    'd_conf' => 'Tratarei como confidenciais as informações que receber da NEXBISSA e não contatarei nem negociarei fora da NEXBISSA com as partes que conhecer por meio dela.',
    'd_sanc' => 'Nem eu nem a empresa que represento constamos em listas de sanções (OFAC, UE, ONU) nem ocupo cargo público, ou indico isso nas observações.',
    'd_firma' => 'Aceito receber por e-mail os documentos da NEXBISSA para assinatura eletrônica, e que as comunicações para este e-mail são válidas.',
    'd_priv' => 'Li a política de privacidade: a GO2RING, S.L. (NEXBISSA) trata os meus dados para gerir o meu cadastro e a minha participação.',
    'd_titular' => 'Sou titular do projeto, atuo em nome da empresa titular ou tenho seu mandato escrito.',
    'd_autprov' => 'Autorizo a NEXBISSA (GO2RING, S.L.) a apresentar o meu projeto de forma anônima a possíveis investidores, sem exclusividade, enquanto assino os documentos. Não autorizo a revelar a minha identidade nem a localização exata sem a minha assinatura. Esta autorização provisória vale 15 dias.',
    'como' => 'Assino como', 'como_d' => 'Dono ou titular', 'como_r' => 'Representante com poderes dos donos',
    'd_finan' => 'Entendo que a NEXBISSA não é um banco nem um intermediário financeiro, não oferece investimentos e que as informações de projetos não são oferta nem recomendação.',
    'd_prof' => 'Atuo em nome de uma entidade ou como investidor profissional, não como pessoa física.',
    'd_equipo' => 'Entendo que, até assinar o meu acordo e o documento que define como recebo em cada projeto, não tenho direito a honorários nem acesso à identidade das partes.',
    'privacidad' => 'Política de privacidade', 'boton' => 'Concluir meu cadastro', 'falta' => 'Preencha os campos obrigatórios e marque todas as declarações.',
    'invalido' => 'Este link não é mais válido: foi usado, expirou ou foi cancelado. Se precisar de um novo, escreva para access@nexbissa.com.',
    'sig' => 'O próximo passo é assinar o seu acordo, que chegará por e-mail para assinatura eletrônica.',
    'sig_socio' => 'Você já pode usar o seu painel. Como sócio, não precisa assinar nenhum acordo novo.',
    'hecho_socio' => 'Cadastro concluído. Enviamos por e-mail uma cópia do que você aceitou. Você já pode usar o seu painel: como sócio, não precisa assinar nenhum acordo novo.',
    't_decl_i_socio' => 'Valem a partir de hoje enquanto você fizer parte da equipe da NEXBISSA.',
    'intro_socio' => "%s convida você, como sócio, para a plataforma da equipe da NEXBISSA%s. Nela você acompanhará os projetos, o filtro e os recebimentos, com tudo registrado num só lugar.\n\n",
    'pasos_socio' => "Dois passos:\n\n1. Conclua o seu cadastro (uns 5 minutos): %s\n   O link é pessoal e vale %d dias.\n2. %s\n\nComo sócio, você não precisa assinar nenhum acordo novo.\n\n",
    'paso3_socio' => 'Entre no seu painel, leia o guia «Como funciona» e veja os projetos em andamento. Se quiser, agende 30 minutos conosco para vermos juntos.',
    'intro_juridico' => "%s convida você a colaborar com a NEXBISSA como profissional jurídico%s. Preparamos uma forma de trabalhar pensada para que o que cada pessoa traz fique registrado, protegido e bem remunerado.\n\n",
    'doc_juridico' => 'o seu acordo de colaboração comercial para profissionais jurídicos (D7), que reconhece os negócios que trouxer e fixa como recebe, e, só se também prestar serviços jurídicos à NEXBISSA, a sua carta de contratação profissional (D5)',
    'hecho' => 'Cadastro concluído. Enviamos por e-mail uma cópia do que você aceitou. O próximo passo é assinar o seu acordo: ele chegará por e-mail para assinatura eletrônica.',
    'copia_asunto' => 'NEXBISSA · cópia do seu cadastro (%s)', 'copia' => "Olá, %s.\n\nO seu cadastro na NEXBISSA foi registrado em %s.\nReferência: %s · impressão digital %s\n\nDados:\n%s\n\nVocê aceitou:\n- %s\n\n%s\nSe algo não estiver correto, responda a este e-mail.\n\nNEXBISSA\n",
    'invita' => 'Convida', 'proyecto' => 'Projeto',
  ],
  'en' => [
    'ventajas' => "What the team platform gives you:\n- Your projects in real time: stage, what is missing, who has each task and every change, with an email alert as soon as it happens.\n- Everything in one place: project sheets, documents, e-signatures, notes and tasks, without chasing emails or loose files.\n- Meetings in one click: with the team, owners or interested parties, booked and held by video call from the platform itself.\n- What you bring is recorded and protected: every opportunity, introduction and document with its date, and your share of the allocation visible in each project.\n- From anywhere, on any device, you sign in with your NEXBISSA email and an access link, or with a password you set in «My account».\n\n",
    'pasos_pre' => "This is how it works:\n\n1. Complete your pre-registration (about 5 minutes): %s\n   The link is personal and valid for %d days. It does not give you platform access yet.\n2. Sign %s. It will arrive at this address for electronic signature, with a verification code.\n3. Once everything is signed, we will send to this same address your NEXBISSA email account and access to the team platform, with full instructions.\n\n",
    'pasos_pre_socio' => "This is how it works:\n\n1. Complete your pre-registration (about 5 minutes): %s\n   The link is personal and valid for %d days.\n2. We will then send to this same address your NEXBISSA email account and platform access, with full instructions. As a partner-shareholder you do not need to sign any new agreement.\n\n",
    'doc_pre' => 'the confidentiality agreement with GO2RING, C.A., if you do not have it yet, and %s',
    'hecho_pre' => 'Pre-registration completed. We have emailed you a copy of what you accepted. We will now review your details and send the documents for signature to your email. Once signed, you will receive your NEXBISSA email and platform access.',
    'hecho_pre_socio' => 'Pre-registration completed. We have emailed you a copy of what you accepted. You will shortly receive your NEXBISSA email and platform access.',
    'inc_asunto' => 'Welcome to the NEXBISSA team · your email and access',
    'inc' => "Hello %s:\n\nYou are now part of the NEXBISSA team%s.\n\n1. Your NEXBISSA email: %s\n   It is your platform user and the address you will use for everything related to the brand. Open it at {WEBMAIL} (STRATO Webmail). On your phone, Outlook or another app: IMAP imap.strato.de, port 993 (SSL) · SMTP smtp.strato.de, port 465 (SSL) · username: your full email address. We will send you the password separately, by WhatsApp or in person; change it the first time you log in.\n\n2. The team platform: %s\n   Type your NEXBISSA email and the access link will arrive in that mailbox. Later, if you wish, you can set a platform password in «My account» (separate from your mailbox password).\n\n3. First steps: read the «How it works» guide in your dashboard. We will send you the invitations, with their link, for team and project meetings.\n\n4. This personal address remains the one for your contracts: documents for signature and notices under your agreement arrive here.\n\n{VENTAJAS}Remember: you will not see the identity of the parties to a project until the document setting how you are paid in it (Allocation sheet or engagement order) is signed.\n\nIf you have any questions, write to access@nexbissa.com.\n\nNEXBISSA Global Partners\n",
    'nx_bloque' => "Your NEXBISSA email is %s. It is your platform user and the address you will use for everything related to the brand. Open it at https://webmail.strato.com or in your email app; we will send you the password separately (WhatsApp or in person). Change it the first time you log in. Later, to enter the private area, type that address and the access link will arrive in that mailbox.\n\n%s",
    'nx_personal' => "We are writing to this personal address because it is where we will send your agreement for signature and the contract notices.\n\n",
    'asunto' => '%s invites you to NEXBISSA · %s',
    'hola' => "Hello %s,\n\n",
    'nuevo_asunto' => ' · new link no. %d (%s)',
    'nuevo' => "This email replaces the previous ones: its link is the only valid one. Links in earlier emails no longer work.\n\n",
    'intro_titular' => "%s invites you to manage your project «%s» with NEXBISSA. NEXBISSA finds, verifies and introduces those who could buy, carry out or join your project, and supports you through closing. It is not a financial institution and is only paid if the transaction closes.\n\n",
    'intro_equipo' => "%s invites you to become a NEXBISSA Partner%s. We have designed a way of working so that what each person brings is recorded, protected and properly paid.\n\n",
    'intro_especialista' => "%s proposes that you work with NEXBISSA as a specialist%s.\n\nTask: %s\n\n",
    'intro_interesado' => "%s invites you to review opportunity %s on NEXBISSA: %s. NEXBISSA presents business opportunities between companies; this is not an investment offer and NEXBISSA is not a financial institution.\n\n",
    'pasos' => "Three steps:\n\n1. Complete your registration (about 5 minutes): %s\n   The link is personal and valid for %d days.\n2. Sign %s. It will reach you by email for electronic signature, with a verification code.\n3. %s\n\n",
    'paso3_titular' => 'Send us the documents we will request in your private area. By registering you authorise us to present your project anonymously while you sign; nobody will learn your identity without your signature.',
    'paso3_equipo' => 'Read the «How it works» guide in your dashboard. Once in, you will see the team\'s opportunities.',
    'paso3_especialista' => 'Review the task in your private area and accept or decline the proposal.',
    'paso3_interesado' => 'Evidence your capacity for the transaction when we ask. We will then share more information.',
    'doc_titular' => 'the Framework Agreement, the Engagement Sheet and the Authorisation Letter to present your project (non-exclusive: you remain free to sell to others)', 'doc_equipo' => 'your NEXBISSA Partner agreement (commercial collaboration), which recognises what you bring and sets how you are paid',
    'doc_especialista' => 'the confidentiality agreement and the work order', 'doc_interesado' => 'the Framework Agreement (it creates no fees: it only sets the rules)',
    'mensaje' => "Message from %s:\n%s\n\n", 'cierre' => "If you have any questions, reply to this email or write to access@nexbissa.com.\n\nNEXBISSA Global Partners\n",
    'recordatorio' => 'Reminder: ',
    't_titulo' => 'Complete your NEXBISSA registration', 't_intro' => 'Check your details, accept the declarations and click «Complete my registration». You will enter your private area straight away.',
    't_datos' => 'Your details', 'nombre' => 'Full name', 'correo' => 'Email', 'empresa' => 'Company or entity', 'cargo' => 'Position', 'pais' => 'Country', 'telefono' => 'Phone (with country code)',
    'obs' => 'Comments (optional)', 'obs_h' => 'For example, if you hold public office or act under another company\'s mandate.',
    't_decl' => 'Declarations', 't_decl_i' => 'They apply from today until you sign the relevant agreement, which replaces them.',
    'd_veraz' => 'The information is true and I am authorised to act on behalf of the company I name. If I am not, I am personally liable.',
    'd_conf' => 'I will treat information received from NEXBISSA as confidential and will not contact or negotiate outside NEXBISSA with parties I meet through it.',
    'd_sanc' => 'Neither I nor the company I represent appear on sanctions lists (OFAC, EU, UN), nor do I hold public office, or I state it in the comments.',
    'd_firma' => 'I agree to receive NEXBISSA documents by email for electronic signature, and that communications to this email are valid.',
    'd_priv' => 'I have read the privacy policy: GO2RING, S.L. (NEXBISSA) processes my data to manage my registration and participation.',
    'd_titular' => 'I own the project, act on behalf of the owning company or hold its written mandate.',
    'd_autprov' => 'I authorise NEXBISSA (GO2RING, S.L.) to present my project anonymously to potential investors, on a non-exclusive basis, while I sign the documents. I do not authorise disclosure of my identity or the exact location without my signature. This provisional authorisation is valid for 15 days.',
    'como' => 'I sign as', 'como_d' => 'Owner', 'como_r' => 'Representative holding authority from the owners',
    'd_finan' => 'I understand that NEXBISSA is not a bank or financial intermediary, does not offer investments, and that project information is neither an offer nor a recommendation.',
    'd_prof' => 'I act on behalf of an entity or as a professional investor, not as a private individual.',
    'd_equipo' => 'I understand that, until I sign my agreement and the document setting how I am paid in each project, I have no right to fees or access to the parties\' identities.',
    'privacidad' => 'Privacy policy', 'boton' => 'Complete my registration', 'falta' => 'Fill in the required fields and tick all the declarations.',
    'invalido' => 'This link is no longer valid: it was used, has expired or was cancelled. If you need a new one, write to access@nexbissa.com.',
    'sig' => 'The next step is to sign your agreement, which will reach you by email for electronic signature.',
    'sig_socio' => 'You can now use your dashboard. As a partner-owner you do not need to sign any new agreement.',
    'hecho_socio' => 'Registration complete. We have emailed you a copy of what you accepted. You can now use your dashboard: as a partner-owner you do not need to sign any new agreement.',
    't_decl_i_socio' => 'They apply from today for as long as you are part of the NEXBISSA team.',
    'intro_socio' => "%s invites you, as a partner-owner, to the NEXBISSA team platform%s. There you will follow projects, screening and collections, with everything recorded in one place.\n\n",
    'pasos_socio' => "Two steps:\n\n1. Complete your registration (about 5 minutes): %s\n   The link is personal and valid for %d days.\n2. %s\n\nAs a partner-owner you do not need to sign any new agreement.\n\n",
    'paso3_socio' => 'Open your dashboard, read the «How it works» guide and review the projects under way. If you wish, book 30 minutes with us to go through it together.',
    'intro_juridico' => "%s invites you to work with NEXBISSA as a legal professional%s. We have designed a way of working so that what each person brings is recorded, protected and properly paid.\n\n",
    'doc_juridico' => 'your commercial collaboration agreement for legal professionals (D7), which recognises the business you bring and sets how you are paid, and, only if you also provide legal services to NEXBISSA, your professional engagement letter (D5)',
    'hecho' => 'Registration complete. We have emailed you a copy of what you accepted. The next step is to sign your agreement: it will reach you by email for electronic signature.',
    'copia_asunto' => 'NEXBISSA · copy of your registration (%s)', 'copia' => "Hello %s,\n\nYour NEXBISSA registration was recorded on %s.\nReference: %s · fingerprint %s\n\nDetails:\n%s\n\nYou accepted:\n- %s\n\n%s\nIf anything is wrong, reply to this email.\n\nNEXBISSA\n",
    'invita' => 'Invited by', 'proyecto' => 'Project',
  ]];
  $l = isset($T[$l]) ? $l : 'es';
  return $T[$l][$k] ?? $T['es'][$k] ?? $k;
}

/* Subtipo de una invitación de equipo según su rol: socio, jurídico o colaborador (Partner). */
function nx_inv_sub(array $v) {
  if (($v['tipo'] ?? '') !== 'equipo') return $v['tipo'] ?? '';
  $r = $v['rol'] ?? 'colaborador';
  return in_array($r, ['socio', 'juridico'], true) ? $r : 'equipo';
}
/* Texto propio del subtipo si existe (p. ej. intro_socio); si no, el del tipo (intro_equipo). */
function nx_inv_txs($k, array $v, $l) {
  $sub = nx_inv_sub($v); $x = nx_inv_tx($k . '_' . $sub, $l);
  return $x !== $k . '_' . $sub ? $x : nx_inv_tx($k . '_' . ($v['tipo'] ?? ''), $l);
}
/* Declaraciones que acepta cada tipo (claves de nx_inv_tx). Los socios no aceptan la de honorarios pendientes de acuerdo. */
function nx_inv_decl($tipo, $rol = '') {
  $base = ['d_veraz', 'd_conf', 'd_sanc', 'd_firma', 'd_priv'];
  if ($tipo === 'titular') array_splice($base, 1, 0, ['d_titular', 'd_autprov', 'd_finan']);
  if ($tipo === 'interesado') array_splice($base, 1, 0, ['d_prof', 'd_finan']);
  if ($tipo === 'especialista' || ($tipo === 'equipo' && $rol !== 'socio')) $base[] = 'd_equipo';
  return $base;
}
function nx_inv_privacidad_url($l) { return dirname(nx_base()) . ['es' => '/es/privacidad.html', 'pt' => '/pt-br/privacidade.html', 'en' => '/en/privacy.html'][$l] ?? '/es/privacidad.html'; }

/* Crea la invitación y devuelve [id, token]. $d: tipo, nombre, email, lang, proyecto, papel, nivel, cobro, rol, tarea, mensaje. */
function nx_inv_crear(array $d, $quien) {
  $token = bin2hex(random_bytes(32));
  $iid = nx_modificar('area', function (&$a) use ($d, $quien, $token) {
    $a += ['invitaciones' => []];
    foreach ($a['invitaciones'] as $k => $x) if (strtolower($x['email']) === strtolower($d['email']) && ($x['proyecto'] ?? '') === ($d['proyecto'] ?? '') && $x['estado'] === 'enviada') $a['invitaciones'][$k]['estado'] = 'anulada';
    do { $iid = 'INV-' . strtoupper(bin2hex(random_bytes(3))); } while (isset($a['invitaciones'][$iid]));
    $a['invitaciones'][$iid] = $d + ['estado' => 'enviada', 'creada' => date('c'), 'exp' => time() + 86400 * NX_INV_DIAS, 'th' => hash('sha256', $token), 'por' => $quien, 'envios' => 1];
    if (!empty($d['proyecto']) && isset($a['proyectos'][$d['proyecto']])) $a['proyectos'][$d['proyecto']]['historial'][] = ['fecha' => date('Y-m-d'), 'de' => '', 'a' => $a['proyectos'][$d['proyecto']]['etapa'], 'motivo' => 'Invitación ' . $iid . ' a ' . $d['nombre'] . ' (' . (NX_INV_TIPOS[$d['tipo']] ?? $d['tipo']) . ')', 'ref' => $iid, 'por' => $quien];
    return $iid;
  });
  return [$iid, $token];
}
/* Nuevo enlace para una invitación (reenvío o recordatorio). Los anteriores siguen valiendo mientras la invitación esté pendiente
 * y sin caducar (se guardan los 5 últimos): así nadie se encuentra un «enlace no válido» por abrir un correo anterior.
 * Dejan de valer todos al completar el alta, al anularla o al caducar. */
function nx_inv_nuevo_token($iid) {
  $token = bin2hex(random_bytes(32));
  nx_modificar('area', function (&$a) use ($iid, $token) { if (isset($a['invitaciones'][$iid])) { $v = &$a['invitaciones'][$iid];
    if (!empty($v['th'])) $v['th_prev'] = array_slice(array_values(array_unique(array_merge([$v['th']], $v['th_prev'] ?? []))), 0, 5);
    $v['th'] = hash('sha256', $token); $v['envios'] = ($v['envios'] ?? 1) + 1; unset($v); } });
  return $token;
}
function nx_inv_quien($email, $a) {
  if (nx_es_admin($email)) return 'Luis (NEXBISSA)';
  $c = nx_codigo_de($email, $a);
  return $c ? ($a['equipo'][$c]['nombre'] ?? $email) . ' (NEXBISSA)' : 'NEXBISSA';
}
/* Correo con el que la persona entra a la plataforma: el de NEXBISSA si es del equipo; si no, el de la invitación. */
function nx_inv_usuario(array $v) { return strtolower(($v['email_nx'] ?? '') ?: $v['email']); }
/* El correo único de la invitación. */
function nx_inv_mail($iid, $token, $recordatorio = false) {
  $a = nx_area(); $v = $a['invitaciones'][$iid] ?? null; if (!$v) return false;
  $l = $v['lang'] ?? 'es'; $t = function ($k) use ($l) { return nx_inv_tx($k, $l); };
  $p = !empty($v['proyecto']) ? ($a['proyectos'][$v['proyecto']] ?? null) : null;
  $quien = nx_inv_quien($v['por'], $a);
  $enl = nx_base() . '/alta.php?i=' . $token . '&lang=' . $l;
  $anon = $p ? (($p['titulo_anonimo'] ?? '') ?: nx_sector($p['sector'] ?? 'OTROS')) : '';
  $ref = $v['proyecto'] ?? '';
  switch ($v['tipo']) {
    case 'titular': $intro = sprintf($t('intro_titular'), $quien, $p['nombre'] ?? $ref); break;
    case 'equipo': $intro = sprintf(nx_inv_txs('intro', $v, $l), $quien, $p ? " ($ref · $anon)" : ''); break;
    case 'especialista': $intro = sprintf($t('intro_especialista'), $quien, $p ? " ($ref · $anon)" : '', $v['tarea'] ?: '—'); break;
    default: $intro = sprintf($t('intro_interesado'), $quien, $ref, $anon);
  }
  $dias = max(1, (int) ceil(($v['exp'] - time()) / 86400));
  if ($v['tipo'] === 'equipo') $pasos = nx_inv_sub($v) === 'socio' ? sprintf($t('pasos_pre_socio'), $enl, $dias) : sprintf($t('pasos_pre'), $enl, $dias, sprintf($t('doc_pre'), nx_inv_txs('doc', $v, $l)));
  else $pasos = nx_inv_sub($v) === 'socio' ? sprintf($t('pasos_socio'), $enl, $dias, $t('paso3_socio'))
    : sprintf($t('pasos'), $enl, $dias, nx_inv_txs('doc', $v, $l), nx_inv_txs('paso3', $v, $l));
  $n = (int) ($v['envios'] ?? 1); // cada reenvío o recordatorio lleva un enlace nuevo y anula el anterior
  $nxb = '';
  if ($v['tipo'] === 'equipo') $nxb .= $t('ventajas');
  $cuerpo = sprintf($t('hola'), $v['nombre']) . ($n > 1 ? $t('nuevo') : '') . $intro . $nxb
    . (!empty($v['mensaje']) ? sprintf($t('mensaje'), $quien, $v['mensaje']) : '')
    . $pasos
    . $t('cierre');
  $asunto = ($recordatorio ? $t('recordatorio') : '') . sprintf($t('asunto'), $quien, $ref ?: 'Global Partners')
    . ($n > 1 ? sprintf($t('nuevo_asunto'), $n, (new DateTime('now', new DateTimeZone('Europe/Madrid')))->format('d/m H:i')) : '');
  return nx_mail($v['email'], $asunto, $cuerpo);
}
/* Busca una invitación vigente por su enlace. */
function nx_inv_por_token($token) {
  if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) return [null, null];
  $h = hash('sha256', $token);
  foreach (nx_area()['invitaciones'] ?? [] as $iid => $v) {
    $ok = hash_equals($v['th'] ?? '', $h); foreach ($v['th_prev'] ?? [] as $hp) $ok = $ok || hash_equals((string) $hp, $h);
    if ($ok) return ($v['estado'] === 'enviada' && $v['exp'] > time()) ? [$iid, $v] : [null, null];
  }
  return [null, null];
}
/* Alta completada: registra la prueba, crea o actualiza la cuenta y aplica el papel en el proyecto. */
function nx_inv_completar($iid, array $f, $textoAceptado) {
  $a0 = nx_area(); $v = $a0['invitaciones'][$iid]; $l = $v['lang'] ?? 'es';
  $email = nx_inv_usuario($v); $personal = strtolower($v['email']); $ahora = date('c');
  $ev = ['fecha' => $ahora, 'ip' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 64), 'ua' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 200),
    'lang' => $l, 'hash' => hash('sha256', $textoAceptado . "\n" . json_encode($f, JSON_UNESCAPED_UNICODE)), 'correo_verificado' => true];
  $cod = nx_modificar('area', function (&$a) use ($iid, $v, $f, $ev, $email, $personal) {
    $a += ['equipo' => [], 'intereses' => []];
    $tipo = $v['tipo']; $pid = $v['proyecto'] ?? '';
    if ($tipo === 'equipo') { // Fase 1 (preingreso): se guardan datos y declaraciones; el usuario se crea al incorporarle (nx_inv_incorporar).
      $a['invitaciones'][$iid]['estado'] = 'completada'; $a['invitaciones'][$iid]['completada'] = $ev['fecha'];
      $a['invitaciones'][$iid]['datos'] = $f; $a['invitaciones'][$iid]['evidencia'] = $ev; $a['invitaciones'][$iid]['th'] = '';
      return '';
    }
    $prev = $a['usuarios'][$email] ?? (($email !== $personal && isset($a['usuarios'][$personal])) ? $a['usuarios'][$personal] + ['correo_anterior' => $personal] : ['alta' => date('Y-m-d'), 'proyectos' => [], 'roles' => []]);
    if ($email !== $personal) unset($a['usuarios'][$personal]);
    $us = array_merge($prev, ['nombre' => $f['nombre'], 'empresa' => $f['empresa'], 'cargo' => $f['cargo'], 'pais' => $f['pais'], 'telefono' => $f['telefono'],
      'lang' => $v['lang'] ?? 'es', 'activo' => true, 'digital' => true, 'correo_verificado' => $ev['fecha'], 'alta_invitacion' => $iid, 'canal' => 'invitación']);
    $roles = $prev['roles'] ?? []; $cod = '';
    if ($tipo === 'titular') { $roles[] = 'promotor'; if ($pid && !in_array($pid, $us['proyectos'] ?? [], true)) $us['proyectos'][] = $pid;
      if ($pid && isset($a['proyectos'][$pid]) && in_array($a['proyectos'][$pid]['promotor'] ?? '', ['', 'Por confirmar'], true)) $a['proyectos'][$pid]['promotor'] = $f['empresa'];
      if ($pid && isset($a['proyectos'][$pid])) {
        $a['proyectos'][$pid]['documentos'][] = ['tipo' => 'AUT_PROV', 'titulo' => 'Autorización provisional del titular en el alta exprés ' . $iid . (($f['como'] ?? '') === 'representante' ? ' (representante)' : ''), 'estado' => 'firmado', 'fecha' => date('Y-m-d'), 'version' => '', 'enlace' => '', 'contrapartes' => false, 'forma' => 'otro', 'original' => 'Aceptación en la plataforma · huella ' . substr($ev['hash'], 0, 16) . ' · IP registrada', 'op2' => '', 'alta' => $iid];
        $a['proyectos'][$pid]['como_firma'] = ($f['como'] ?? '') === 'representante' ? 'representante' : 'titular';
        if (($f['como'] ?? '') === 'representante' && !isset($a['proyectos'][$pid]['pedidos']['poder'])) $a['proyectos'][$pid]['pedidos']['poder'] = ['e' => 'pendiente', 'f' => date('c'), 'n' => ''];
      }
      if ($pid && isset($a['proyectos'][$pid])) $a['proyectos'][$pid]['documentos'][] = ['tipo' => 'SOLICITUD', 'titulo' => 'E1 · Alta exprés por invitación ' . $iid, 'estado' => 'recibido', 'fecha' => date('Y-m-d'), 'version' => '', 'enlace' => '', 'contrapartes' => false, 'forma' => 'otro', 'original' => 'Aceptación en la plataforma · huella ' . substr($ev['hash'], 0, 16)];
    }
    if ($tipo === 'interesado') { $roles[] = 'partner'; $us['nda_partner'] = $prev['nda_partner'] ?? 'pendiente';
      if ($pid) { do { $nid = 'INT-' . strtoupper(bin2hex(random_bytes(3))); } while (isset($a['intereses'][$nid]));
        $a['intereses'][$nid] = ['proyecto' => $pid, 'email' => $email, 'entidad' => $f['empresa'], 'fecha' => date('c'), 'lang' => $v['lang'] ?? 'es', 'estado' => 'recibido',
          'respuestas' => ['nombre' => $f['nombre'], 'empresa' => $f['empresa'], 'pais' => $f['pais'], 'cargo' => $f['cargo'], 'email' => $email, 'telefono' => $f['telefono'], 'decide' => '', 'capacidad' => 'Invitado por NEXBISSA (' . $iid . ')'],
          'originador' => nx_codigo_de($v['por'], $a), 'historial' => [[date('c'), 'recibido', $email, 'Alta exprés por invitación ' . $iid]]]; } }
    if (in_array($tipo, ['equipo', 'especialista'], true)) {
      foreach ($a['equipo'] as $c => $o) if (in_array(strtolower($o['email']), [$email, $personal], true)) $cod = $c;
      if (!$cod) { $cod = nx_nuevo_codigo($a); $a['equipo'][$cod] = ['nombre' => $f['nombre'], 'email' => $email, 'rol' => $tipo === 'especialista' ? 'externo' : ($v['rol'] ?? 'colaborador'), 'areas' => $v['tarea'] ?? '', 'activo' => true, 'alta' => date('Y-m-d'), 'por' => $v['por'], 'acuerdo' => nx_inv_sub($v) === 'socio' ? 'no_aplica' : 'pendiente', 'invitacion' => $iid]; }
      else { $a['equipo'][$cod]['activo'] = true; $a['equipo'][$cod]['email'] = $email; }
      if ($email !== $personal) $a['equipo'][$cod]['email_personal'] = $personal;
      $roles[] = 'equipo'; $us['codigo'] = $cod;
      if ($pid && isset($a['proyectos'][$pid])) {
        $a['proyectos'][$pid] += ['participantes' => []];
        $papel = $v['papel'] ?? ($tipo === 'especialista' ? 'externo' : 'especialista');
        $a['proyectos'][$pid]['participantes'][$cod] = ['papel' => $papel, 'cobro' => $v['cobro'] ?? ($tipo === 'especialista' ? 'coste' : 'd6'), 'nivel' => $v['nivel'] ?? 'participa',
          'tarea' => $v['tarea'] ?? '', 'doc' => '', 'doc_ok' => '', 'estado' => 'activo', 'alta' => date('c'), 'por' => $v['por']];
      }
    }
    $us['roles'] = array_values(array_unique($roles));
    $a['usuarios'][$email] = $us;
    $a['invitaciones'][$iid]['estado'] = 'completada'; $a['invitaciones'][$iid]['completada'] = $ev['fecha'];
    $a['invitaciones'][$iid]['datos'] = $f; $a['invitaciones'][$iid]['evidencia'] = $ev; $a['invitaciones'][$iid]['th'] = '';
    if ($pid && isset($a['proyectos'][$pid])) { $a['proyectos'][$pid]['historial'][] = ['fecha' => date('Y-m-d'), 'de' => '', 'a' => $a['proyectos'][$pid]['etapa'], 'motivo' => "Alta exprés completada ($iid): {$f['nombre']} · " . (NX_INV_TIPOS[$tipo] ?? $tipo), 'ref' => substr($ev['hash'], 0, 16), 'por' => $email]; $a['proyectos'][$pid]['actualizado'] = date('Y-m-d'); }
    return $cod;
  });
  nx_registro($email, "alta exprés $iid completada · huella " . substr($ev['hash'], 0, 16));
  // Copia para la persona, en su idioma.
  $lin = []; foreach (['nombre', 'empresa', 'cargo', 'pais', 'telefono', 'obs'] as $k) if (($f[$k] ?? '') !== '') $lin[] = nx_inv_tx($k === 'obs' ? 'obs' : $k, $l) . ': ' . $f[$k];
  $decl = array_map(function ($k) use ($l) { return nx_inv_tx($k, $l); }, nx_inv_decl($v['tipo'], $v['rol'] ?? ''));
  foreach (array_unique([$email, $personal]) as $dest) nx_mail($dest, sprintf(nx_inv_tx('copia_asunto', $l), $iid), sprintf(nx_inv_tx('copia', $l), $f['nombre'], date('d/m/Y H:i', strtotime($ev['fecha'])) . ' (UTC' . date('P') . ')', $iid, substr($ev['hash'], 0, 16), implode("\n", $lin), implode("\n- ", $decl), nx_inv_tx(nx_inv_sub($v) === 'socio' ? 'sig_socio' : 'sig', $l)));
  // Avisos: equipo del proyecto y administración (con el siguiente paso).
  $tipoTxt = NX_INV_TIPOS[$v['tipo']] ?? $v['tipo'];
  if (!empty($v['proyecto'])) nx_evento($v['proyecto'], 'alta completada', "{$f['nombre']} ({$f['empresa']}, {$f['pais']}) ha completado su alta como $tipoTxt.", $email,
    ['hito' => true, 'admin' => false, 'anon' => "Una persona invitada ha completado su alta en el proyecto {$v['proyecto']} ($tipoTxt)."]);
  nx_avisar("NEXBISSA · alta completada · {$f['nombre']} ($tipoTxt)", "{$f['nombre']} · {$f['empresa']} · {$f['pais']} · $email ha completado su alta exprés ($iid)" . (!empty($v['proyecto']) ? " en {$v['proyecto']}" : '') . ".\n"
    . ($f['obs'] !== '' ? "Observaciones: {$f['obs']}\n" : '') . "\nSiguiente paso: revise las listas de sanciones y pulse «Verificado» en su invitación:\n" . nx_base() . '/admin.php' . (!empty($v['proyecto']) ? '?p=' . rawurlencode($v['proyecto']) : '') . "#invitaciones\n");
  return $cod;
}

/* Seguimiento diario: recordatorio a los 3 días, aviso a los 7, caducidad a los 14. */
/* Fase 2 del equipo: con todo firmado con su correo personal, crea (o actualiza) su código y su usuario con el buzón @nexbissa.com
 * y le envía a su correo personal un solo correo con el buzón, el acceso y los primeros pasos. Devuelve ['error','codigo','enviado']. */
function nx_inv_incorporar($iid, $nx, $quien, array $firma = []) {
  $nx = strtolower($nx); $out = ['error' => '', 'codigo' => '', 'enviado' => false];
  $r = nx_modificar('area', function (&$a) use ($iid, $nx, $quien, $firma) {
    $v = $a['invitaciones'][$iid] ?? null; if (!$v) return ['error' => 'Invitación no encontrada.'];
    $personal = strtolower($v['email']); $f = $v['datos'] ?? ['nombre' => $v['nombre']]; $pid = $v['proyecto'] ?? '';
    $a += ['equipo' => []]; $cod = '';
    foreach ($a['equipo'] as $c => $o) if (in_array(strtolower($o['email']), [$nx, $personal], true) || strtolower($o['email_personal'] ?? '') === $personal) $cod = $c;
    foreach ($a['equipo'] as $c => $o) if ($c !== $cod && strtolower($o['email']) === $nx) return ['error' => 'Ese buzón ya lo usa ' . $o['nombre'] . ' (' . $c . ').'];
    if (!$cod) { $cod = nx_nuevo_codigo($a); $a['equipo'][$cod] = ['nombre' => $f['nombre'] ?? $v['nombre'], 'rol' => $v['rol'] ?? 'colaborador', 'areas' => '', 'alta' => date('Y-m-d'), 'por' => $v['por'], 'invitacion' => $iid]; }
    $a['equipo'][$cod]['email'] = $nx; $a['equipo'][$cod]['email_personal'] = $personal; $a['equipo'][$cod]['activo'] = true;
    $a['equipo'][$cod]['acuerdo'] = nx_inv_sub($v) === 'socio' ? 'no_aplica' : 'firmado'; $a['equipo'][$cod]['acuerdo_fecha'] = date('c');
    if (!empty($firma['zoho'])) $a['equipo'][$cod]['acuerdo_zoho'] = $firma['zoho'] + ['comprobado' => date('c')];
    if (!empty($firma['fuera'])) $a['equipo'][$cod]['acuerdo_fuera'] = $firma['fuera'];
    $prev = $a['usuarios'][$nx] ?? ($a['usuarios'][$personal] ?? ['alta' => date('Y-m-d'), 'proyectos' => [], 'roles' => []]);
    unset($a['usuarios'][$personal]);
    $us = array_merge($prev, ['nombre' => $f['nombre'] ?? $v['nombre'], 'empresa' => $f['empresa'] ?? '', 'cargo' => $f['cargo'] ?? '', 'pais' => $f['pais'] ?? '', 'telefono' => $f['telefono'] ?? '',
      'lang' => $v['lang'] ?? 'es', 'activo' => true, 'digital' => true, 'alta_invitacion' => $iid, 'canal' => 'invitación', 'codigo' => $cod, 'email_personal' => $personal]);
    $us['roles'] = array_values(array_unique(array_merge($us['roles'] ?? [], ['equipo'])));
    $a['usuarios'][$nx] = $us;
    if ($pid && isset($a['proyectos'][$pid])) {
      $a['proyectos'][$pid] += ['participantes' => []];
      $a['proyectos'][$pid]['participantes'][$cod] = ['papel' => $v['papel'] ?? 'especialista', 'cobro' => $v['cobro'] ?? 'd6', 'nivel' => $v['nivel'] ?? 'participa',
        'tarea' => $v['tarea'] ?? '', 'doc' => '', 'doc_ok' => '', 'estado' => 'activo', 'alta' => date('c'), 'por' => $v['por']];
      $a['proyectos'][$pid]['historial'][] = ['fecha' => date('Y-m-d'), 'de' => '', 'a' => $a['proyectos'][$pid]['etapa'], 'motivo' => "Incorporado al equipo ($iid): " . ($f['nombre'] ?? $v['nombre']) . " · $nx", 'ref' => $iid, 'por' => $quien];
    }
    $a['invitaciones'][$iid]['estado'] = 'incorporada'; $a['invitaciones'][$iid]['incorporada'] = date('c'); $a['invitaciones'][$iid]['email_nx'] = $nx; $a['invitaciones'][$iid]['incorporada_por'] = $quien;
    return ['error' => '', 'codigo' => $cod];
  });
  if (($r['error'] ?? '') !== '') return $r + $out;
  $v = nx_area()['invitaciones'][$iid]; $l = $v['lang'] ?? 'es'; $p = !empty($v['proyecto']) ? (nx_area()['proyectos'][$v['proyecto']] ?? null) : null;
  $cuerpo = sprintf(nx_inv_tx('inc', $l), $v['nombre'], nx_inv_sub($v) === 'socio' ? ($l === 'en' ? ' as a partner-shareholder' : ($l === 'pt' ? ' como sócio' : ' como socio')) : '', $nx, nx_base() . '/?lang=' . $l);
  $cuerpo = str_replace(['{WEBMAIL}', '{VENTAJAS}'], [NX_WEBMAIL_URL, nx_inv_tx('ventajas', $l)], $cuerpo);
  $ok = nx_mail($v['email'], nx_inv_tx('inc_asunto', $l), $cuerpo);
  nx_mail($nx, nx_inv_tx('inc_asunto', $l), $cuerpo);
  nx_registro($quien, "incorpora $iid: {$v['email']} → $nx ({$r['codigo']})");
  return ['error' => '', 'codigo' => $r['codigo'], 'enviado' => $ok];
}
function nx_inv_seguimiento() {
  $marca = nx_dir() . '/invitaciones.txt'; $hoy = date('Y-m-d');
  if (@file_get_contents($marca) === $hoy) return;
  @file_put_contents($marca, $hoy, LOCK_EX);
  foreach (nx_area()['invitaciones'] ?? [] as $iid => $v) {
    if ($v['estado'] !== 'enviada') continue;
    $dias = (time() - strtotime($v['creada'])) / 86400;
    if ($v['exp'] <= time()) {
      nx_modificar('area', function (&$a) use ($iid) { $a['invitaciones'][$iid]['estado'] = 'caducada'; });
      nx_avisar("NEXBISSA · invitación caducada · {$v['nombre']}", "La invitación $iid a {$v['nombre']} ({$v['email']}) ha caducado sin completar el alta. Puede reenviarla desde Administración.\n" . nx_base() . '/admin.php' . (!empty($v['proyecto']) ? '?p=' . rawurlencode($v['proyecto']) : '') . "#invitaciones\n");
      continue;
    }
    if ($dias >= 3 && empty($v['recordada'])) {
      $tk = nx_inv_nuevo_token($iid); nx_inv_mail($iid, $tk, true);
      nx_modificar('area', function (&$a) use ($iid) { $a['invitaciones'][$iid]['recordada'] = date('c'); });
    }
    if ($dias >= 7 && empty($v['avisada'])) {
      $txt = "{$v['nombre']} ({$v['email']}) no ha completado el alta de la invitación $iid en 7 días. Conviene llamarle o reenviarla.\n";
      nx_avisar("NEXBISSA · alta pendiente · {$v['nombre']}", $txt . nx_base() . '/admin.php' . (!empty($v['proyecto']) ? '?p=' . rawurlencode($v['proyecto']) : '') . "#invitaciones\n");
      if (!nx_es_admin($v['por'])) nx_mail($v['por'], "NEXBISSA · alta pendiente · {$v['nombre']}", "Hola:\n\n" . $txt . "\nNEXBISSA\n");
      nx_modificar('area', function (&$a) use ($iid) { $a['invitaciones'][$iid]['avisada'] = date('c'); });
    }
  }
}
