<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminPageHeader from '@/Components/Admin/common/AdminPageHeader.vue';
import AdminCard from '@/Components/Admin/common/AdminCard.vue';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';
import AdminMiniatura from '@/Components/Admin/common/AdminMiniatura.vue';
import AdminField from '@/Components/Admin/Forms/AdminField.vue';
import BuscadorProductos from '@/Components/Admin/Forms/BuscadorProductos.vue';
import ProveedorFormModal from '@/Components/Admin/Forms/ProveedorFormModal.vue';
import { aCentavos, formatoBob } from '@/Utils/dinero.js';

const props = defineProps({
    compra: { type: Object, default: null },
    proveedores: { type: Array, required: true },
    estadosRegistro: { type: Array, required: true },
    hoy: { type: String, required: true },
});

const c = props.compra;
const form = useForm({
    proveedor_id: c?.proveedorId ?? '',
    fecha: c?.fechaIso ?? props.hoy,
    numero_documento: c?.documento ?? '',
    nota: c?.nota ?? '',
    items: (c?.items ?? []).map((i) => ({ producto_id: i.productoId, nombre: i.nombre, codigo: i.codigo, imagenUrl: i.imagenUrl, cantidad: i.cantidad, costo_unitario: i.costo })),
});
const modalProveedor = ref(false);

function agregar(producto) {
    const linea = form.items.find((i) => i.producto_id === producto.id);
    if (linea) {
        linea.cantidad = Number(linea.cantidad) + 1;
        return;
    }
    form.items.push({ producto_id: producto.id, nombre: producto.nombre, codigo: producto.codigo, imagenUrl: producto.imagenUrl, cantidad: 1, costo_unitario: producto.costo });
}

const importe = (linea) => (aCentavos(linea.costo_unitario) * (Number(linea.cantidad) || 0)) / 100;
const total = computed(() => form.items.reduce((suma, linea) => suma + aCentavos(importe(linea)), 0) / 100);
const errorDeLinea = (indice) => ['producto_id', 'cantidad', 'costo_unitario'].map((campo) => form.errors[`items.${indice}.${campo}`]).find(Boolean);

function guardar() {
    form.transform((datos) => ({ ...datos, items: datos.items.map(({ producto_id, cantidad, costo_unitario }) => ({ producto_id, cantidad, costo_unitario })) }));
    if (props.compra) form.put(route('admin.compras.update', props.compra.id));
    else form.post(route('admin.compras.store'));
}
</script>

<template>
    <Head :title="compra ? `Editar ${compra.numero}` : 'Nueva compra'" />

    <AdminPageHeader
        :title="compra ? `Editar compra ${compra.numero}` : 'Nueva compra'"
        subtitle="Se guarda en borrador. El stock entra cuando la marques como recibida."
        :breadcrumbs="[{ label: 'Almacén' }, { label: 'Compras', href: route('admin.compras.index') }, { label: compra ? compra.numero : 'Nueva' }]"
    />

    <form class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3" @submit.prevent="guardar">
        <AdminCard title="Productos" class="lg:col-span-2">
            <BuscadorProductos ruta="admin.compras.productos" @elegir="agregar" />
            <p v-if="form.errors.items" class="error-admin">{{ form.errors.items }}</p>

            <ul v-if="form.items.length" class="mt-4 divide-y divide-admin-border">
                <li v-for="(linea, indice) in form.items" :key="linea.producto_id" class="flex flex-wrap items-center gap-3 py-3">
                    <AdminMiniatura :src="linea.imagenUrl" />
                    <div class="min-w-[10rem] flex-1">
                        <p class="text-[13px] font-medium text-admin-text">{{ linea.nombre }}</p>
                        <p class="text-xs text-admin-text-muted">{{ linea.codigo }}</p>
                        <p v-if="errorDeLinea(indice)" class="error-admin">{{ errorDeLinea(indice) }}</p>
                    </div>
                    <label class="w-20 text-xs text-admin-text-secondary">Cantidad
                        <input v-model="linea.cantidad" type="number" min="1" class="input-admin mt-1" required />
                    </label>
                    <label class="w-28 text-xs text-admin-text-secondary">Costo c/u (Bs)
                        <input v-model="linea.costo_unitario" type="number" min="0" step="0.01" class="input-admin mt-1" required />
                    </label>
                    <span class="w-28 text-right text-[13px] font-medium text-admin-text">{{ formatoBob(importe(linea)) }}</span>
                    <button type="button" class="mp-admin-icon-btn h-8 w-8" :aria-label="`Quitar ${linea.nombre}`" @click="form.items.splice(indice, 1)"><AdminFontIcon name="trash" :size="15" /></button>
                </li>
            </ul>
            <p v-else class="mt-6 text-center text-[13px] text-admin-text-muted">Busca un producto para agregarlo. Si es nuevo, créalo antes en Productos.</p>
        </AdminCard>

        <AdminCard title="Datos de la compra">
            <div class="space-y-4">
                <AdminField label="Proveedor" for="compra-proveedor" :error="form.errors.proveedor_id" required>
                    <template #accion><button v-can="'proveedores.gestionar'" type="button" class="mp-admin-field-accion" @click="modalProveedor = true">+ Nuevo</button></template>
                    <select id="compra-proveedor" v-model="form.proveedor_id" class="input-admin" required>
                        <option value="" disabled>Elige un proveedor</option>
                        <option v-for="p in proveedores" :key="p.value" :value="p.value">{{ p.label }}</option>
                    </select>
                </AdminField>
                <AdminField label="Fecha" for="compra-fecha" :error="form.errors.fecha" required>
                    <input id="compra-fecha" v-model="form.fecha" type="date" :max="hoy" class="input-admin" required />
                </AdminField>
                <AdminField label="N.º de factura o nota" for="compra-documento" :error="form.errors.numero_documento">
                    <input id="compra-documento" v-model="form.numero_documento" type="text" maxlength="60" class="input-admin" />
                </AdminField>
                <AdminField label="Nota" for="compra-nota" :error="form.errors.nota">
                    <textarea id="compra-nota" v-model="form.nota" rows="2" maxlength="500" class="input-admin" />
                </AdminField>
                <div class="flex items-center justify-between border-t border-admin-border pt-4">
                    <span class="text-[13px] text-admin-text-secondary">Total</span>
                    <span class="text-lg font-semibold text-admin-text">{{ formatoBob(total) }}</span>
                </div>
                <button type="submit" class="btn-admin btn-admin-primary w-full justify-center" :disabled="form.processing || !form.items.length">{{ form.processing ? 'Guardando…' : 'Guardar borrador' }}</button>
                <Link :href="compra ? route('admin.compras.show', compra.id) : route('admin.compras.index')" class="btn-admin btn-admin-ghost w-full justify-center">Cancelar</Link>
            </div>
        </AdminCard>
    </form>

    <ProveedorFormModal :open="modalProveedor" :estados="estadosRegistro" preservar-estado @guardada="(id) => (form.proveedor_id = id)" @close="modalProveedor = false" />
</template>
