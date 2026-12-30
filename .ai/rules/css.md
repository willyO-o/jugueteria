---
paths:
  - 'resources/css/**'
---

# Css

> **Dos sistemas de estilo separados.** Este archivo describe el **storefront**. El **admin** (Control Center) tiene sus propias hojas y su propio namespace — ver `admin.md` + skill `mariplace-admin-control-center`. Lo único compartido es el *mecanismo*: el plugin de grid (`row`/`col-md-*`) y el patrón "variable CSS RGB → token en `tailwind.config.js` con `withOpacity`". Nunca mezcles tokens/clases de las dos secciones en un mismo archivo.

## Prefijo de clases custom del proyecto: `mp-`
Toda clase de componente propia (en `resources/css/storefront.css` u otras hojas del proyecto) se nombra con el prefijo `mp-` (por Mariplace): `mp-container`, `mp-section`, etc. No usar otros prefijos. Las clases del admin usan el sub-namespace `mp-admin-*` (en `resources/css/admin.css`). Las clases del bridge (`btn-*`, `badge-*`, `row`, `col-md-*`) conservan su nombre; las del admin son `btn-admin-*` / `badge-admin-*` / `card-admin` (en `resources/css/admin-components.css`).

## Tokens de color: única fuente por sección
**Storefront:** la paleta de marca vive sólo en `resources/css/theme-variables.css` (tripletes RGB en `:root`). `tailwind.config.js` los expone como tokens semánticos (`primary`, `secondary`, `success`, `danger`/`sale`, `warning`, `info`, `accent`, `light`, `dark`, `border`, `muted`) vía `withOpacity`. En componentes del storefront usar siempre el token (`bg-primary`, `text-muted`, `border-border`, `bg-danger/10`) — nunca hex arbitrario (`bg-[#000]`). Los componentes `.btn-*`/`.badge-*`/`.alert-*`/`.card` vienen de `bootstrap-components.css`. Retheming del storefront = editar sólo `theme-variables.css`.

**Admin:** paleta `--admin-*` sólo en `resources/css/admin-theme-variables.css`, expuesta en `tailwind.config.js` bajo prefijo `admin-*` (`bg-admin-primary`, `text-admin-text`, `border-admin-border`, `bg-admin-success/10`, …). No añadas colores del admin a `theme-variables.css` ni al revés. Retheming del admin = editar sólo `admin-theme-variables.css`.

El grid estilo Bootstrap (`row`, `col-md-*`, `offset-*`) lo aporta `resources/css/bootstrap-grid.plugin.js` y lo usan ambas secciones. Las grillas de catálogo van con CSS Grid nativo de Tailwind, no con `row`/`col-*`.

## Radios (storefront)
Tokens en `theme-variables.css`: `rounded` / `rounded-sm` para estructura (tarjetas, paneles, imágenes), `rounded-control` para controles (botones, campos) y `rounded-pill` para chips. Los valores son provisionales hasta definir la marca: cámbialos ahí, nunca en los componentes.

## Paleta y tipografía (storefront)
Azul `primary` (acciones), rosa `secondary` (ofertas), amarillo `accent` (sólo de fondo y con texto oscuro: sobre blanco no se lee) y azul marino `dark` (texto y pie), sobre blanco. Títulos y precios con `font-display` (Fredoka); el resto, Nunito. El ladrillo con dos botones (`mp-ladrillo`) es el motivo de la tienda: resérvalo para categorías y pasos.

## `color-scheme`
El storefront es **siempre claro**: `theme-variables.css` fija `:root { color-scheme: light }`. El modo oscuro del admin sólo aplica `color-scheme: dark` cuando `<html>` lleva `data-admin-theme` (páginas del admin). Nunca uses un `@media (prefers-color-scheme: dark)` sin scope de atributo sobre `:root` — se filtra al storefront y le invierte los colores del sistema (texto sin clase, controles nativos, scrollbars).

## Orden de imports en app.css
```
theme-variables.css · bootstrap-components.css · storefront.css   (storefront)
admin-theme-variables.css · admin-components.css · admin.css       (admin, después)
@tailwind base/components/utilities
```
