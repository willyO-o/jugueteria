# Integración en el proyecto (Laravel 13 + Vite + Tailwind)

## 1. Copiar los archivos

Desde la raíz del proyecto:

```bash
mkdir -p resources/css
cp .claude/skills/bootstrap-tailwind-bridge/assets/theme-variables.css resources/css/theme-variables.css
cp .claude/skills/bootstrap-tailwind-bridge/assets/bootstrap-components.css resources/css/bootstrap-components.css
cp .claude/skills/bootstrap-tailwind-bridge/assets/bootstrap-grid.plugin.js resources/css/bootstrap-grid.plugin.js
```

(Ajusta la ruta de origen si instalaste la skill en `~/.claude/skills/` en vez de en el proyecto.)

## 2. Importar en el CSS principal

En `resources/css/app.css` (o el entry CSS que ya use tu proyecto con Vite):

```css
@import "./theme-variables.css";

@tailwind base;
@tailwind components;
@tailwind utilities;

@import "./bootstrap-components.css";
```

**Orden importa**: `theme-variables.css` primero (define las variables `:root` antes que nada), luego las capas de Tailwind, luego `bootstrap-components.css` (que usa `@apply`, así que debe cargar después de que `@tailwind base/components/utilities` exista).

## 3. Registrar el plugin y los colores en `tailwind.config.js`

Antes de con Laravel Boost verificar la versión exacta de `tailwindcss` instalada (ver skill `mariplace-storefront (pendiente de crear)`) — la sintaxis de plugin/config puede variar entre Tailwind v3 y v4. El snippet de abajo asume Tailwind v3-style config; si el proyecto usa Tailwind v4 (config vía CSS con `@theme`), adapta las mismas variables a esa sintaxis en lugar de `tailwind.config.js`.

```js
// tailwind.config.js
import bootstrapGrid from './resources/css/bootstrap-grid.plugin.js'

function withOpacity(variable) {
  return ({ opacityValue }) =>
    opacityValue !== undefined
      ? `rgb(var(${variable}) / ${opacityValue})`
      : `rgb(var(${variable}))`
}

/** @type {import('tailwindcss').Config} */
export default {
  content: [
    './resources/**/*.blade.php',
    './resources/**/*.vue',
    './resources/**/*.js',
  ],
  theme: {
    extend: {
      colors: {
        primary: withOpacity('--color-primary'),
        'primary-foreground': withOpacity('--color-primary-foreground'),
        secondary: withOpacity('--color-secondary'),
        'secondary-foreground': withOpacity('--color-secondary-foreground'),
        success: withOpacity('--color-success'),
        'success-foreground': withOpacity('--color-success-foreground'),
        danger: withOpacity('--color-danger'),
        sale: withOpacity('--color-danger'),
        'danger-foreground': withOpacity('--color-danger-foreground'),
        warning: withOpacity('--color-warning'),
        'warning-foreground': withOpacity('--color-warning-foreground'),
        info: withOpacity('--color-info'),
        'info-foreground': withOpacity('--color-info-foreground'),
        light: withOpacity('--color-light'),
        'light-foreground': withOpacity('--color-light-foreground'),
        dark: withOpacity('--color-dark'),
        'dark-foreground': withOpacity('--color-dark-foreground'),
        border: withOpacity('--color-border'),
        muted: withOpacity('--color-muted'),
        gold: withOpacity('--color-gold'),
        cream: withOpacity('--color-cream'),
        kids: {
          boy: withOpacity('--color-kids-boy'),
          girl: withOpacity('--color-kids-girl'),
          neutral: withOpacity('--color-kids-neutral'),
        },
      },
      borderRadius: {
        DEFAULT: 'var(--radius-base)',
        sm: 'var(--radius-sm)',
        control: 'var(--radius-control)', // botones, inputs, chips
        pill: 'var(--radius-pill)',
      },
    },
  },
  plugins: [bootstrapGrid],
}
```

## 4. Verificar

```bash
npm run dev
```

Prueba en cualquier página/componente:

```html
<div class="row">
  <div class="col-12 col-md-6 col-lg-4">
    <div class="alert alert-info">bg-info funcionando</div>
    <button class="btn btn-primary mt-4">btn-primary funcionando</button>
  </div>
</div>
```

Si `row`/`col-md-*` no aplican, confirma que `bootstrapGrid` esté en el array `plugins` y que `content` en `tailwind.config.js` incluya las rutas correctas de tus archivos Vue/Blade (si Tailwind no "ve" el archivo, purga las clases aunque el plugin las genere — aunque los componentes vía `addComponents` normalmente no se purgan por no depender de que aparezcan literalmente en el HTML escaneado).

## 5. Actualizar `mariplace-storefront (pendiente de crear)` (si está instalada)

No es obligatorio, pero se recomienda añadir una línea en la tabla de referencias de `mariplace-storefront (pendiente de crear)` apuntando a esta skill, para que quede documentada la relación entre ambas:

```
| `bootstrap-tailwind-bridge` (skill hermana) | Antes de clasear layout/color/botones con nomenclatura Bootstrap sobre Tailwind. |
```
