<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';

/**
 * Topbar del admin: disparador del command palette + tema +
 * notificaciones + usuario.
 */
defineProps({
    user: { type: Object, required: true },
    notifications: { type: Array, default: () => [] },
    unreadCount: { type: Number, default: 0 },
    theme: { type: String, default: 'light' },
    sidebarCollapsed: { type: Boolean, default: false },
});

const emit = defineEmits(['open-search', 'open-mobile-nav', 'toggle-theme', 'toggle-sidebar']);

const openMenu = ref(null); // 'notifications' | 'user' | null

// Campanita real: abrir una notificación la marca como leída en el servidor y lleva a su pantalla.
function abrirNotificacion(id) {
    openMenu.value = null;
    router.post(route('admin.notificaciones.abrir', id));
}

function leerTodas() {
    router.post(route('admin.notificaciones.leer-todas'), {}, { preserveScroll: true, preserveState: true });
}

function toggle(menu) {
    openMenu.value = openMenu.value === menu ? null : menu;
}

/**
 * Estilo del icono por tipo de notificación — solo tokens `--admin-*`.
 *
 * @type {Record<string, { icon: string, tone: string }>}
 */
const notificationStyles = {
    system: { icon: 'barChart', tone: 'bg-admin-info-soft text-admin-info' },
};

function notificationStyle(type) {
    return notificationStyles[type] ?? { icon: 'bell', tone: 'bg-admin-surface-alt text-admin-text-secondary' };
}
</script>

