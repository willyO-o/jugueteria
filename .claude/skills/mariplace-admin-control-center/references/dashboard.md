# Dashboard

Referencia visual: `assets/reference-screenshots/dashboard-ecommerce.jpg` y `dashboard-academy.jpg` — mismo patrón de composición (KPIs arriba, analítica principal, widgets operativos, tabla de actividad abajo), adaptado a la paleta `--admin-*` de esta skill, no a los colores morados/rosados exactos de la referencia.

## 1. Objetivo

> Que un administrador entienda el estado del negocio en menos de 10 segundos.

## 2. Jerarquía recomendada

```
Encabezado de página
Controles de fecha/filtro

Fila de KPIs

Analítica principal
    Gráfico de ingresos/pedidos
    Ventas por canal

Widgets operativos
    Stock bajo
    Productos populares
    Pedidos recientes

Actividad / transacciones
```

## 3. KPI cards

Métricas recomendadas: `Ingresos · Pedidos · Clientes · Productos vendidos · Ticket promedio · Tasa de conversión`.

Cada card: `ícono · label de métrica · número principal · comparación · tendencia`.

Ejemplo:
```
Ingresos
$674,347
+12.4% vs. período anterior
```
Indicadores de tendencia pequeños. No conviertas cada métrica en una card gigante y colorida (ver `dashboard-ecommerce.jpg` como ejemplo de densidad correcta: cards compactas, no protagonismo excesivo).

## 4. Gráficos

Usa **una sola librería de charts consistente** en todo el proyecto (recomendado: ApexCharts, o la que ya esté instalada — nunca agregues una segunda librería si ya existe una).

```
Ingresos             → línea/área
Pedidos               → barras
Ventas por categoría → barras horizontales o donut
Inventario            → visualización de stock bajo
Adquisición de clientes → línea
```
Todo gráfico necesita: leyenda compacta, ejes legibles, tooltips, selector de período, estado vacío.

## 5. Filtro de fecha del dashboard

Soportar: `Hoy · Ayer · Últimos 7 días · Últimos 30 días · Este mes · Mes pasado · Este año · Rango personalizado`.

Al cambiar el período: actualizar datos del dashboard, preservar el estado del filtro, mostrar feedback de carga, evitar recarga completa de página cuando sea posible (usar Inertia partial reload).

## 6. Densidad del dashboard

Grid responsive sugerido: `4 KPI cards` · `analítica en 2 columnas` · `widgets operativos en 3 columnas`. Prioriza jerarquía de información — no muestres cada métrica posible en la primera pantalla.

## 7. Log de actividad

Columnas: `Usuario · Acción · Entidad · Timestamp · IP/dispositivo (donde aplique)`.

Ejemplos: `Admin actualizó producto · Admin cambió precio · Inventario ajustado · Estado de pedido cambiado · Promoción publicada`. La información de auditoría siempre se genera en servidor, nunca se confía desde el cliente.

## 8. Notificaciones

Tipos: `Stock bajo · Nuevo pedido · Problema de pago · Reembolso · Importación completada · Campaña publicada · Alerta de sistema`. Permitir: marcar leída, marcar todas, abrir el registro relacionado.

## 9. Buscador / command center

Cobertura: `Buscar producto · Buscar pedido · Buscar cliente · Ir a productos · Ir a pedidos · Ir a configuración`. Atajo `Ctrl+K` (`Cmd+K` en Mac) — no debe interferir con el comportamiento normal del navegador mientras el usuario escribe en un campo de texto.
