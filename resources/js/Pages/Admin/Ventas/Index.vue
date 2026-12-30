<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { useFiltros } from '@/Composables/useFiltros.js';
import { usePermisos } from '@/Composables/usePermisos.js';
import AdminPageHeader from '@/Components/Admin/common/AdminPageHeader.vue';
import AdminCard from '@/Components/Admin/common/AdminCard.vue';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';
import AdminStatCard from '@/Components/Admin/common/AdminStatCard.vue';
import AdminBuscador from '@/Components/Admin/DataTable/AdminBuscador.vue';
import AdminFiltroSelect from '@/Components/Admin/DataTable/AdminFiltroSelect.vue';
import AdminTable from '@/Components/Admin/DataTable/AdminTable.vue';
import AdminPagination from '@/Components/Admin/DataTable/AdminPagination.vue';
import DateRangeFilter from '@/Components/Admin/Date/DateRangeFilter.vue';
import AdminBadge from '@/Components/Admin/Feedback/AdminBadge.vue';
import AdminEmptyState from '@/Components/Admin/Feedback/AdminEmptyState.vue';
import { formatoBob } from '@/Utils/dinero.js';

const props = defineProps({
    ventas: { type: Array, required: true },
    meta: { type: Object, required: true },
    filtros: { type: Object, required: true },
    resumen: { type: Object, required: true },
    cobros: { type: Array, required: true },
    estadosPago: { type: Array, required: true },
    canales: { type: Array, required: true },
});

const { puede } = usePermisos();
// Las fechas se envían aunque estén vacías: sin ellas el servidor vuelve al mes en curso.
const { filtros, irAPagina } = useFiltros('admin.ventas.index', props.filtros, { enviarVacios: ['desde', 'hasta'] });

const columnas = computed(() => [
    { key: 'numero', label: 'Venta' },
    { key: 'cliente', label: 'Cliente' },
    { key: 'total', label: 'Total', align: 'right' },
    { key: 'saldo', label: 'Por cobrar', align: 'right' },
    ...(puede('productos.costos') ? [{ key: 'ganancia', label: 'Ganancia', align: 'right' }] : []),
    { key: 'pago', label: 'Pago' },
    { key: 'estado', label: 'Entrega' },
]);
</script>

<template>
    <Head title="Ventas" />

    <AdminPageHeader title="Ventas" subtitle="Pedidos confirmados y ventas de mostrador." :breadcrumbs="[{ label: 'Ventas' }]">
        <template #actions>
            <Link v-can="'ventas.gestionar'" :href="route('admin.ventas.create')" class="btn-admin btn-admin-primary"><AdminFontIcon name="plus" :size="14" /> Nueva venta</Link>
        </template>
    </AdminPageHeader>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <AdminStatCard label="Vendido" :value="resumen.total" icon="trendingUp" :caption="`${resumen.cantidad} ventas`" />
        <AdminStatCard label="Por cobrar" :value="resumen.porCobrar" icon="clock" />
        <AdminStatCard v-if="resumen.ganancia" label="Ganancia" :value="resumen.ganancia" icon="wallet" caption="Sin contar la entrega" />
        <div class="card-admin p-5">
            <h2 class="text-[13px] font-medium text-admin-text-secondary">Dinero que entró</h2>
            <dl class="mt-2 space-y-1 text-[13px]">
                <div v-for="cobro in cobros" :key="cobro.metodo" class="flex justify-between"><dt class="text-admin-text-secondary">{{ cobro.metodo }}</dt><dd class="font-medium text-admin-text">{{ cobro.monto }}</dd></div>
            </dl>
        </div>
    </div>

    <AdminCard flush>
        <div class="flex flex-col gap-3 border-b border-admin-border px-5 py-4 sm:flex-row sm:flex-wrap sm:items-end">
            <AdminBuscador id="ventas-buscar" v-model="filtros.buscar" placeholder="Número, cliente o celular…" />
            <DateRangeFilter id="ventas-fecha" v-model:fecha-desde="filtros.desde" v-model:fecha-hasta="filtros.hasta" />
            <AdminFiltroSelect id="ventas-canal" v-model="filtros.canal" label="Canal" :opciones="canales" />
            <AdminFiltroSelect id="ventas-pago" v-model="filtros.pago" label="Pago" :opciones="estadosPago" />
        </div>
        <AdminTable v-if="ventas.length" :columns="columnas" :rows="ventas">
            <template #cell-numero="{ row }">
                <Link v-if="puede('pedidos.ver')" :href="route('admin.pedidos.show', row.numero)" class="font-medium text-admin-primary hover:underline">{{ row.numero }}</Link>
                <span v-else class="font-medium text-admin-text">{{ row.numero }}</span>
                <p class="whitespace-nowrap text-xs text-admin-text-muted">{{ row.vendidoEn }} · {{ row.canalLabel }}</p>
            </template>
            <template #cell-cliente="{ row }">{{ row.cliente ?? 'Sin registrar' }}</template>
            <template #cell-total="{ row }"><span class="whitespace-nowrap font-medium text-admin-text">{{ formatoBob(row.total) }}</span></template>
            <template #cell-saldo="{ row }"><span class="whitespace-nowrap">{{ Number(row.saldo) > 0 ? formatoBob(row.saldo) : '—' }}</span></template>
            <template #cell-ganancia="{ row }"><span class="whitespace-nowrap">{{ formatoBob(row.ganancia) }}</span></template>
            <template #cell-pago="{ row }"><AdminBadge :tone="row.pagoTono">{{ row.pagoLabel }}</AdminBadge></template>
            <template #cell-estado="{ row }"><AdminBadge :tone="row.estadoTono">{{ row.estadoLabel }}</AdminBadge></template>
        </AdminTable>
        <AdminEmptyState v-else icon="receipt" title="Sin ventas en este período" description="Cambia las fechas o registra una venta." />
        <template #footer><AdminPagination :meta="meta" @change="irAPagina" /></template>
    </AdminCard>
</template>
