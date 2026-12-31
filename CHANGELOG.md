# Cambios

## 2026-12-30 — Una sola base de productos
- Tienda, destacados de portada y Finanzas leen una única base: `admin/data/products.json` (20 productos, 19 activos, 17 con foto, 3 destacados) vía `/admin/api/products.php`; fallback `DATOS.productos` generado de esa misma base, ids canónicos `de-vuelta-a-mi` / `mi-libro-de-contrasenas`, sin portadas locales ni extras duros.
- Sincronizados `index.html`, `admin/index.php` y `admin/api/products.php` con la versión publicada en hogarquesana.com. Sin `config.php`, sin `data/*.json`, sin secretos.

## 2026-12-30 — Edición state of the art
- Repositorio sincronizado con la versión buena vigente de hogarquesana.com.
- Branding revista con sello oficial y Hogar Que Sana by Betty LLC.
- Licencia propietaria, royalties y ownership 100% de la LLC.
- Docs de marca, dashboard, newsletter/noticias/galerías y publicación.
- Plantillas de issues/PR y validación automática HTML/PHP sin desplegar.
- Página: sello oficial, música compacta sin scrolls, casita admin, recetas revista edge to edge, Noticias periódico, Galerías públicas, newsletter con unsubscribe legal.
