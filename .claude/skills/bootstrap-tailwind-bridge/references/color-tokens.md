# Tokens de color — variables CSS + Tailwind

## 1. Filosofía

Cada color semántico se define **una sola vez**, como variable CSS en formato **RGB separado por espacios** (`R G B`, sin `rgb()`), en `:root`. Ese formato es lo que permite que Tailwind genere automáticamente variantes con opacidad (`bg-primary/10`, `border-danger/30`) sin tener que declarar una escala completa a mano.

```css
/* mal — no soporta opacidad vía Tailwind */
--color-primary: #000000;

/* bien — Tailwind puede hacer rgb(var(--color-primary) / 0.1) */
--color-primary: 0 0 0;
```

`tailwind.config.js` envuelve cada variable con una función `withOpacity()` (ver `assets/tailwind.config.snippet.js`) y la registra como color de Tailwind. A partir de ahí, **Tailwind genera solo**: `bg-primary`, `text-primary`, `border-primary`, `ring-primary`, `divide-primary`, `outline-primary`, `bg-primary/50`, etc. — no hay que escribir esas clases a mano.

---

## 2. Paleta semántica (equivalente a Bootstrap)

Basada en `mariplace-storefront (pendiente de crear)` (paleta editorial provisional). Fuente de verdad: `assets/theme-variables.css`.

| Token Bootstrap-like | Valor por defecto (Mariplace) | Uso |
|---|---|---|
| `primary` | `#000000` (negro) | CTA principal, botón "Añadir a la bolsa", marca |
| `secondary` | `#4A4A4A` (gris carbón) | Acciones secundarias, texto de apoyo |
| `success` | `#287A4B` | Confirmaciones, stock disponible |
| `danger` | `#D71920` | Errores de formulario, **alias de `sale`** (badge de descuento) |
| `warning` | `#A66A00` | Alertas de inventario bajo, avisos |
| `info` | `#3E6FA8` | Mensajes informativos (ej. banners de envío/políticas) |
| `light` | `#F5F5F5` | Fondos suaves, superficies elevadas sobre blanco |
| `dark` | `#111111` | Texto principal, fondos oscuros (footer, overlays) |
| `border` | `#D6D6D6` | Bordes finos del sistema (nunca sombra) |
| `muted` | `#777777` | Texto secundario/deshabilitado |
| `gold` | `#B59A5A` | Acento editorial (campañas, no UI funcional) |
| `cream` | `#F4EEDC` | Fondo editorial cálido |
| `kids.boy` | `#2E5B8A` | Acento exclusivo de `Pages/Storefront/Catalog/Kids` |
| `kids.girl` | `#B8515B` | Acento exclusivo de `Pages/Storefront/Catalog/Kids` |
| `kids.neutral` | `#C9A227` | Acento exclusivo de `Pages/Storefront/Catalog/Kids` |

Cada token (excepto `border`, `muted`, `gold`, `cream`, `kids.*`) tiene un `-foreground` asociado (ej. `--color-primary-foreground`) que define el color de texto correcto sobre ese fondo — así `bg-primary text-primary-foreground` siempre da contraste correcto sin memorizar si el fondo es claro u oscuro.

`danger` y `sale` apuntan a la **misma variable** (`--color-danger`) — usa `danger` en componentes genéricos (alerts, validación) y `sale` en contexto de e-commerce (badges de descuento), es solo un alias semántico, no dupliques el valor.

---

## 3. Uso en código

```html
<!-- Fondo + texto -->
<div class="bg-primary text-primary-foreground">...</div>
<div class="bg-dark text-dark-foreground">...</div>
<span class="bg-danger text-danger-foreground">-50%</span>

<!-- Con opacidad (variante "subtle" al estilo Bootstrap 5.3) -->
<div class="bg-info/10 text-info border border-info/30">
  Envío gratis por compras superiores a $250.000
</div>

<!-- Bordes -->
<div class="border border-border">...</div>

<!-- Niños -->
<span class="bg-kids-boy text-white">Niño</span>
<span class="bg-kids-girl text-white">Niña</span>
```

No escribas `bg-[#D71920]` ni `style="background:#D71920"` en ninguna parte del código — siempre `bg-danger` / `bg-sale`.

---

## 4. Retheming (cambiar la paleta completa)

Como todo el sitio consume las variables CSS y no valores hardcodeados, **cambiar la marca completa es editar un solo archivo**: `resources/css/theme-variables.css`. No hace falta tocar `tailwind.config.js`, ni buscar/reemplazar clases en componentes Vue.

Ejemplo — relanzamiento de marca con azul marino como color primario en vez de negro:

```css
:root {
  /* antes */
  /* --color-primary: 0 0 0; */

  /* después */
  --color-primary: 15 33 66;              /* #0F2142 */
  --color-primary-foreground: 255 255 255;
}
```

Al guardar, Vite recompila y **todas** las instancias de `bg-primary`, `text-primary`, `border-primary`, `.btn-primary`, etc. en todo el sitio cambian automáticamente — storefront y admin incluidos (a menos que el admin use su propio set de tokens neutros, ver `mariplace-storefront (pendiente de crear)`).

### Reglas para retheming seguro

1. Cambia siempre el **valor RGB** (`R G B`), nunca la sintaxis (no metas `#` ni `rgb()` dentro de la variable).
2. Actualiza también el `-foreground` correspondiente si el nuevo color cambia de claro a oscuro (o viceversa), para mantener el contraste accesible.
3. Si el nuevo color de marca requiere una escala completa (ej. hover states más claros/oscuros), añade variables adicionales (`--color-primary-hover`) en vez de calcular tonos con opacidad — la opacidad sirve para "atenuar sobre blanco", no para generar variantes tonales confiables.
4. Después de retemar, corre el checklist de contraste de `mariplace-storefront (pendiente de crear)` sobre los componentes críticos (botón primario, badges de sale, banners info).

### Temas alternativos (opcional)

Para soportar más de un tema sin tocar el archivo base (ej. modo oscuro, o una campaña temporal de temporada), define un segundo bloque con un selector adicional en el mismo archivo:

```css
:root { /* tema por defecto, ver arriba */ }

[data-theme="navidad"] {
  --color-primary: 120 20 30;   /* rojo navideño puntual, solo campaña */
}
```

Y aplica `data-theme="navidad"` en el elemento raíz (`<html>` o un contenedor de sección) cuando corresponda. No crear un tema nuevo por cada campaña salvo que sea realmente una campaña multi-página, no un banner puntual (eso ya lo resuelve `HomepageSection`, ver skill `mariplace-storefront (pendiente de crear)`).
