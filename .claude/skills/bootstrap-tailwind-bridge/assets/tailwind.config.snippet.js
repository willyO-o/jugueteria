/**
 * tailwind.config.snippet.js
 *
 * Snippet de referencia para tailwind.config.js del proyecto. NO reemplaza
 * ciegamente el archivo real del proyecto — fusiona esto con la config
 * existente (content paths, fonts Montserrat/Cormorant Garamond, etc. ya
 * definidos en mariplace-storefront (pendiente de crear)).
 *
 * Antes de aplicar esto, verifica con Laravel Boost la versión instalada de
 * tailwindcss (v3 vs v4 cambian la sintaxis de plugin/config — ver
 * references/integration.md).
 */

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
    './resources/**/*.ts',
  ],
  theme: {
    extend: {
      fontFamily: {
        // fusionar con lo ya definido para Montserrat / Cormorant Garamond / Allura
      },
      colors: {
        primary: withOpacity('--color-primary'),
        'primary-foreground': withOpacity('--color-primary-foreground'),

        secondary: withOpacity('--color-secondary'),
        'secondary-foreground': withOpacity('--color-secondary-foreground'),

        success: withOpacity('--color-success'),
        'success-foreground': withOpacity('--color-success-foreground'),

        danger: withOpacity('--color-danger'),
        sale: withOpacity('--color-danger'), // alias semántico de danger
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
  plugins: [
    bootstrapGrid,
    // ...otros plugins ya usados en el proyecto (forms, typography, etc.)
  ],
}
