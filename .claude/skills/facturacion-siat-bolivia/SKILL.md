---
name: facturacion-siat-bolivia
description: Contexto fiscal boliviano (SIAT — Servicio de Impuestos Nacionales) para modelar facturación, impuestos, sucursales/puntos de venta y numeración en este proyecto (marketplace de juguetes Mariplace). Úsala al diseñar o tocar cualquier tabla/modelo/lógica relacionada con facturas, notas fiscales, impuestos (IVA 13%, IT 3%), NIT/CI de clientes, sucursales, puntos de venta, dosificación, CUF/CUFD, o numeración de documentos. La facturación electrónica SIAT NO está integrada todavía; el objetivo de esta skill es que el ESQUEMA quede preparado para conectarla después (proveedor tecnológico / API SIAT) sin migraciones dolorosas. NO aplica a facturación de otros países (DIAN Colombia, SUNAT Perú) — el proyecto es 100% Bolivia.
---

# Facturación SIAT — Bolivia

> Estado: **sin integración**. El SIN (Servicio de Impuestos Nacionales) opera el
> SIAT para facturación electrónica en línea. Aquí sólo dejamos el modelo de datos
> listo. Toda numeración/validación real la hará el proveedor o la API SIAT cuando
> se integre.

---

## 1. Impuestos

| Impuesto | Tasa | Notas |
|---|---|---|
| **IVA** | **13 %** | "tasa nominal". Sobre el precio final. En Bolivia el IVA suele ir **incluido** en el precio de venta al público. |
| **IT** (Impuesto a las Transacciones) | **3 %** | Lo asume el vendedor; normalmente no se discrimina en la nota. |

- `empresa.tasa_iva` = `13.00`, `empresa.tasa_it` = `3.00` (`decimal(5,2)`).
- `empresa.precio_incluye_impuesto` (bool) — por defecto **true** (uso boliviano).
- Moneda: **BOB** (boliviano). Símbolo `Bs`. Formato `Bs 1.234,56`. Guardado en `decimal(10,2)`
  (ver skill `convenciones-base-datos`).

---

## 2. Identificación tributaria

- Empresa: **NIT** (Número de Identificación Tributaria).
- Cliente: puede facturar con **NIT** (empresa) o **CI** (Carnet de Identidad, persona).
  Guardar `tipo_documento` (`nit` | `ci`) + `numero_documento` + `razon_social` / `nombre`.
- Venta sin datos → factura a **"S/N"** o consumidor final según normativa vigente.
- Actividad económica: código **CAEB** (`empresa.actividad_economica`).

---

## 3. Estructura fiscal (para el roadmap del esquema)

```
empresa (NIT, razón social, actividad CAEB)
  └── sucursal (cada una con su código SIAT; casa matriz = 0)
        └── punto_venta (código de PV dentro de la sucursal)
              └── dosificacion / CUFD  (autorización de numeración por PV y modalidad)
                    └── factura (número, CUF, código de control cuando aplique)
```

Cuando se creen esas tablas:
- `sucursal.codigo_siat` (`unsignedSmallInteger`, `0` = casa matriz, `NULL` = sin código SIAT — p. ej. un almacén que no factura; único). Ya creada: ver D-023.
- `punto_venta`: `sucursal_id`, `codigo`, `tipo` (`comercial`, `caja_externa`, …), `estado`.
- `dosificacion` (o `cufd`): `punto_venta_id`, `modalidad` (`electronica_en_linea`,
  `computarizada`, …), `cufd`, `codigo_control`, `fecha_vigencia_desde`, `fecha_vigencia_hasta`.
- `factura`: `pedido_id`, `punto_venta_id`, `numero`, `cuf` (nullable hasta integrar),
  `nit_cliente` / `ci_cliente`, `razon_social_cliente`, `subtotal`, `descuento`,
  `importe_base`, `iva`, `total`, `estado` (`BORRADOR`, `EMITIDA`, `ANULADA`,
  `OBSERVADA`), `xml` / `representacion_grafica` (paths, nullable), `emitida_en`.

Todo lo relativo a CUF/CUFD/código de control es **nullable** hasta la integración.

---

## 4. Numeración (mientras no hay SIAT)

- `empresa.prefijo_factura`, `empresa.siguiente_factura` (contador `unsignedBigInteger`).
- La numeración definitiva la dicta la **dosificación** por punto de venta; el contador
  local es provisional para maquetación/pruebas.

---

## 5. Reglas de oro

1. El esquema separa **empresa** (entidad legal) de **sucursal** (branch) y **punto de
   venta** (concepto SIAT). No colapsar en una sola tabla.
2. Nada de lógica DIAN/SUNAT — sólo SIAT Bolivia.
3. Montos en `decimal(10,2)` (BOB); tasas de impuesto en `decimal(5,2)`.
4. Campos SIAT (CUF, CUFD, código de control, XML) siempre nullable hasta integrar.
5. El precio al público se asume **con IVA incluido** salvo que `empresa.precio_incluye_impuesto` diga lo contrario.
