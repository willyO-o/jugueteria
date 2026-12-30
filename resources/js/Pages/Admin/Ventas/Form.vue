<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { usePermisos } from '@/Composables/usePermisos.js';
import AdminPageHeader from '@/Components/Admin/common/AdminPageHeader.vue';
import AdminCard from '@/Components/Admin/common/AdminCard.vue';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';
import AdminMiniatura from '@/Components/Admin/common/AdminMiniatura.vue';
import AdminField from '@/Components/Admin/Forms/AdminField.vue';
import AdminSegmentado from '@/Components/Admin/Forms/AdminSegmentado.vue';
import AdminSwitch from '@/Components/Admin/Forms/AdminSwitch.vue';
import BuscadorProductos from '@/Components/Admin/Forms/BuscadorProductos.vue';
import { aCentavos, formatoBob } from '@/Utils/dinero.js';

/**
 * Registra una venta de mostrador o un pedido tomado por WhatsApp. Con `pedido` edita uno que sigue pendiente (los
 * que llegan de la tienda en línea, antes de confirmarlos).
 */
const props = defineProps({
    pedido: { type: Object, default: null },
    departamentos: { type: Array, required: true },
    metodosPago: { type: Array, required: true },
});

const { puede } = usePermisos();
const p = props.pedido;
const canalInicial = new URLSearchParams(window.location.search).get('canal') === 'whatsapp' ? 'whatsapp' : 'mostrador';

const CANALES = [
    { value: 'mostrador', label: 'En tienda', icono: 'store' },
    { value: 'whatsapp', label: 'Por WhatsApp', icono: 'whatsapp' },
];
const ENTREGAS = [
    { value: 'coordinada', label: 'A coordinar', icono: 'mapPin' },
    { value: 'envio_por_pagar', label: 'Envío por pagar', icono: 'truck' },
];

const form = useForm({
    canal: p ? 'whatsapp' : canalInicial,
    nombre: p?.cliente ?? '',
    telefono: p?.telefono ?? '',
    metodo_entrega: p?.entrega ?? 'coordinada',
    ciudad: p?.ciudad ?? 'La Paz',
    departamento: p?.departamento ?? 'la_paz',
    direccion: p?.direccion ?? '',
    costo_envio: Number(p?.costoEnvio) ? p.costoEnvio : '',
    descuento: Number(p?.descuento) ? p.descuento : '',
    nota_interna: p?.notaInterna ?? '',
    items: (p?.items ?? []).map((i) => ({ producto_id: i.productoId, nombre: i.nombre, codigo: i.codigo, imagenUrl: i.imagenUrl, precio: i.precio, stock: i.stock, cantidad: i.cantidad })),
    cobrar: canalInicial === 'mostrador',
    metodo_pago: 'efectivo',
    monto_pago: '',
    referencia_pago: '',
});

const enTienda = computed(() => form.canal === 'mostrador');

function agregar(producto) {
    const linea = form.items.find((i) => i.producto_id === producto.id);
    if (linea) {
        linea.cantidad = Math.min(Number(linea.cantidad) + 1, linea.stock);
        return;
    }
    form.items.push({ producto_id: producto.id, nombre: producto.nombre, codigo: producto.codigo, imagenUrl: producto.imagenUrl, precio: producto.precio, stock: producto.stock, cantidad: 1 });
}

const importe = (linea) => aCentavos(linea.precio) * (Number(linea.cantidad) || 0);
const subtotal = computed(() => form.items.reduce((suma, linea) => suma + importe(linea), 0));
const envio = computed(() => (!enTienda.value && form.metodo_entrega === 'coordinada' ? aCentavos(form.costo_envio) : 0));
const total = computed(() => Math.max(0, subtotal.value - aCentavos(form.descuento)) + envio.value);
// Vacío = se cobra todo.
const cobrado = computed(() => (form.cobrar ? (form.monto_pago === '' ? total.value : aCentavos(form.monto_pago)) : 0));
const saldo = computed(() => total.value - cobrado.value);