<template>
    <header class="mp-admin-topbar">
        <button type="button" class="mp-admin-icon-btn lg:hidden" aria-label="Abrir menú" @click="emit('open-mobile-nav')">
            <AdminFontIcon name="menu" :size="18" />
        </button>

        <button
            type="button"
            class="mp-admin-icon-btn hidden lg:inline-flex"
            :aria-label="sidebarCollapsed ? 'Expandir menú lateral' : 'Colapsar menú lateral'"
            :aria-pressed="sidebarCollapsed"
            @click="emit('toggle-sidebar')"
        >
            <AdminFontIcon name="panelLeft" :size="18" />
        </button>

        <button type="button" class="mp-admin-topbar-search" @click="emit('open-search')">
            <AdminFontIcon name="search" :size="15" />
            <span class="hidden sm:inline">Buscar en el panel…</span>
            <span class="sm:hidden">Buscar…</span>
            <span class="mp-admin-kbd">Ctrl K</span>
        </button>

        <div class="ml-auto flex items-center gap-1">
            <button
                type="button"
                class="mp-admin-icon-btn"
                :aria-label="theme === 'dark' ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'"
                :aria-pressed="theme === 'dark'"
                @click="emit('toggle-theme')"
            >
                <AdminFontIcon :name="theme === 'dark' ? 'sun' : 'moon'" :size="18" />
            </button>

            <!-- Notificaciones -->
            <div class="relative">
                <button
                    type="button"
                    class="mp-admin-icon-btn"
                    :aria-expanded="openMenu === 'notifications'"
                    aria-label="Notificaciones"
                    @click="toggle('notifications')"
                >
                    <AdminFontIcon name="bell" :size="18" />
                    <span v-if="unreadCount" class="mp-admin-icon-btn-badge">{{ unreadCount }}</span>
                </button>

                <div
                    v-if="openMenu === 'notifications'"
                    class="fixed inset-x-3 top-[4.5rem] z-40 w-auto overflow-hidden rounded-admin-lg border border-admin-border bg-admin-surface shadow-lg
                           sm:absolute sm:inset-x-auto sm:right-0 sm:top-auto sm:mt-2 sm:w-[22rem] sm:max-w-[calc(100vw-1.5rem)]"
                >
                    <div class="flex items-center gap-2 border-b border-admin-border px-4 py-3">
                        <p class="text-sm font-semibold text-admin-text">Notificaciones</p>
                        <span v-if="unreadCount" class="badge-admin badge-admin-primary">{{ unreadCount }} nuevas</span>
                        <button
                            v-if="unreadCount"
                            type="button"
                            class="mp-admin-icon-btn ml-auto h-8 w-8"
                            aria-label="Marcar todas como leídas"
                            title="Marcar todas como leídas"
                            @click="leerTodas"
                        >
                            <AdminFontIcon name="mail" :size="16" />
                        </button>
                    </div>
                    <ul class="max-h-[60vh] divide-y divide-admin-border overflow-y-auto sm:max-h-96">
                        <li v-for="n in notifications" :key="n.id">
                            <button type="button" class="flex w-full gap-3 px-4 py-3 text-left hover:bg-admin-surface-alt" @click="abrirNotificacion(n.id)">
                                <span
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full"
                                    :class="notificationStyle(n.type).tone"
                                >
                                    <AdminFontIcon :name="notificationStyle(n.type).icon" :size="16" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-start gap-2">
                                        <span class="block text-[13px] font-medium text-admin-text">{{ n.title }}</span>
                                        <span
                                            v-if="!n.read"
                                            class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-admin-primary"
                                            aria-label="No leída"
                                        />
                                    </span>
                                    <span v-if="n.body" class="mt-0.5 block text-xs text-admin-text-secondary">{{ n.body }}</span>
                                    <span class="mt-1 block text-[11px] text-admin-text-muted">{{ n.time }}</span>
                                </span>
                            </button>
                        </li>
                        <li v-if="!notifications.length" class="px-4 py-8 text-center text-[13px] text-admin-text-muted">
                            Sin notificaciones por ahora.
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Usuario -->
            <div class="relative">
                <button
                    type="button"
                    class="flex items-center gap-2 rounded-admin px-1.5 py-1 hover:bg-admin-surface-alt"
                    :aria-expanded="openMenu === 'user'"
                    @click="toggle('user')"
                >
                    <span class="relative flex h-8 w-8 items-center justify-center rounded-full bg-admin-primary-soft text-xs font-semibold text-admin-primary-dark">
                        {{ user.initials }}
                        <span class="absolute -bottom-0.5 -right-0.5 h-2.5 w-2.5 rounded-full border-2 border-admin-surface bg-admin-success" />
                    </span>
                    <span class="hidden text-left leading-tight md:block">
                        <span class="block text-[13px] font-medium text-admin-text">{{ user.name }}</span>
                        <span class="block text-[11px] text-admin-text-muted">{{ user.role }}</span>
                    </span>
                    <AdminFontIcon name="chevronDown" :size="14" class="hidden text-admin-text-muted md:block" />
                </button>

                <div
                    v-if="openMenu === 'user'"
                    class="fixed inset-x-3 top-[4.5rem] z-40 w-auto overflow-hidden rounded-admin-lg border border-admin-border bg-admin-surface p-2 shadow-lg
                           sm:absolute sm:inset-x-auto sm:right-0 sm:top-auto sm:mt-2 sm:w-64"
                >
                    <div class="flex items-center gap-3 rounded-admin bg-admin-surface-alt px-3 py-2.5">
                        <span class="relative flex h-10 w-10 items-center justify-center rounded-full bg-admin-primary-soft text-sm font-semibold text-admin-primary-dark">
                            {{ user.initials }}
                            <span class="absolute -bottom-0.5 -right-0.5 h-3 w-3 rounded-full border-2 border-admin-surface-alt bg-admin-success" />
                        </span>
                        <span class="min-w-0 leading-tight">
                            <span class="block truncate text-[13px] font-semibold text-admin-text">{{ user.name }}</span>
                            <span class="block truncate text-xs text-admin-text-muted">{{ user.role }}</span>
                        </span>
                    </div>

                    <div class="mp-admin-section-divider my-1.5" />

                    <button type="button" class="btn-admin btn-admin-danger w-full justify-center" @click="router.post(route('admin.logout'))">
                        <AdminFontIcon name="logOut" :size="15" />
                        Cerrar sesión
                    </button>
                </div>
            </div>
        </div>

        <!-- Backdrop para cerrar dropdowns -->
        <button
            v-if="openMenu"
            type="button"
            class="fixed inset-0 z-30 cursor-default"
            aria-hidden="true"
            tabindex="-1"
            @click="openMenu = null"
        />
    </header>
</template>
