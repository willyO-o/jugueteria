<script setup>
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
    compras: { type: Array, required: true },
    meta: { type: Object, required: true },
    filtros: { type: Object, required: true },
    estados: { type: Array, required: true },
});

const { filtros, hayFiltros, irAPagina } = useFiltros('admin.compras.index', props.filtros);
const TONOS = { BORRADOR: 'warning', RECIBIDA: 'success', ANULADA: 'neutral' };
const columnas = [
    { key: 'numero', label: 'Compra' },
    { key: 'proveedor', label: 'Proveedor' },
    { key: 'fecha', label: 'Fecha' },
    { key: 'unidades', label: 'Unidades', align: 'right' },
    { key: 'total', label: 'Total', align: 'right' },
    { key: 'estado', label: 'Estado' },
];
</script>

<template>
    <Head title="Compras" />

    <AdminPageHeader title="Compras" subtitle="Al recibir una compra entra el stock y se actualiza el costo." :breadcrumbs="[{ label: 'Almacén' }, { label: 'Compras' }]">
        <template #actions>
            <Link v-can="'compras.gestionar'" :href="route('admin.compras.create')" class="btn-admin btn-admin-primary"><AdminFontIcon name="plus" :size="14" /> Nueva compra</Link>
        </template>
    </AdminPageHeader>

    <AdminCard flush>
        <div class="flex flex-col gap-3 border-b border-admin-border px-5 py-4 sm:flex-row sm:flex-wrap sm:items-end">
            <AdminBuscador id="compras-buscar" v-model="filtros.buscar" placeholder="Número, factura o proveedor…" />
            <AdminFiltroSelect id="compras-estado" v-model="filtros.estado" label="Estado" :opciones="estados" />
            <DateRangeFilter id="compras-fecha" v-model:fecha-desde="filtros.desde" v-model:fecha-hasta="filtros.hasta" />
        </div>
        <AdminTable v-if="compras.length" :columns="columnas" :rows="compras">
            <template #cell-numero="{ row }">
                <Link :href="route('admin.compras.show', row.id)" class="font-medium text-admin-primary hover:underline">{{ row.numero }}</Link>
                <p v-if="row.documento" class="text-xs text-admin-text-muted">{{ row.documento }}</p>
            </template>
            <template #cell-total="{ row }"><span class="whitespace-nowrap font-medium text-admin-text">{{ formatoBob(row.total) }}</span></template>
            <template #cell-estado="{ row }"><AdminBadge :tone="TONOS[row.estado]">{{ row.estadoLabel }}</AdminBadge></template>
        </AdminTable>
        <AdminEmptyState v-else icon="truck" :title="hayFiltros ? 'Ninguna compra coincide' : 'Todavía no hay compras'" description="Registra lo que compras a tus proveedores para sumar stock." />
        <template #footer><AdminPagination :meta="meta" @change="irAPagina" /></template>
    </AdminCard>
</template>
