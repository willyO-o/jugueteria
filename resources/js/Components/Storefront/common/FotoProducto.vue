<script setup>
/** Foto cuadrada del producto; sin foto, tres bloques en su lugar. El marco lo pone `.mp-foto`. */
defineProps({
    src: { type: String, default: null },
    alt: { type: String, default: '' },
    prioridad: { type: Boolean, default: false },
});
</script>

<template>
    <img v-if="src" :src="src" :alt="alt" width="600" height="600" :loading="prioridad ? undefined : 'lazy'" :fetchpriority="prioridad ? 'high' : undefined" decoding="async" />
    <svg v-else viewBox="0 0 120 120" class="h-full w-full" role="img" :aria-label="alt ? `${alt} (sin foto)` : 'Sin foto'">
        <g class="fill-primary/25"><path d="M30 60h12v4H30zM48 60h12v4H48z" /><rect x="24" y="64" width="42" height="20" rx="2" /></g>
        <g class="fill-secondary/25"><path d="M72 60h12v4H72z" /><rect x="67" y="64" width="24" height="20" rx="2" /></g>
        <g class="fill-accent/70"><path d="M48 39h12v4H48zM66 39h12v4H66z" /><rect x="42" y="43" width="42" height="17" rx="2" /></g>
    </svg>
</template>
