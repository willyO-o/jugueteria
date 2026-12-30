# Pedidos, clientes y promociones

Referencia visual: `assets/reference-screenshots/order-details.jpg`.

## 1. Listado de pedidos

Columnas: `N° de pedido · Cliente · Ítems · Total · Pago · Cumplimiento · Estado · Fecha · Acciones`.

Estados de pedido: `Pendiente · Confirmado · Pagado · Preparando · Enviado · Entregado · Cancelado · Reembolsado`. Usa estados de **pago** y **cumplimiento** independientes cuando el dominio lo requiera (un pedido puede estar "Pagado" y "Preparando" a la vez).

## 2. Detalle de pedido

Estructura (ver `order-details.jpg` como referencia de composición: header + dos columnas — detalle a la izquierda, datos de cliente/envío/pago a la derecha):
```
Header del pedido (número, badges de estado, fecha)

Columna izquierda:
  Productos (imagen, producto, variante, cantidad, precio, subtotal)
  Resumen de pago (subtotal, descuento, impuesto, total)
  Timeline de envío

Columna derecha:
  Datos de cliente
  Dirección de envío
  Dirección de facturación
```

Timeline: `Pedido realizado · Pago confirmado · Preparando · Enviado · Entregado` — compacto y legible, cada paso con timestamp.

## 3. Clientes

**Tabla**: `Cliente · Email · Pedidos · Total gastado · Último pedido · Estado · Creado`.

**Detalle de cliente**: `Perfil · Información de contacto · Direcciones · Historial de pedidos · Wishlist · Actividad`. Evita mostrar datos sensibles innecesariamente (nunca el número de tarjeta completo, por ejemplo — ver `order-details.jpg`, que solo muestra los últimos 4 dígitos).

## 4. Promociones

Soporta: `Cupones · Descuento porcentual · Descuento fijo · Compra X lleva Y · Descuento por categoría · Descuento por producto · Descuento por colección · Campañas con fecha límite · Monto mínimo de orden · Límites de uso`.

**Editor de promoción**: `Nombre · Tipo · Valor · Alcance · Condiciones · Inicio · Fin · Límites de uso · Estado`.

El precio final **nunca** se calcula solo en el cliente — siempre validado/recalculado en servidor, igual que en el carrito del storefront (ver `mariplace-storefront (pendiente de crear)`).
