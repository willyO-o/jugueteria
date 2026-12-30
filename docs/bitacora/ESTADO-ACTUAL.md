# Estado actual

**Actualizado:** 2026-12-30 13:04 (Bolivia)

## Qué hay

- **Tienda pública:** portada, catálogo multinivel con filtros, ficha, carrito sin cuenta y pedido por WhatsApp.
- **Panel `/admin`:** pedidos, ventas, clientes, productos, categorías, marcas, inventario, compras, proveedores,
  configuración, usuarios y roles (5 roles base, permisos por módulo, `v-can`).
- **Flujo:** pedido web PENDIENTE → confirmar (sale el stock y cuenta como venta) → preparar → en camino → entregado.
  Los pagos se registran a mano, también parciales.
- **Base local:** migrada, con 27 categorías y sin productos. Para verla con contenido inventado:
  `php artisan db:seed --class=DemostracionSeeder` (sólo si no hay productos).
- **Pruebas:** 119 pasan.

## Riesgos y pendientes

- **Falta el WhatsApp de la tienda** (Configuración): sin él, los clientes no pueden enviar el pedido.
- Nombre, logo y colores provisionales (D-009).
- Git: rama `tienda-de-juguetes` sobre `main`; sin repositorio remoto, así que no hay copia fuera del equipo.
- La vista previa al compartir (foto, nombre y precio) está probada en el HTML, no en WhatsApp ni Facebook: necesitan un
  dominio público y `APP_URL` correcta.
- La clave del administrador local es sólo para desarrollo; en producción, `php artisan administrador:crear`.
- El correo no sale de verdad (`MAIL_MAILER=log`).

## Siguiente paso

Cargar WhatsApp y productos reales; después, el despliegue.
