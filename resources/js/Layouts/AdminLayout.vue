<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import AdminSidebar from '@/Components/Admin/Navigation/AdminSidebar.vue';
import AdminSidebarNav from '@/Components/Admin/Navigation/AdminSidebarNav.vue';
import AdminSectionTabs from '@/Components/Admin/Navigation/AdminSectionTabs.vue';
import AdminTopbar from '@/Components/Admin/Navigation/AdminTopbar.vue';
import AdminSearchCommand from '@/Components/Admin/Navigation/AdminSearchCommand.vue';
import AdminFlash from '@/Components/Admin/Feedback/AdminFlash.vue';
import AdminIcon from '@/Components/Admin/common/AdminIcon.vue';
import { useAdminTheme } from '@/Composables/useAdminTheme.js';
import { useMarca } from '@/Composables/useMarca.js';
import AdminMarcaInicial from '@/Components/Admin/common/AdminMarcaInicial.vue';

// Fuente de iconos de `AdminFontIcon` (todo el admin salvo el sidebar, que
// sigue en SVG inline vía `AdminIcon`). Dynamic import — igual que
// ApexCharts y SweetAlert2 — para que ni el storefront ni el primer render
// carguen esta hoja si nunca se entra al panel. Un solo pedido por sesión:
// este layout es persistente y no se vuelve a montar entre páginas del admin.
import('@mdi/font/css/materialdesignicons.min.css');

/**
 * Layout base del panel administrativo (Control Center).
 *
 * Sistema visual DELIBERADAMENTE distinto al storefront: sidebar + topbar,
 * tokens `--admin-*`, tipografía Inter. Layout PERSISTENTE de Inertia — se
 * asigna por defecto a `Pages/Admin/**` en `app.js`, así que no se re-monta al
 * navegar; por eso los overlays se cierran a mano en `router.on('navigate')`.
 *
 * Todo el panel es `noindex, nofollow` (no aplica storefront-seo aquí).
 */
const page = usePage();

const admin = page.props.admin ?? {
    user: { name: 'Admin', role: '', initials: 'A', email: '' },
    notifications: [],
    unreadCount: 0,
    search: [],
};

const { theme, toggleTheme } = useAdminTheme();
const { nombre: nombreMarca } = useMarca();

const sidebarCollapsed = ref(false);
const mobileNavOpen = ref(false);
const searchOpen = ref(false);

function onGlobalKeydown(e) {
    const isCmdK = (e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k';
    if (!isCmdK) return;
    // No interferir con el navegador mientras el usuario escribe en un campo.
    const el = document.activeElement;
    const typing = el && (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA' || el.isContentEditable);
    if (typing && !searchOpen.value) return;
    e.preventDefault();
    searchOpen.value = !searchOpen.value;
}

const stopNavListener = router.on('navigate', () => {
    mobileNavOpen.value = false;
    searchOpen.value = false;
});

onMounted(() => window.addEventListener('keydown', onGlobalKeydown));
onUnmounted(() => {
    window.removeEventListener('keydown', onGlobalKeydown);
    stopNavListener();
});
</script>

<template>
    <div class="mp-admin-shell">
        <Head>
            <meta name="robots" content="noindex, nofollow" />
        </Head>

        <div class="mp-admin-body">
            <AdminSidebar :collapsed="sidebarCollapsed" />

            <!-- Drawer de navegación mobile -->
            <Transition
                enter-active-class="transition-opacity duration-150 motion-reduce:transition-none"
                enter-from-class="opacity-0"
                leave-active-class="transition-opacity duration-150 motion-reduce:transition-none"
                leave-to-class="opacity-0"
            >
                <div v-if="mobileNavOpen" class="fixed inset-0 z-50 lg:hidden">
                    <div class="mp-admin-overlay" @click="mobileNavOpen = false" />
                    <div class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[80%] flex-col bg-admin-surface">
                        <div class="mp-admin-sidebar-header justify-between">
                            <span class="flex min-w-0 items-center gap-2 text-sm font-semibold text-admin-text">
                                <AdminMarcaInicial />
                                <span class="truncate">{{ nombreMarca }} · Admin</span>
                            </span>
                            <button type="button" class="mp-admin-icon-btn h-8 w-8" aria-label="Cerrar menú" @click="mobileNavOpen = false">
                                <AdminIcon name="x" :size="16" />
                            </button>
                        </div>
                        <AdminSidebarNav @navigate="mobileNavOpen = false" />
                    </div>
                </div>
            </Transition>

            <div class="mp-admin-main">
                <AdminTopbar
                    :user="admin.user"
                    :notifications="admin.notifications"
                    :unread-count="admin.unreadCount"
                    :theme="theme"
                    :sidebar-collapsed="sidebarCollapsed"
                    @open-search="searchOpen = true"
                    @open-mobile-nav="mobileNavOpen = true"
                    @toggle-theme="toggleTheme"
                    @toggle-sidebar="sidebarCollapsed = !sidebarCollapsed"
                />

                <main class="mp-admin-content">
                    <AdminSectionTabs />
                    <slot />
                </main>
            </div>
        </div>

        <AdminSearchCommand
            :open="searchOpen"
            :items="admin.search"
            @close="searchOpen = false"
        />

        <AdminFlash />
    </div>
</template>
