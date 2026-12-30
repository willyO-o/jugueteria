# Tienda de juguetes: catálogo, compras, inventario, ventas y pedidos

| | |
|---|---|
| **Fecha** | 2026-12-30 |
| **Inicio / cierre** | 11:59 (aprox.) / 12:32 |
| **Rama** | Sin repositorio git |
| **Alcance** | Módulos del panel y tienda pública completos |
| **Estado al cerrar** | Funciona. 117 pruebas pasan. Falta cargar datos reales |

## Qué se hizo

- **Base de datos:** `categoria`, `marca`, `producto`, `producto_imagen`, `movimiento_inventario`, `numeracion`,
  `proveedor`, `compra`, `compra_item`, `cliente`, `pedido`, `pedido_item`, `pago`; dos columnas en `empresa`.
- **Panel:** productos, categorías, marcas, inventario, proveedores, compras, pedidos, ventas, clientes, configuración y
  dashboard. Directiva `v-can`. Roles nuevos: Vendedor, Encargado de almacén y Editor de catálogo.
- **Tienda pública:** portada, catálogo con filtros, ficha, carrito, pedido con envío a WhatsApp, `sitemap.xml` y
  `robots.txt` (se borró el `public/robots.txt` de plantilla).
- **Datos:** 27 categorías de partida (`CategoriaInicialSeeder`). `DemostracionSeeder` trae juguetes inventados y no se
  corrió en la base local.
- `v-can` no existía en tienda-ropa: se tomó de otros proyectos del usuario (`combustible`, `rtfutorigin`).

## Comprobado

En Chrome y sobre MariaDB, con una base aparte ya eliminada: carrito → pedido → confirmar → cobrar, venta de mostrador
y recepción de compra, con el stock cuadrado. Panel y tienda sin errores de consola ni desborde a 390 px.

## Pendiente

- WhatsApp, nombre y logo reales, desde Configuración. Fotos y productos.
- Sin probar: teléfono real, subir fotos arrastrando en el navegador (sí está probado en el servidor), carga con miles
  de productos.
- Los metadatos para redes se generan en el navegador: WhatsApp y Facebook no mostrarán la foto al compartir un juguete.
