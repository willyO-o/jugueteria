# Estado actual

**Actualizado:** 2026-12-30 11:25 (Bolivia)

## Qué hay

- **Base técnica:** Laravel 13, Breeze + Inertia v2 + Vue 3, Tailwind 3, Vite 8, spatie/laravel-permission, Laravel Boost.
- **Panel `/admin`:** acceso propio (guard `admin`), dashboard mínimo, usuarios del panel, roles y permisos, notificaciones.
- **Parte pública:** portada provisional y cuentas de Breeze (registro, acceso, recuperar contraseña, perfil).
- **Tablas propias:** `empresa`, `administrador`; `users.estado` y descripción en `roles`.
- **Pruebas:** 81 pasan.

El marketplace (publicaciones, categorías, búsqueda, contacto) **no está empezado**.

## Riesgos y pendientes

- El proyecto no tiene repositorio git: no hay historial al que volver.
- La clave del administrador local (`AdministradorInicialSeeder`) es sólo para desarrollo; en producción,
  `php artisan administrador:crear`.
- El correo no sale de verdad (`MAIL_MAILER=log`) y no se verifica al registrarse (D-004).
- Colores y logo «M» provisionales; falta la skill de diseño de la parte pública.
- Sin probar: `composer run dev`, servidor MCP de Boost, vista móvil y tema claro del panel.

## Siguiente paso

Definir con el usuario lo pendiente en `docs/CONTEXTO-NEGOCIO.md` §1 y modelar las publicaciones.
