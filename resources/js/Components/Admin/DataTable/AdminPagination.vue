<script setup>
import { computed } from 'vue';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';

/**
 * Paginación server-side reutilizable: « ‹ 1 2 … 9 10 › ». Con muchas páginas
 * nunca renderiza todos los números — primera, cercanas, elipsis, última.
 * No navega por sí sola: emite `change` y el padre hace la visita Inertia.
 */
const props = defineProps({
    // { current_page, last_page, per_page, total, from, to }
    meta: { type: Object, required: true },
});

const emit = defineEmits(['change']);

const current = computed(() => props.meta.current_page);
const last = computed(() => props.meta.last_page);

const pages = computed(() => {
    const total = last.value;
    const cur = current.value;
    if (total <= 7) {
        return Array.from({ length: total }, (_, i) => i + 1);
    }
    const out = [1];
    const start = Math.max(2, cur - 1);
    const end = Math.min(total - 1, cur + 1);
    if (start > 2) out.push('…');
    for (let i = start; i <= end; i++) out.push(i);
    if (end < total - 1) out.push('…');
    out.push(total);
    return out;
});

function go(page) {
    if (page === '…' || page < 1 || page > last.value || page === current.value) return;
    emit('change', page);
}
</script>

<template>
    <nav
        v-if="meta.total > 0"
        class="flex flex-col items-center justify-between gap-3 px-1 py-3 text-[13px] sm:flex-row"
        aria-label="Paginación"
    >
        <p class="text-admin-text-secondary">
            Mostrando <span class="font-medium text-admin-text">{{ meta.from }}–{{ meta.to }}</span>
            de <span class="font-medium text-admin-text">{{ meta.total }}</span>
        </p>

        <ul class="flex items-center gap-1">
            <li>
                <button type="button" class="mp-admin-icon-btn h-8 w-8" :disabled="current === 1" aria-label="Página anterior" @click="go(current - 1)">
                    <AdminFontIcon name="chevronLeft" :size="16" />
                </button>
            </li>
            <li v-for="(page, i) in pages" :key="i">
                <span v-if="page === '…'" class="px-2 text-admin-text-muted">…</span>
                <button
                    v-else
                    type="button"
                    class="h-8 min-w-8 rounded-admin px-2 font-medium transition-colors"
                    :class="page === current
                        ? 'bg-admin-primary text-admin-primary-foreground'
                        : 'text-admin-text-secondary hover:bg-admin-surface-alt hover:text-admin-text'"
                    :aria-current="page === current ? 'page' : undefined"
                    @click="go(page)"
                >
                    {{ page }}
                </button>
            </li>
            <li>
                <button type="button" class="mp-admin-icon-btn h-8 w-8" :disabled="current === last" aria-label="Página siguiente" @click="go(current + 1)">
                    <AdminFontIcon name="chevronRight" :size="16" />
                </button>
            </li>
        </ul>
    </nav>
</template>
