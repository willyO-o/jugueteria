<script setup>
import { computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminPageHeader from '@/Components/Admin/common/AdminPageHeader.vue';
import AdminCard from '@/Components/Admin/common/AdminCard.vue';
import AdminDescriptionList from '@/Components/Admin/common/AdminDescriptionList.vue';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';
import AdminMiniatura from '@/Components/Admin/common/AdminMiniatura.vue';
import AdminTable from '@/Components/Admin/DataTable/AdminTable.vue';
import { confirmarAccion } from '@/Utils/confirmarAccion.js';
import { formatoBob } from '@/Utils/dinero.js';

const props = defineProps({ compra: { type: Object, required: true } });

const datos = computed(() => [
    { label: 'Estado', value: props.compra.estadoLabel },
    { label: 'Proveedor', value: props.compra.proveedor },
    { label: 'Fecha', value: props.compra.fecha },
    { label: 'Factura o nota', value: props.compra.documento ?? '—' },
    { label: 'Registró', value: props.compra.autor ?? '—' },
    ...(props.compra.recibidaEn ? [{ label: 'Recibida', value: props.compra.recibidaEn }] : []),
    ...(props.compra.anuladaEn ? [{ label: 'Anulada', value: props.compra.anuladaEn }] : []),
]);

async function recibir() {
    if (await confirmarAccion({ titulo: 'Recibir compra', texto: 'El stock de estos productos aumentará y ya no podrás editar la compra.', confirmarTexto: 'Recibir', variante: 'primary', icono: 'question' })) {
        router.post(route('admin.compras.recibir', props.compra.id), {}, { preserveScroll: true });
    }
}

async function anular() {
    const recibida = props.compra.estado === 'RECIBIDA';
    if (await confirmarAccion({ titulo: 'Anular compra', texto: recibida ? 'Se descontará del stock lo que entró con esta compra.' : 'La compra quedará anulada.', confirmarTexto: 'Anular' })) {
        router.post(route('admin.compras.anular', props.compra.id), {}, { preserveScroll: true });
    }
}

const columnas = [
    { key: 'nombre', label: 'Producto' },
    { key: 'cantidad', label: 'Cantidad', align: 'right' },
    { key: 'costo', label: 'Costo c/u', align: 'right' },
    { key: 'subtotal', label: 'Subtotal', align: 'right' },
];
</script>

<template>
    <Head :title="`Compra ${compra.numero}`" />

    <AdminPageHeader :title="`Compra ${compra.numero}`" :breadcrumbs="[{ label: 'Almacén' }, { label: 'Compras', href: route('admin.compras.index') }, { label: compra.numero }]">
        <template #actions>
            <button v-if="compra.estado !== 'ANULADA'" v-can="'compras.anular'" type="button" class="btn-admin btn-admin-ghost" @click="anular"><AdminFontIcon name="ban" :size="14" /> Anular</button>
            <template v-if="compra.estado === 'BORRADOR'">
                <Link v-can="'compras.gestionar'" :href="route('admin.compras.edit', compra.id)" class="btn-admin btn-admin-secondary"><AdminFontIcon name="pencil" :size="14" /> Editar</Link>
                <button v-can="'compras.gestionar'" type="button" class="btn-admin btn-admin-primary" @click="recibir"><AdminFontIcon name="packageDown" :size="14" /> Recibir mercadería</button>
            </template>
        </template>
    </AdminPageHeader>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
        <AdminCard title="Productos" flush class="lg:col-span-2">
            <AdminTable :columns="columnas" :rows="compra.items" row-key="productoId">
                <template #cell-nombre="{ row }">
                    <div class="flex items-center gap-2.5">
                        <AdminMiniatura :src="row.imagenUrl" />
                        <div>
                            <p class="font-medium text-admin-text">{{ row.nombre }}</p>
                            <p class="text-xs text-admin-text-muted">{{ row.codigo }}</p>
                        </div>
                    </div>
                </template>
                <template #cell-costo="{ row }">{{ formatoBob(row.costo) }}</template>
                <template #cell-subtotal="{ row }">{{ formatoBob(row.subtotal) }}</template>
            </AdminTable>
            <template #footer>
                <p class="flex justify-between text-sm font-semibold text-admin-text"><span>Total</span><span>{{ formatoBob(compra.total) }}</span></p>
            </template>
        </AdminCard>
        <AdminCard title="Datos">
            <AdminDescriptionList :items="datos" />
            <p v-if="compra.nota" class="mt-4 border-t border-admin-border pt-4 text-[13px] text-admin-text-secondary">{{ compra.nota }}</p>
        </AdminCard>
    </div>
</template>
