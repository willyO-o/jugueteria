<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AdminPageHeader from '@/Components/Admin/common/AdminPageHeader.vue';
import AdminCard from '@/Components/Admin/common/AdminCard.vue';
import AdminDescriptionList from '@/Components/Admin/common/AdminDescriptionList.vue';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';
import AdminMiniatura from '@/Components/Admin/common/AdminMiniatura.vue';
import AdminTable from '@/Components/Admin/DataTable/AdminTable.vue';
import AdminBadge from '@/Components/Admin/Feedback/AdminBadge.vue';
import AdminModal from '@/Components/Admin/Feedback/AdminModal.vue';
import AdminField from '@/Components/Admin/Forms/AdminField.vue';
import { confirmarAccion } from '@/Utils/confirmarAccion.js';
import { formatoBob } from '@/Utils/dinero.js';

const props = defineProps({
    pedido: { type: Object, required: true },
    metodosPago: { type: Array, required: true },
});

const ACCIONES = { PREPARANDO: 'Empezar a preparar', EN_CAMINO: 'Marcar en camino', ENTREGADO: 'Marcar entregado' };

const enviar = (ruta, datos = {}) => router.post(route(ruta, props.pedido.numero), datos, { preserveScroll: true });

async function confirmar() {
    if (await confirmarAccion({ titulo: 'Confirmar pedido', texto: 'Se descontará el stock y contará como venta.', confirmarTexto: 'Confirmar pedido', variante: 'primary', icono: 'question' })) {
        enviar('admin.pedidos.confirmar');
    }
}

// Un solo modal a la vez: 'pago' | 'avance' | 'cancelar'.
const modal = ref(null);
const pago = useForm({ metodo: 'efectivo', monto: '', referencia: '' });
const avance = useForm({ estado: '', transportadora: '', numero_guia: '' });
const cancelacion = useForm({ motivo: '' });

const cerrarSiSalioBien = (page) => {
    if (!page.props.flash?.error) modal.value = null;
};

function abrirPago() {
    pago.reset();
    pago.clearErrors();
    pago.monto = props.pedido.saldo;
    modal.value = 'pago';
}

function avanzar(estado) {
    avance.estado = estado;
    avance.transportadora = props.pedido.transportadora ?? '';
    avance.numero_guia = props.pedido.guia ?? '';
    // Sólo el envío a otra ciudad necesita datos del transporte.
    if (estado === 'EN_CAMINO' && props.pedido.entrega === 'envio_por_pagar') modal.value = 'avance';
    else guardarAvance();
}

const guardarAvance = () => avance.put(route('admin.pedidos.avanzar', props.pedido.numero), { preserveScroll: true, onSuccess: cerrarSiSalioBien });
const guardarPago = () => pago.post(route('admin.pedidos.pagar', props.pedido.numero), { preserveScroll: true, onSuccess: cerrarSiSalioBien });
const guardarCancelacion = () => cancelacion.post(route('admin.pedidos.cancelar', props.pedido.numero), { preserveScroll: true, onSuccess: cerrarSiSalioBien });

async function anularPago(registro) {
    if (await confirmarAccion({ titulo: 'Anular pago', texto: `Se anulará el pago de ${formatoBob(registro.monto)}. Hazlo sólo si devolviste el dinero o fue un error.`, confirmarTexto: 'Anular pago' })) {
        router.delete(route('admin.pedidos.anular-pago', [props.pedido.numero, registro.id]), { preserveScroll: true });
    }
}

const entrega = computed(() => [
    { label: 'Método', value: props.pedido.entregaLabel },
    ...[
        ['Ciudad', [props.pedido.ciudad, props.pedido.departamentoLabel].filter((v, i, a) => v && a.indexOf(v) === i).join(', ')],
        ['Dirección', props.pedido.direccion],
        ['Transportadora', props.pedido.transportadora],
        ['N.º de guía', props.pedido.guia],
        ['Entregado', props.pedido.entregadoEn],
    ].filter(([, valor]) => valor).map(([label, value]) => ({ label, value })),
]);
const cancelado = computed(() => props.pedido.estado === 'CANCELADO');

const columnas = [
    { key: 'nombre', label: 'Producto' },
    { key: 'cantidad', label: 'Cantidad', align: 'right' },
    { key: 'precio', label: 'Precio', align: 'right' },
    { key: 'subtotal', label: 'Subtotal', align: 'right' },
];
</script>

