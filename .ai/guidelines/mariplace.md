# Mariplace

- Marketplace de juguetes (enfoque similar a Facebook Marketplace), Bolivia. Contexto: `docs/CONTEXTO-NEGOCIO.md`.
- Responde siempre en español.
- Toda modificación se registra en `docs/bitacora/` dentro de la misma tarea (ver `docs/bitacora/README.md` y `.ai/rules/general.md`). Empieza leyendo `docs/bitacora/ESTADO-ACTUAL.md`.

## Precedencia de skills

- Base de datos, modelos, enums, consultas y listados: `convenciones-base-datos` gana sobre `laravel-best-practices` e `infer-conventions`.
- Panel (`Pages/Admin/**`, `Components/Admin/**`, tokens `--admin-*`): manda `mariplace-admin-control-center`.
- Parte pública (`Pages/Storefront/**`): todavía no hay skill de diseño propia. Usa `bootstrap-tailwind-bridge` para la mecánica de clases y `storefront-seo` para el SEO.
- `impeccable`, `design-taste-frontend`, `minimalist-ui` y similares son gusto genérico: sólo rellenan lo que las anteriores no definen.
- Nunca mezcles tokens ni componentes del panel y de la parte pública en un mismo archivo.
