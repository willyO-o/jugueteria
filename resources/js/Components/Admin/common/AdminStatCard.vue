<script setup>
import { computed } from 'vue';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';

/**
 * KPI card del dashboard: icono · label · valor principal · comparación con
 * tendencia. Compacta a propósito — sin protagonismo excesivo (ver dashboard.md).
 */
const props = defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], required: true },
    icon: { type: String, default: 'trendingUp' },
    delta: { type: Number, default: null },
    trend: { type: String, default: null }, // 'up' | 'down'
    caption: { type: String, default: null },
});

const isUp = computed(() => props.trend === 'up');
const deltaClass = computed(() => (isUp.value ? 'text-admin-success' : 'text-admin-danger'));
const deltaLabel = computed(() => {
    if (props.delta === null) return null;
    const sign = props.delta > 0 ? '+' : '';
    return `${sign}${props.delta}%`;
});
</script>

<template>
    <div class="card-admin p-5">
        <div class="flex items-center justify-between">
            <span class="text-[13px] font-medium text-admin-text-secondary">{{ label }}</span>
            <span class="flex h-8 w-8 items-center justify-center rounded-admin bg-admin-primary-soft text-admin-primary-dark">
                <AdminFontIcon :name="icon" :size="16" />
            </span>
        </div>
        <p class="mp-admin-kpi-value mt-3">{{ value }}</p>
        <p v-if="deltaLabel || caption" class="mt-2 flex items-center gap-1.5 text-xs">
            <span v-if="deltaLabel" class="inline-flex items-center gap-0.5 font-medium" :class="deltaClass">
                <AdminFontIcon :name="isUp ? 'arrowUp' : 'arrowDown'" :size="12" />
                {{ deltaLabel }}
            </span>
            <span v-if="caption" class="text-admin-text-muted">{{ caption }}</span>
        </p>
    </div>
</template>
