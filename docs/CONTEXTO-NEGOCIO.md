# Contexto de negocio — Mariplace

> Documento vivo: el «para qué» del proyecto. Las reglas de código están en `.ai/rules/`.

## 1. Qué es

Tienda en línea de **juguetes** con un enfoque similar a **Facebook Marketplace** (definido el 2026-12-30):

- **Una sola tienda.** Sólo ella publica; el público ve el catálogo y arma un carrito sin crear cuenta.
- **Pago por interno de WhatsApp.** No hay pago en línea: el personal registra el cobro (efectivo, QR, transferencia).
- **Entrega** a coordinar en La Paz y El Alto; al resto del país, **envío por pagar** (el flete lo paga quien recibe).
- **Categorías** dinámicas y multinivel, y **marcas**.
- **Personal** con distintos roles y permisos.
- **Marca:** sin nombre ni logo definitivos. Paleta provisional azul, rosa y amarillo sobre blanco.

**Por definir:** nombre y logo, número de WhatsApp, facturación.

## 2. País y moneda (heredado de tienda-ropa, por confirmar)

- Bolivia: moneda **BOB** (`Bs 1.234,56`), guardada en `decimal(10, 2)`. Nunca float ni centavos enteros.
- Locale `es`, zona horaria `America/La_Paz`.

## 3. Infraestructura objetivo (heredado de tienda-ropa, por confirmar)

Hosting compartido: sin Redis ni procesos permanentes. Cola, caché y sesión en la base de datos; el cron del hosting
ejecuta `php artisan schedule:run` cada minuto y ese vacía la cola.
