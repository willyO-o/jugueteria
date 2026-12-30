<script setup>
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useFiltros } from '@/Composables/useFiltros.js';
import AdminPageHeader from '@/Components/Admin/common/AdminPageHeader.vue';
import AdminCard from '@/Components/Admin/common/AdminCard.vue';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';
import AdminMiniatura from '@/Components/Admin/common/AdminMiniatura.vue';
import AdminStatCard from '@/Components/Admin/common/AdminStatCard.vue';
import AdminBuscador from '@/Components/Admin/DataTable/AdminBuscador.vue';
import AdminFiltroSelect from '@/Components/Admin/DataTable/AdminFiltroSelect.vue';
import AdminTable from '@/Components/Admin/DataTable/AdminTable.vue';
import AdminPagination from '@/Components/Admin/DataTable/AdminPagination.vue';
import AdminBadge from '@/Components/Admin/Feedback/AdminBadge.vue';
import AdminEmptyState from '@/Components/Admin/Feedback/AdminEmptyState.vue';
import AdminModal from '@/Components/Admin/Feedback/AdminModal.vue';
import AdminField from '@/Components/Admin/Forms/AdminField.vue';
import AdminSelectArbol from '@/Components/Admin/Forms/AdminSelectArbol.vue';

const props = defineProps({
    productos: { type: Array, required: true },
    meta: { type: Object, required: true },
    filtros: { type: Object, required: true },
    resumen: { type: Object, required: true },
    categorias: { type: Array, required: true },
});

const { filtros, hayFiltros, limpiar, irAPagina } = useFiltros('admin.inventario.index', props.filtros);
const categoria = computed({ get: () => filtros.categoria || null, set: (valor) => { filtros.categoria = valor ?? ''; } });

const producto = ref(null);
const form = useForm({ contado: '', motivo: '' });
const diferencia = computed(() => (form.contado === '' || !producto.value ? null : Number(form.contado) - producto.value.stock));

function abrirAjuste(fila) {
    form.reset();
    form.clearErrors();
    form.contado = fila.stock;
    producto.value = fila;
}

function ajustar() {
    form.post(route('admin.inventario.ajustar', producto.value.id), {
        preserveScroll: true,
        onSuccess: (page) => {
            if (!page.props.flash?.error) producto.value = null;
        },
    });
}

const NIVELES = [{ value: 'bajo', label: 'Por reponer' }, { value: 'agotado', label: 'Agotados' }];
const columnas = [
    { key: 'nombre', label: 'Producto' },
    { key: 'categoria', label: 'Categoría' },
    { key: 'stock', label: 'Stock', align: 'right' },
    { key: 'stockMinimo', label: 'Mínimo', align: 'right' },
    { key: 'acciones', label: '', align: 'right' },
];
</script>

<template>
    <Head title="Inventario" />

    <AdminPageHeader title="Existencias" :breadcrumbs="[{ label: 'Almacén' }, { label: 'Inventario' }, { label: 'Existencias' }]" />

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <AdminStatCard label="Unidades en stock" :value="resumen.unidades" icon="boxes" />
        <AdminStatCard label="Por reponer" :value="resumen.bajos" icon="alertTriangle" />
        <AdminStatCard label="Agotados" :value="resumen.agotados" icon="ban" />
        <AdminStatCard v-if="resumen.valor" label="Valor al costo" :value="resumen.valor" icon="wallet" />
    </div>

    <AdminCard flush>
        <div class="flex flex-col gap-3 border-b border-admin-border px-5 py-4 sm:flex-row sm:flex-wrap sm:items-end">
            <AdminBuscador id="inventario-buscar" v-model="filtros.buscar" placeholder="Nombre o código…" />
            <div class="sm:w-56">
                <label for="inventario-categoria" class="label-admin">Categoría</label>
                <AdminSelectArbol id="inventario-categoria" v-model="categoria" :options="categorias" vacio-label="Todas" buscar-placeholder="Buscar categoría…" />
            </div>
            <AdminFiltroSelect id="inventario-nivel" v-model="filtros.stock" label="Nivel" :opciones="NIVELES" />
            <button v-if="hayFiltros" type="button" class="btn-admin btn-admin-ghost" @click="limpiar"><AdminFontIcon name="x" :size="14" /> Limpiar</button>
        </div>
        <AdminTable v-if="productos.length" :columns="columnas" :rows="productos">
            <template #cell-nombre="{ row }">
                <div class="flex items-center gap-2.5">
                    <AdminMiniatura :src="row.portadaUrl" />
                    <div class="min-w-0">
                        <p class="font-medium text-admin-text">{{ row.nombre }}</p>
                        <p class="text-xs text-admin-text-muted">{{ row.codigo }}</p>
                    </div>
                </div>
            </template>
            <template #cell-stock="{ row }">
                <AdminBadge :tone="row.stock <= 0 ? 'danger' : row.stockBajo ? 'warning' : 'success'" :dot="false">{{ row.stock <= 0 ? 'Agotado' : row.stock }}</AdminBadge>
            </template>
            <template #cell-acciones="{ row }">
                <button v-can="'inventario.gestionar'" type="button" class="btn-admin btn-admin-secondary btn-admin-sm" @click="abrirAjuste(row)">Ajustar</button>
            </template>
        </AdminTable>
        <AdminEmptyState v-else icon="boxes" :title="hayFiltros ? 'Ningún producto coincide' : 'Todavía no hay productos'" description="El stock entra con el alta del producto, las compras y los ajustes." />
        <template #footer><AdminPagination :meta="meta" @change="irAPagina" /></template>
    </AdminCard>

    <AdminModal :open="producto !== null" title="Ajustar stock" @close="producto = null">
        <form v-if="producto" id="form-ajuste" class="space-y-4" @submit.prevent="ajustar">
            <p class="text-[13px] text-admin-text-secondary"><strong class="text-admin-text">{{ producto.nombre }}</strong> · el sistema tiene {{ producto.stock }}</p>
            <AdminField label="Cantidad contada" for="ajuste-contado" :error="form.errors.contado" required>
                <input id="ajuste-contado" v-model="form.contado" type="number" min="0" class="input-admin" required />
            </AdminField>
            <p v-if="diferencia" class="text-[13px] font-medium" :class="diferencia > 0 ? 'text-admin-success' : 'text-admin-danger'">
                {{ diferencia > 0 ? `Entran ${diferencia}` : `Salen ${-diferencia}` }}
            </p>
            <AdminField label="Motivo" for="ajuste-motivo" hint="Por ejemplo: conteo, dañado, regalo." :error="form.errors.motivo" required>
                <input id="ajuste-motivo" v-model="form.motivo" type="text" maxlength="255" class="input-admin" required />
            </AdminField>
        </form>
        <template #footer>
            <button type="button" class="btn-admin btn-admin-secondary" @click="producto = null">Cancelar</button>
            <button type="submit" form="form-ajuste" class="btn-admin btn-admin-primary" :disabled="form.processing || !diferencia">Guardar ajuste</button>
        </template>
    </AdminModal>
</template>
