---
paths:
  - 'resources/js/Pages/Admin/**'
  - 'resources/js/Components/Admin/**'
  - resources/js/Layouts/AdminLayout.vue
  - resources/css/admin-theme-variables.css
  - resources/css/admin-components.css
  - resources/css/admin.css
  - 'app/Http/Controllers/Admin/**'
  - 'app/Http/Requests/Admin/**'
  - 'resources/css/admin*.css'
---

# Admin (Control Center)

Fuente de verdad de esta sección: skill **`mariplace-admin-control-center`**. Actívala antes de tocar cualquier pantalla, componente, token o ruta del panel privado. El storefront y el admin son **hermanos que no compiten**: cada uno manda en su árbol y **maneja sus propios estilos**. Nunca mezcles los dos sistemas en un mismo componente.

## Layout base propio — nunca el del storefront
Todo `Pages/Admin/**` usa `AdminLayout.vue` (sidebar + topbar), como **layout persistente de Inertia**, con el mismo patrón que el storefront en `resources/js/app.js`:

```js
if (name.startsWith('Admin/'))      { module.default.layout ??= AdminLayout; }
else if (name.startsWith('Storefront/')) { module.default.layout ??= StorefrontLayout; }
```

Las páginas del admin NO envuelven su contenido en `<AdminLayout>`; su `<template>` empieza directo con el contenido (encabezado `AdminPageHeader` + cuerpo). Excepciones (login del admin, pantallas de impresión/factura sin shell) → `defineOptions({ layout: X })` o `layout: null`. Prohibido: `StorefrontLayout`, `StoreHeader`, `StoreFooter` dentro del admin — y `AdminLayout` dentro del storefront.

## Estilos propios — misma sintaxis (Bootstrap sobre Tailwind), sistema separado
El admin **reutiliza el mecanismo** de `bootstrap-tailwind-bridge`, no su paleta:

- **Grid:** se reutiliza tal cual el plugin `row` / `col-{bp}-*` / `offset-*` / `container` (`resources/css/bootstrap-grid.plugin.js`) para layouts de formularios y paneles.
- **Color:** namespace propio. Los tokens `--admin-*` (RGB `R G B`) viven **solo** en `resources/css/admin-theme-variables.css` (NO en `theme-variables.css`), y se registran en `tailwind.config.js` con `withOpacity` bajo prefijo **`admin-*`**: `bg-admin-primary`, `bg-admin-primary-soft`, `bg-admin-surface`, `text-admin-text`, `text-admin-text-secondary`, `border-admin-border`, `bg-admin-success/10`, etc. Nunca uses en el admin los tokens del storefront (`bg-primary`, `text-muted`, `bg-danger`) ni al revés. Nada de hex arbitrario (`bg-[#635BFF]`).
- **Componentes CSS:** el admin tiene los suyos en `resources/css/admin-components.css` (`@layer components` con `@apply`): `.btn-admin`, `.btn-admin-primary`, `.btn-admin-ghost`, `.badge-admin-*`, `.card-admin`, etc. NO reutilices `.btn-*` / `.badge-*` / `.card` del storefront.
- **Radios:** el admin define sus propios radios explícitos: botones/inputs 8px, cards 12px, diálogos 14px, badges 6px. No dependas del `--radius-*` global.
- **Tipografía:** Inter (`system-ui` fallback). La tipografía del storefront se define aparte.
- **Modo oscuro:** sólo el admin lo tiene (el storefront no). Se implementa redefiniendo los tripletes `--admin-*` bajo `:root[data-admin-theme="dark"]` y `@media (prefers-color-scheme: dark)` en `admin-theme-variables.css` — **nunca** con variantes `dark:` de Tailwind en los componentes. El composable `resources/js/Composables/useAdminTheme.js` marca `<html data-admin-theme>` (persistido con `useStorage` de VueUse en `localStorage['mp-admin-theme']`) y decide ponerlo o quitarlo según la URL actual en cada `router.on('navigate')` — nunca desde `onMounted`/`onUnmounted` de un componente (ver `.ai/rules/composables.md`); un script inline guardado en `app.blade.php` evita el parpadeo en la carga inicial. `AdminChart` reacciona al tema.
- **Sin `<style>` en los `.vue`.** El CSS custom del admin va en `resources/css/admin.css` como `@layer components` con `@apply`. **Prefijo obligatorio para toda clase custom del admin: `mp-admin-`** (`mp-admin-shell`, `mp-admin-sidebar`, `mp-admin-table`). El prefijo `mp-` a secas es del storefront.
- Las tres hojas del admin se importan en `resources/css/app.css` después de las del storefront:
  `@import './admin-theme-variables.css';` · `@import './admin-components.css';` · `@import './admin.css';`

## Estructura de `Components/Admin`
Subgrupos por dominio (no plano): `Navigation/` (sidebar, topbar, command palette, `adminNavigation.js`), `DataTable/` (`AdminTable`, `AdminTableToolbar`, `AdminFilterBar`, `AdminPagination`), `Charts/` (`AdminChart`), `Feedback/` (`AdminBadge`, `AdminEmptyState`, `AdminModal`), `Forms/` (`AdminFormSection`), `common/` (`AdminCard`, `AdminPageHeader`, `AdminStatCard`, `AdminDescriptionList`, `AdminIcon`). Composables en `resources/js/Composables/` (`useAdminTheme`, `useDebounce`). Imports siempre con alias `@/`. Ver `js.md#estructura-de-carpetas-de-resourcesjs`.

