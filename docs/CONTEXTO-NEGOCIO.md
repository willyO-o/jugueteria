# Contexto de negocio — Mariplace

> Documento vivo: el «para qué» del proyecto. Las reglas de código están en `.ai/rules/`.

## 1. Qué es

Tienda en línea de **juguetes** con un enfoque similar a **Facebook Marketplace**.

**Por definir con el usuario:** quién publica (cualquier persona o sólo la tienda), si hay pago en línea o el trato es
directo, contacto entre comprador y vendedor, moderación, categorías, entrega y marca visual.

## 2. País y moneda (heredado de tienda-ropa, por confirmar)

- Bolivia: moneda **BOB** (`Bs 1.234,56`), guardada en `decimal(10, 2)`. Nunca float ni centavos enteros.
- Locale `es`, zona horaria `America/La_Paz`.

## 3. Infraestructura objetivo (heredado de tienda-ropa, por confirmar)

Hosting compartido: sin Redis ni procesos permanentes. Cola, caché y sesión en la base de datos; el cron del hosting
ejecuta `php artisan schedule:run` cada minuto y ese vacía la cola.
