<script setup>
/**
 * Sección de formulario del admin: título + descripción a la izquierda, campos
 * a la derecha. Divide formularios largos en bloques — nunca un formulario
 * gigante de 100 campos.
 */
defineProps({
    title: { type: String, required: true },
    description: { type: String, default: null },
});
</script>

<template>
    <section class="grid grid-cols-1 gap-6 py-6 md:grid-cols-3">
        <div class="md:col-span-1">
            <h2 class="text-sm font-semibold text-admin-text">{{ title }}</h2>
            <p v-if="description" class="mt-1 text-[13px] text-admin-text-secondary">{{ description }}</p>
        </div>
        <div class="space-y-4 md:col-span-2">
            <slot />
        </div>
    </section>
</template>
