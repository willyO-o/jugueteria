<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { useFiltros } from '@/Composables/useFiltros.js';
import { usePermisos } from '@/Composables/usePermisos.js';
import AdminPageHeader from '@/Components/Admin/common/AdminPageHeader.vue';
import AdminCard from '@/Components/Admin/common/AdminCard.vue';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';
import AdminMiniatura from '@/Components/Admin/common/AdminMiniatura.vue';
import AdminBuscador from '@/Components/Admin/DataTable/AdminBuscador.vue';
import AdminFiltroSelect from '@/Components/Admin/DataTable/AdminFiltroSelect.vue';
import AdminTable from '@/Components/Admin/DataTable/AdminTable.vue';
import AdminPagination from '@/Components/Admin/DataTable/AdminPagination.vue';
import AdminBadge from '@/Components/Admin/Feedback/AdminBadge.vue';
import AdminEmptyState from '@/Components/Admin/Feedback/AdminEmptyState.vue';
import AdminSelectArbol from '@/Components/Admin/Forms/AdminSelectArbol.vue';
import { formatoBob } from '@/Utils/dinero.js';

const props = defineProps({
    productos: { type: Array, required: true },
    meta: { type: Object, required: true },
    filtros: { type: Object, required: true },
    resumen: { type: Object, required: true },
    opciones: { type: Object, required: true },
});

const { puede, puedeGestionar } = usePermisos();
const { filtros, hayFiltros, limpiar, irAPagina } = useFiltros('admin.productos.index', props.filtros);
const categoria = computed({ get: () => filtros.categoria || null, set: (valor) => { filtros.categoria = valor ?? ''; } });

const columnas = computed(() => [
    { key: 'nombre', label: 'Producto' },
    { key: 'categoria', label: 'Categoría' },
    { key: 'precio', label: 'Precio', align: 'right' },
    ...(puede('productos.costos') ? [{ key: 'costo', label: 'Costo', align: 'right' }] : []),
    { key: 'stock', label: 'Stock', align: 'right' },
    { key: 'estado', label: 'Estado' },
    { key: 'acciones', label: '', align: 'right' },
]);
</script>

<template>
    <Head title="Productos" />

    <AdminPageHeader title="Productos" :subtitle="`${resumen.total} en total · ${resumen.publicados} publicados`" :breadcrumbs="[{ label: 'Catálogo' }, { label: 'Productos' }]">
        <template #actions>
            <Link v-can="'productos.gestionar'" :href="route('admin.productos.create')" class="btn-admin btn-admin-primary">
                <AdminFontIcon name="plus" :size="14" /> Nuevo producto
            </Link>
        </template>
    </AdminPageHeader>

    <AdminCard flush>
        <div class="flex flex-col gap-3 border-b border-admin-border px-5 py-4 sm:flex-row sm:flex-wrap sm:items-end">
            <AdminBuscador id="productos-buscar" v-model="filtros.buscar" placeholder="Nombre o código…" />
            <div class="sm:w-56">
                <label for="productos-categoria" class="label-admin">Categoría</label>
                <AdminSelectArbol id="productos-categoria" v-model="categoria" :options="opciones.categorias" vacio-label="Todas" buscar-placeholder="Buscar categoría…" />
            </div>
            <AdminFiltroSelect id="productos-marca" v-model="filtros.marca" label="Marca" :opciones="opciones.marcas" todos="Todas" />
            <AdminFiltroSelect id="productos-estado" v-model="filtros.estado" label="Estado" :opciones="opciones.estados" />
            <button v-if="hayFiltros" type="button" class="btn-admin btn-admin-ghost" @click="limpiar">
                <AdminFontIcon name="x" :size="14" /> Limpiar
            </button>
        </div>

        <AdminTable v-if="productos.length" :columns="columnas" :rows="productos">
            <template #cell-nombre="{ row }">
                <div class="flex items-center gap-2.5">
                    <AdminMiniatura :src="row.portadaUrl" />
                    <div class="min-w-0">
                        <Link v-if="puedeGestionar('productos')" :href="route('admin.productos.edit', row.id)" class="font-medium text-admin-text hover:text-admin-primary">{{ row.nombre }}</Link>
                        <p v-else class="font-medium text-admin-text">{{ row.nombre }}</p>
                        <p class="text-xs text-admin-text-muted">{{ row.codigo }}<template v-if="row.marca"> · {{ row.marca }}</template></p>
                    </div>
                </div>
            </template>
            <template #cell-precio="{ row }">
                <span class="whitespace-nowrap font-medium text-admin-text">{{ formatoBob(row.precioVenta) }}</span>
                <span v-if="row.precioOferta" class="block text-xs text-admin-text-muted line-through">{{ formatoBob(row.precio) }}</span>
            </template>
            <template #cell-costo="{ row }"><span class="whitespace-nowrap">{{ formatoBob(row.costo) }}</span></template>
            <template #cell-stock="{ row }">
                <AdminBadge :tone="row.stock <= 0 ? 'danger' : row.stockBajo ? 'warning' : 'neutral'" :dot="false">{{ row.stock <= 0 ? 'Agotado' : row.stock }}</AdminBadge>
            </template>
            <template #cell-estado="{ row }"><AdminBadge :status="row.estadoLabel" /></template>
            <template #cell-acciones="{ row }">
                <div class="flex items-center justify-end gap-1">
                    <a v-if="row.estado === 'PUBLICADO'" :href="route('storefront.producto', row.slug)" target="_blank" class="mp-admin-icon-btn h-8 w-8" title="Ver en la tienda" :aria-label="`Ver ${row.nombre} en la tienda`">
                        <AdminFontIcon name="externalLink" :size="15" />
                    </a>
                    <Link v-can="'productos.gestionar'" :href="route('admin.productos.edit', row.id)" class="mp-admin-icon-btn h-8 w-8" title="Editar" :aria-label="`Editar ${row.nombre}`">
                        <AdminFontIcon name="pencil" :size="15" />
                    </Link>
                </div>
            </template>
        </AdminTable>
        <AdminEmptyState v-else icon="package" :title="hayFiltros ? 'Ningún producto coincide' : 'Todavía no hay productos'" :description="hayFiltros ? 'Prueba con otra búsqueda o quita los filtros.' : 'Carga tu primer juguete con sus fotos y su precio.'" />
        <template #footer><AdminPagination :meta="meta" @change="irAPagina" /></template>
    </AdminCard>
</template>
