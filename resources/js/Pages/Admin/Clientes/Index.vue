<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { useFiltros } from '@/Composables/useFiltros.js';
import { usePermisos } from '@/Composables/usePermisos.js';
import AdminPageHeader from '@/Components/Admin/common/AdminPageHeader.vue';
import AdminCard from '@/Components/Admin/common/AdminCard.vue';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';
import AdminBuscador from '@/Components/Admin/DataTable/AdminBuscador.vue';
import AdminTable from '@/Components/Admin/DataTable/AdminTable.vue';
import AdminPagination from '@/Components/Admin/DataTable/AdminPagination.vue';
import AdminEmptyState from '@/Components/Admin/Feedback/AdminEmptyState.vue';
import ClienteFormModal from '@/Components/Admin/Forms/ClienteFormModal.vue';
import { formatoBob } from '@/Utils/dinero.js';

const props = defineProps({
    clientes: { type: Array, required: true },
    meta: { type: Object, required: true },
    filtros: { type: Object, required: true },
});

const { puede } = usePermisos();
const { filtros, hayFiltros, irAPagina } = useFiltros('admin.clientes.index', props.filtros);
const modal = ref({ abierto: false, cliente: null });
const abrir = (cliente = null) => {
    modal.value = { abierto: true, cliente };
};

const columnas = [
    { key: 'nombre', label: 'Cliente' },
    { key: 'ciudad', label: 'Ciudad' },
    { key: 'compras', label: 'Compras', align: 'right' },
    { key: 'comprado', label: 'Total comprado', align: 'right' },
    { key: 'saldo', label: 'Debe', align: 'right' },
    { key: 'acciones', label: '', align: 'right' },
];
</script>

<template>
    <Head title="Clientes" />

    <AdminPageHeader title="Clientes" subtitle="Se registran solos con su primer pedido." :breadcrumbs="[{ label: 'Ventas' }, { label: 'Clientes' }]">
        <template #actions>
            <button v-can="'clientes.gestionar'" type="button" class="btn-admin btn-admin-primary" @click="abrir()"><AdminFontIcon name="plus" :size="14" /> Nuevo cliente</button>
        </template>
    </AdminPageHeader>

    <AdminCard flush>
        <div class="border-b border-admin-border px-5 py-4"><AdminBuscador id="clientes-buscar" v-model="filtros.buscar" placeholder="Nombre o celular…" /></div>
        <AdminTable v-if="clientes.length" :columns="columnas" :rows="clientes">
            <template #cell-nombre="{ row }">
                <p class="font-medium text-admin-text">{{ row.nombre }}</p>
                <p class="text-xs text-admin-text-muted">{{ row.telefono }}</p>
            </template>
            <template #cell-ciudad="{ row }">{{ row.ciudad ?? '—' }}</template>
            <template #cell-comprado="{ row }"><span class="whitespace-nowrap">{{ formatoBob(row.comprado) }}</span></template>
            <template #cell-saldo="{ row }">
                <span class="whitespace-nowrap" :class="Number(row.saldo) > 0 ? 'font-semibold text-admin-danger' : 'text-admin-text-muted'">{{ Number(row.saldo) > 0 ? formatoBob(row.saldo) : '—' }}</span>
            </template>
            <template #cell-acciones="{ row }">
                <div class="flex items-center justify-end gap-1">
                    <Link v-if="puede('pedidos.ver')" :href="route('admin.pedidos.index', { buscar: row.telefono })" class="mp-admin-icon-btn h-8 w-8" title="Ver sus pedidos" :aria-label="`Ver los pedidos de ${row.nombre}`"><AdminFontIcon name="bag" :size="15" /></Link>
                    <a :href="row.whatsappUrl" target="_blank" rel="noopener" class="mp-admin-icon-btn h-8 w-8" title="Escribir por WhatsApp" :aria-label="`Escribir a ${row.nombre} por WhatsApp`"><AdminFontIcon name="whatsapp" :size="15" /></a>
                    <button v-can="'clientes.gestionar'" type="button" class="mp-admin-icon-btn h-8 w-8" title="Editar" :aria-label="`Editar a ${row.nombre}`" @click="abrir(row)"><AdminFontIcon name="pencil" :size="15" /></button>
                </div>
            </template>
        </AdminTable>
        <AdminEmptyState v-else icon="users" :title="hayFiltros ? 'Ningún cliente coincide' : 'Todavía no hay clientes'" description="Aparecerán aquí con su primer pedido." />
        <template #footer><AdminPagination :meta="meta" @change="irAPagina" /></template>
    </AdminCard>

    <ClienteFormModal :open="modal.abierto" :cliente="modal.cliente" @close="modal.abierto = false" />
</template>
