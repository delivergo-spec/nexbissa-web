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
