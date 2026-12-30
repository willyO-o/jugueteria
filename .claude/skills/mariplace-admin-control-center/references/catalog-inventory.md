# Catálogo, variantes e inventario

Referencia visual: `assets/reference-screenshots/product-list.jpg`.

## 1. Página principal de productos

```
Filtros
Búsqueda
Acciones masivas
Tabla de producto
Paginación
```

Toolbar:
```
[Buscar producto]
[Categoría] [Estado] [Stock]
[Exportar] [+ Agregar Producto]
```

## 2. Tabla de producto

Columnas recomendadas: `checkbox · producto · categoría · stock · SKU · precio · variantes · estado · actualizado · acciones`. No sobrecargues la tabla — en pantallas pequeñas, convierte información secundaria en un patrón de detalle/drawer por fila.

Celda de producto:
```
[miniatura] Nombre del producto
            descripción corta
```

Badges de estado: `Publicado · Borrador · Programado · Inactivo · Sin stock · Stock bajo`.

## 3. Creación/edición de producto

**No** hagas un formulario gigante único — usa secciones/tabs: `General · Precios · Imágenes · Variantes · Inventario · SEO · Envío · Avanzado`.

**General**: `Nombre · Slug · Descripción · Descripción corta · Categoría · Colección · Marca · Estado`.

**Precios**: `Precio · Precio comparativo (tachado) · Costo · Impuesto`.

**Imágenes**: drag/drop, múltiples imágenes, ordenamiento, imagen de portada, alt text, imagen mobile.

**Variantes** (indumentaria): `Color · Talla · SKU · Precio · Precio comparativo · Stock · Código de barras`.

## 4. UX de variantes

Evita una hoja de cálculo plana cuando hay muchas variantes. Provee: grupos por color, matriz de tallas, tabla de variantes, edición masiva.

Ejemplo — matriz por color:
```
Color: Negro
        XS   S   M   L   XL
Stock    2   8  15  10    3
SKU     ...
```
Operaciones masivas: fijar precio, fijar stock, generar SKU, activar/desactivar.

Para el segmento **Niños**, la matriz usa rango de edad/estatura en vez de (o junto a) la talla estándar — ver `mariplace-storefront (pendiente de crear)`.

## 5. Inventario

Módulo operativo, no solo un campo del producto.

**Dashboard de inventario**: `Valor total de inventario · Stock bajo · Sin stock · Entrante · Movimientos recientes`.

**Tabla de inventario**: `Producto · Variante · SKU · Disponible · Reservado · Entrante · Punto de reorden · Estado`.

**Tipos de movimiento**: `Compra · Venta · Devolución · Ajuste · Transferencia · Daño`.

Toda mutación de inventario es **server-authoritative** — nunca calculada ni confiada desde el cliente.
