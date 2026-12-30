<script setup>
/**
 * Superficie base del admin: borde + fondo `admin-surface` + radio suave.
 * Header opcional (título + slot de acciones). Body con padding, o `flush`
 * para contenido a sangre (tablas).
 */
defineProps({
    title: { type: String, default: null },
    flush: { type: Boolean, default: false },
});
</script>

<template>
    <section class="card-admin">
        <header v-if="title || $slots.header || $slots.actions" class="card-admin-header">
            <slot name="header">
                <h2 class="card-admin-title">{{ title }}</h2>
            </slot>
            <div v-if="$slots.actions" class="flex items-center gap-2">
                <slot name="actions" />
            </div>
        </header>
        <div :class="flush ? '' : 'card-admin-body'">
            <slot />
        </div>
        <footer v-if="$slots.footer" class="border-t border-admin-border px-5 py-4">
            <slot name="footer" />
        </footer>
    </section>
</template>
