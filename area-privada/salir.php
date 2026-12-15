<?php
require __DIR__ . '/../privado/area/nucleo.php';
nx_sesion();
$l = nx_lang();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && nx_csrf_ok()) {
  if (!empty($_SESSION['nx_email'])) nx_registro($_SESSION['nx_email'], 'cierra sesión');
  nx_cerrar();
}
header('Location: ./?lang=' . $l, true, 303);
