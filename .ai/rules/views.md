---
paths:
  - 'resources/views/**'
---

# Views

## Documento imprimible = Blade autocontenida con su propia entrada de Vite (no una página Inertia del panel)
Las hojas para imprimir o bajar en PDF son vistas Blade sueltas con su CSS dentro de la vista: son papel, siempre blancas, y no deben seguir el tema oscuro del panel ni depender de sus hojas. Cada una tiene su entrada en `vite.config.js` que maneja «Imprimir» (`window.print`, `@page A4`) y «Descargar PDF» con html2pdf.js importado bajo demanda. El controlador del panel devuelve `view(...)` en vez de `Inertia::render` y conserva su permiso; los tests usan `assertViewIs` + `assertSee`, y necesitan `npm run build` (la directiva `@vite` lee el manifiesto).

## Utilidades ya disponibles
`resources/js/Utils/documentoImprimible.js` (`montarDocumentoImprimible()`: botones, html2pdf bajo demanda, API en `window[nombreGlobal]`) y `useImprimirDocumento()` para imprimir una hoja sin salir de una pantalla Vue (iframe fuera de la vista, nunca `display:none`). Todavía ninguna vista las usa.
