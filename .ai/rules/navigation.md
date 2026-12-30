---
paths:
  - 'resources/js/Components/Admin/Navigation/**'
---

# Navigation

## Pantalla nueva del panel: ítem directo o pestaña de un hub (adminNavigation.js)
El sidebar se define SOLO en `adminNavigation.js`. Uso diario = ítem directo. Parametrización o auxiliar de un tema existente = pestaña (`tabs`) de un hub (hoy sólo «Accesos») — el sidebar no debe crecer; `AdminLayout` dibuja la barra (`AdminSectionTabs`), las páginas no la declaran. Cada pestaña es su propia ruta/página: URL, controlador y permiso no cambian. `routeName` y `permission` de ese archivo los valida `NavegacionAdminTest` (permiso = el que exige `AutorizarPermisoAdmin` para esa ruta). Placeholders «Pronto» (`soon: true`): dentro de un hub van atenuados al final de su barra; un hub sin pestañas con pantalla accesibles se oculta. El ítem activo lo decide `Utils/navegacionAdmin.js`: gana la ruta MÁS ESPECÍFICA; no compares URLs a mano en componentes. Breadcrumbs de una pantalla de hub: grupo › hub › pantalla.