## Gráficas
Una sola librería: **ApexCharts** (`apexcharts` + `vue3-apexcharts`, devDeps). Se usa **sólo** a través de `resources/js/Components/Admin/Charts/AdminChart.vue`, que la carga con `defineAsyncComponent` para mantenerla fuera del bundle inicial y del storefront. Nunca importes `vue3-apexcharts` directo en una página ni añadas una segunda librería de charts.

## Backend y datos
- Árboles separados y explícitos: `app/Http/Controllers/Admin/**`, `app/Http/Requests/Admin/**`, `app/Http/Resources/Admin/**`. Nunca mezclados con `Storefront`. Lógica de negocio en `app/Domain/**` (ver `domain.md`), no en controllers ni en templates Vue.
- Autorización siempre en servidor (policy/permiso), nunca solo en frontend. Roles/permisos vía `laravel-permission-development` si aplica.
- Paginación **server-side** siempre. Filtros/orden/página persisten en la URL (query params) con Inertia partial reloads — nunca solo estado local del componente.
- Antes de crear una primitiva (`AdminTable`, `AdminModal`, `AdminBadge`, `AdminPageHeader`…), búscala en `Components/Admin/**` o `Components/UI/**`.

## SEO / indexación
Todo el admin va **`noindex, nofollow`** (meta o header en `AdminLayout` / middleware). No aplica `storefront-seo` aquí: sin `<SeoHead>`, sin JSON-LD, sin sitemap.

## Tests
Toda feature del admin lleva su test (feature test HTTP: autorización + validación + forma de la respuesta Inertia). Ver `testing-best-practices`.

## Borradores de formularios largos: en el navegador, con VueUse
Para no perder el avance en formularios largos del admin, el borrador vive en el navegador, nunca en endpoints de autoguardado (hosting compartido): texto en localStorage con `useStorage` de `@vueuse/core` y archivos en IndexedDB (`@/Utils/archivosBorrador.js`). Patrón: guarda con `watchDebounced` + `maxWait`, al instante en `visibilitychange`/`pagehide`, restaura solo con aviso y "Descartar", pregunta si la versión del servidor (`updated_at` ISO) cambió, y se retira con `finalizar()` ANTES de enviar (re-guarda en `onFinish` si falló). VueUse está instalado: úsalo antes de escribir composables utilitarios propios.

## Clase custom nueva del admin: comprobar que el nombre no exista ya (las reglas se pisan por orden)
Antes de crear una clase `mp-admin-*` (o `settings-*`), `grep -n "\.nombre" resources/css/admin*.css`. Dos reglas con el mismo selector dentro de `@layer components` NO dan error: se fusionan y gana la que queda más abajo en el CSS compilado, así que una puede anular en silencio el color/borde de la otra (y filtrar sus estilos a un componente ajeno). Una familia de nombres = un solo componente.

## Toda funcionalidad nueva del panel va ligada a permisos (servidor y pantalla)
Ninguna pantalla, acción o botón del panel se agrega sin su permiso. Checklist obligatorio: (1) el módulo existe en `CatalogoPermisos::MODULOS` (o es un permiso especial en `permisosEspeciales()`) y está descrito en `CatalogoPermisos::modulos()` (etiqueta + área, para la matriz de Roles y permisos); (2) el controlador declara `#[Middleware('permiso:{modulo}')]` en la clase (y `permiso:modulo.accion` en un método si la acción necesita un permiso especial) — nunca `can:` en `routes/web.php`; (3) los roles base que deban tenerlo lo llevan en `CatalogoPermisos::roles()` y se corre `RolesYPermisosSeeder` (no destructivo: a un rol existente sólo le suma permisos NUEVOS); (4) el ítem del menú lleva su `permission` en `adminNavigation.js`; (5) en el Vue, todo botón/enlace que escribe se muestra con `usePermisos()` → `v-if="puedeGestionar('{modulo}')"` o `puede('{modulo}.{accion}')` (sólo presentación: el servidor manda); si el texto de una fila es un enlace a editar, deja una versión sin enlace para quien sólo ve; (6) test: acceso con un rol que lo tiene y 403 con uno que no. `AutorizacionAdminTest` falla si una ruta `admin.*` no declara permiso y el grupo `admin` la cierra con 403 por defecto.

## Nombre de la tienda en el panel: siempre desde la base (useMarca), nunca escrito a mano
El nombre que muestra el panel (sidebar, menú móvil, login) es `empresa.nombre_comercial`, compartido como prop `marca` por `HandleInertiaRequests::marca()` (si está vacío cae a `APP_NAME`). En Vue se lee con `useMarca()` (`@/Composables/useMarca.js`) (`nombre`, `inicial`, `faviconUrl`) y la miniatura es `Components/Admin/common/AdminMarcaInicial.vue` (prop `tamano` sm|md): el favicon de `empresa.favicon` si existe y carga, si no la inicial sobre el color primario. No escribirlo a mano.
