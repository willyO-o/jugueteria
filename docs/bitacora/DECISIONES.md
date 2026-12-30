# Decisiones

## D-001 — Copiar el núcleo de tienda-ropa, no sus módulos (2026-12-30)
**Decisión:** se trajo la base (accesos, componentes, estilos, reglas, skills) y no los módulos de negocio (POS, CRM,
planillas, inventario, compras, checkout, variantes…).
**Motivo:** un marketplace de publicaciones tiene otro modelo de datos.
**Descartado:** clonar todo y borrar después. **Coste:** si un módulo sirve, hay que portarlo desde tienda-ropa.

## D-002 — Prefijo CSS `mp-` (2026-12-30)
**Decisión:** las clases propias usan `mp-` (`mp-admin-` en el panel) en lugar de `eoe-`.
**Motivo:** `eoe` viene de «Eseoeste», otra marca. **Coste:** al portar código de tienda-ropa hay que renombrar.

## D-003 — Personal del panel aparte de las cuentas públicas (2026-12-30, heredada)
**Decisión:** tabla `administrador` con guard `admin`, separada de `users`.
**Motivo:** una cuenta pública nunca queda a un error de permisos de entrar al panel.

## D-004 — Registro público estándar de Breeze (2026-12-30)
**Decisión:** no se portó el registro con código de 6 dígitos por correo de tienda-ropa.
**Motivo:** depende de su módulo de clientes. **Coste:** el correo no se verifica al registrarse hasta decidirlo.

## D-005 — La cuenta inicial del panel no se siembra en producción (2026-12-30)
**Decisión:** con `APP_ENV=production`, `AdministradorInicialSeeder` sólo crea roles y permisos.
**Motivo:** su contraseña está escrita en el código. En producción se usa `php artisan administrador:crear`.
