# Grid system — row / col-{bp}-{1..12} sobre Tailwind

## 1. Qué genera el plugin

`assets/bootstrap-grid.plugin.js` es un plugin de Tailwind (`addComponents`) que registra, como clases de componente reales (no utilidades sueltas), todo lo necesario para maquetar como en Bootstrap:

```
.container
.container-fluid
.row
.col            (flex: 1 0 0% — se reparte el espacio equitativamente)
.col-auto       (ancho según contenido)
.col-1 .. .col-12
.offset-1 .. .offset-11

.col-sm-1 .. .col-sm-12      .offset-sm-1 .. .offset-sm-11
.col-md-1 .. .col-md-12      .offset-md-1 .. .offset-md-11
.col-lg-1 .. .col-lg-12      .offset-lg-1 .. .offset-lg-11
.col-xl-1 .. .col-xl-12      .offset-xl-1 .. .offset-xl-11
.col-2xl-1 .. .col-2xl-12    .offset-2xl-1 .. .offset-2xl-11
```

Se generan automáticamente a partir de `theme('screens')`, así que si mañana se agrega/quita un breakpoint en `tailwind.config.js`, el grid se actualiza solo — no hay que tocar el plugin.

---

## 2. Tabla de equivalencia de breakpoints

Bootstrap real usa breakpoints distintos a Tailwind. Este puente usa los de **Tailwind** para mantener consistencia con el resto del proyecto (que ya usa `sm/md/lg/xl/2xl` en todas partes, incluida la skill `mariplace-storefront (pendiente de crear)`).

| Prefijo | Tailwind (usado aquí) | Bootstrap real (para referencia mental) |
|---|---|---|
| `sm` | 640px | 576px |
| `md` | 768px | 768px ✅ idéntico |
| `lg` | 1024px | 992px |
| `xl` | 1280px | 1200px |
| `2xl` (Bootstrap: `xxl`) | 1536px | 1400px |

`md` coincide exactamente, que es el prefijo que más usarás (`col-md-*`) según lo pedido. Los demás son ligeramente distintos — si necesitas el breakpoint pixel-exacto de Bootstrap para un caso puntual, usa una utilidad arbitraria de Tailwind (`min-[992px]:col-span-6`) en vez de forzar el plugin a tener dos sistemas de breakpoints.

---

## 3. Ejemplos de uso

### Fila de 3 columnas iguales en desktop, apiladas en mobile
```html
<div class="row">
  <div class="col-12 col-md-4">A</div>
  <div class="col-12 col-md-4">B</div>
  <div class="col-12 col-md-4">C</div>
</div>
```

### Formulario con columnas desiguales
```html
<div class="row">
  <div class="col-12 col-md-8">
    <!-- contenido principal -->
  </div>
  <div class="col-12 col-md-4">
    <!-- sidebar / resumen -->
  </div>
</div>
```
Esto es exactamente el patrón de `Resumen de la compra` en el carrito (ver `mariplace-storefront (pendiente de crear)`): tabla de productos a la izquierda (`col-md-8`), panel resumen a la derecha (`col-md-4`).

### Offset
```html
<div class="row">
  <div class="col-md-6 offset-md-3">Contenido centrado, 50% de ancho</div>
</div>
```

### Contenedor
```html
<div class="container">
  <div class="row">...</div>
</div>
```
`.container` tiene `max-width` fijo por breakpoint (igual que Bootstrap); `.container-fluid` es 100% de ancho con padding lateral fijo.

---

## 4. Cuándo usar `row/col-*` vs Tailwind Grid nativo

| Caso | Usar |
|---|---|
| Layout estructural general (formularios, dashboards del admin, secciones de contenido misceláneo, checkout) | `row` / `col-{bp}-*` |
| Grid de catálogo de producto (PLP), carruseles de producto, mega menú | **CSS Grid nativo de Tailwind** (`grid grid-cols-2 lg:grid-cols-4 gap-x-4`) — así lo define `mariplace-storefront (pendiente de crear)`, no lo reemplaces |
| Tablas de datos del admin | Preferir `<table>` semántica o el componente `AdminDataTable`, no `row/col-*` |

El grid Bootstrap-like es para **layout de página**, no para grillas de tarjetas de producto con `aspect-ratio` — para eso Tailwind Grid es más preciso y ya está definido en el sistema de diseño de la tienda.

---

## 5. Gutter

El gutter por defecto del plugin es `1.5rem` (24px, igual al valor por defecto de Bootstrap 5). Si necesitas cambiarlo, edita la constante `gutter` al inicio de `assets/bootstrap-grid.plugin.js` — es un único valor centralizado, no hay que tocar cada clase.
