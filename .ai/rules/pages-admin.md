---
paths:
  - 'resources/js/Components/Admin/Date/**,resources/js/Pages/Admin/**'
---

# Pages Admin

## Filtro de rango de fechas: usar DateRangeFilter.vue, nunca dos `<input type=date>` sueltos
Todo filtro admin con `desde`/`hasta` (rango, no una fecha suelta de formulario) usa `Components/Admin/Date/DateRangeFilter.vue` — un solo control (`v-model:fecha-desde`/`v-model:fecha-hasta`, strings 'YYYY-MM-DD', mismo formato que `FiltroDeFechas`), no dos inputs nativos lado a lado. Envuelve `@vuepic/vue-datepicker` (carga perezosa JS+CSS, mismo patrón que leaflet/MDI) con atajos en español (`Utils/rangosDeFecha.js#rangosRapidos`) y la piel del admin — nunca su propio input: el trigger es un `<button>` con la skin `input-admin`-like vía slot `#trigger` (el wrapper interno de la librería ya trae el `onClick` que abre el menú, no hace falta cablearlo). El color de la librería (`--dp-*`) está mapeado UNA vez en `admin-theme-variables.css` apuntando a `var(--admin-*)` — sigue el tema claro/oscuro solo, nunca dupliques esas variables bajo `[data-admin-theme='dark']`. Los `<input type="date">` de una sola fecha en formularios no son esto: se quedan como están.
