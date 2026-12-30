# Validación automática

GitHub no permitió a la integración crear `.github/workflows/validar.yml` (permiso de workflows). El archivo listo para pegar cuando Betty autorice ese permiso:

```yaml
name: Validar la casa
on: [push, pull_request]
permissions:
  contents: read
jobs:
  validar:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - name: Sin secretos conocidos
        run: |
          test ! -f admin/config.php
          test ! -f admin/setup.php
          test ! -f admin/data/subscribers.json
          test ! -f admin/data/campaigns.json
          test ! -f admin/data/resend.json
      - name: PHP sintaxis
        run: find admin -name '*.php' -print0 | xargs -0 -n1 php -l
      - name: HTML presente y marca
        run: |
          test -s index.html
          grep -qi "Hogar Que Sana" index.html
          grep -q "GTM-PQ9PCW8B" index.html
```

Validación sin desplegar: publicar siempre manual con respaldo.
