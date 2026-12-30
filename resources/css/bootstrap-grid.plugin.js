/**
 * bootstrap-grid.plugin.js
 *
 * Plugin de Tailwind CSS que reconstruye el sistema de grid de Bootstrap
 * (container, row, col, col-{bp}-{1..12}, offset-{bp}-{n}) usando SOLO
 * las utilidades y breakpoints ya configurados en tailwind.config.js.
 *
 * No requiere instalar Bootstrap. Se registra en el array `plugins` de
 * tailwind.config.js (ver .claude/skills/bootstrap-tailwind-bridge/references/integration.md).
 *
 * Los breakpoints usados son los de Tailwind (theme('screens')), no los
 * pixel-exactos de Bootstrap real — ver tabla de equivalencia en
 * references/grid-system.md. `md` coincide exactamente con Bootstrap (768px).
 */

import plugin from 'tailwindcss/plugin'

// Gutter por defecto de Bootstrap 5 (24px total, 12px por lado).
const GUTTER = '1.5rem'

// Máximos de ancho de .container por breakpoint (aproximado a Bootstrap real,
// ajustado a los nombres de breakpoint de Tailwind).
const CONTAINER_MAX_WIDTHS = {
  sm: '540px',
  md: '720px',
  lg: '960px',
  xl: '1140px',
  '2xl': '1320px',
}

export default plugin(function bootstrapGrid({ addComponents, theme }) {
  const screens = theme('screens') || {}

  // ---------- Base: container, container-fluid, row, col base ----------
  const base = {
    '.container': {
      width: '100%',
      marginLeft: 'auto',
      marginRight: 'auto',
      paddingLeft: GUTTER,
      paddingRight: GUTTER,
    },
    '.container-fluid': {
      width: '100%',
      marginLeft: 'auto',
      marginRight: 'auto',
      paddingLeft: GUTTER,
      paddingRight: GUTTER,
    },
    '.row': {
      display: 'flex',
      flexWrap: 'wrap',
      marginLeft: `calc(${GUTTER} / -2)`,
      marginRight: `calc(${GUTTER} / -2)`,
    },
    '.row > *': {
      paddingLeft: `calc(${GUTTER} / 2)`,
      paddingRight: `calc(${GUTTER} / 2)`,
      width: '100%',
      maxWidth: '100%',
    },
    '.col': {
      flex: '1 0 0%',
    },
    '.col-auto': {
      flex: '0 0 auto',
      width: 'auto',
    },
  }

  // .container con max-width responsive
  Object.entries(screens).forEach(([bp, minWidth]) => {
    const maxWidth = CONTAINER_MAX_WIDTHS[bp]
    if (!maxWidth) return
    base[`@media (min-width: ${minWidth})`] = {
      ...(base[`@media (min-width: ${minWidth})`] || {}),
      '.container': { maxWidth },
    }
  })

  // .col-1 .. .col-12 y .offset-1 .. .offset-11 (sin prefijo de breakpoint)
  for (let i = 1; i <= 12; i++) {
    base[`.col-${i}`] = {
      flex: '0 0 auto',
      width: `${(i / 12) * 100}%`,
    }
    if (i < 12) {
      base[`.offset-${i}`] = {
        marginLeft: `${(i / 12) * 100}%`,
      }
    }
  }
  base['.offset-0'] = { marginLeft: '0' }

  addComponents(base)

  // ---------- Columnas y offsets responsivos: .col-{bp}-{n} ----------
  Object.entries(screens).forEach(([bp, minWidth]) => {
    const responsive = {}

    responsive[`.col-${bp}`] = { flex: '1 0 0%' }
    responsive[`.col-${bp}-auto`] = { flex: '0 0 auto', width: 'auto' }

    for (let i = 1; i <= 12; i++) {
      responsive[`.col-${bp}-${i}`] = {
        flex: '0 0 auto',
        width: `${(i / 12) * 100}%`,
      }
      if (i < 12) {
        responsive[`.offset-${bp}-${i}`] = {
          marginLeft: `${(i / 12) * 100}%`,
        }
      }
    }
    responsive[`.offset-${bp}-0`] = { marginLeft: '0' }

    addComponents({
      [`@media (min-width: ${minWidth})`]: responsive,
    })
  })
})
