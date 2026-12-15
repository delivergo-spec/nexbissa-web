<?php
/* NEXBISSA — «Cómo funciona»: guía del equipo dentro del área privada. Muestra primero lo que corresponde al papel
 * de cada persona en sus proyectos. Solo para el equipo y administración. Textos en privado/area/textos-ayuda.php. */
require __DIR__ . '/../privado/area/nucleo.php';
$u = nx_exigir();
$a = nx_area();
$admin = nx_es_admin($u);
$miCod = $admin ? '' : nx_codigo_de($u, $a);
if (!$admin && !$miCod) { header('Location: panel.php'); exit; }
if ($miCod && empty($a['usuarios'][$u]['guia'])) nx_modificar('area', function (&$x) use ($u) { if (isset($x['usuarios'][$u])) $x['usuarios'][$u]['guia'] = date('c'); });
$G = nx_ayuda();
$mios = $admin ? [] : nx_mis_papeles($u, $a);
$rec = t('rec');
$yo = $a['usuarios'][$u] ?? [];
nx_cabecera('Cómo funciona', $u);
?>
<section class="section section--hormigon ap-top"><div class="wrap stack" style="gap:32px">
<div class="stack" style="gap:8px">
<p class="eyebrow">Guía del equipo NEXBISSA</p>
<h1 class="h-section">Cómo funciona</h1>
<p class="ap-text" style="max-width:68ch">Qué hace cada persona del equipo, qué ve, qué firma y cómo cobra, y por qué pasos va un proyecto. Si algo no queda claro, al final tiene cómo consultarlo.</p>
</div>

<nav class="ap-toc" aria-label="Contenido">
<a href="#esencial">Lo esencial</a><a href="#ejemplo">Ejemplo de principio a fin</a><a href="#papeles">Papeles</a><a href="#recorrido">Recorrido de un proyecto</a><a href="#interesados">Interesados</a><a href="#seguimiento">Seguimiento interno</a><a href="#papel">Papel y en persona</a><a href="#cobro">Del cierre al cobro</a><a href="#honorarios">Honorarios</a><a href="#documentos">Documentos</a><a href="#faq">Preguntas frecuentes</a><a href="#dudas">Dudas</a>
</nav>

<div class="ap-box" id="esencial">
<h2 class="ap-h">Lo esencial en un minuto</h2>
<ol class="ap-rules">
<?php foreach ($G['esencial'] as $r): ?><li><b><?= e($r[0]) ?>.</b> <?= e($r[1]) ?></li><?php endforeach; ?>
</ol>
</div>

<?php $X = $G['ejemplo']; $ACT = ['T' => 'Titular', 'N' => 'NEXBISSA', 'E' => 'Equipo', 'I' => 'Interesado'];
$tot = array_sum(array_column($X['honorario'], 1)); $cost = array_sum(array_column($X['costes'], 1)); $base = $tot - $cost;
$eur = function ($n) { return number_format($n, 0, ',', '.') . ' €'; }; ?>
<div class="ap-box ap-ej" id="ejemplo">
<h2 class="ap-h">Ejemplo: un proyecto de principio a fin</h2>
<p class="ap-text" style="max-width:72ch"><?= e($X['intro']) ?></p>
<p class="small ap-ej-aviso"><?= e($X['aviso']) ?></p>
<p class="ap-ej-ley"><?php foreach ($ACT as $k => $v): ?><span class="ap-act ap-act--<?= $k ?>"><?= e($v) ?></span><?php endforeach; ?></p>
<ol class="ap-ej-rail" aria-label="Fases">
<?php $n = 0; foreach ($X['fases'] as $f => $t): $n++; ?><li><a href="#fase-<?= e($f) ?>"><b><?= $n ?></b> <?= e($t) ?></a></li><?php endforeach; ?>
</ol>
<div class="ap-ej-tl">
<?php $fa = ''; $n = 0; foreach ($X['pasos'] as $pa): if ($pa[1] !== $fa): $fa = $pa[1]; $n++; ?>
<h3 class="ap-ej-fase" id="fase-<?= e($fa) ?>"><span><?= $n ?></span> <?= e($X['fases'][$fa]) ?></h3>
<?php endif; ?>
<div class="ap-ej-paso">
<div class="ap-ej-dia"><?= e($pa[0]) ?></div>
<div class="ap-ej-card">
<p class="ap-ej-tit"><b><?= e($pa[2]) ?></b> <?php foreach (explode(' ', $pa[3]) as $k): ?><span class="ap-act ap-act--<?= e($k) ?>"><?= e($ACT[$k]) ?></span><?php endforeach; ?></p>
<p><?= e($pa[4]) ?></p>
<p class="ap-ej-pie"><span>En la plataforma: <b><?= e($pa[5]) ?></b></span><?php if ($pa[6]): ?><span class="ap-ej-doc"><?= e($pa[6]) ?></span><?php endif; ?></p>
</div></div>
<?php endforeach; ?>
</div>

