# Hogar Que Sana — versión buena vigente

Esta es la versión buena y vigente de https://hogarquesana.com, sincronizada desde el sitio en vivo el 2026-12-30. Todo agente que trabaje en este proyecto debe partir de esta versión. No publicar versiones anteriores: una versión anterior de otro agente rompió la página y fue revertida.

## Estado vigente

- Portada principal intacta, tal como está. No tocarla sin pedirlo Betty.
- Logo oficial: sello circular verde oliva «HOGAR QUE SANA by Betty» en header, footer, barras, flipbook y favicon.
- Música compacta dentro de la pantalla, foto de ARWEN QUEEN completa, sin scrolls visibles en ninguna parte.
- Casita arriba a la derecha para entrar al dashboard administrador (`/admin/`).
- Recetas como revista: tarjetas con foto única arriba y libro completo abierto al abrir cada receta.
- Noticias como periódico elegante, con imagen real de cada noticia (portada del libro y miniaturas de cada capítulo).
- Galerías: solo fotos marcadas públicas en el dashboard; la galería de mamá nace privada.
- Páginas internas edge to edge, de borde a borde. Cero emojis, cero esquinas redondas.
- Tveo oculto por ahora, sin borrar su contenido. No mostrarlo hasta que Betty lo pida.
- Google Tag Manager: GTM-PQ9PCW8B. Analytics propio en `/admin/analytics.js`.

## Estructura

- `index.html`: página publicada actual. Las imágenes viven en `/assets/` del hosting (archivos por hash); este repo no duplica los binarios. Al publicar, subir `index.html` y cualquier asset nuevo a `public_html/assets/`.
- `admin/`: código del dashboard (PHP/CSS/JS y `.htaccess`), sin secretos ni datos.
  - APIs públicas: `/admin/api/products.php`, `/admin/api/news.php`, `/admin/api/gallery.php`, `/admin/api/settings.php`.
  - Newsletter: registro en `/admin/newsletter.php`, sincronizado con la base de suscriptoras del dashboard. Todas las plantillas llevan unsubscribe legal.
  - Productos, Noticias y Galerías se administran desde el dashboard; la página lee de las APIs.
  - Nunca subir al repo: `admin/config.php`, `admin/setup.php`, `admin/data/*.json` reales (suscriptoras, campañas, tokens, Resend), manual privado ni fotos privadas. Solo van los `*.example.json` vacíos y `config.example.php`.

## Cómo publicar

1. Snapshot/respaldo del `index.html` actual en el hosting antes de tocar nada.
2. Subir el nuevo `index.html` y assets nuevos a `public_html/`, permisos 644/755.
3. No tocar `admin/` datos ni la app `/tveo/` del servidor al publicar la página.
4. Verificar en vivo: portada 200, GTM presente, `/admin/login.php` 200 y APIs 200.
5. Si algo se rompe, restaurar el respaldo de inmediato.
