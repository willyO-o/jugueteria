---
name: bootstrap-tailwind-bridge
description: Sistema de utilidades y componentes estilo Bootstrap (grid row/col-md-*, colores semánticos primary/secondary/success/danger/warning/info/light/dark, bg-primary/bg-dark/text-*, botones/badges/alerts) reconstruido con Tailwind CSS puro y variables CSS globales retemables, sobre la paleta editorial de Mariplace (inspirada en Studio F). Usa esta skill SIEMPRE que se escriba o revise HTML/Vue/Blade en este proyecto y se necesite clasear layout (grid, columnas, contenedores), color semántico (fondo, texto, borde) o componentes básicos (botón, badge, alerta, card) — aunque el usuario pida algo con nomenclatura de Bootstrap ("col-md-6", "bg-primary", "btn-primary", "row") en un proyecto que en realidad usa Tailwind. También aplica al crear o editar `tailwind.config.js`, archivos de variables CSS de tema, o al definir/cambiar la paleta de marca (retheming).
---

# Bootstrap → Tailwind Bridge (Mariplace)

> **Qué resuelve:** permite seguir pensando y escribiendo clases al estilo Bootstrap (`row`, `col-md-4`, `bg-primary`, `btn-primary`, `text-dark`) mientras el proyecto compila 100% con **Tailwind CSS** (sin cargar Bootstrap como dependencia, sin duplicar sistemas de CSS, sin sobrecargar el HTML con utilidades sueltas repetidas).
>
> **Cómo lo logra:** (1) variables CSS globales en `:root` para cada color semántico, (2) esos colores registrados en `tailwind.config.js` para que Tailwind genere automáticamente `bg-*`, `text-*`, `border-*`, `ring-*` para cada uno (con soporte de opacidad, ej. `bg-primary/10`), (3) un plugin de Tailwind que genera el grid de Bootstrap (`container`, `row`, `col`, `col-{bp}-{1..12}`, `offset-{bp}-{n}`) como clases de componente reales, y (4) una capa `@layer components` con los patrones de botón/badge/alerta más usados, ya estilizados con la estética editorial de Mariplace (sin bordes redondeados exagerados, uppercase, tracking amplio).
>
> Esta skill es complementaria a la skill `mariplace-storefront (pendiente de crear)` (si está instalada en el proyecto): la paleta base aquí definida **es la misma** que `mariplace-storefront (pendiente de crear)`, solo que aquí se expone como sistema de utilidades reutilizable en cualquier parte del código, no solo en el storefront de la tienda.

---

## 1. Principio central

**Nunca dupliques Bootstrap.** No instalar `bootstrap` ni `bootstrap-vue` como dependencia. Todo se resuelve con:
- Tailwind CSS (ya instalado en el proyecto).
- Variables CSS en `resources/css/theme-variables.css`.
- Config extendida en `tailwind.config.js`.
- Un plugin de grid (`assets/bootstrap-grid.plugin.js`).
- Componentes CSS (`assets/bootstrap-components.css`).

Los cuatro archivo de `assets/` de esta skill están listos para copiarse tal cual al proyecto — ver `references/integration.md` para el paso a paso exacto.

---

## 2. Progressive disclosure — qué leer según la tarea

| Referencia | Cuándo leerla |
|---|---|
| `references/color-tokens.md` | Antes de usar o definir cualquier color semántico (`primary`, `secondary`, `success`, `danger`, `warning`, `info`, `light`, `dark`) o antes de cambiar la paleta de marca. |
| `references/grid-system.md` | Antes de maquetar cualquier layout con filas/columnas (`row`, `col-md-*`, `offset-*`, `container`). |
| `references/components.md` | Antes de crear botones, badges, alerts o cards con clases tipo Bootstrap. |
| `references/integration.md` | La primera vez que se instala esta skill en el proyecto, o al hacer setup de un entorno nuevo. |

---

## 3. Reglas de oro

1. **Nunca** hardcodear un color hex directamente en un componente (`bg-[#000000]`, `text-[#D71920]`) — siempre usar el token semántico (`bg-primary`, `text-danger`).
2. **Nunca** instalar Bootstrap real. Todo pasa por Tailwind + el plugin de grid + las variables CSS.
3. Todo color de marca del **storefront** vive en **una sola fuente de verdad**: `resources/css/theme-variables.css` (tokens `primary`, `secondary`, …). Cambiar el theme del storefront = editar ese archivo, nada más (ver `references/color-tokens.md#retheming`). El **admin** (Control Center) es un sistema visual deliberadamente distinto: reutiliza el *mecanismo* de esta skill (plugin de grid, patrón "variable RGB → token con `withOpacity`") pero registra su **propia** paleta con namespace `admin-*` en `resources/css/admin-theme-variables.css` — ver skill `mariplace-admin-control-center` + regla `.ai/rules/admin.md`. Nunca mezcles ambos sets de tokens en un mismo componente.
4. El grid (`row`/`col-md-*`) es para **layout estructural** (secciones, columnas de formulario, grids de contenido misceláneo). El catálogo de producto (PLP) sigue usando **CSS Grid nativo de Tailwind** (`grid grid-cols-2 lg:grid-cols-4`) tal como define `mariplace-storefront (pendiente de crear)` — no reemplaces ese grid por `row`/`col-*`.
5. Los componentes (`.btn-primary`, `.badge-danger`, etc.) existen para **reducir verborrea de utilidades repetidas** en HTML/Vue, no para evitar Tailwind — internamente siguen siendo `@apply` de utilidades Tailwind.
6. Los breakpoints usados en `col-{bp}-*` son los de **Tailwind** (`sm/md/lg/xl/2xl` → 640/768/1024/1280/1536px), no los pixel-exactos de Bootstrap real (576/768/992/1200/1400px) — así se mantiene consistencia con el resto del proyecto, que ya usa breakpoints Tailwind en todas partes. Ver tabla de equivalencia en `references/grid-system.md`.
7. Antes de crear una variante de color/componente nueva, revisa si ya existe un token o clase equivalente — no dupliques `primary` y `brand` como si fueran cosas distintas.
