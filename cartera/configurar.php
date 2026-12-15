<?php
/* NEXBISSA · Negocio privado · fijar la clave de acceso (un solo uso).
 * Cuando ya existe una clave, esta página se bloquea. Para cambiarla: borrar privado/datos/cartera.json
 * desde el panel de Strato y volver a abrir esta página. Versión 1.0 · 09/11/2026
 */
declare(strict_types=1);
header('X-Robots-Tag: noindex, nofollow');
$fichero = __DIR__ . '/../privado/datos/cartera.json';
$msg = ''; $hecho = false;
if (is_file($fichero)) { http_response_code(403); $msg = 'La clave ya está configurada. Esta página está bloqueada.'; $hecho = true; }
elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $a = (string) ($_POST['a'] ?? ''); $b = (string) ($_POST['b'] ?? '');
  if (strlen($a) < 10) $msg = 'Use al menos 10 caracteres.';
  elseif ($a !== $b) $msg = 'Las dos claves no coinciden.';
  elseif (file_put_contents($fichero, json_encode(['hash' => password_hash($a, PASSWORD_DEFAULT), 'fecha' => date('c')]), LOCK_EX) === false) $msg = 'No se pudo guardar la clave.';
  else { $msg = 'Clave guardada. Ya puede entrar en /cartera/negocioprivado.php. Esta página queda bloqueada.'; $hecho = true; }
}
?><!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>Configurar acceso · Negocio privado</title><link rel="stylesheet" href="../assets/styles.css">
<style>.box{max-width:440px;margin:72px auto;background:#fff;border:1px solid var(--borde);padding:32px}.box input{width:100%;padding:12px 48px 12px 12px;border:1px solid var(--borde);font:inherit;margin:0}.pw{position:relative;margin:8px 0 14px}.eye{position:absolute;right:4px;top:50%;transform:translateY(-50%);border:0;background:none;padding:8px;cursor:pointer;color:var(--acero-texto);line-height:0}</style></head>
<body style="background:var(--hormigon)"><div class="box">
<p class="eyebrow">Negocio privado</p><h1 class="h-section" style="font-size:30px">Clave de acceso</h1>
<?php if ($msg): ?><p class="alert" style="margin-top:14px"><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<?php if (!$hecho): ?>
<form method="post" autocomplete="off" style="margin-top:16px">
<label class="small" for="a">Nueva clave (mínimo 10 caracteres)</label><div class="pw"><input id="a" name="a" type="password" required minlength="10"><button type="button" class="eye" aria-label="Mostrar clave" title="Mostrar clave" onclick="var i=this.previousElementSibling,v=i.type==='password';i.type=v?'text':'password';this.setAttribute('aria-pressed',v);this.title=this.ariaLabel=v?'Ocultar clave':'Mostrar clave';"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg></button></div>
<label class="small" for="b">Repita la clave</label><div class="pw"><input id="b" name="b" type="password" required minlength="10"><button type="button" class="eye" aria-label="Mostrar clave" title="Mostrar clave" onclick="var i=this.previousElementSibling,v=i.type==='password';i.type=v?'text':'password';this.setAttribute('aria-pressed',v);this.title=this.ariaLabel=v?'Ocultar clave':'Mostrar clave';"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg></button></div>
<button class="btn btn--dark" type="submit">Guardar clave</button>
</form>
<?php endif; ?>
</div></body></html>
