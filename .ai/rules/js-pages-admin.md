---
paths:
  - 'resources/js/Components/Admin/Charts/**,resources/js/Pages/Admin/**'
---

# Js Pages Admin

## AdminChart: opciones como constantes y `labels` sólo en donut/pie (ApexCharts 7)
ApexCharts 7 lee `config.labels.length` al ACTUALIZAR un gráfico de ejes: si llega `labels: undefined` el gráfico queda en blanco con `TypeError ... reading 'length'`. `AdminChart` ya sólo manda `labels` en donut/pie; no lo reintroduzcas para gráficos de ejes. Además, no pases objetos o arrays literales en el template (`:options="{ ... }"`, `:colores="[...]"`): son nuevos en cada render, fuerzan un `update` del gráfico y redibujan sin motivo; decláralos como constantes en el `<script setup>`. Para el color de cada serie usa la prop `colores` con papeles del tema (`primario`, `info`, `exito`, `alerta`, `neutro`), nunca hex en la página. Un gráfico que nunca se actualiza no muestra el bug: verifícalo en el navegador cambiando un filtro.
