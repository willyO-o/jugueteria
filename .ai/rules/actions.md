---
paths:
  - 'app/Domain/**/Actions/**'
---

# Actions

## HTML enriquecido se sanea en servidor con SanitizaHtml
Todo HTML que venga de un editor del admin (o texto con formato de un usuario) pasa por `App\Support\SanitizaHtml::limpiar()` antes de guardarse (lista blanca de etiquetas; quita `on*`, `<script>`, `javascript:`; fuerza `rel="noopener noreferrer"`). Se pinta con `v-html` en admin y storefront, así que nunca confíes en el saneo del front (`AdminRichText` sólo limpia al pegar).

## Toda imagen subida se convierte a WebP al guardar (GD, sin dependencia nueva)
Una Action nunca escribe el `UploadedFile` tal cual: lo pasa por `App\Support\ConvierteImagenWebp` (GD nativo, calidad 82, conserva alpha). Si GD no puede decodificar el origen (o ya es WebP), guarda el binario original sin romper la subida. La extensión final del nombre en disco la decide el conversor, no `getClientOriginalExtension()`. Todo punto de subida de imágenes reutiliza este conversor en vez de un `storeAs()` a pelo.
