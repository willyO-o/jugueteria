<script setup>
import { computed, defineAsyncComponent } from 'vue';
import AdminEmptyState from '@/Components/Admin/Feedback/AdminEmptyState.vue';
import { useAdminTheme } from '@/Composables/useAdminTheme.js';

// Carga diferida: ApexCharts (~500 kB) sale del bundle inicial de la página y
// se pide sólo cuando se monta la primera gráfica.
const VueApexCharts = defineAsyncComponent(() => import('vue3-apexcharts'));

/**
 * Wrapper de ApexCharts con la paleta y tipografía del admin por defecto.
 * ApexCharts SÓLO se importa aquí — así no entra en el bundle del storefront.
 * Toda gráfica del admin pasa por este componente (una sola librería).
 */
const props = defineProps({
    type: { type: String, default: 'area' }, // area | bar | line | donut
    series: { type: Array, required: true },
    categories: { type: Array, default: () => [] },
    height: { type: [Number, String], default: 300 },
    options: { type: Object, default: () => ({}) },
    empty: { type: Boolean, default: false },
    emptyLabel: { type: String, default: 'Sin datos para el período seleccionado.' },
    // Color de cada serie por su PAPEL (claves de `palettes`: primario, info, exito, alerta, neutro), resuelto en
    // claro u oscuro. Sin esto, las series toman la paleta en orden (como hasta ahora).
    colores: { type: Array, default: null },
});

const { theme } = useAdminTheme();

// Acento índigo del admin + tonos de apoyo (design-tokens.md), por modo. El orden es el de las series por defecto;
// `PAPELES` nombra cada posición para la prop `colores`.
const palettes = {
    light: ['#635BFF', '#2D9CDB', '#16A46A', '#E99A2B', '#9292A3'],
    dark: ['#817AFF', '#42B0EB', '#2DC784', '#F0AF4A', '#7A7A8C'],
};
const PAPELES = ['primario', 'info', 'exito', 'alerta', 'neutro'];

function deepMerge(base, override) {
    const out = { ...base };
    for (const key of Object.keys(override)) {
        const value = override[key];
        out[key] = value && typeof value === 'object' && !Array.isArray(value)
            ? deepMerge(base[key] ?? {}, value)
            : value;
    }
    return out;
}

const mergedOptions = computed(() => {
    const isCircular = props.type === 'donut' || props.type === 'pie';
    const isDark = theme.value === 'dark';
    const gridColor = isDark ? '#2D2D3C' : '#E7E7EE';
    const axisLabel = isDark ? '#7A7A8C' : '#9292A3';
    const legendLabel = isDark ? '#A5A5B8' : '#666675';

    const base = {
        chart: {
            fontFamily: 'Inter, system-ui, sans-serif',
            background: 'transparent',
            toolbar: { show: false },
            zoom: { enabled: false },
            animations: { enabled: true, speed: 300 },
            parentHeightOffset: 0,
        },
        theme: { mode: isDark ? 'dark' : 'light' },
        colors: props.colores
            ? props.colores.map((papel) => (isDark ? palettes.dark : palettes.light)[Math.max(0, PAPELES.indexOf(papel))])
            : (isDark ? palettes.dark : palettes.light),
        grid: { borderColor: gridColor, strokeDashArray: 4, padding: { left: 8, right: 8 } },
        dataLabels: { enabled: false },
        stroke: {
            curve: 'smooth',
            width: props.type === 'bar' ? 0 : 2.5,
            colors: isCircular ? [isDark ? '#1E1E2A' : '#FFFFFF'] : undefined,
        },
        fill: props.type === 'area'
            ? { type: 'gradient', gradient: { shadeIntensity: 0.9, opacityFrom: 0.28, opacityTo: 0.02, stops: [0, 90] } }
            : { opacity: 1 },
        legend: {
            position: 'top',
            horizontalAlign: 'left',
            fontSize: '12px',
            markers: { width: 9, height: 9, radius: 4 },
            labels: { colors: legendLabel },
        },
        tooltip: { theme: isDark ? 'dark' : 'light', style: { fontSize: '12px' } },
        plotOptions: {
            bar: { borderRadius: 4, columnWidth: '45%', horizontal: false },
        },
        xaxis: isCircular ? {} : {
            categories: props.categories,
            axisBorder: { show: false },
            axisTicks: { show: false },
            labels: { style: { colors: axisLabel, fontSize: '11px' } },
        },
        yaxis: isCircular ? {} : {
            labels: {
                style: { colors: axisLabel, fontSize: '11px' },
                formatter: (val) => (val >= 1000 ? `${(val / 1000).toFixed(0)}k` : val),
            },
        },
    };

    // `labels` sólo en donut/pie. En un gráfico de ejes NO se manda la clave: con `labels: undefined`, ApexCharts 7
    // revienta al ACTUALIZAR el gráfico (`cnf.labels.length` en parseDataAxisCharts) — no al crearlo, por eso un
    // gráfico que nunca cambia (el Dashboard de maqueta) no lo mostraba.
    if (isCircular) {
        base.labels = props.categories;
    }

    return deepMerge(base, props.options);
});
</script>

<template>
    <AdminEmptyState v-if="empty" icon="barChart" title="Sin datos" :description="emptyLabel" />
    <VueApexCharts
        v-else
        :type="type"
        :height="height"
        :series="series"
        :options="mergedOptions"
    />
</template>
