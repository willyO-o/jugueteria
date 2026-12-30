<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';
import { useAdminNavigation } from '@/Composables/useAdminNavigation.js';

/**
 * Command palette (Ctrl/Cmd+K). Cobertura: navegación + productos/pedidos/
 * clientes (mock). El atajo lo dispara AdminLayout, que lo ignora si el foco
 * está en un campo de texto.
 *
 * La navegación sale del propio sidebar (`useAdminNavigation`), ya filtrada por los
 * permisos del rol: así llega a las pantallas que viven en pestañas de un hub
 * («Clasificación › Marcas», «Marketing › Gift cards») sin mantener una segunda lista.
 */
const props = defineProps({
    open: { type: Boolean, default: false },
    items: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);

const query = ref('');
const input = ref(null);

const { grupos } = useAdminNavigation();

/** Pantallas del panel a las que el rol puede entrar; las pestañas se rotulan con su hub. */
const destinos = computed(() => grupos.value.flatMap((grupo) => grupo.items.flatMap((item) => {
    if (item.tabs) {
        return item.tabs
            .filter((tab) => tab.href)
            .map((tab) => ({ group: 'Ir a', label: `${item.label} › ${tab.label}`, href: tab.href }));
    }

    return item.href ? [{ group: 'Ir a', label: item.label, href: item.href }] : [];
})));

// Los accesos «Navegación» que manda el servidor son maqueta: los reemplaza `destinos`.
const entradas = computed(() => [...destinos.value, ...props.items.filter((i) => i.group !== 'Navegación')]);

const results = computed(() => {
    const q = query.value.trim().toLowerCase();
    const filtered = q
        ? entradas.value.filter((i) => `${i.label} ${i.group}`.toLowerCase().includes(q))
        : entradas.value;
    const groups = {};
    filtered.forEach((i) => {
        (groups[i.group] ??= []).push(i);
    });
    return Object.entries(groups).map(([group, entries]) => ({ group, entries }));
});

function select(item) {
    emit('close');
    router.visit(item.href);
}

watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) {
            query.value = '';
            return;
        }
        nextTick(() => input.value?.focus());
    },
);

function onKeydown(e) {
    if (e.key === 'Escape') emit('close');
    if (e.key === 'Enter') {
        const first = results.value[0]?.entries[0];
        if (first) select(first);
    }
}
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition-opacity duration-150 motion-reduce:transition-none"
            enter-from-class="opacity-0"
            leave-active-class="transition-opacity duration-150 motion-reduce:transition-none"
            leave-to-class="opacity-0"
        >
            <div v-if="open" class="fixed inset-0 z-50 font-admin" @keydown="onKeydown">
                <div class="mp-admin-overlay" @click="emit('close')" />
                <div
                    class="fixed left-1/2 top-[12vh] z-50 w-[calc(100%-2rem)] max-w-xl -translate-x-1/2 overflow-hidden rounded-admin-xl border border-admin-border bg-admin-surface shadow-2xl"
                    role="dialog"
                    aria-modal="true"
                    aria-label="Búsqueda del panel"
                >
                    <div class="flex items-center gap-2 border-b border-admin-border px-4">
                        <AdminFontIcon name="search" :size="18" class="text-admin-text-muted" />
                        <input
                            ref="input"
                            v-model="query"
                            type="text"
                            class="w-full border-0 bg-transparent py-3.5 text-sm text-admin-text placeholder:text-admin-text-muted focus:outline-none focus:ring-0"
                            placeholder="Buscar o ir a…"
                        />
                        <span class="mp-admin-kbd">Esc</span>
                    </div>

                    <div class="max-h-[52vh] overflow-y-auto py-2">
                        <div v-for="section in results" :key="section.group" class="px-2 py-1">
                            <p class="px-2 py-1 text-[10px] font-semibold uppercase tracking-[0.12em] text-admin-text-muted">
                                {{ section.group }}
                            </p>
                            <button
                                v-for="entry in section.entries"
                                :key="entry.label"
                                type="button"
                                class="flex w-full items-center gap-2 rounded-admin px-2 py-2 text-left text-[13px] text-admin-text hover:bg-admin-surface-alt"
                                @click="select(entry)"
                            >
                                <AdminFontIcon name="chevronRight" :size="14" class="text-admin-text-muted" />
                                {{ entry.label }}
                            </button>
                        </div>

                        <p v-if="!results.length" class="px-4 py-6 text-center text-[13px] text-admin-text-muted">
                            Sin coincidencias para “{{ query }}”.
                        </p>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