function guardar() {
    form.transform((d) => ({
        ...(props.pedido ? {} : { canal: d.canal }),
        nombre: d.nombre,
        telefono: d.telefono,
        metodo_entrega: enTienda.value ? null : d.metodo_entrega,
        ciudad: d.ciudad,
        departamento: d.metodo_entrega === 'coordinada' ? 'la_paz' : d.departamento,
        direccion: d.direccion,
        costo_envio: d.costo_envio,
        descuento: d.descuento,
        nota_interna: d.nota_interna,
        items: d.items.map(({ producto_id, cantidad }) => ({ producto_id, cantidad })),
        pago: !props.pedido && d.cobrar && cobrado.value > 0 ? { metodo: d.metodo_pago, monto: (cobrado.value / 100).toFixed(2), referencia: d.referencia_pago } : null,
    }));

    if (props.pedido) form.put(route('admin.pedidos.update', props.pedido.numero));
    else form.post(route('admin.ventas.store'), { preserveState: true });
}

function alCambiarEntrega(metodo) {
    if (metodo === 'coordinada' && !['La Paz', 'El Alto'].includes(form.ciudad)) form.ciudad = 'La Paz';
    if (metodo === 'envio_por_pagar' && ['La Paz', 'El Alto'].includes(form.ciudad)) form.ciudad = '';
    form.metodo_entrega = metodo;
}
</script>

