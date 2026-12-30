<script setup>
import { reactive, watch } from 'vue';
import { useAdminNavigation } from '@/Composables/useAdminNavigation.js';
import AdminSidebarNavItem from '@/Components/Admin/Navigation/AdminSidebarNavItem.vue';

/**
 * Navegación del admin: secciones + ítems. Un ítem con pestañas (hub) es un solo
 * enlace a su primera pantalla; uno con `children` es un submenú acordeón.
 * Reutilizada por el sidebar de escritorio y por el drawer mobile.
 *
 * El árbol (permisos + ítem activo) lo resuelve `useAdminNavigation`; aquí sólo se
 * gestiona qué submenús están abiertos (`openKeys`) y se emite `navigate` en cada
 * enlace para que el layout cierre el drawer en mobile.
 */
defineProps({
    collapsed: { type: Boolean, default: false },
});

const emit = defineEmits(['navigate']);

const { grupos, trail } = useAdminNavigation();

const openKeys = reactive(new Set(trail.value));

// Al navegar, revela dónde estás — sin cerrar lo que el usuario abrió a mano.
watch(trail, (keys) => {
    keys.forEach((key) => openKeys.add(key));
});

function toggle(nodeKey) {
    if (openKeys.has(nodeKey)) {
        openKeys.delete(nodeKey);
    } else {
        openKeys.add(nodeKey);
    }
}
</script>

<template>
    <nav class="mp-admin-nav" aria-label="Navegación principal">
        <div v-for="group in grupos" :key="group.label">
            <p v-show="!collapsed" class="mp-admin-nav-group-label">{{ group.label }}</p>
            <ul class="space-y-0.5">
                <AdminSidebarNavItem
                    v-for="item in group.items"
                    :key="item.nodeKey"
                    :item="item"
                    :node-key="item.nodeKey"
                    :depth="0"
                    :collapsed="collapsed"
                    :open-keys="openKeys"
                    :active-trail="trail"
                    @toggle="toggle"
                    @navigate="emit('navigate')"
                />
            </ul>
        </div>
    </nav>
</template>