<template>
    <Head :title="`Pedido ${pedido.numero}`" />

    <AdminPageHeader
        :title="`Pedido ${pedido.numero}`"
        :subtitle="`${pedido.creadoEn} · ${pedido.canalLabel}${pedido.autor ? ` · ${pedido.autor}` : ''}`"
        :breadcrumbs="[{ label: 'Ventas' }, { label: 'Pedidos', href: route('admin.pedidos.index') }, { label: pedido.numero }]"
    >
        <template #actions>
            <button v-if="!cancelado" v-can="'pedidos.cancelar'" type="button" class="btn-admin btn-admin-ghost" @click="modal = 'cancelar'">
                <AdminFontIcon name="ban" :size="14" /> {{ pedido.estado === 'ENTREGADO' ? 'Anular venta' : 'Cancelar pedido' }}
            </button>
            <template v-if="pedido.estado === 'PENDIENTE'">
                <Link v-can="'pedidos.gestionar'" :href="route('admin.pedidos.edit', pedido.numero)" class="btn-admin btn-admin-secondary"><AdminFontIcon name="pencil" :size="14" /> Editar</Link>
                <button v-can="'pedidos.gestionar'" type="button" class="btn-admin btn-admin-primary" @click="confirmar"><AdminFontIcon name="check" :size="14" /> Confirmar pedido</button>
            </template>
            <button
                v-for="(siguiente, indice) in pedido.siguientes"
                :key="siguiente.value"
                v-can="'pedidos.gestionar'"
                type="button"
                class="btn-admin"
                :class="indice === 0 ? 'btn-admin-primary' : 'btn-admin-secondary'"
                :disabled="avance.processing"
                @click="avanzar(siguiente.value)"
            >
                {{ ACCIONES[siguiente.value] ?? siguiente.label }}
            </button>
        </template>
    </AdminPageHeader>

    <div class="mb-6 flex flex-wrap items-center gap-2">
        <AdminBadge :tone="pedido.estadoTono">{{ pedido.estadoLabel }}</AdminBadge>
        <AdminBadge v-if="!cancelado" :tone="pedido.pagoTono">{{ pedido.pagoLabel }}</AdminBadge>
        <span v-if="cancelado" class="text-[13px] text-admin-text-secondary">{{ pedido.canceladoEn }} · {{ pedido.motivoCancelacion }}</span>
        <span v-else-if="pedido.estado === 'PENDIENTE'" class="text-[13px] text-admin-text-secondary">El stock todavía no se descontó: se descuenta al confirmar.</span>
    </div>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <AdminCard title="Productos" flush>
                <AdminTable :columns="columnas" :rows="pedido.items" row-key="productoId">
                    <template #cell-nombre="{ row }">
                        <div class="flex items-center gap-2.5">
                            <AdminMiniatura :src="row.imagenUrl" />
                            <div>
                                <p class="font-medium text-admin-text">{{ row.nombre }}</p>
                                <p class="text-xs text-admin-text-muted">
                                    {{ row.codigo }}
                                    <span v-if="pedido.estado === 'PENDIENTE'" :class="{ 'font-semibold text-admin-danger': row.stock < row.cantidad }"> · Hay {{ row.stock }}</span>
                                </p>
                            </div>
                        </div>
                    </template>
                    <template #cell-precio="{ row }">{{ formatoBob(row.precio) }}</template>
                    <template #cell-subtotal="{ row }">{{ formatoBob(row.subtotal) }}</template>
                </AdminTable>
                <template #footer>
                    <dl class="ml-auto max-w-xs space-y-1.5 text-[13px] text-admin-text-secondary">
                        <div class="flex justify-between"><dt>Subtotal</dt><dd>{{ formatoBob(pedido.subtotal) }}</dd></div>
                        <div v-if="Number(pedido.descuento) > 0" class="flex justify-between"><dt>Descuento</dt><dd>− {{ formatoBob(pedido.descuento) }}</dd></div>
                        <div v-if="Number(pedido.costoEnvio) > 0" class="flex justify-between"><dt>Entrega</dt><dd>{{ formatoBob(pedido.costoEnvio) }}</dd></div>
                        <div class="flex justify-between text-base font-semibold text-admin-text"><dt>Total</dt><dd>{{ formatoBob(pedido.total) }}</dd></div>
                        <div v-if="pedido.ganancia !== undefined" class="flex justify-between"><dt>Ganancia</dt><dd>{{ formatoBob(pedido.ganancia) }}</dd></div>
                    </dl>
                </template>
            </AdminCard>

            <AdminCard title="Pagos">
                <template #actions>
                    <button v-if="!cancelado && Number(pedido.saldo) > 0" v-can="'pedidos.cobrar'" type="button" class="btn-admin btn-admin-secondary btn-admin-sm" @click="abrirPago"><AdminFontIcon name="cash" :size="14" /> Registrar pago</button>
                </template>
                <ul v-if="pedido.pagos.length" class="divide-y divide-admin-border text-[13px]">
                    <li v-for="registro in pedido.pagos" :key="registro.id" class="flex items-center gap-3 py-2.5 first:pt-0">
                        <div class="min-w-0 flex-1" :class="{ 'line-through opacity-60': registro.anulado }">
                            <p class="font-medium text-admin-text">{{ registro.metodo }}<template v-if="registro.referencia"> · {{ registro.referencia }}</template></p>
                            <p class="text-xs text-admin-text-muted">{{ registro.fecha }}<template v-if="registro.autor"> · {{ registro.autor }}</template></p>
                        </div>
                        <AdminBadge v-if="registro.anulado" tone="neutral">Anulado</AdminBadge>
                        <span class="font-medium text-admin-text">{{ formatoBob(registro.monto) }}</span>
                        <button v-if="!registro.anulado" v-can="'pedidos.cancelar'" type="button" class="mp-admin-icon-btn h-8 w-8" title="Anular pago" aria-label="Anular pago" @click="anularPago(registro)"><AdminFontIcon name="ban" :size="15" /></button>
                    </li>
                </ul>
                <p v-else class="text-[13px] text-admin-text-muted">Todavía no hay pagos.</p>
                <p v-if="!cancelado && Number(pedido.saldo) > 0" class="mt-3 border-t border-admin-border pt-3 text-[13px] text-admin-text-secondary">Falta cobrar <strong class="text-admin-text">{{ formatoBob(pedido.saldo) }}</strong></p>
            </AdminCard>
        </div>

        <div class="space-y-6">
            <AdminCard title="Cliente">
                <p class="text-sm font-medium text-admin-text">{{ pedido.cliente ?? 'Sin registrar' }}</p>
                <p class="text-[13px] text-admin-text-secondary">{{ pedido.telefono }}</p>
                <a v-if="pedido.whatsappUrl" :href="pedido.whatsappUrl" target="_blank" rel="noopener" class="btn-admin btn-admin-success mt-4 w-full justify-center"><AdminFontIcon name="whatsapp" :size="16" /> Escribir por WhatsApp</a>
            </AdminCard>
            <AdminCard title="Entrega"><AdminDescriptionList :items="entrega" /></AdminCard>
            <AdminCard v-if="pedido.notaCliente || pedido.notaInterna" title="Notas">
                <p v-if="pedido.notaCliente" class="text-[13px] text-admin-text"><strong>Del cliente:</strong> {{ pedido.notaCliente }}</p>
                <p v-if="pedido.notaInterna" class="mt-2 text-[13px] text-admin-text"><strong>Interna:</strong> {{ pedido.notaInterna }}</p>
            </AdminCard>
        </div>
    </div>

    <AdminModal :open="modal === 'pago'" title="Registrar pago" @close="modal = null">
        <form id="form-pago" class="space-y-4" @submit.prevent="guardarPago">
            <AdminField label="Método" for="pago-metodo" :error="pago.errors.metodo" required>
                <select id="pago-metodo" v-model="pago.metodo" class="input-admin"><option v-for="m in metodosPago" :key="m.value" :value="m.value">{{ m.label }}</option></select>
            </AdminField>
            <AdminField label="Monto (Bs)" for="pago-monto" hint="Puede ser un adelanto." :error="pago.errors.monto" required>
                <input id="pago-monto" v-model="pago.monto" type="number" min="0.01" step="0.01" :max="pedido.saldo" class="input-admin" required />
            </AdminField>
            <AdminField label="Referencia" for="pago-referencia" hint="Banco o número de comprobante." :error="pago.errors.referencia">
                <input id="pago-referencia" v-model="pago.referencia" type="text" maxlength="100" class="input-admin" />
            </AdminField>
        </form>
        <template #footer>
            <button type="button" class="btn-admin btn-admin-secondary" @click="modal = null">Volver</button>
            <button type="submit" form="form-pago" class="btn-admin btn-admin-primary" :disabled="pago.processing">Registrar pago</button>
        </template>
    </AdminModal>

    <AdminModal :open="modal === 'avance'" title="Enviar pedido" @close="modal = null">
        <form id="form-avance" class="space-y-4" @submit.prevent="guardarAvance">
            <AdminField label="Transportadora" for="avance-transportadora" hint="El cliente la verá en el enlace de su pedido." :error="avance.errors.transportadora">
                <input id="avance-transportadora" v-model="avance.transportadora" type="text" maxlength="100" class="input-admin" />
            </AdminField>
            <AdminField label="N.º de guía" for="avance-guia" :error="avance.errors.numero_guia">
                <input id="avance-guia" v-model="avance.numero_guia" type="text" maxlength="60" class="input-admin" />
            </AdminField>
        </form>
        <template #footer>
            <button type="button" class="btn-admin btn-admin-secondary" @click="modal = null">Volver</button>
            <button type="submit" form="form-avance" class="btn-admin btn-admin-primary" :disabled="avance.processing">Marcar en camino</button>
        </template>
    </AdminModal>

    <AdminModal :open="modal === 'cancelar'" :title="pedido.estado === 'ENTREGADO' ? 'Anular venta' : 'Cancelar pedido'" @close="modal = null">
        <form id="form-cancelar" class="space-y-4" @submit.prevent="guardarCancelacion">
            <p v-if="pedido.estado !== 'PENDIENTE'" class="text-[13px] text-admin-text-secondary">Los productos volverán al stock.</p>
            <AdminField label="Motivo" for="cancelar-motivo" :error="cancelacion.errors.motivo" required>
                <input id="cancelar-motivo" v-model="cancelacion.motivo" type="text" maxlength="255" class="input-admin" required />
            </AdminField>
        </form>
        <template #footer>
            <button type="button" class="btn-admin btn-admin-secondary" @click="modal = null">Volver</button>
            <button type="submit" form="form-cancelar" class="btn-admin btn-admin-danger" :disabled="cancelacion.processing">{{ pedido.estado === 'ENTREGADO' ? 'Anular venta' : 'Cancelar pedido' }}</button>
        </template>
    </AdminModal>
</template>
