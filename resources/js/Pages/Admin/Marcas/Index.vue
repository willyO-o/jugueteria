<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { useFiltros } from '@/Composables/useFiltros.js';
import AdminPageHeader from '@/Components/Admin/common/AdminPageHeader.vue';
import AdminCard from '@/Components/Admin/common/AdminCard.vue';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';
import AdminMiniatura from '@/Components/Admin/common/AdminMiniatura.vue';
import AdminBuscador from '@/Components/Admin/DataTable/AdminBuscador.vue';
import AdminTable from '@/Components/Admin/DataTable/AdminTable.vue';
import AdminPagination from '@/Components/Admin/DataTable/AdminPagination.vue';
import AdminBadge from '@/Components/Admin/Feedback/AdminBadge.vue';
import AdminEmptyState from '@/Components/Admin/Feedback/AdminEmptyState.vue';
import MarcaFormModal from '@/Components/Admin/Forms/MarcaFormModal.vue';
import { confirmarEliminar } from '@/Utils/confirmarAccion.js';

const props = defineProps({
    marcas: { type: Array, required: true },
    meta: { type: Object, required: true },
    filtros: { type: Object, required: true },
    estados: { type: Array, required: true },
});

const { filtros, hayFiltros, irAPagina } = useFiltros('admin.marcas.index', props.filtros);
const modal = ref({ abierto: false, marca: null });
const abrir = (marca = null) => {
    modal.value = { abierto: true, marca };
};

async function eliminar(marca) {
    if (await confirmarEliminar('Eliminar marca', 'Esta acción no se puede deshacer.')) {
        router.delete(route('admin.marcas.destroy', marca.id), { preserveScroll: true });
    }
}

const columnas = [
    { key: 'nombre', label: 'Marca' },
    { key: 'productos', label: 'Productos', align: 'right' },
    { key: 'estado', label: 'Estado' },
    { key: 'acciones', label: '', align: 'right' },
];
</script>

<template>
    <Head title="Marcas" />

    <AdminPageHeader title="Marcas" :breadcrumbs="[{ label: 'Catálogo' }, { label: 'Marcas' }]">
        <template #actions>
            <button v-can="'marcas.gestionar'" type="button" class="btn-admin btn-admin-primary" @click="abrir()">
                <AdminFontIcon name="plus" :size="14" /> Nueva marca
            </button>
        </template>
    </AdminPageHeader>

    <AdminCard flush>
        <div class="border-b border-admin-border px-5 py-4">
            <AdminBuscador id="marcas-buscar" v-model="filtros.buscar" placeholder="Nombre de la marca…" />
        </div>
        <AdminTable v-if="marcas.length" :columns="columnas" :rows="marcas">
            <template #cell-nombre="{ row }">
                <div class="flex items-center gap-2.5">
                    <AdminMiniatura :src="row.logoUrl" icono="award" />
                    <span class="font-medium text-admin-text">{{ row.nombre }}</span>
                </div>
            </template>
            <template #cell-estado="{ row }">
                <AdminBadge :tone="row.activa ? 'success' : 'neutral'">{{ row.estadoLabel }}</AdminBadge>
            </template>
            <template #cell-acciones="{ row }">
                <div v-can="'marcas.gestionar'" class="flex items-center justify-end gap-1">
                    <button type="button" class="mp-admin-icon-btn h-8 w-8" title="Editar" :aria-label="`Editar ${row.nombre}`" @click="abrir(row)">
                        <AdminFontIcon name="pencil" :size="15" />
                    </button>
                    <button type="button" class="mp-admin-icon-btn h-8 w-8" title="Eliminar" :aria-label="`Eliminar ${row.nombre}`" @click="eliminar(row)">
                        <AdminFontIcon name="trash" :size="15" />
                    </button>
                </div>
            </template>
        </AdminTable>
        <AdminEmptyState v-else icon="award" :title="hayFiltros ? 'Ninguna marca coincide' : 'Todavía no hay marcas'" :description="hayFiltros ? 'Prueba con otra búsqueda.' : 'Las marcas ayudan a filtrar el catálogo. Son opcionales en cada producto.'" />
        <template #footer><AdminPagination :meta="meta" @change="irAPagina" /></template>
    </AdminCard>

    <MarcaFormModal :open="modal.abierto" :marca="modal.marca" :estados="estados" @close="modal.abierto = false" />
</template>
