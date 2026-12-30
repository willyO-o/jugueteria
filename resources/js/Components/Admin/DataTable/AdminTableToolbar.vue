<script setup>
import { ref, watch } from 'vue';
import { watchDebounced } from '@/Composables/useDebounce.js';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';

/**
 * Barra superior de una tabla: "N por página" + búsqueda con debounce + slot de
 * acciones (crear, exportar). No consulta nada: emite y la página decide.
 */
const props = defineProps({
    search: { type: String, default: '' },
    perPage: { type: [Number, String], default: 10 },
    perPageOptions: { type: Array, default: () => [10, 25, 50] },
    searchPlaceholder: { type: String, default: 'Buscar…' },
});

const emit = defineEmits(['update:search', 'update:perPage']);

const localSearch = ref(props.search);
watch(() => props.search, (v) => { localSearch.value = v; });
watchDebounced(localSearch, (v) => emit('update:search', v), 350);
</script>

<template>
    <div class="flex flex-col gap-3 border-b border-admin-border px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap items-center gap-3">
            <label class="flex items-center gap-2 text-[13px] text-admin-text-secondary">
                Mostrar
                <select
                    class="input-admin w-auto py-1.5"
                    :value="perPage"
                    @change="emit('update:perPage', Number($event.target.value))"
                >
                    <option v-for="opt in perPageOptions" :key="opt" :value="opt">{{ opt }}</option>
                </select>
            </label>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div class="relative">
                <AdminFontIcon name="search" :size="15" class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-admin-text-muted" />
                <input
                    v-model="localSearch"
                    type="search"
                    class="input-admin w-full pl-8 sm:w-56"
                    :placeholder="searchPlaceholder"
                />
            </div>
            <slot name="actions" />
        </div>
    </div>
</template>
