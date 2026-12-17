# nexbissa-web

Código de la web pública y la plataforma privada de NEXBISSA (nexbissa.com). Repositorio privado.

- Web pública estática en `/es`, `/en` y `/pt-br`.
- Plataforma privada en PHP sin base de datos: `area-privada/` (pantallas), `privado/` (núcleo y funciones), `cartera/` (fichas y selecciones privadas para inversores).
- Los datos viven en el servidor, en `privado/datos/*.json`, y **no están en este repositorio**. Tampoco las configuraciones con claves (`config-*.php`), documentos, salas de datos ni copias.

## Despliegue
Hoy se publica subiendo archivos al espacio web de Strato (raíz `/nexbissa`). Antes de sustituir un archivo se guarda una copia `bak-<nombre>-<fecha>.txt` en `/nexbissa/privado`.

## Reglas
- Ningún cambio se publica sin aprobación de Luis.
- No subir secretos ni datos personales al repositorio.
- Actualizar este repositorio exportando desde `area-privada/exportar-codigo.php` (solo administradores).

## Fotos de la portada v2
`assets/img/nx-*.jpg` están solo en el servidor (no en el repositorio). Son de Unsplash, con licencia Unsplash (uso comercial libre, sin atribución obligatoria): energía 3J2FB7BItdA, infraestructura ZjmKvH9pBrM, logística 9cCeS9Sg6nU, tecnología M5tzZtFCOfs, Madrid UfTH3gNcSJc, São Paulo 0phxYpfFHpg, franja 2987j1bsfxo (identificadores de unsplash.com/photos/…).
Más fotos (16/12/2026): líneas de negocio, proyectos 91AQt9p4Mo8, suministro -subrrYxv8A, expansión KB9r_hTzyeQ; portada de Suministro U9_pRASawlc (nx-sup-hero2; la anterior XrDbdmqsPdk se retiró porque mostraba el nombre real del barco); sector crecimiento Wm8opOd-MDE.
Venezuela (ficha del corredor, 17/12/2026): X-o-Pd_FRU4 (nx-venezuela.jpg), balancín petrolero.