<div class="ap-ej-num">
<h3>Las cifras del ejemplo <span class="small">(en euros, sin IVA, sumando los dos tramos)</span></h3>
<div class="ap-ej-calc">
<?php foreach ($X['honorario'] as $h): ?><div><span><?= e($h[0]) ?></span><b><?= $eur($h[1]) ?></b></div><?php endforeach; ?>
<div class="ap-ej-sum"><span>Honorario total de NEXBISSA</span><b><?= $eur($tot) ?></b></div>
<?php foreach ($X['costes'] as $c): ?><div><span>− <?= e($c[0]) ?>, coste aprobado</span><b>− <?= $eur($c[1]) ?></b></div><?php endforeach; ?>
<div class="ap-ej-sum"><span>Base que se reparte (Hoja de reparto D6)</span><b><?= $eur($base) ?></b></div>
</div>
<div class="ap-ej-bar" role="img" aria-label="Reparto de la base">
<?php foreach ($X['reparto'] as $r): ?><span class="ap-ej-bar--<?= e($r[0]) ?>" style="width:<?= (int) $r[2] ?>%"><?= (int) $r[2] ?> %</span><?php endforeach; ?>
</div>
<div class="ap-ej-calc">
<?php foreach ($X['reparto'] as $r): ?><div><span><i class="ap-ej-dot ap-ej-bar--<?= e($r[0]) ?>"></i><?= e($r[1]) ?> · <?= (int) $r[2] ?> %</span><b><?= $eur($base * $r[2] / 100) ?></b></div><?php endforeach; ?>
</div>
<p class="small">Cada tramo se reparte cuando se cobra: aquí, la mitad al cierre y la otra mitad un año después. El ingeniero externo cobra sus 3.000 € según su orden O3, aunque la operación no hubiera cerrado. Si Grupo B no hubiera pagado, la base sería la parte de Empresa A menos el coste.</p>
</div>
</div>

<div class="stack" style="gap:16px" id="papeles">
<h2 class="ap-h">Papeles en un proyecto</h2>
<p class="ap-text" style="max-width:68ch">En cada proyecto usted participa con un papel. Puede tener papeles distintos en proyectos distintos.<?php if ($mios): ?> Sus papeles actuales están destacados.<?php endif; ?></p>
<div class="ap-roles">
<?php $orden = array_merge($mios, array_diff(array_keys($G['papeles']), $mios)); foreach ($orden as $k): $r = $G['papeles'][$k]; $mio = in_array($k, $mios, true); ?>
<article class="ap-role<?= $mio ? ' ap-role--mio' : '' ?>" id="papel-<?= e($k) ?>">
<h3><?= e($r[0]) ?><?= $mio ? ' <span class="state state--ok">Su papel</span>' : '' ?></h3>
<p><?= e($r[1]) ?></p>
<dl><dt>Qué ve</dt><dd><?= e($r[2]) ?></dd><dt>Qué firma</dt><dd><?= e($r[3]) ?></dd><dt>Cómo cobra</dt><dd><?= e($r[4]) ?></dd></dl>
</article>
<?php endforeach; ?>
</div>
</div>

<div class="ap-box" id="recorrido">
<h2 class="ap-h">Recorrido de un proyecto</h2>
<ol class="ap-flow">
<?php foreach ($G['recorrido'] as $k => $r): ?><li><b><?= e($rec[$k][0] ?? $k) ?></b><span><?= e($r[0]) ?></span><span class="small">Actúa: <?= e($r[1]) ?></span></li><?php endforeach; ?>
</ol>
<p class="small">Si el comité decide no seguir, el proyecto queda como DESCARTADO y se explica al titular.</p>
</div>

