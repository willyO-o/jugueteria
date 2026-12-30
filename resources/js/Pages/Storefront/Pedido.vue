<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import SeoHead from '@/Components/Storefront/Seo/SeoHead.vue';
import StorefrontIcon from '@/Components/Storefront/common/StorefrontIcon.vue';

/** Resumen del pedido por su enlace privado. Recién hecho invita a enviarlo por WhatsApp; después muestra cómo va. */
const props = defineProps({
    pedido: { type: Object, required: true },
    whatsappUrl: { type: String, default: null },
});
const pendiente = computed(() => props.pedido.estado === 'PENDIENTE');
const primerNombre = computed(() => (props.pedido.nombre ?? '').trim().split(/\s+/)[0]);
</script>

<template>
    <SeoHead />

    <article class="mp-container max-w-2xl py-8 sm:py-12">
        <template v-if="pendiente">
            <h1 class="mp-page-title">{{ whatsappUrl ? 'Falta un paso' : 'Recibimos tu pedido' }}<template v-if="primerNombre">, {{ primerNombre }}</template></h1>
            <p class="mp-page-lede">{{ whatsappUrl ? 'Guardamos tu pedido. Envíanoslo por WhatsApp para confirmar que hay stock y acordar el pago y la entrega.' : 'Te escribiremos por WhatsApp para confirmarlo y acordar el pago y la entrega.' }}</p>
            <a v-if="whatsappUrl" :href="whatsappUrl" target="_blank" rel="noopener" class="btn btn-success btn-lg mt-6 w-full sm:w-auto"><StorefrontIcon name="whatsapp" class="h-6 w-6" /> Enviar pedido por WhatsApp</a>
        </template>
        <template v-else>
            <h1 class="mp-page-title">Pedido {{ pedido.estadoLabel.toLocaleLowerCase('es') }}</h1>
            <p v-if="pedido.guia || pedido.transportadora" class="mp-page-lede">Va por {{ pedido.transportadora || 'transportadora' }}<template v-if="pedido.guia">, guía <strong class="text-dark">{{ pedido.guia }}</strong></template>.</p>
            <a v-if="whatsappUrl" :href="whatsappUrl" target="_blank" rel="noopener" class="btn btn-outline-light mt-6"><StorefrontIcon name="whatsapp" class="h-5 w-5" /> Consultar por WhatsApp</a>
        </template>

        <div class="card mt-8">
            <h2 class="flex justify-between border-b border-border px-5 py-4 font-display text-lg font-semibold"><span>Pedido {{ pedido.numero }}</span><span class="badge badge-light">{{ pedido.estadoLabel }}</span></h2>
            <ul class="divide-y divide-border px-5">
                <li v-for="(item, i) in pedido.items" :key="i" class="flex justify-between gap-4 py-3"><span class="min-w-0"><span class="font-bold tabular-nums">{{ item.cantidad }} ×</span> {{ item.nombre }}</span><span class="shrink-0">{{ item.subtotal }}</span></li>
            </ul>
            <dl class="space-y-2 border-t border-border px-5 py-4">
                <div v-if="pedido.descuento" class="flex justify-between text-muted"><dt>Descuento</dt><dd>− {{ pedido.descuento }}</dd></div>
                <div v-if="pedido.costoEnvio" class="flex justify-between text-muted"><dt>Entrega</dt><dd>{{ pedido.costoEnvio }}</dd></div>
                <div class="flex items-baseline justify-between"><dt class="font-bold">Total</dt><dd class="mp-precio text-2xl">{{ pedido.total }}</dd></div>
                <template v-if="pedido.pagado">
                    <div class="flex justify-between text-muted"><dt>Pagado</dt><dd>{{ pedido.pagado }}</dd></div>
                    <div class="flex justify-between font-bold"><dt>Falta pagar</dt><dd>{{ pedido.saldo }}</dd></div>
                </template>
            </dl>
            <p class="flex gap-3 border-t border-border px-5 py-4 text-[15px]"><StorefrontIcon :name="pedido.entregaTipo === 'envio_por_pagar' ? 'truck' : 'mapPin'" class="h-5 w-5 shrink-0 text-primary" /> {{ pedido.entrega }}<template v-if="pedido.ciudad"> · {{ pedido.ciudad }}</template></p>
        </div>
        <p class="mt-6 text-[15px] text-muted">Guarda esta página: aquí verás cómo va tu pedido. <Link :href="route('storefront.catalogo')" class="mp-link">Volver al catálogo</Link></p>
    </article>
</template>
