<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import FotoProducto from '@/Components/Storefront/common/FotoProducto.vue';
import StorefrontIcon from '@/Components/Storefront/common/StorefrontIcon.vue';

/** Producto en una grilla: foto, precio primero y nombre después, como en un marketplace. */
const props = defineProps({
    producto: { type: Object, required: true },
    prioridad: { type: Boolean, default: false },
});
const enviando = ref(false);

function agregar() {
    router.post(route('storefront.carrito.agregar'), { producto_id: props.producto.id, cantidad: 1 }, {
        preserveScroll: true,
        preserveState: true,
        onStart: () => (enviando.value = true),
        onFinish: () => (enviando.value = false),
    });
}
</script>

<template>
    <article class="group relative min-w-0">
        <div class="relative">
            <Link :href="route('storefront.producto', producto.slug)" class="mp-foto" tabindex="-1" aria-hidden="true">
                <FotoProducto :src="producto.imagenUrl" :prioridad="prioridad" :class="{ 'opacity-50': producto.agotado }" />
            </Link>
            <span v-if="producto.agotado" class="badge badge-dark absolute left-2 top-2">Agotado</span>
            <span v-else-if="producto.descuento" class="badge badge-accent absolute left-2 top-2">−{{ producto.descuento }}%</span>
            <button v-if="!producto.agotado" type="button" class="mp-tarjeta-agregar" :disabled="enviando" :aria-label="`Agregar ${producto.nombre} al carrito`" title="Agregar al carrito" @click="agregar">
                <StorefrontIcon name="plus" class="h-5 w-5" />
            </button>
        </div>
        <p class="mt-2.5 flex flex-wrap items-baseline gap-x-2">
            <span class="mp-precio text-lg" :class="{ 'mp-precio-oferta': producto.precioAntes }">{{ producto.precio }}</span>
            <s v-if="producto.precioAntes" class="text-sm text-muted"><span class="sr-only">Antes </span>{{ producto.precioAntes }}</s>
        </p>
        <h3 class="mt-0.5 text-[15px] leading-snug">
            <Link :href="route('storefront.producto', producto.slug)" class="line-clamp-2 hover:text-primary">{{ producto.nombre }}</Link>
        </h3>
        <p v-if="producto.marca || producto.edad" class="mt-0.5 truncate text-sm text-muted">{{ [producto.marca, producto.edad].filter(Boolean).join(' · ') }}</p>
    </article>
</template>
