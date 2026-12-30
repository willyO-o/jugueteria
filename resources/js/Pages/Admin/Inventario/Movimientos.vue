<script setup>
import { Head } from '@inertiajs/vue3';
import { useFiltros } from '@/Composables/useFiltros.js';
import AdminPageHeader from '@/Components/Admin/common/AdminPageHeader.vue';
import AdminCard from '@/Components/Admin/common/AdminCard.vue';
import AdminBuscador from '@/Components/Admin/DataTable/AdminBuscador.vue';
import AdminFiltroSelect from '@/Components/Admin/DataTable/AdminFiltroSelect.vue';
import AdminTable from '@/Components/Admin/DataTable/AdminTable.vue';
import AdminPagination from '@/Components/Admin/DataTable/AdminPagination.vue';
import DateRangeFilter from '@/Components/Admin/Date/DateRangeFilter.vue';
import AdminEmptyState from '@/Components/Admin/Feedback/AdminEmptyState.vue';

/** Libro de inventario: cada entrada y salida, con quién y por qué. */
const props = defineProps({
    movimientos: { type: Array, required: true },
    meta: { type: Object, required: true },
    filtros: { type: Object, required: true },
    tipos: { type: Array, required: true },
});

const { filtros, irAPagina } = useFiltros('admin.inventario.movimientos', props.filtros);

const columnas = [
    { key: 'fecha', label: 'Fecha' },
    { key: 'producto', label: 'Producto' },
    { key: 'tipo', label: 'Movimiento' },
    { key: 'cantidad', label: 'Cantidad', align: 'right' },
    { key: 'nuevo', label: 'Stock', align: 'right' },
    { key: 'autor', label: 'Quién' },
];
</script>

<template>
    <Head title="Movimientos de inventario" />

    <AdminPageHeader title="Movimientos" :breadcrumbs="[{ label: 'Almacén' }, { label: 'Inventario' }, { label: 'Movimientos' }]" />

    <AdminCard flush>
        <div class="flex flex-col gap-3 border-b border-admin-border px-5 py-4 sm:flex-row sm:flex-wrap sm:items-end">
            <AdminBuscador id="movimientos-buscar" v-model="filtros.buscar" placeholder="Producto o documento…" />
            <AdminFiltroSelect id="movimientos-tipo" v-model="filtros.tipo" label="Tipo" :opciones="tipos" />
            <DateRangeFilter id="movimientos-fecha" v-model:fecha-desde="filtros.desde" v-model:fecha-hasta="filtros.hasta" />
        </div>
        <AdminTable v-if="movimientos.length" :columns="columnas" :rows="movimientos">
            <template #cell-fecha="{ row }"><span class="whitespace-nowrap">{{ row.fecha }}</span></template>
            <template #cell-producto="{ row }">
                <p class="font-medium text-admin-text">{{ row.producto }}</p>
                <p class="text-xs text-admin-text-muted">{{ row.codigo }}</p>
            </template>
            <template #cell-tipo="{ row }">
                <p>{{ row.tipo }}<template v-if="row.documento"> · {{ row.documento }}</template></p>
                <p v-if="row.nota" class="text-xs text-admin-text-muted">{{ row.nota }}</p>
            </template>
            <template #cell-cantidad="{ row }">
                <span class="font-semibold" :class="row.cantidad > 0 ? 'text-admin-success' : 'text-admin-danger'">{{ row.cantidad > 0 ? `+${row.cantidad}` : row.cantidad }}</span>
            </template>
            <template #cell-nuevo="{ row }"><span class="whitespace-nowrap">{{ row.anterior }} → {{ row.nuevo }}</span></template>
            <template #cell-autor="{ row }">{{ row.autor ?? '—' }}</template>
        </AdminTable>
        <AdminEmptyState v-else icon="swap" title="Sin movimientos" description="Aquí aparecerá cada entrada y salida de stock." />
        <template #footer><AdminPagination :meta="meta" @change="irAPagina" /></template>
    </AdminCard>
</template>
