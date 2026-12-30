---
paths:
  - 'resources/js/Layouts/AdminLayout.vue'
  - 'resources/js/Composables/useAdminTheme.js'
---

# Composables

## Modo oscuro del admin: decidir por URL (router.on('navigate')), nunca por onUnmounted de un layout
`useAdminTheme.js` ya NO aplica/limpia `<html data-admin-theme>` desde `onMounted`/`onUnmounted` de un componente. Una página con `layout: null` desmonta el `AdminLayout` persistente — y el hook `unmounted` de Vue se encola como post-render effect, corriendo DESPUÉS de que el `<script setup>` de la página nueva ya se ejecutó. Cualquier intento de reponer el atributo desde el componente que monta pierde esa carrera (bug real en tienda-ropa: volvía el admin a modo claro).

Ahora: `theme` es un `useStorage` de VueUse (persistente, sync entre pestañas) y un único listener global `router.on('navigate')` (registrado una vez, en el propio composable) decide el atributo por `window.location.pathname.startsWith('/admin')` en cada visita de Inertia, más un `watch(theme, aplicar)` para cuando el usuario cambia el tema. No añadir de nuevo `clearAdminThemeAttr()` ni lógica de tema en `onMounted`/`onUnmounted` de ningún componente — cualquier página nueva del admin (con o sin `layout: null`) sólo necesita llamar `useAdminTheme()` una vez.
