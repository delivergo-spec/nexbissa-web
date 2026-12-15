<?php
/* NEXBISSA · Autorización del titular para presentar su proyecto (v1.0 · 16/11/2026)
 * Dos niveles (OP1 v1.9, C2 bis):
 *  1) Autorización provisional (AUT_PROV): mensaje escrito del titular por cualquier medio (WhatsApp, correo, SMS) con el texto
 *     modelo. Sirve solo para preparar la ficha anónima y que el interesado firme su NDA-IN. Caduca a los 15 días. No permite
 *     revelar la identidad del titular, pedir el Alta ni hacer la Introducción, ni da derecho a honorario.
 *  2) Carta de autorización para presentar (02b · AUTORIZACION): obligatoria para el Alta y la Introducción. Se firma por
 *     firma electrónica, en papel (con escaneo), en pantalla (firma.php?doc=autorizacion) u otro sistema (OP2).
 * Los textos de la carta son los mismos que la plantilla 02b v1.0. */

const NX_AUT_PROV_DIAS = 15;

/* Texto modelo del mensaje provisional que el titular devuelve tal cual. */
function nx_aut_prov_texto($lang, $nombre = '', $proyecto = '', $modelo = '') {
  $n = $nombre !== '' ? $nombre : '[nombre]'; $p = $proyecto !== '' ? $proyecto : '[nombre del proyecto]';
  $T = [
    'es' => "Yo, $n, titular del proyecto $p (o con poder de sus titulares), autorizo a NEXBISSA (GO2RING, S.L.) a presentar el proyecto de forma anónima a posibles inversores, sin exclusividad, mientras firmamos los documentos. No autorizo a revelar mi identidad ni la ubicación exacta sin mi firma.",
    'pt' => "Eu, $n, titular do projeto $p (ou com poderes dos seus titulares), autorizo a NEXBISSA (GO2RING, S.L.) a apresentar o projeto de forma anônima a possíveis investidores, sem exclusividade, enquanto assinamos os documentos. Não autorizo a revelar a minha identidade nem a localização exata sem a minha assinatura.",
    'en' => "I, $n, owner of the project $p (or holding authority from its owners), authorise NEXBISSA (GO2RING, S.L.) to present the project anonymously to potential investors, on a non-exclusive basis, while we sign the documents. I do not authorise disclosure of my identity or the exact location without my signature.",
  ];
  $r = $T[$lang] ?? $T['es'];
  return $modelo === '2' ? str_replace('(GO2RING, S.L.)', '(GO2RING, C.A.)', $r) : $r;
}

/* Estado de la autorización del proyecto: 'firmada', 'provisional' (vigente), 'caducada' o ''. Con días restantes si es provisional. */
function nx_aut_estado(array $p) {
  $f = nx_docs_firmados($p);
  if (!empty($f['AUTORIZACION'])) return ['firmada', 0];
  $ult = '';
  foreach ($p['documentos'] ?? [] as $d) if (($d['tipo'] ?? '') === 'AUT_PROV' && in_array($d['estado'] ?? '', ['firmado', 'recibido'], true) && ($d['fecha'] ?? '') > $ult) $ult = $d['fecha'];
  if ($ult === '') return ['', 0];
  $quedan = NX_AUT_PROV_DIAS - (int) floor((time() - strtotime($ult)) / 86400);
  return $quedan > 0 ? ['provisional', $quedan] : ['caducada', 0];
}

