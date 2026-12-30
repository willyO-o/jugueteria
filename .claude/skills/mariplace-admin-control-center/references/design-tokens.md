# Design tokens — Admin

## 1. Color primario (interacción)

```css
--admin-primary:       #635BFF
--admin-primary-dark:  #5147E8
--admin-primary-soft:  #EEECFF
```

Uso: navegación activa, botones primarios, controles con foco, paginación seleccionada, links, gráficos, indicadores de progreso. **No** saturar toda la UI de morado — es acento de interacción, no color de fondo masivo.

## 2. Neutros

```css
--admin-bg:             #F7F7FA
--admin-surface:        #FFFFFF
--admin-surface-alt:    #F9F9FC
--admin-border:         #E7E7EE

--admin-text:           #252532
--admin-text-secondary: #666675
--admin-text-muted:     #9292A3
```

## 3. Colores semánticos

```css
--admin-success:      #16A46A   --admin-success-soft: #E7F8F0
--admin-warning:      #E99A2B   --admin-warning-soft: #FFF3DE
--admin-danger:       #E5484D   --admin-danger-soft:  #FDEBEC
--admin-info:         #2D9CDB   --admin-info-soft:    #E8F5FC
```

Solo para comunicar estado (pagado/pendiente/error/informativo) — nunca como color decorativo.

## 4. Integración con Tailwind (mismo patrón que `bootstrap-tailwind-bridge`)

Registra estos tokens como variables CSS RGB (formato `R G B`) en `resources/css/admin-theme-variables.css` (archivo propio del admin — **nunca** en `theme-variables.css` del storefront), y en `tailwind.config.js` bajo un **namespace `admin-*` separado** de los tokens del storefront:

```js
colors: {
  'admin-primary': withOpacity('--admin-primary'),
  'admin-primary-soft': withOpacity('--admin-primary-soft'),
  'admin-bg': withOpacity('--admin-bg'),
  'admin-surface': withOpacity('--admin-surface'),
  'admin-border': withOpacity('--admin-border'),
  'admin-text': withOpacity('--admin-text'),
  'admin-success': withOpacity('--admin-success'),
  'admin-warning': withOpacity('--admin-warning'),
  'admin-danger': withOpacity('--admin-danger'),
  'admin-info': withOpacity('--admin-info'),
  // ...variantes -soft y -secondary/-muted siguiendo el mismo patrón
}
```

Usa siempre la clase semántica (`bg-admin-primary-soft`, `text-admin-text-secondary`) — nunca `bg-[#635BFF]` repetido en decenas de archivos Vue. El plugin de grid (`row`/`col-md-*`) de `bootstrap-tailwind-bridge` puede reutilizarse tal cual para layouts de formularios/paneles del admin; solo los **colores** llevan namespace propio.

## 5. Tipografía

Fuente principal: **Inter**, fallback `system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif`. Más utilitaria que la tipografía editorial del storefront — nunca serif/script decorativa en el admin.

```
Título de dashboard:  24–30px / 600
Título de página:     22–26px / 600
Título de card:       14–16px / 600
Body:                 13–14px / 400
Tabla:                12–13px / 400
Labels:                11–12px / 500
Microcopy:             11px
Métrica (KPI):         24–34px / 600
```

## 6. Spacing (base 8px)

```
4  8  12  16  20  24  32  40  48  64
```

```
Padding de página:    24–32px
Padding de card:      20–24px
Gap de grid:          16–20px
Fila de tabla:        56–72px
Separación de sección: 24–32px
```
Evita whitespace excesivo dentro de tablas de datos.

## 7. Bordes, sombra y radios

Cards: `border: 1px solid var(--admin-border)`, `border-radius: 10–14px`. Sombra extremadamente sutil — prioriza **borde + superficie + spacing** sobre sombra pesada + gradiente.

```
botones:  8px      inputs:  8px
cards:   12px      diálogos: 14px
badges:   6px
```
El admin puede usar esquinas ligeramente más redondeadas que el storefront (que es casi recto) — pero evita cards/paneles totalmente redondeados.

## 8. Botones

```
Primario:   fondo admin-primary, texto blanco
Secundario: fondo blanco, borde neutro, texto admin-text
Danger:     fondo admin-danger
Ghost:      transparente
```
Tamaños: `sm 32px` · `md 36–40px` · `lg 44px`. Iconos con moderación.

## 9. Iconografía

**Lucide**, trazo consistente `1.5–2px`. No mezclar sistemas de iconos salvo que sea inevitable. Los iconos comunican acciones/categorías — no decoran cada métrica del dashboard.

## 10. Imágenes de producto dentro del admin

```
Miniatura en tabla:      40–48px
Edición de producto:    120–180px
```
El admin no es una galería editorial — las imágenes son de referencia rápida, no protagonistas.

## 11. Modo oscuro

El admin soporta claro/oscuro; el storefront **no** (es un sistema editorial fijo blanco/negro). Se implementa **sólo redefiniendo los tripletes `--admin-*`** bajo un selector de tema — los componentes nunca usan variantes `dark:` de Tailwind, recolorean solos porque todo pasa por `rgb(var(--admin-*))`.

- Marca: `<html data-admin-theme="light|dark">`, puesta por `AdminLayout` (composable `useAdminTheme`), persistida en `localStorage['mp-admin-theme']`. Sin valor previo → `prefers-color-scheme`.
- Un script inline en `app.blade.php` (guardado a `location.pathname.startsWith('/admin')`) fija el atributo y el `background-color` del `<html>` antes del primer paint para evitar parpadeo.
- Toggle en el topbar (icono sol/luna).
- Gráficas: `AdminChart` lee el tema y ajusta `theme.mode`, paleta, `grid`/labels y `tooltip`.

Paleta oscura (slate azulado, mismo acento índigo un poco más claro para contraste):

```css
--admin-primary: #817AFF   --admin-primary-dark: #918AFF   --admin-primary-soft: #2B2842
--admin-bg: #16161F        --admin-surface: #1E1E2A        --admin-surface-alt: #262634
--admin-border: #2D2D3C
--admin-text: #E2E2EB      --admin-text-secondary: #A5A5B8 --admin-text-muted: #7A7A8C
--admin-success: #2DC784 / soft #142A21    --admin-warning: #F0AF4A / soft #2E2514
--admin-danger:  #F26A6F / soft #2E1A1C    --admin-info:    #42B0EB / soft #14262F
```

Preferir **borde + superficie** sobre sombra también en oscuro (las sombras negras casi no se ven). El color nunca es el único indicador de estado en ninguno de los dos modos.
