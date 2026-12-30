# Componentes — botones, badges, alerts, cards

Definidos en `assets/bootstrap-components.css` como `@layer components` (es decir: siguen siendo `@apply` de utilidades Tailwind por dentro, solo empaquetadas en una clase con nombre familiar). Esto evita repetir 8-10 clases de Tailwind cada vez que se usa un botón en el HTML/Vue, cumpliendo el pedido de "no sobrecargar las etiquetas HTML".

**Estética**: sin sombra, uppercase, tracking amplio, transición sutil. Los **botones** (`.btn`) van redondeados con `--radius-control` (~8px); las **cards/paneles** (`.card`) y badges siguen la estética editorial casi recta (`--radius-base: 0px` / `--radius-sm: 2px`). Ver `mariplace-storefront (pendiente de crear)`.

---

## 1. Botones

```
.btn                 base (padding, tipografía, transición) — no usar sola
.btn-primary .btn-secondary .btn-success .btn-danger .btn-warning .btn-info .btn-light .btn-dark
.btn-outline-primary .btn-outline-secondary .btn-outline-danger .btn-outline-dark
.btn-sm  .btn-lg     tamaños
```

```html
<button class="btn btn-primary">Añadir a la bolsa</button>
<button class="btn btn-outline-dark">Asesoría personalizada</button>
<button class="btn btn-danger btn-sm">Eliminar</button>
```

Reglas:
- `btn-primary` es el único botón sólido de uso masivo en el storefront (fondo negro) — coherente con el CTA principal de `mariplace-storefront (pendiente de crear)`.
- El CTA verde de "Finalizar compra" del carrito (ver `components.md#carrito` de la skill de la tienda) usa `btn-success`, reservado exclusivamente a esa acción — no reutilizar `btn-success` en otros CTAs para no diluir su significado.
- `btn-outline-*` para acciones secundarias (ej. "Seguir comprando", "Asesoría personalizada").

---

## 2. Badges

```
.badge
.badge-primary .badge-secondary .badge-success .badge-danger .badge-sale .badge-warning .badge-info .badge-light .badge-dark
```

```html
<!-- Badge de descuento en tarjeta de producto -->
<span class="badge badge-sale">50%</span>

<!-- Badge de estado en admin -->
<span class="badge badge-success">Pagado</span>
<span class="badge badge-warning">Pendiente</span>
<span class="badge badge-danger">Cancelado</span>
```

`badge-sale` es idéntico a `badge-danger` (mismo token de color) — úsalo en contexto de e-commerce para que el nombre de la clase sea autoexplicativo en el código de catálogo/producto.

---

## 3. Alerts

```
.alert
.alert-primary .alert-secondary .alert-success .alert-danger .alert-warning .alert-info .alert-light .alert-dark
```

Fondo tenue (`bg-{color}/10`) + texto y borde en el color sólido — variante "subtle" (equivalente a Bootstrap 5.3 `*-subtle`), más acorde a la estética editorial que un alert de fondo sólido.

```html
<div class="alert alert-info">
  Agrega $35.150 para tu envío gratis.
</div>
<div class="alert alert-danger">
  Debes aceptar la política de tratamiento de datos personales.
</div>
```

---

## 4. Cards

```
.card
.card-header .card-body .card-footer
```

Solo para superficies genéricas (ej. paneles del admin, resumen de checkout). **No usar `.card` para la tarjeta de producto del catálogo** — esa tiene su propio componente Vue (`ProductCard.vue`) definido en `mariplace-storefront (pendiente de crear)`, con reglas visuales específicas (imagen dominante, sin borde de card) que `.card` genérico no debe imponer.

```html
<div class="card">
  <div class="card-header">Resumen de la compra</div>
  <div class="card-body">
    <!-- subtotal, descuentos, total -->
  </div>
</div>
```

---

## 5. Cuándo NO usar estos componentes

- No envuelvas el `ProductCard`, `MegaMenuPanel`, `CartDrawer` u otros componentes ya definidos en `mariplace-storefront (pendiente de crear)` dentro de `.card`/`.btn` genéricos — esos componentes tienen Vue + reglas propias, más específicas que estas clases genéricas.
- No agregues una clase `.btn-*` nueva por cada micro-variante de color — si necesitas un color que no está en la paleta semántica, primero pregúntate si realmente necesita ser un nuevo token en `theme-variables.css` (ver `color-tokens.md`) en vez de un one-off.
