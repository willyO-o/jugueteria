<script setup>
import { Link } from '@inertiajs/vue3';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';

/**
 * Encabezado de página estándar del admin: breadcrumbs + título + subtítulo +
 * slot de acciones a la derecha. Toda página del admin lo usa — no inventes un
 * patrón de encabezado distinto por pantalla.
 */
defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: null },
    // [{ label, href? }] — el último item se muestra sin enlace.
    breadcrumbs: { type: Array, default: () => [] },
});
</script>

<template>
    <header class="mb-6">
        <nav v-if="breadcrumbs.length" class="mb-2 flex items-center gap-1.5 text-xs" aria-label="Ruta de navegación">
            <template v-for="(crumb, i) in breadcrumbs" :key="i">
                <Link v-if="crumb.href && i < breadcrumbs.length - 1" :href="crumb.href" class="mp-admin-crumb">
                    {{ crumb.label }}
                </Link>
                <span v-else class="text-admin-text-secondary">{{ crumb.label }}</span>
                <AdminFontIcon v-if="i < breadcrumbs.length - 1" name="chevronRight" :size="12" class="text-admin-text-muted" />
            </template>
        </nav>

        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <h1 class="mp-admin-page-title">{{ title }}</h1>
                <p v-if="subtitle" class="mp-admin-page-subtitle">{{ subtitle }}</p>
            </div>
            <div v-if="$slots.actions" class="flex shrink-0 flex-wrap items-center gap-2">
                <slot name="actions" />
            </div>
        </div>
    </header>
</template>
