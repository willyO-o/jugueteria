<script setup>
import StorefrontIcon from '@/Components/Storefront/common/StorefrontIcon.vue';

/** Cantidad con botones − y +, entre 1 y el máximo disponible. */
defineProps({
    maximo: { type: Number, required: true },
    etiqueta: { type: String, default: 'Cantidad' },
    disabled: { type: Boolean, default: false },
});
const cantidad = defineModel({ type: Number, required: true });
</script>

<template>
    <div class="inline-flex items-center rounded-control border border-border" role="group" :aria-label="etiqueta">
        <button type="button" class="mp-boton-icono disabled:opacity-30" aria-label="Quitar uno" :disabled="disabled || cantidad <= 1" @click="cantidad--"><StorefrontIcon name="minus" class="h-4 w-4" /></button>
        <span class="w-8 text-center font-bold tabular-nums" aria-live="polite">{{ cantidad }}</span>
        <button type="button" class="mp-boton-icono disabled:opacity-30" aria-label="Agregar uno" :disabled="disabled || cantidad >= maximo" @click="cantidad++"><StorefrontIcon name="plus" class="h-4 w-4" /></button>
    </div>
</template>
