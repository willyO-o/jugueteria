<script setup>
import StorefrontIcon from '@/Components/Storefront/common/StorefrontIcon.vue';

/**
 * Botón de cerrar (X) reutilizable para drawers, overlays y paneles del
 * storefront. Un solo componente para que la afordancia de cierre sea
 * consistente en todos lados (mismo tamaño, mismo hover, mismo `aria-label`).
 */
defineProps({
    label: { type: String, default: 'Cerrar' },
});

defineEmits(['click']);
</script>

<template>
    <button
        type="button"
        :aria-label="label"
        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-control text-primary
               transition-colors hover:bg-light
               focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-dark"
        @click="$emit('click')"
    >
        <StorefrontIcon name="close" class="h-5 w-5" />
    </button>
</template>
