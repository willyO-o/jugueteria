<script setup>
/**
 * Lista de pares clave/valor para paneles de detalle (pedido, factura, cliente).
 * items: [{ label, value }] — o usa el slot para contenido rico.
 */
defineProps({
    items: { type: Array, default: () => [] },
});
</script>

<template>
    <dl class="divide-y divide-admin-border text-[13px]">
        <div v-for="(item, i) in items" :key="i" class="flex justify-between gap-4 py-2 first:pt-0 last:pb-0">
            <dt class="text-admin-text-secondary">{{ item.label }}</dt>
            <dd class="text-right font-medium text-admin-text">{{ item.value }}</dd>
        </div>
        <slot />
    </dl>
</template>
