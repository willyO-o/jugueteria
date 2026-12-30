<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AdminPageHeader from '@/Components/Admin/common/AdminPageHeader.vue';
import AdminCard from '@/Components/Admin/common/AdminCard.vue';
import AdminStatCard from '@/Components/Admin/common/AdminStatCard.vue';
import AdminChart from '@/Components/Admin/Charts/AdminChart.vue';
import AdminBadge from '@/Components/Admin/Feedback/AdminBadge.vue';
import { formatoBob } from '@/Utils/dinero.js';

/** Inicio del panel. Un bloque en `null` es un módulo que el rol no puede ver. */
const props = defineProps({
    ventas: { type: Object, default: null },
    pedidos: { type: Object, default: null },
    inventario: { type: Object, default: null },
});

const series = computed(() => [{ name: 'Ventas', data: (props.ventas?.porDia ?? []).map((d) => d.total) }]);
const dias = computed(() => (props.ventas?.porDia ?? []).map((d) => d.fecha));
const OPCIONES = { yaxis: { labels: { formatter: (valor) => formatoBob(valor) } } };
</script>

<template>
    <Head title="Dashboard" />

    <AdminPageHeader title="Dashboard" />

    <p v-if="!ventas && !pedidos && !inventario" class="text-[13px] text-admin-text-secondary">Usa el menú para entrar a tus secciones.</p>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <template v-if="ventas">
            <AdminStatCard label="Vendido hoy" :value="ventas.hoy" icon="trendingUp" :caption="`${ventas.cantidadHoy} ventas`" />
            <AdminStatCard label="Vendido este mes" :value="ventas.mes" icon="calendar" :caption="`${ventas.cantidadMes} ventas`" />
        </template>
        <Link v-if="pedidos" :href="route('admin.pedidos.index', { estado: 'PENDIENTE' })"><AdminStatCard label="Pedidos por atender" :value="pedidos.pendientes" icon="bag" caption="Ver pendientes" /></Link>
        <Link v-if="inventario" :href="route('admin.inventario.index', { stock: 'bajo' })"><AdminStatCard label="Productos por reponer" :value="inventario.bajos + inventario.agotados" icon="alertTriangle" :caption="`${inventario.agotados} ${inventario.agotados === 1 ? 'agotado' : 'agotados'}`" /></Link>
    </div>

    <div class="mt-6 grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
        <AdminCard v-if="ventas" title="Ventas de los últimos 14 días" class="lg:col-span-2">
            <AdminChart type="bar" :series="series" :categories="dias" :options="OPCIONES" :height="280" :empty="!ventas.porDia.some((d) => d.total > 0)" empty-label="Todavía no hay ventas en estos días." />
        </AdminCard>
        <AdminCard v-if="ventas" title="Lo más vendido (30 días)">
            <ol v-if="ventas.masVendidos.length" class="space-y-3 text-[13px]">
                <li v-for="producto in ventas.masVendidos" :key="producto.nombre" class="flex justify-between gap-3">
                    <span class="min-w-0 truncate text-admin-text">{{ producto.nombre }}</span>
                    <span class="shrink-0 text-admin-text-secondary">{{ producto.unidades }} u. · {{ producto.total }}</span>
                </li>
            </ol>
            <p v-else class="text-[13px] text-admin-text-muted">Sin ventas todavía.</p>
        </AdminCard>
        <AdminCard v-if="pedidos" title="Últimos pedidos" class="lg:col-span-2">
            <ul v-if="pedidos.recientes.length" class="divide-y divide-admin-border text-[13px]">
                <li v-for="pedido in pedidos.recientes" :key="pedido.id" class="flex items-center gap-3 py-2.5 first:pt-0 last:pb-0">
                    <Link :href="route('admin.pedidos.show', pedido.numero)" class="font-medium text-admin-primary hover:underline">{{ pedido.numero }}</Link>
                    <span class="min-w-0 flex-1 truncate text-admin-text">{{ pedido.cliente ?? 'Venta en tienda' }}</span>
                    <span class="text-admin-text">{{ formatoBob(pedido.total) }}</span>
                    <AdminBadge :tone="pedido.estadoTono">{{ pedido.estadoLabel }}</AdminBadge>
                </li>
            </ul>
            <p v-else class="text-[13px] text-admin-text-muted">Todavía no hay pedidos.</p>
        </AdminCard>
        <AdminCard v-if="inventario" title="Por reponer">
            <ul v-if="inventario.porReponer.length" class="space-y-3 text-[13px]">
                <li v-for="producto in inventario.porReponer" :key="producto.id" class="flex justify-between gap-3">
                    <span class="min-w-0 truncate text-admin-text">{{ producto.nombre }}</span>
                    <span class="shrink-0 font-medium" :class="producto.stock <= 0 ? 'text-admin-danger' : 'text-admin-warning'">{{ producto.stock <= 0 ? 'Agotado' : `Quedan ${producto.stock}` }}</span>
                </li>
            </ul>
            <p v-else class="text-[13px] text-admin-text-muted">Todo en orden.</p>
        </AdminCard>
    </div>
</template>
