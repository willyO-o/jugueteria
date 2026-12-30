<script setup>
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';

/**
 * Lo ya elegido de un multi-select propio (categorías, marcas, productos…), como chips
 * removibles — el control para AGREGAR uno más (árbol, checklist, buscador…) lo decide quien
 * usa este componente, vía el slot `agregar`. Sin selección no se pinta nada; el slot sigue
 * mostrándose igual (por eso no hay un "vacío" propio).
 */
defineProps({
    /** [{id, label}] */
    items: { type: Array, required: true },
});

const emit = defineEmits(['quitar']);
</script>

<template>
    <div class="space-y-2">
        <div v-if="items.length" class="flex flex-wrap gap-1.5">
            <span v-for="item in items" :key="item.id" class="badge-admin badge-admin-neutral">
                {{ item.label }}
                <button
                    type="button"
                    class="rounded-full text-admin-text-muted hover:text-admin-danger"
                    :aria-label="`Quitar ${item.label}`"
                    @click="emit('quitar', item.id)"
                >
                    <AdminFontIcon name="x" :size="10" />
                </button>
            </span>
        </div>
        <slot name="agregar" />
    </div>
</template>
