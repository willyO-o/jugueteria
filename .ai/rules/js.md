---
paths:
  - 'resources/js/**'
  - resources/js/app.js
---

# Js

## Storefront y Admin separados por path
El storefront público y el admin viven en árboles separados y explícitos: páginas en `Pages/Storefront/**` vs `Pages/Admin/**`, componentes en `Components/Storefront/**` vs `Components/Admin/**`, layouts `StorefrontLayout.vue` vs `AdminLayout.vue`. Nunca un `Pages/Products/` genérico compartido. El storefront usa `StorefrontLayout` (StoreHeader + slot + StoreFooter). Componentes Vue en PascalCase descriptivo; nada de lógica de negocio ni de admin dentro de componentes storefront.

## Nombres de archivos y carpetas (JS / Vue)
- **Componentes `.vue`** — nombre de archivo en **PascalCase** (UpperCamelCase: primera letra mayúscula y, si son varias palabras, cada palabra pegada con su inicial en mayúscula; nada de `kebab-case`, `snake_case` ni inicial minúscula): `StoreHeader.vue`, `AdminSidebarNav.vue`. Un archivo = un componente y el nombre del archivo = el nombre del componente.
- **Carpetas dentro de `resources/js/`** (grupos de componentes, y `Pages/`, `Layouts/`, `Composables/`, `Utils/`) — también en **PascalCase**: `Components/Storefront/Layout/`, `Pages/Admin/Roles/`, `Layouts/`.
- **Módulos JS que NO son componentes** (helpers, config acoplada, mocks, entrypoints) — `camelCase` con **inicial minúscula**: `adminNavigation.js`, `structuredData.js`, `useAdminTheme.js`, `app.js`.
- Excepción ya asentada (no renombrar): la subcarpeta `common/` de cada árbol de componentes va en minúscula a propósito.

## Estructura de carpetas de `resources/js`
```
Components/
  Storefront/{Layout, Seo, common}/     # un subgrupo nuevo por dominio (Catalogo, Cuenta…)
  Admin/{Navigation, DataTable, Charts, Date, Feedback, Forms, common}/
  UI/            # primitivas realmente compartidas por ambos (si surgen)
Composables/     # useAdminTheme, useDebounce (watchDebounced), …
Layouts/  Pages/
```
- Todo import usa el alias `@/` (`@/Components/Storefront/Layout/StoreHeader.vue`) — nunca rutas relativas `../`.
- Datos/config que no son componentes van fuera de `Components/` (`Composables/` o `Utils/`). Excepción: la config acoplada a un grupo vive con él (`Components/Admin/Navigation/adminNavigation.js`, `Components/Storefront/Seo/structuredData.js`).
- Al crear un componente nuevo, colócalo en el subgrupo por dominio; si no encaja en ninguno y no es genuinamente compartido, va en `common/` del árbol que corresponda — no en la raíz de `Components/Storefront` ni `Components/Admin`.
- Páginas Breeze/Auth (`Components/` raíz: `Modal.vue`, `Dropdown.vue`, `TextInput.vue`…) se dejan como están: sólo las usan `Pages/Auth` y `Pages/Profile`.

**Son dos sistemas de diseño distintos, un solo producto.** Cada sección maneja sus propios estilos: layout base, tokens de color y componentes CSS separados. Las reglas de color/CSS/layout de abajo describen el **storefront**; para `Pages/Admin/**` y `Components/Admin/**` manda `admin.md` + skill `mariplace-admin-control-center` (layout `AdminLayout`, tokens `admin-*`, clases `mp-admin-*`, componentes `.btn-admin-*`). Nunca mezcles los dos sets de tokens ni de componentes en un mismo archivo.

## Sin CSS en componentes Vue: usar hoja de estilos + clases del bridge
No usar bloques `<style>` en los `.vue` (aplica a storefront y admin). El CSS custom va en una hoja de estilos independiente importada en `resources/css/app.css` (`storefront.css` para el storefront; `admin.css` para el admin), como `@layer components` con `@apply`. Al maquetar usar las clases del bootstrap-tailwind-bridge: grid estructural con `row`/`col-{bp}-*` (este mecanismo sí es compartido). En el **storefront**: color siempre con tokens semánticos (`bg-primary`, `text-muted`, `border-border`, `bg-danger/10`), componentes con `.btn-*`/`.badge-*`/`.alert-*`/`.card`, prefijo de clase custom **`mp-`** (`mp-container`, `mp-section`). En el **admin** el equivalente es el namespace `admin-*` / `.btn-admin-*` / prefijo `mp-admin-` (ver `admin.md`). Excepción: grillas de catálogo y carruseles usan CSS Grid nativo de Tailwind, no `row`/`col-*`. Extraer strings largas de utilidades repetidas a una clase nombrada en la hoja de estilos en vez de repetirlas en cada componente. Nada de hex arbitrario (`bg-[#000]`).

## Layouts persistentes (Inertia) — no wrapper en el template
Las páginas NO envuelven su contenido en `<Layout>`. Se usan layouts persistentes de Inertia:

- `app.js` asigna el layout por defecto según el árbol: `Pages/Storefront/**` → `StorefrontLayout`, `Pages/Admin/**` → `AdminLayout` (`module.default.layout ??= ...` en el `resolve`, ramas separadas por `name.startsWith(...)`).
- Una página con layout normal no declara nada; su `<template>` empieza directo con el contenido (fragmento con varios nodos raíz permitido: en storefront `<SeoHead>`, `<h1>`, secciones…; en admin `<AdminPageHeader>` + cuerpo).
- Excepciones: declararlas con `defineOptions({ layout: X })` en `<script setup>`.
- Los layouts no reciben props.
- Un layout que abra overlays (menú móvil, búsqueda) los cierra en `router.on('navigate')` (ver `AdminLayout`): al ser persistente no se re-monta.
- Páginas Breeze/Auth (`Pages/Auth/**`, `Dashboard`, `Profile/Edit`) siguen con su wrapper `GuestLayout`/`AuthenticatedLayout` — no son storefront.

## layout: null significa «sin layout»; no uses ??= para el layout por defecto
En `app.js` el layout por defecto se asigna sólo si la página no declaró la clave (`!('layout' in module.default)`). Con `??=` un `defineOptions({ layout: null })` se pisaba con `AdminLayout`.

## No usar structuredClone sobre props de Vue/Inertia (son proxies reactivos)
`structuredClone(props.algo)` lanza `DataCloneError` porque los props de una página Inertia llegan envueltos en proxies reactivos de Vue: el componente falla en `setup` y la página queda en blanco. Es invisible para los tests de PHP (no ejecutan JS). Para una copia local editable de datos del servidor (JSON plano) usa `JSON.parse(JSON.stringify(valor))`, o `structuredClone(toRaw(...))` sólo si sabes que no hay proxies anidados.

## Metadatos: `seoMeta` desde el controlador
Toda página pública pasa el prop `seoMeta` con `App\Support\MetaPublica::para()` y pone `<SeoHead />` sin props. Sin él la página sale `noindex`. Detalle en la skill `storefront-seo` §1.
