<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { useFiltros } from '@/Composables/useFiltros.js';
import AdminPageHeader from '@/Components/Admin/common/AdminPageHeader.vue';
import AdminCard from '@/Components/Admin/common/AdminCard.vue';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';
import AdminBuscador from '@/Components/Admin/DataTable/AdminBuscador.vue';
import AdminFiltroSelect from '@/Components/Admin/DataTable/AdminFiltroSelect.vue';
import AdminTable from '@/Components/Admin/DataTable/AdminTable.vue';
import AdminPagination from '@/Components/Admin/DataTable/AdminPagination.vue';
import DateRangeFilter from '@/Components/Admin/Date/DateRangeFilter.vue';
import AdminBadge from '@/Components/Admin/Feedback/AdminBadge.vue';
import AdminEmptyState from '@/Components/Admin/Feedback/AdminEmptyState.vue';
import { formatoBob } from '@/Utils/dinero.js';

const props = defineProps({
    pedidos: { type: Array, required: true },
    meta: { type: Object, required: true },
    filtros: { type: Object, required: true },
    porEstado: { type: Object, required: true },
    estados: { type: Array, required: true },
    estadosPago: { type: Array, required: true },
});

const { filtros, hayFiltros, irAPagina } = useFiltros('admin.pedidos.index', props.filtros);
const pestanas = computed(() => [
    { value: '', label: 'Todos', total: Object.values(props.porEstado).reduce((a, b) => a + b, 0) },
    ...props.estados.map((e) => ({ ...e, total: props.porEstado[e.value] ?? 0 })),
]);

const columnas = [
    { key: 'numero', label: 'Pedido' },
    { key: 'cliente', label: 'Cliente' },
    { key: 'entrega', label: 'Entrega' },
    { key: 'total', label: 'Total', align: 'right' },
    { key: 'pago', label: 'Pago' },
    { key: 'estado', label: 'Estado' },
    { key: 'acciones', label: '', align: 'right' },
];
</script>

<template>
    <Head title="Pedidos" />

    <AdminPageHeader title="Pedidos" :breadcrumbs="[{ label: 'Ventas' }, { label: 'Pedidos' }]">
        <template #actions>
            <Link v-can="'ventas.gestionar'" :href="route('admin.ventas.create', { canal: 'whatsapp' })" class="btn-admin btn-admin-primary"><AdminFontIcon name="plus" :size="14" /> Nuevo pedido</Link>
        </template>
    </AdminPageHeader>

    <AdminCard flush>
        <div class="flex gap-1 overflow-x-auto border-b border-admin-border px-5 pt-2" role="group" aria-label="Filtrar por estado">
            <button v-for="p in pestanas" :key="p.value" type="button" class="mp-admin-tab" :class="{ 'mp-admin-tab-activa': filtros.estado === p.value }" :aria-pressed="filtros.estado === p.value" @click="filtros.estado = p.value">
                {{ p.label }} <span class="mp-admin-tab-conteo">{{ p.total }}</span>
            </button>
        </div>
        <div class="flex flex-col gap-3 border-b border-admin-border px-5 py-4 sm:flex-row sm:flex-wrap sm:items-end">
            <AdminBuscador id="pedidos-buscar" v-model="filtros.buscar" placeholder="Número, cliente o celular…" />
            <AdminFiltroSelect id="pedidos-pago" v-model="filtros.pago" label="Pago" :opciones="estadosPago" />
            <DateRangeFilter id="pedidos-fecha" v-model:fecha-desde="filtros.desde" v-model:fecha-hasta="filtros.hasta" />
        </div>
        <AdminTable v-if="pedidos.length" :columns="columnas" :rows="pedidos">
            <template #cell-numero="{ row }">
                <Link :href="route('admin.pedidos.show', row.numero)" class="font-medium text-admin-primary hover:underline">{{ row.numero }}</Link>
                <p class="whitespace-nowrap text-xs text-admin-text-muted">{{ row.creadoEn }} · {{ row.canalLabel }}</p>
            </template>
            <template #cell-cliente="{ row }">
                <p class="text-admin-text">{{ row.cliente ?? 'Sin nombre' }}</p>
                <p class="text-xs text-admin-text-muted">{{ row.telefono }}</p>
            </template>
            <template #cell-entrega="{ row }">
                <p>{{ row.entregaLabel }}</p>
                <p class="text-xs text-admin-text-muted">{{ row.ciudad }}</p>
            </template>
            <template #cell-total="{ row }">
                <span class="whitespace-nowrap font-medium text-admin-text">{{ formatoBob(row.total) }}</span>
                <span class="block text-xs text-admin-text-muted">{{ row.unidades }} u.</span>
            </template>
            <template #cell-pago="{ row }"><AdminBadge :tone="row.pagoTono">{{ row.pagoLabel }}</AdminBadge></template>
            <template #cell-estado="{ row }"><AdminBadge :tone="row.estadoTono">{{ row.estadoLabel }}</AdminBadge></template>
            <template #cell-acciones="{ row }">
                <a v-if="row.whatsappUrl" :href="row.whatsappUrl" target="_blank" rel="noopener" class="mp-admin-icon-btn h-8 w-8" title="Escribir por WhatsApp" :aria-label="`Escribir a ${row.cliente} por WhatsApp`"><AdminFontIcon name="whatsapp" :size="16" /></a>
            </template>
        </AdminTable>
        <AdminEmptyState v-else icon="bag" :title="hayFiltros ? 'Ningún pedido coincide' : 'Todavía no hay pedidos'" description="Aquí llegan los pedidos de la tienda en línea y los que tomes por WhatsApp." />
        <template #footer><AdminPagination :meta="meta" @change="irAPagina" /></template>
    </AdminCard>
</template>
