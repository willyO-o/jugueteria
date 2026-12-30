# Base del proyecto a partir de tienda-ropa

| Dato | Valor |
|---|---|
| Fecha | 2026-12-30 |
| Inicio | 11:00 (aproximada) |
| Cierre | 11:25 |
| Rama | sin git |
| Alcance | Entorno, dependencias, backend, frontend, base de datos, reglas, skills y bitácora |
| Estado al cerrar | Funciona; el marketplace no está empezado |

## Qué se hizo

- **Dependencias:** las mismas versiones que tienda-ropa (archivos lock copiados). Breeze con Vue y Laravel Boost.
- **Backend:** `app/Domain/Acceso` (personal, roles, permisos), `app/Domain/Tienda` (empresa), middleware de permisos,
  utilidades de `app/Support` y comando `administrador:crear`.
- **Base de datos:** `mariplace` (ya existía, sin usuarios) migrada y sembrada.
- **Frontend:** componentes genéricos del panel, layouts, composables, estilos con prefijo `mp-`, páginas de Breeze en español.
- **Reglas y skills:** `.ai/rules`, `.ai/skills` y `.claude/skills` adaptadas. `lupo-ecommerce` no se trajo: es de moda.
- **Ajustes finales:** la marca ya no se repite en el título de la portada; el logo de Laravel se cambió por una «M» provisional.

## Reemplazado o borrado del esqueleto de Laravel

- Reemplazados: `CLAUDE.md`, `AGENTS.md`, manifiestos, configuración, rutas, `User` y archivos de arranque.
- Borrados: `Welcome.vue`, `welcome.blade.php` y `tests/Feature/ExampleTest.php`.
- `.env`: sólo nombre, idioma y remitente del correo.

## Comprobaciones

- 81 pruebas pasan; la compilación termina bien.
- En Chrome: portada, registro, acceso, entrada al panel, usuarios y roles, sin errores de consola.

## Decisiones

D-001 a D-005 en `DECISIONES.md`.

## Pendiente

Ver `ESTADO-ACTUAL.md`.
