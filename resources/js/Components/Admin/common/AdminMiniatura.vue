<script setup>
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';

/** Foto pequeña de un producto, marca o categoría, con icono si no tiene. */
defineProps({
    src: { type: String, default: null },
    icono: { type: String, default: 'package' },
});
</script>

<template>
    <img v-if="src" :src="src" alt="" class="h-10 w-10 shrink-0 rounded-admin border border-admin-border bg-white object-contain" loading="lazy" />
    <span v-else class="flex h-10 w-10 shrink-0 items-center justify-center rounded-admin bg-admin-surface-alt text-admin-text-muted">
        <AdminFontIcon :name="icono" :size="18" />
    </span>
</template>