/* Textos de la carta 02b, por idioma (iguales a la plantilla). */
function nx_aut_textos($lang, $modelo = '') {
  $X = [
    'es' => ['t' => 'Carta de autorización para presentar el proyecto', 'meta' => 'Código 02b · versión 1.0 · 16/11/2026. Esta carta puede mostrarse a los inversores. No contiene condiciones económicas: estas constan en la Ficha de Operación, que es confidencial.',
      'campos' => ['titular' => 'Titular (nombre o razón social, documento o registro)', 'como' => 'Firma como', 'proyecto' => 'Proyecto (referencia NEXBISSA y descripción)', 'ubicacion' => 'Ubicación general', 'inversores' => 'Inversores a los que se autoriza presentar', 'plazo' => 'Plazo de la autorización', 'ficha' => 'Ficha de Operación de referencia (código y fecha)', 'exclusiva' => 'Exclusividad'],
      'excl' => ['no' => 'No (el titular es libre de vender a otros; solo quedan protegidos los inversores presentados)', 'si' => 'Sí, durante el plazo indicado'],
      'cl' => [
        '1. Autorización.' => 'El Titular, como propietario del Proyecto o con poder suficiente de quienes lo son, autoriza%EXCL% a GO2RING, S.L. (NIF B09664772), que opera con la marca NEXBISSA («NEXBISSA»), a presentar el Proyecto a los inversores indicados en el cuadro y a entregarles la información y los documentos que el Titular apruebe.',
        '2. Inversores protegidos.' => '%CL2%',
        '3. Alcance: intermediación, no representación.' => 'NEXBISSA actúa como intermediaria. No tiene poder para negociar en firme, aceptar ofertas, firmar, obligar al Titular, recibir dinero o pagos en su nombre ni dar garantías. Cada decisión y cada firma corresponde al Titular.',
        '4. Uso de esta carta.' => 'NEXBISSA puede mostrar esta carta a los inversores autorizados como prueba de su encargo. Lo que no regula esta carta se rige por el Acuerdo Marco NEXBISSA y la Ficha de Operación firmados por el Titular, que prevalecen.',
        '5. Revocación.' => 'El Titular puede revocar esta autorización por escrito. La revocación surte efecto cuando NEXBISSA la recibe y no afecta a las presentaciones ya hechas ni a los derechos ya nacidos conforme al Acuerdo Marco.',
        '6. Firma.' => 'El Titular firma electrónicamente, en papel o en pantalla, y declara que los datos del cuadro son ciertos y que tiene facultades para firmar.'],
      'cl2_no' => 'El Titular conserva la libertad de vender o negociar el Proyecto con cualquier otro comprador o inversor, por sí mismo o por otros intermediarios, sin deber nada a NEXBISSA por esas operaciones. Respecto de los inversores indicados en el cuadro y de los que NEXBISSA le presente después y él acepte por escrito, el Titular solo negociará el Proyecto a través de NEXBISSA, en los términos del Acuerdo Marco y de la Ficha de Operación.',
      'cl2_si' => 'Durante el plazo indicado, el Titular no presentará el Proyecto a otros inversores ni negociará con ellos por un medio distinto de NEXBISSA, en los términos de la Ficha de Operación. Respecto de los inversores que NEXBISSA le presente, la protección dura lo que fije el Acuerdo Marco.',
      'excl_txt' => ['no' => ', sin exclusividad,', 'si' => ', en exclusiva durante el plazo indicado,'], 'nexb' => 'Por GO2RING, S.L. (NEXBISSA), en conformidad', 'tit' => 'Por el Titular'],
    'pt' => ['t' => 'Carta de autorização para apresentar o projeto', 'meta' => 'Código 02b · versão 1.0 · 16/11/2026. Esta carta pode ser mostrada aos investidores. Não contém condições económicas: estas constam da Ficha de Operação, que é confidencial. Prevalece o texto em espanhol.',
      'campos' => ['titular' => 'Titular (nome ou razão social, documento ou registro)', 'como' => 'Assina como', 'proyecto' => 'Projeto (referência NEXBISSA e descrição)', 'ubicacion' => 'Localização geral', 'inversores' => 'Investidores aos quais se autoriza apresentar', 'plazo' => 'Prazo da autorização', 'ficha' => 'Ficha de Operação de referência (código e data)', 'exclusiva' => 'Exclusividade'],
      'excl' => ['no' => 'Não (o titular é livre de vender a outros; só ficam protegidos os investidores apresentados)', 'si' => 'Sim, durante o prazo indicado'],
      'cl' => [
        '1. Autorização.' => 'O Titular, como proprietário do Projeto ou com poderes suficientes de quem o é, autoriza%EXCL% a GO2RING, S.L. (NIF B09664772), que opera com a marca NEXBISSA («NEXBISSA»), a apresentar o Projeto aos investidores indicados no quadro e a entregar-lhes as informações e os documentos que o Titular aprovar.',
        '2. Investidores protegidos.' => '%CL2%',
        '3. Alcance: intermediação, não representação.' => 'A NEXBISSA atua como intermediária. Não tem poderes para negociar em firme, aceitar ofertas, assinar, obrigar o Titular, receber dinheiro ou pagamentos em seu nome nem prestar garantias. Cada decisão e cada assinatura cabem ao Titular.',
        '4. Uso desta carta.' => 'A NEXBISSA pode mostrar esta carta aos investidores autorizados como prova do seu encargo. O que esta carta não regula rege-se pelo Acordo-Quadro NEXBISSA e pela Ficha de Operação assinados pelo Titular, que prevalecem.',
        '5. Revogação.' => 'O Titular pode revogar esta autorização por escrito. A revogação produz efeito quando a NEXBISSA a recebe e não afeta as apresentações já feitas nem os direitos já constituídos conforme o Acordo-Quadro.',
        '6. Assinatura.' => 'O Titular assina eletronicamente, em papel ou na tela, e declara que os dados do quadro são verdadeiros e que tem poderes para assinar.'],
      'cl2_no' => 'O Titular mantém a liberdade de vender ou negociar o Projeto com qualquer outro comprador ou investidor, diretamente ou por outros intermediários, sem nada dever à NEXBISSA por essas operações. Em relação aos investidores indicados no quadro e aos que a NEXBISSA lhe apresentar depois e ele aceitar por escrito, o Titular só negociará o Projeto por meio da NEXBISSA, nos termos do Acordo-Quadro e da Ficha de Operação.',
      'cl2_si' => 'Durante o prazo indicado, o Titular não apresentará o Projeto a outros investidores nem negociará com eles por meio diferente da NEXBISSA, nos termos da Ficha de Operação. Em relação aos investidores que a NEXBISSA lhe apresentar, a proteção dura o que o Acordo-Quadro fixar.',
      'excl_txt' => ['no' => ', sem exclusividade,', 'si' => ', com exclusividade durante o prazo indicado,'], 'nexb' => 'Pela GO2RING, S.L. (NEXBISSA), de acordo', 'tit' => 'Pelo Titular'],
    'en' => ['t' => 'Authorisation letter to present the project', 'meta' => 'Code 02b · version 1.0 · 16/11/2026. This letter may be shown to investors. It contains no financial terms: these are in the Transaction Sheet, which is confidential. The Spanish text prevails.',
      'campos' => ['titular' => 'Owner (name or company, ID or registration)', 'como' => 'Signs as', 'proyecto' => 'Project (NEXBISSA reference and description)', 'ubicacion' => 'General location', 'inversores' => 'Investors to whom presentation is authorised', 'plazo' => 'Term of the authorisation', 'ficha' => 'Referenced Transaction Sheet (code and date)', 'exclusiva' => 'Exclusivity'],
      'excl' => ['no' => 'No (the owner is free to sell to others; only the investors introduced are protected)', 'si' => 'Yes, for the stated term'],
      'cl' => [
        '1. Authorisation.' => 'The Owner, as owner of the Project or holding sufficient authority from its owners, authorises%EXCL% GO2RING, S.L. (Spanish tax ID B09664772), trading as NEXBISSA ("NEXBISSA"), to present the Project to the investors listed above and to provide them with the information and documents the Owner approves.',
        '2. Protected investors.' => '%CL2%',
        '3. Scope: intermediation, not agency.' => 'NEXBISSA acts as an intermediary. It has no authority to negotiate on a binding basis, accept offers, sign, bind the Owner, receive money or payments on the Owner\'s behalf, or give guarantees. Every decision and signature belongs to the Owner.',
        '4. Use of this letter.' => 'NEXBISSA may show this letter to the authorised investors as evidence of its engagement. Matters not covered here are governed by the NEXBISSA Framework Agreement and the Transaction Sheet signed by the Owner, which prevail.',
        '5. Revocation.' => 'The Owner may revoke this authorisation in writing. Revocation takes effect when NEXBISSA receives it and does not affect introductions already made or rights already accrued under the Framework Agreement.',
        '6. Signature.' => 'The Owner signs electronically, on paper or on screen, and confirms that the details above are true and that it has authority to sign.'],
      'cl2_no' => 'The Owner remains free to sell or negotiate the Project with any other buyer or investor, directly or through other intermediaries, owing nothing to NEXBISSA for those transactions. In respect of the investors listed above, and of any others NEXBISSA later introduces and the Owner accepts in writing, the Owner will negotiate the Project only through NEXBISSA, on the terms of the Framework Agreement and the Transaction Sheet.',
      'cl2_si' => 'During the stated term, the Owner will not present the Project to other investors or negotiate with them other than through NEXBISSA, on the terms of the Transaction Sheet. For investors introduced by NEXBISSA, protection lasts as set by the Framework Agreement.',
      'excl_txt' => ['no' => ', on a non-exclusive basis,', 'si' => ', on an exclusive basis for the stated term,'], 'nexb' => 'For GO2RING, S.L. (NEXBISSA), in agreement', 'tit' => 'For the Owner'],
  ];
  $r = $X[$lang] ?? $X['es'];
  return $modelo === '2' ? nx_aut_ca($r) : $r;
}

/* Variante 02b-CA: contrata GO2RING, C.A. (Modelo 2), que usa la marca NEXBISSA bajo licencia de su titular. */
function nx_aut_ca($v) {
  if (is_array($v)) { foreach ($v as $k => $x) $v[$k] = nx_aut_ca($x); return $v; }
  return str_replace([
    'GO2RING, S.L. (NIF B09664772), que opera con la marca NEXBISSA', 'GO2RING, S.L. (NIF B09664772), que opera com a marca NEXBISSA', 'GO2RING, S.L. (Spanish tax ID B09664772), trading as NEXBISSA',
    'Código 02b · versión 1.0', 'GO2RING, S.L.'],
    ['GO2RING, C.A. (RIF J-50293723-4), sociedad venezolana que opera con la marca NEXBISSA bajo licencia de su titular', 'GO2RING, C.A. (RIF J-50293723-4), sociedade venezuelana que opera com a marca NEXBISSA sob licença do seu titular',
     'GO2RING, C.A. (Venezuelan tax ID RIF J-50293723-4), trading as NEXBISSA under licence from the trade mark owner', 'Código 02b-CA · versión 1.0', 'GO2RING, C.A.'], (string) $v);
}
