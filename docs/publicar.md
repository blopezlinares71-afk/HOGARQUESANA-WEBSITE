# Publicar con respaldo

1. Partir siempre de la versión buena vigente de este repo.
2. Snapshot del hosting y respaldo fechado del `index.html` actual.
3. Extraer imágenes a `/assets/` por hash; index ligero.
4. Subir `index.html` y assets nuevos, permisos 644/755, sha256 verificado.
5. No tocar datos de `admin/` ni la app `/tveo/`. Nunca restaurar `setup.php`.
6. Verificar en vivo: portada, GTM, newsletter, tienda, noticias, galería, `/admin/login.php` y APIs.
7. Si algo se rompe, restaurar el respaldo de inmediato y avisar a Betty.
8. Actualizar este repo con la versión publicada, sin secretos.
