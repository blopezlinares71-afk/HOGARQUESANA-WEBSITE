# Hogar Que Sana — sitio web

Repositorio del sitio https://www.hogarquesana.com (Betty López).

## Cómo se publica

1. Los cambios se hacen y se suben a este repositorio en GitHub (rama `main`).
2. En Namecheap, entra a cPanel y abre **Git Version Control**.
3. En el repositorio, abre **Manage** y luego la pestaña **Pull or Deploy**.
4. Pulsa **Update from Remote** para traer la última versión.
5. Pulsa **Deploy HEAD Commit** para publicar: el archivo `.cpanel.yml`
   copia `index.html` a `public_html/`.

## Antes de publicar por primera vez

Haz una copia de respaldo del `index.html` actual en `public_html/`
(por ejemplo, `index-anterior.html`) para poder volver atrás si hace falta.

## Archivos

- `index.html` — página principal renovada (revista editorial de lujo,
  episodios de YouTube, flipbook del libro, sin emojis y sin esquinas redondas).
- `.cpanel.yml` — tarea de despliegue de cPanel.
