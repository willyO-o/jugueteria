<script setup>
import { onBeforeUnmount, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import CloseButton from '@/Components/Storefront/common/CloseButton.vue';

/** Aviso breve con el resultado de la última acción (`flash`). Los errores no se van solos. */
const page = usePage();
const aviso = ref(null);
let espera = null;

watch(() => page.props.flash, (flash) => {
    clearTimeout(espera);
    const texto = flash?.error ?? flash?.success;
    aviso.value = texto ? { texto, error: Boolean(flash.error) } : null;
    if (aviso.value && !aviso.value.error) espera = setTimeout(() => (aviso.value = null), 5000);
}, { immediate: true });
onBeforeUnmount(() => clearTimeout(espera));
</script>

<template>
    <div aria-live="polite">
        <div v-if="aviso" class="mp-aviso" :role="aviso.error ? 'alert' : undefined">
            <p class="min-w-0 flex-1">{{ aviso.texto }}</p>
            <Link v-if="!aviso.error && page.component !== 'Storefront/Carrito'" :href="route('storefront.carrito')" class="shrink-0 font-bold text-accent hover:underline">Ver carrito</Link>
            <CloseButton label="Cerrar aviso" class="!text-white hover:!bg-white/10" @click="aviso = null" />
        </div>
    </div>
</template>