<div class="ap-box" id="interesados">
<h2 class="ap-h">Interesados: de «Me interesa» a la introducción</h2>
<ol class="ap-flow">
<?php foreach ($G['interesados'] as $r): ?><li><b><?= e($r[0]) ?></b><span><?= e($r[1]) ?></span></li><?php endforeach; ?>
</ol>
<p class="small">En cualquier paso puede quedar como NO SIGUE o, si el titular no acepta, como Alta RECHAZADA. Quien trajo al interesado ve en qué paso está.</p>
</div>

<div class="ap-box" id="seguimiento">
<h2 class="ap-h">Seguimiento interno</h2>
<ul class="ap-list">
<li>Cada proyecto tiene un bloque <b>Seguimiento interno del equipo</b> que no ven el titular ni los interesados.</li>
<li><b>Tareas:</b> texto, responsable y fecha. Cada persona marca como hechas las suyas. Las tareas pendientes aparecen también en «Mis proyectos y tareas».</li>
<li><b>Notas:</b> llamadas, acuerdos y dudas. Al guardarlas se avisa por correo a quien tiene acceso completo al proyecto.</li>
<li><b>Invitaciones:</b> administración le invita a un proyecto con un papel, una tarea y una forma de cobro. Usted acepta o no; el acceso completo llega cuando consta firmado su documento.</li>
<li>Escriba solo lo necesario para el proyecto, sin datos personales que no hagan falta.</li>
</ul>
</div>

<div class="ap-box" id="papel">
<h2 class="ap-h">Papel y en persona</h2>
<p class="ap-text" style="max-width:72ch">No todos los clientes usan la plataforma. El recorrido es el mismo; lo que cambia es el canal. Lo firmado en papel vale desde que se firma, y se registra en la plataforma para que todo el equipo vea el mismo expediente.</p>
<ol class="ap-flow">
<?php foreach ($G['papel'] as $r): ?><li><b><?= e($r[0]) ?></b><span><?= e($r[1]) ?></span></li><?php endforeach; ?>
</ol>
<p class="small">Impresos: <a href="imprimir.php?doc=alta" target="_blank">formulario de alta del titular ↗</a> · <a href="imprimir.php?doc=alta&amp;puerta=valorar" target="_blank">formulario de partner ↗</a> (cambie el idioma arriba del impreso). La hoja de visita, el acuse de entrega y la ficha anónima para firmar están en cada proyecto. <a href="alta-presencial.php">Registrar un alta presencial →</a></p>
</div>

<div class="ap-box" id="cobro">
<h2 class="ap-h">Del cierre al cobro</h2>
<ol class="ap-flow">
<?php foreach ($G['cobro'] as $r): ?><li><b><?= e($r[0]) ?></b><span><?= e($r[1]) ?></span></li><?php endforeach; ?>
</ol>
</div>

<div class="ap-box" id="honorarios">
<h2 class="ap-h">Honorarios en breve</h2>
<ul class="ap-list"><?php foreach ($G['honorarios'] as $r): ?><li><?= e($r) ?></li><?php endforeach; ?></ul>
<p class="small">Las cifras por tipo de operación están en la Política de honorarios y participaciones. Pídala a administración.</p>
</div>

<div class="dossier" id="documentos">
<p class="dossier-head"><strong>Documentos que verá mencionados</strong> <span class="small">· se firman por firma electrónica o en papel</span></p>
<table><thead><tr><th>Código</th><th>Documento</th><th>Para qué</th></tr></thead><tbody>
<?php foreach ($G['documentos'] as $r): ?><tr><td><b><?= e($r[0]) ?></b></td><td><?= e($r[1]) ?></td><td class="small"><?= e($r[2]) ?></td></tr><?php endforeach; ?>
</tbody></table>
</div>

<div class="ap-box" id="faq">
<h2 class="ap-h">Preguntas frecuentes</h2>
<div class="ap-faq">
<?php foreach ($G['faq'] as $r): ?><details><summary><?= e($r[0]) ?></summary><p><?= e($r[1]) ?></p></details><?php endforeach; ?>
</div>
</div>

<div class="ap-box ap-partner" id="dudas">
<h2 class="ap-h">¿Dudas?</h2>
<p class="ap-text">Escríbanos a <a href="mailto:access@nexbissa.com?subject=<?= rawurlencode('Duda sobre el área privada') ?>">access@nexbissa.com</a>.</p>
<p class="ap-citas"><?= nx_cita_boton('primera', ['nombre' => $yo['nombre'] ?? '', 'email' => $u, 'ref' => $miCod], 'Agendar una reunión con el equipo') ?></p>
</div>
</div></section>
<?php nx_pie();
