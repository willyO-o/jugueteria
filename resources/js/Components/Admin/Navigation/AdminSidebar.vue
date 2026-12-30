<script setup>
import { Link } from '@inertiajs/vue3';
import AdminSidebarNav from '@/Components/Admin/Navigation/AdminSidebarNav.vue';
import AdminMarcaInicial from '@/Components/Admin/common/AdminMarcaInicial.vue';
import { useMarca } from '@/Composables/useMarca.js';

/**
 * Sidebar de escritorio: header de marca (se lee como entorno administrativo,
 * no como el storefront) + navegación. El botón de colapsar (264px ↔ 72px)
 * vive ahora en el topbar, a la izquierda del buscador.
 */
defineProps({
    collapsed: { type: Boolean, default: false },
});

// Nombre de la tienda desde la base de datos (Configuración › General).
const { nombre } = useMarca();
</script>

<template>
    <aside class="mp-admin-sidebar" :style="{ width: collapsed ? '72px' : '264px' }">
        <div class="mp-admin-sidebar-header" :class="collapsed ? 'justify-center' : ''">
            <Link :href="route('admin.dashboard')" class="flex min-w-0 items-center gap-2 font-semibold text-admin-text" :title="nombre">
                <AdminMarcaInicial />
                <span v-show="!collapsed" class="truncate text-sm">{{ nombre }} <span class="text-admin-text-muted">· Admin</span></span>
            </Link>
        </div>

        <AdminSidebarNav :collapsed="collapsed" />
    </aside>
</template>
