# CMS del homepage, media library y facturación

## 1. Administración del homepage (CMS)

El homepage público debe ser gestionable desde el admin — provee un **Homepage Builder**.

Bloques: `Hero · Banner editorial · Grid de categorías · Carrusel de producto · Promoción · Grid editorial · Texto enriquecido · Newsletter` (mismo listado que `mariplace-storefront (pendiente de crear)`, es la misma tabla `HomepageSection` — el admin es su interfaz de gestión).

Cada bloque: `título · subtítulo · imagen desktop · imagen mobile · CTA · link · posición · activo · programación`.

Permitir: arrastrar, soltar, reordenar, activar/desactivar, previsualizar. No construyas un page builder completo si el proyecto no lo necesita — mantén el sistema de bloques controlado y tipado (no HTML libre).

## 2. Media library

Módulo `Media` con: subida, previsualización, búsqueda, carpetas/tags, alt text, dimensiones, tipo de archivo, referencias de uso (qué producto/banner usa cada imagen).

Nunca aceptar archivos sin restricción — validar siempre: `MIME · extensión · tamaño · dimensiones`.

---

## 3. Facturación (Invoice) — módulo nuevo

> Esta skill no incluía módulo de facturación en su versión anterior. Se agrega ahora con base en la plantilla de referencia [Vuexy — app-invoice-list](https://demos.pixinvent.com/vuexy-html-admin-template/html/vertical-menu-template/app-invoice-list.html) y las capturas `assets/reference-screenshots/invoice.jpg` y `modal.jpg`. Traduce el **patrón de composición e interacción**, no el HTML/CSS ni la marca de esa plantilla.

### 3.1 Listado de facturas

Igual patrón que cualquier tabla del admin (ver `tables-filters-states.md`), con columnas: `checkbox · N° de factura · cliente · estado (pagada/pendiente/vencida/enviada/borrador) · total · fecha de emisión · acciones (ver / eliminar / más)`.

Toolbar: `[Mostrar N por página] [+ Crear factura] [Buscar factura] [Filtro de estado]`.

### 3.2 Vista previa de factura

Referencia: `assets/reference-screenshots/invoice.jpg`. Estructura de dos columnas:

```
Columna principal (documento):
  Encabezado: logo/marca de Mariplace + datos de la tienda + N° de factura + fecha de emisión/vencimiento
  Facturar a: datos del cliente
  Datos de pago: total adeudado, banco, país, IBAN/SWIFT (si aplica al modelo de pago usado)
  Tabla de ítems: item · descripción · costo · cantidad · precio
  Vendedor / nota de agradecimiento
  Subtotal · descuento · impuesto · total

Panel lateral (acciones):
  [Enviar factura]   (primario)
  [Descargar]
  [Imprimir] [Editar]
  [Agregar pago]     (verde — reservado a esta acción, igual que el CTA verde de checkout del storefront)
```

La factura se genera y numera en servidor (nunca el frontend decide el número ni el total). Descarga en PDF vía la skill `pdf` del sistema de archivos cuando se implemente la exportación real.

### 3.3 Edición de factura

Formulario por secciones (no un formulario gigante): `Datos del cliente · Ítems (tabla editable con agregar/quitar línea) · Notas · Configuración de pago`. Los totales se recalculan en vivo en el cliente **solo como preview**; el valor autoritativo se recalcula y valida en servidor al guardar.

### 3.4 Relación con Pedidos

Una factura normalmente se genera **a partir de un pedido** (`Order`) ya existente — el flujo natural es `Pedido pagado → Generar factura`, no una factura desconectada del dominio de ventas. Modela `Invoice` con relación a `Order` (`belongsTo`), no como entidad aislada duplicando datos de producto/cliente.

### 3.5 Estados de factura

```
Borrador · Enviada · Pagada · Pendiente · Vencida · Parcialmente pagada · Reembolsada
```
Usa los mismos badges de estado (`design-tokens.md` + `tables-filters-states.md`) que el resto del admin — no inventes un sistema de color nuevo solo para facturas.

### 3.6 Modales de edición rápida

Referencia: `assets/reference-screenshots/modal.jpg` (ejemplo: editar información de cliente/dirección de facturación en un modal, no navegando a una página nueva). Usa este patrón para ediciones puntuales y acotadas dentro del flujo de facturación (ej. editar dirección de facturación del cliente sin salir de la vista previa) — ver reglas de modales vs. drawers en `tables-filters-states.md#modales-y-drawers`.

---

## 4. Configuración de tienda (Store Settings)

Referencia: `assets/reference-screenshots/store-details.jpg`. Sección de `Configuración` con sub-navegación propia (`Detalles de tienda · Pagos · Checkout · Envío y entrega · Ubicaciones · Notificaciones`), cada una como su propia página/tab, no un formulario único de 100 campos.

`Detalles de tienda` incluye como mínimo: `Nombre de tienda · Teléfono · Email de contacto · Email remitente`, `Información de facturación` (razón social real de Mariplace, no un placeholder), `Zona horaria y unidades`, `Moneda de la tienda`, `Formato de ID de pedido (prefijo/sufijo)`. Mostrar advertencias inline cuando una configuración requiere confirmación adicional (ej. verificar el email remitente antes de que quede activo).
