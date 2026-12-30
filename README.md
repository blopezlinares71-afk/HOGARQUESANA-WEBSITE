<div align="center">

<img src="https://hogarquesana.com/assets/f8670cca6d8d5d93.png" alt="Sello oficial de Hogar Que Sana" width="220">

# HOGAR QUE SANA

### *by Betty López*

**Hogar Que Sana by Betty LLC** · Empresa registrada

**La casa editorial de Betty · Revista digital de lujo**

[hogarquesana.com](https://hogarquesana.com) · [@hogar_que_sana](https://www.instagram.com/hogar_que_sana) · [YouTube](https://www.youtube.com/@hogar_que_sana)

![Versión](https://img.shields.io/badge/versi%C3%B3n-buena%20vigente-556B2F?style=flat-square)
![Estado](https://img.shields.io/badge/estado-en%20vivo-B08D3E?style=flat-square)
![Edición](https://img.shields.io/badge/edici%C3%B3n-revista%20editorial-6E1423?style=flat-square)

</div>

---

## La edición vigente

Esta es la **versión buena y vigente** de [hogarquesana.com](https://hogarquesana.com), sincronizada desde el sitio en vivo el **30 de diciembre de 2026**. Todo agente que trabaje en este proyecto parte de aquí. No publicar versiones anteriores: una versión anterior rompió la página y fue revertida.

> *Una casa que sana se lee como una revista: portada intacta, páginas edge to edge y cada sección con su propio ritual.*

## En esta edición

| Sección | De qué va |
|---|---|
| **Portada** | La entrada de la casa, intacta, tal como la aprobó Betty. |
| **Manifiesto** | La historia y la voz de Hogar Que Sana. |
| **Tienda** | «De vuelta a mí», «Mi Libro de Contraseñas» y «Mi Memoria Viva», desde la base de productos del dashboard. |
| **Episodios** | La miniserie *De Vuelta a Mí* en YouTube. |
| **Sala de música** | ARWEN QUEEN, compacta, foto completa y sin scrolls visibles. |
| **Noticias de la casa** | Periódico elegante: lanzamiento del libro y cada capítulo con su artículo e imagen real. |
| **Recetas con intención** | Foto única por receta y libro completo abierto, como revista. |
| **Galerías** | Solo fotos marcadas públicas en el dashboard. La galería de mamá nace privada. |
| **Finanzas, Legado, Talleres, Tertulias, Letras que Sanan, Juegos** | El universo completo de la casa. |
| **Newsletter** | Registro sincronizado con el dashboard, plantillas editoriales y unsubscribe legal. |

*Tveo permanece oculto por ahora, sin borrar su contenido, hasta que Betty lo pida.*

## La marca

- **Sello oficial:** círculo verde oliva en relieve sobre papel crema, casa de trazo fino, corazón dorado, laureles y «by Betty» en script.
- **Paleta:** verde oliva `#556B2F` · dorado `#B08D3E` · vino editorial `#6E1423` · crema · salvia · blanco cálido.
- **Tipografía:** titulares editoriales serif, texto limpio y script solo para la firma.
- **Reglas de la casa:** cero emojis, cero esquinas redondas, cero scrolls visibles, páginas internas edge to edge, móvil perfecto, iconos originales.

## Detrás de la revista

- `index.html` — la página publicada actual. Las imágenes viven en `/assets/` del hosting; este repo no duplica los binarios.
- `admin/` — dashboard privado: Resumen, Analytics, Productos, Noticias, Galerías, Newsletter y Ajustes, con menú a la izquierda y casita de entrada desde la página.
  - APIs públicas: `/admin/api/products.php` · `/admin/api/news.php` · `/admin/api/gallery.php` · `/admin/api/settings.php`
  - Google Tag Manager `GTM-PQ9PCW8B` y analytics propio en `/admin/analytics.js`.
  - **Nunca en este repo:** `config.php`, `setup.php`, datos reales de suscriptoras o campañas, claves de Resend, manual privado ni fotos privadas. Solo ejemplos vacíos.

## Cómo publicar una nueva edición

1. Snapshot y respaldo del `index.html` actual en el hosting, antes de tocar nada.
2. Subir el nuevo `index.html` y assets nuevos a `public_html/`, permisos 644/755.
3. No tocar los datos de `admin/` ni la app `/tveo/` al publicar la página.
4. Verificar en vivo: portada, GTM, `/admin/login.php` y APIs respondiendo.
5. Si algo se rompe, restaurar el respaldo de inmediato.

---

<div align="center">

*Hogar Que Sana — volver a ti, una página a la vez.*

**Hogar Que Sana by Betty LLC**

## Licencia

Copyright © 2026 **Hogar Que Sana by Betty LLC**, empresa registrada. Software propietario, todos los derechos reservados. Nadie puede copiar, usar, modificar, distribuir ni crear derivados sin permiso escrito. Los royalties y el ownership son 100% de Hogar Que Sana by Betty LLC. Sin licencia open source. Ver [LICENSE](LICENSE).

</div>
