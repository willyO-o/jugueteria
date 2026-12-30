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

## D-006 — Una sola tienda, con módulos propios y simples (2026-12-30)
**Decisión:** catálogo, inventario, compras y pedidos se escribieron de cero en lugar de portar los de tienda-ropa.
**Motivo:** aquellos cargan variantes, sucursales y facturación que aquí no se pidieron. Matiza D-001.
**Coste:** varias sucursales o facturación SIAT serían trabajo nuevo.

## D-007 — Un producto = un código y un stock (2026-12-30)
**Decisión:** sin variantes. Un juguete en dos colores son dos productos.
**Coste:** si hicieran falta tallas o colores habría que añadir una tabla de variantes.

## D-008 — El pedido web no aparta stock (2026-12-30)
**Decisión:** entra como PENDIENTE; el stock sale cuando el personal lo confirma.
**Motivo:** se paga por WhatsApp y muchos pedidos no se concretan. **Coste:** dos clientes pueden pedir la última
unidad; al confirmar el segundo, el sistema lo impide.

## D-009 — Paleta y motivo provisionales (2026-12-30)
**Decisión:** azul, rosa y amarillo sobre blanco, con ladrillos de construcción genéricos como motivo.
**Coste:** ninguno al cambiar: los colores están en `theme-variables.css`; nombre y logo, en Configuración.

## D-010 — Comprar no exige cuenta (2026-12-30)
**Decisión:** la cabecera no enlaza al registro ni al acceso de Breeze; esas rutas siguen activas. El carrito va en una
cookie cifrada y el pedido se consulta por un enlace privado.