<template>
    <Head :title="pedido ? `Editar ${pedido.numero}` : 'Nueva venta'" />

    <AdminPageHeader
        :title="pedido ? `Editar pedido ${pedido.numero}` : 'Nueva venta'"
        :breadcrumbs="pedido
            ? [{ label: 'Ventas' }, { label: 'Pedidos', href: route('admin.pedidos.index') }, { label: pedido.numero, href: route('admin.pedidos.show', pedido.numero) }, { label: 'Editar' }]
            : [{ label: 'Ventas', href: route('admin.ventas.index') }, { label: 'Nueva' }]"
    />

    <form class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3" @submit.prevent="guardar">
        <div class="space-y-6 lg:col-span-2">
            <AdminSegmentado v-if="!pedido" v-model="form.canal" etiqueta="Tipo de venta" :opciones="CANALES" />

            <AdminCard title="Productos">
                <BuscadorProductos ruta="admin.ventas.productos" exige-stock @elegir="agregar" />
                <p v-if="form.errors.items" class="error-admin">{{ form.errors.items }}</p>
                <ul v-if="form.items.length" class="mt-4 divide-y divide-admin-border">
                    <li v-for="(linea, indice) in form.items" :key="linea.producto_id" class="flex flex-wrap items-center gap-3 py-3">
                        <AdminMiniatura :src="linea.imagenUrl" />
                        <div class="min-w-[10rem] flex-1">
                            <p class="text-[13px] font-medium text-admin-text">{{ linea.nombre }}</p>
                            <p class="text-xs" :class="linea.cantidad > linea.stock ? 'font-semibold text-admin-danger' : 'text-admin-text-muted'">{{ formatoBob(linea.precio) }} · Hay {{ linea.stock }}</p>
                            <p v-if="form.errors[`items.${indice}.cantidad`]" class="error-admin">{{ form.errors[`items.${indice}.cantidad`] }}</p>
                        </div>
                        <input v-model="linea.cantidad" type="number" min="1" :max="pedido ? undefined : linea.stock" class="input-admin w-20" :aria-label="`Cantidad de ${linea.nombre}`" required />
                        <span class="w-28 text-right text-[13px] font-medium text-admin-text">{{ formatoBob(importe(linea) / 100) }}</span>
                        <button type="button" class="mp-admin-icon-btn h-8 w-8" :aria-label="`Quitar ${linea.nombre}`" @click="form.items.splice(indice, 1)"><AdminFontIcon name="trash" :size="15" /></button>
                    </li>
                </ul>
                <p v-else class="mt-6 text-center text-[13px] text-admin-text-muted">Busca un producto o pásalo por el lector.</p>
            </AdminCard>

            <AdminCard :title="enTienda ? 'Cliente (opcional)' : 'Cliente y entrega'">
                <div class="form-grid-admin">
                    <AdminField label="Nombre" for="venta-nombre" :error="form.errors.nombre" :required="!enTienda">
                        <input id="venta-nombre" v-model="form.nombre" type="text" maxlength="150" class="input-admin" :required="!enTienda" />
                    </AdminField>
                    <AdminField label="Celular" for="venta-telefono" :error="form.errors.telefono" :required="!enTienda">
                        <input id="venta-telefono" v-model="form.telefono" type="tel" class="input-admin" placeholder="7XXXXXXX" :required="!enTienda" />
                    </AdminField>
                </div>
                <div v-if="!enTienda" class="mt-4 space-y-4">
                    <AdminSegmentado :model-value="form.metodo_entrega" etiqueta="Entrega" :opciones="ENTREGAS" @update:model-value="alCambiarEntrega" />
                    <div class="form-grid-admin">
                        <AdminField v-if="form.metodo_entrega === 'coordinada'" label="Ciudad" for="venta-ciudad" :error="form.errors.ciudad" required>
                            <select id="venta-ciudad" v-model="form.ciudad" class="input-admin"><option>La Paz</option><option>El Alto</option></select>
                        </AdminField>
                        <template v-else>
                            <AdminField label="Departamento" for="venta-departamento" :error="form.errors.departamento">
                                <select id="venta-departamento" v-model="form.departamento" class="input-admin"><option v-for="d in departamentos" :key="d.value" :value="d.value">{{ d.label }}</option></select>
                            </AdminField>
                            <AdminField label="Ciudad" for="venta-ciudad-envio" :error="form.errors.ciudad" required>
                                <input id="venta-ciudad-envio" v-model="form.ciudad" type="text" maxlength="80" class="input-admin" required />
                            </AdminField>
                        </template>
                        <AdminField v-if="form.metodo_entrega === 'coordinada'" label="Costo de entrega (Bs)" for="venta-envio" hint="Si lo cobras tú. Se suma al total." :error="form.errors.costo_envio">
                            <input id="venta-envio" v-model="form.costo_envio" type="number" min="0" step="0.01" class="input-admin" />
                        </AdminField>
                    </div>
                    <AdminField label="Dirección o punto de encuentro" for="venta-direccion" :error="form.errors.direccion">
                        <input id="venta-direccion" v-model="form.direccion" type="text" maxlength="250" class="input-admin" />
                    </AdminField>
                </div>
            </AdminCard>
        </div>

        <AdminCard title="Total" class="lg:sticky lg:top-24">
            <div class="space-y-4">
                <AdminField v-if="puede('ventas.descuento')" label="Descuento (Bs)" for="venta-descuento" :error="form.errors.descuento">
                    <input id="venta-descuento" v-model="form.descuento" type="number" min="0" step="0.01" class="input-admin" />
                </AdminField>
                <AdminField label="Nota interna" for="venta-nota" :error="form.errors.nota_interna">
                    <textarea id="venta-nota" v-model="form.nota_interna" rows="2" maxlength="500" class="input-admin" />
                </AdminField>

                <dl class="space-y-1.5 border-t border-admin-border pt-4 text-[13px] text-admin-text-secondary">
                    <div class="flex justify-between"><dt>Subtotal</dt><dd>{{ formatoBob(subtotal / 100) }}</dd></div>
                    <div v-if="envio" class="flex justify-between"><dt>Entrega</dt><dd>{{ formatoBob(envio / 100) }}</dd></div>
                    <div class="flex items-baseline justify-between text-admin-text"><dt class="font-medium">Total</dt><dd class="text-2xl font-semibold">{{ formatoBob(total / 100) }}</dd></div>
                </dl>

                <template v-if="!pedido">
                    <AdminSwitch v-model="form.cobrar" label="Registrar un pago ahora" />
                    <template v-if="form.cobrar">
                        <AdminField label="Método" for="venta-metodo" :error="form.errors['pago.metodo']">
                            <select id="venta-metodo" v-model="form.metodo_pago" class="input-admin"><option v-for="m in metodosPago" :key="m.value" :value="m.value">{{ m.label }}</option></select>
                        </AdminField>
                        <AdminField label="Monto (Bs)" for="venta-monto" hint="Vacío si paga todo." :error="form.errors['pago.monto']">
                            <input id="venta-monto" v-model="form.monto_pago" type="number" min="0.01" step="0.01" class="input-admin" :placeholder="(total / 100).toFixed(2)" />
                        </AdminField>
                    </template>
                    <p v-if="form.items.length && saldo > 0" class="text-[13px] font-medium text-admin-warning">Quedará debiendo {{ formatoBob(saldo / 100) }}.</p>
                </template>

                <button type="submit" class="btn-admin btn-admin-primary btn-admin-lg w-full justify-center" :disabled="form.processing || !form.items.length">
                    {{ form.processing ? 'Guardando…' : pedido ? 'Guardar cambios' : enTienda ? 'Registrar venta' : 'Registrar pedido' }}
                </button>
                <Link v-if="pedido" :href="route('admin.pedidos.show', pedido.numero)" class="btn-admin btn-admin-ghost w-full justify-center">Cancelar</Link>
            </div>
        </AdminCard>
    </form>
</template>
