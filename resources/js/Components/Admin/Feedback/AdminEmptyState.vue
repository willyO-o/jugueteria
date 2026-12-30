<script setup>
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';

/**
 * Estado vacío del admin: explica qué pasó y qué puede hacer el usuario.
 * Nunca un panel en blanco sin contexto (tables-filters-states.md §5).
 */
defineProps({
    icon: { type: String, default: 'inbox' },
    title: { type: String, required: true },
    description: { type: String, default: null },
});
</script>

<template>
    <div class="flex flex-col items-center justify-center px-6 py-12 text-center">
        <span class="mb-3 flex h-11 w-11 items-center justify-center rounded-admin-lg bg-admin-surface-alt text-admin-text-muted">
            <AdminFontIcon :name="icon" :size="20" />
        </span>
        <p class="text-sm font-semibold text-admin-text">{{ title }}</p>
        <p v-if="description" class="mt-1 max-w-sm text-[13px] text-admin-text-secondary">{{ description }}</p>
        <div v-if="$slots.actions" class="mt-4 flex flex-wrap items-center justify-center gap-2">
            <slot name="actions" />
        </div>
    </div>
</template>
