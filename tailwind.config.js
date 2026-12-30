import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import bootstrapGrid from './resources/css/bootstrap-grid.plugin.js';

/**
 * Genera un color que resuelve `rgb(var(--x) / <alpha>)`, de modo que las
 * utilidades con opacidad (bg-primary/10, border-danger/30) funcionen sobre
 * los tokens definidos en resources/css/theme-variables.css.
 */
function withOpacity(variable) {
    return ({ opacityValue }) =>
        opacityValue !== undefined
            ? `rgb(var(${variable}) / ${opacityValue})`
            : `rgb(var(${variable}))`;
}

/** @type {import('tailwindcss').Config} */
export default {
    // En pantallas táctiles el `:hover` se queda pegado tras el toque: sólo se aplica donde hay puntero.
    future: { hoverOnlyWhenSupported: true },

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
        './resources/js/**/*.js',
    ],

    /* Clase de tercero que Tailwind purgaría por no aparecer literalmente en ningún archivo
       escaneado (ver .ai/rules/components.md): la renderiza @vuepic/vue-datepicker en su
       propio DOM, así que nunca aparece en un .vue de este proyecto. */
    safelist: ['dp--menu'],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Nunito', 'Arial', 'Helvetica', ...defaultTheme.fontFamily.sans],
                // Títulos y precios de la tienda pública.
                display: ['Fredoka', 'Nunito', 'Arial', ...defaultTheme.fontFamily.sans],
                // Panel administrativo — utilitaria, separada de la del storefront.
                admin: ['Inter', 'system-ui', '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"', 'sans-serif'],
            },
            colors: {
                primary: withOpacity('--color-primary'),
                'primary-foreground': withOpacity('--color-primary-foreground'),

                secondary: withOpacity('--color-secondary'),
                'secondary-foreground': withOpacity('--color-secondary-foreground'),

                accent: withOpacity('--color-accent'),
                'accent-foreground': withOpacity('--color-accent-foreground'),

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


                /* ---------- Panel administrativo (namespace propio, ver admin-theme-variables.css) ---------- */
                'admin-primary': withOpacity('--admin-primary'),
                'admin-primary-dark': withOpacity('--admin-primary-dark'),
                'admin-primary-soft': withOpacity('--admin-primary-soft'),
                'admin-primary-foreground': withOpacity('--admin-primary-foreground'),

                'admin-bg': withOpacity('--admin-bg'),
                'admin-surface': withOpacity('--admin-surface'),
                'admin-surface-alt': withOpacity('--admin-surface-alt'),
                'admin-border': withOpacity('--admin-border'),

                'admin-text': withOpacity('--admin-text'),
                'admin-text-secondary': withOpacity('--admin-text-secondary'),
                'admin-text-muted': withOpacity('--admin-text-muted'),

                'admin-success': withOpacity('--admin-success'),
                'admin-success-soft': withOpacity('--admin-success-soft'),
                'admin-warning': withOpacity('--admin-warning'),
                'admin-warning-soft': withOpacity('--admin-warning-soft'),
                'admin-danger': withOpacity('--admin-danger'),
                'admin-danger-soft': withOpacity('--admin-danger-soft'),
                'admin-info': withOpacity('--admin-info'),
                'admin-info-soft': withOpacity('--admin-info-soft'),
            },
            borderRadius: {
                DEFAULT: 'var(--radius-base)',
                sm: 'var(--radius-sm)',
                // Controles del storefront (botones, campos, chips).
                control: 'var(--radius-control)',
                pill: 'var(--radius-pill)',
                // Panel administrativo — esquinas independientes de las de la tienda.
                'admin-sm': '6px',
                admin: '8px',
                'admin-lg': '12px',
                'admin-xl': '14px',
            },
        },
    },

    plugins: [forms, bootstrapGrid],
};
