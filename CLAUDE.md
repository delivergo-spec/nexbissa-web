# Notas para Claude

- PHP sin framework. `privado/area/nucleo.php` reúne las funciones comunes: `nx_leer`, `nx_modificar(nombre, fn(&$d))`, `nx_exigir`, `nx_cabecera`, `nx_pie`, `nx_csrf_campo`/`nx_csrf_ok`, `nx_post`, `nx_registro`, `nx_nueva_ref`.
- La CSP del área privada bloquea scripts en línea: no usar `<script>` inline ni `onclick` ahí.
- Tras subir un PHP, el servidor tarda 10–20 s en servir la versión nueva (opcache).
- Antes de cambiar producción: copia de seguridad, `php -l`, aprobación de Luis.
- No escribir nunca claves, datos de usuarios, códigos de acceso ni números de documentos de identidad.
- Asistente de la web (`privado/ia.php`): cada vez que cambie la oferta, una línea de negocio, una página o un formulario, actualizar sus instrucciones en el mismo cambio. Su papel es abrir oportunidades: proponer siempre el paso siguiente y no responder solo con «no».
