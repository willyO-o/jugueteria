<script setup>
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AdminPageHeader from '@/Components/Admin/common/AdminPageHeader.vue';
import AdminCard from '@/Components/Admin/common/AdminCard.vue';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';
import AdminMiniatura from '@/Components/Admin/common/AdminMiniatura.vue';
import AdminTable from '@/Components/Admin/DataTable/AdminTable.vue';
import AdminBadge from '@/Components/Admin/Feedback/AdminBadge.vue';
import AdminEmptyState from '@/Components/Admin/Feedback/AdminEmptyState.vue';
import CategoriaFormModal from '@/Components/Admin/Forms/CategoriaFormModal.vue';
import { confirmarEliminar } from '@/Utils/confirmarAccion.js';

const props = defineProps({
    /** Todas, en orden de árbol. */
    categorias: { type: Array, required: true },
    estados: { type: Array, required: true },
});

const modal = ref({ abierto: false, categoria: null, padreId: null });
const cerradas = ref(new Set());

const opciones = computed(() => props.categorias.map((c) => ({ value: c.id, label: c.nombre, nivel: c.nivel, ruta: c.ruta })));
const conHijas = computed(() => new Set(props.categorias.map((c) => c.padreId).filter(Boolean)));
// Una fila se esconde si alguna de sus ancestras está plegada.
const visibles = computed(() => props.categorias.filter((c) => !c.ruta.split('/').some((id) => id && Number(id) !== c.id && cerradas.value.has(Number(id)))));

function plegar(id) {
    const copia = new Set(cerradas.value);
    copia.has(id) ? copia.delete(id) : copia.add(id);
    cerradas.value = copia;
}

const abrir = (categoria = null, padreId = null) => {
    modal.value = { abierto: true, categoria, padreId };
};

async function eliminar(categoria) {
    if (await confirmarEliminar('Eliminar categoría', 'Esta acción no se puede deshacer.')) {
        router.delete(route('admin.categorias.destroy', categoria.id), { preserveScroll: true });
    }
}

const columnas = [
    { key: 'nombre', label: 'Categoría' },
    { key: 'productos', label: 'Productos', align: 'right' },
    { key: 'estado', label: 'Estado' },
    { key: 'acciones', label: '', align: 'right' },
];
</script>

<template>
    <Head title="Categorías" />

    <AdminPageHeader title="Categorías" subtitle="Crea los niveles que necesites: cada categoría puede tener subcategorías." :breadcrumbs="[{ label: 'Catálogo' }, { label: 'Categorías' }]">
        <template #actions>
            <button v-can="'categorias.gestionar'" type="button" class="btn-admin btn-admin-primary" @click="abrir()">
                <AdminFontIcon name="plus" :size="14" /> Nueva categoría
            </button>
        </template>
    </AdminPageHeader>

    <AdminCard flush>
        <AdminTable v-if="categorias.length" :columns="columnas" :rows="visibles">
            <template #cell-nombre="{ row }">
                <div class="flex items-center gap-2" :style="{ paddingLeft: `${row.nivel * 1.75}rem` }">
                    <button v-if="conHijas.has(row.id)" type="button" class="mp-admin-icon-btn h-7 w-7" :aria-expanded="!cerradas.has(row.id)" :aria-label="`Mostrar u ocultar las subcategorías de ${row.nombre}`" @click="plegar(row.id)">
                        <AdminFontIcon :name="cerradas.has(row.id) ? 'chevronRight' : 'chevronDown'" :size="16" />
                    </button>
                    <span v-else class="w-7" aria-hidden="true" />
                    <AdminMiniatura :src="row.imagenUrl" icono="layers" />
                    <span :class="row.nivel === 0 ? 'font-semibold' : 'font-medium'" class="text-admin-text">{{ row.nombre }}</span>
                </div>
            </template>
            <template #cell-estado="{ row }">
                <AdminBadge :tone="row.activa ? 'success' : 'neutral'">{{ row.estadoLabel }}</AdminBadge>
            </template>
            <template #cell-acciones="{ row }">
                <div v-can="'categorias.gestionar'" class="flex items-center justify-end gap-1">
                    <button type="button" class="mp-admin-icon-btn h-8 w-8" title="Agregar subcategoría" :aria-label="`Agregar subcategoría a ${row.nombre}`" @click="abrir(null, row.id)">
                        <AdminFontIcon name="plus" :size="15" />
                    </button>
                    <button type="button" class="mp-admin-icon-btn h-8 w-8" title="Editar" :aria-label="`Editar ${row.nombre}`" @click="abrir(row)">
                        <AdminFontIcon name="pencil" :size="15" />
                    </button>
                    <button type="button" class="mp-admin-icon-btn h-8 w-8" title="Eliminar" :aria-label="`Eliminar ${row.nombre}`" @click="eliminar(row)">
                        <AdminFontIcon name="trash" :size="15" />
                    </button>
                </div>
            </template>
        </AdminTable>
        <AdminEmptyState v-else icon="layers" title="Todavía no hay categorías" description="Empieza por las principales, por ejemplo «Bebés» o «Juegos de mesa»." />
    </AdminCard>

    <CategoriaFormModal :open="modal.abierto" :categoria="modal.categoria" :padre-id="modal.padreId" :categorias="opciones" :estados="estados" @close="modal.abierto = false" />
</template>
