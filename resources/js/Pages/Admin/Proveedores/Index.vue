<script setup>
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { useFiltros } from '@/Composables/useFiltros.js';
import AdminPageHeader from '@/Components/Admin/common/AdminPageHeader.vue';
import AdminCard from '@/Components/Admin/common/AdminCard.vue';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';
import AdminBuscador from '@/Components/Admin/DataTable/AdminBuscador.vue';
import AdminTable from '@/Components/Admin/DataTable/AdminTable.vue';
import AdminPagination from '@/Components/Admin/DataTable/AdminPagination.vue';
import AdminBadge from '@/Components/Admin/Feedback/AdminBadge.vue';
import AdminEmptyState from '@/Components/Admin/Feedback/AdminEmptyState.vue';
import ProveedorFormModal from '@/Components/Admin/Forms/ProveedorFormModal.vue';

const props = defineProps({
    proveedores: { type: Array, required: true },
    meta: { type: Object, required: true },
    filtros: { type: Object, required: true },
    estados: { type: Array, required: true },
});

const { filtros, hayFiltros, irAPagina } = useFiltros('admin.proveedores.index', props.filtros);
const modal = ref({ abierto: false, proveedor: null });
const abrir = (proveedor = null) => {
    modal.value = { abierto: true, proveedor };
};

const columnas = [
    { key: 'nombre', label: 'Proveedor' },
    { key: 'telefono', label: 'Teléfono' },
    { key: 'nit', label: 'NIT' },
    { key: 'compras', label: 'Compras', align: 'right' },
    { key: 'estado', label: 'Estado' },
    { key: 'acciones', label: '', align: 'right' },
];
</script>

<template>
    <Head title="Proveedores" />

    <AdminPageHeader title="Proveedores" :breadcrumbs="[{ label: 'Almacén' }, { label: 'Compras' }, { label: 'Proveedores' }]">
        <template #actions>
            <button v-can="'proveedores.gestionar'" type="button" class="btn-admin btn-admin-primary" @click="abrir()"><AdminFontIcon name="plus" :size="14" /> Nuevo proveedor</button>
        </template>
    </AdminPageHeader>

    <AdminCard flush>
        <div class="border-b border-admin-border px-5 py-4"><AdminBuscador id="proveedores-buscar" v-model="filtros.buscar" placeholder="Nombre, contacto o NIT…" /></div>
        <AdminTable v-if="proveedores.length" :columns="columnas" :rows="proveedores">
            <template #cell-nombre="{ row }">
                <p class="font-medium text-admin-text">{{ row.nombre }}</p>
                <p v-if="row.contacto" class="text-xs text-admin-text-muted">{{ row.contacto }}</p>
            </template>
            <template #cell-telefono="{ row }">{{ row.telefono ?? '—' }}</template>
            <template #cell-nit="{ row }">{{ row.nit ?? '—' }}</template>
            <template #cell-estado="{ row }"><AdminBadge :tone="row.activo ? 'success' : 'neutral'">{{ row.estadoLabel }}</AdminBadge></template>
            <template #cell-acciones="{ row }">
                <button v-can="'proveedores.gestionar'" type="button" class="mp-admin-icon-btn h-8 w-8" title="Editar" :aria-label="`Editar ${row.nombre}`" @click="abrir(row)"><AdminFontIcon name="pencil" :size="15" /></button>
            </template>
        </AdminTable>
        <AdminEmptyState v-else icon="truck" :title="hayFiltros ? 'Ningún proveedor coincide' : 'Todavía no hay proveedores'" description="Regístralos para poder cargar tus compras." />
        <template #footer><AdminPagination :meta="meta" @change="irAPagina" /></template>
    </AdminCard>

    <ProveedorFormModal :open="modal.abierto" :proveedor="modal.proveedor" :estados="estados" @close="modal.abierto = false" />
</template>
