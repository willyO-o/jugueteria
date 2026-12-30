<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AdminIcon from '@/Components/Admin/common/AdminIcon.vue';

/**
 * Ítem de navegación del sidebar admin. Recursivo: un ítem con `children` es un
 * submenú acordeón; sin ellos, un enlace (o un placeholder "Pronto"). Un hub de
 * pestañas llega aquí ya resuelto como un enlace normal a su primera pantalla.
 *
 * Adaptado de `ejemplos/Sidebar.vue`: soporta hasta 3 niveles (depth 0/1/2).
 * El estado abierto/activo lo administra `AdminSidebarNav` — aquí sólo se lee.
 */
defineOptions({ name: 'AdminSidebarNavItem' });

const props = defineProps({
    item: { type: Object, required: true },
    nodeKey: { type: String, required: true },
    depth: { type: Number, default: 0 },
    collapsed: { type: Boolean, default: false },
    openKeys: { type: Object, required: true },   // Set reactivo de nodeKeys abiertos
    activeTrail: { type: Object, required: true }, // Set de nodeKeys en el camino a la ruta activa
});

const emit = defineEmits(['toggle', 'navigate']);

const isBranch = computed(() => Array.isArray(props.item.children) && props.item.children.length > 0);
const isOpen = computed(() => props.openKeys.has(props.nodeKey));
const onActiveTrail = computed(() => props.activeTrail.has(props.nodeKey));
const canNest = computed(() => props.depth < 2); // 3 niveles: 0, 1, 2

// Ya resuelto por `construirNavegacion`: para un hub es la primera pestaña con pantalla.
const href = computed(() => props.item.href ?? null);
</script>

<template>
    <li :class="{ 'mp-admin-nav-node-open': isBranch && isOpen }">
        <!-- Submenú acordeón -->
        <template v-if="isBranch">
            <button
                type="button"
                class="mp-admin-nav-item w-full"
                :class="{ 'mp-admin-nav-item-active': onActiveTrail }"
                :aria-expanded="isOpen"
                :title="collapsed ? item.label : undefined"
                @click="emit('toggle', nodeKey)"
            >
                <AdminIcon v-if="item.icon" :name="item.icon" class="mp-admin-nav-icon" />
                <span v-show="!collapsed" class="flex-1 text-left">{{ item.label }}</span>
                <AdminIcon
                    v-show="!collapsed"
                    name="chevronDown"
                    class="mp-admin-nav-caret"
                    :class="{ 'rotate-180': isOpen }"
                />
            </button>

            <ul v-show="isOpen && !collapsed && canNest" class="mp-admin-nav-sub">
                <AdminSidebarNavItem
                    v-for="child in item.children"
                    :key="child.nodeKey"
                    :item="child"
                    :node-key="child.nodeKey"
                    :depth="depth + 1"
                    :collapsed="collapsed"
                    :open-keys="openKeys"
                    :active-trail="activeTrail"
                    @toggle="emit('toggle', $event)"
                    @navigate="emit('navigate')"
                />
            </ul>
        </template>

        <!-- Enlace real -->
        <Link
            v-else-if="href"
            :href="href"
            class="mp-admin-nav-item"
            :class="{ 'mp-admin-nav-item-active': item.active }"
            :title="collapsed ? item.label : undefined"
            :aria-current="item.active ? 'page' : undefined"
            @click="emit('navigate')"
        >
            <AdminIcon v-if="item.icon" :name="item.icon" class="mp-admin-nav-icon" />
            <span v-show="!collapsed">{{ item.label }}</span>
        </Link>

        <!-- Sin pantalla todavía -->
        <span
            v-else
            class="mp-admin-nav-item cursor-default opacity-60"
            :title="collapsed ? `${item.label} · próximamente` : undefined"
        >
            <AdminIcon v-if="item.icon" :name="item.icon" class="mp-admin-nav-icon" />
            <span v-show="!collapsed" class="flex-1">{{ item.label }}</span>
            <span v-show="!collapsed" class="badge-admin badge-admin-neutral !px-1.5 !py-0 text-[9px]">Pronto</span>
        </span>
    </li>
</template>
