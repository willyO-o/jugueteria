import { watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { useStorage } from '@vueuse/core';

/**
 * Tema del panel administrativo (claro / oscuro).
 *
 * Estado singleton a nivel de módulo: el topbar, el layout y las gráficas
 * comparten la misma referencia. `useStorage` (VueUse) lo persiste en
 * localStorage y lo mantiene sincronizado entre pestañas; sin elección previa
 * se respeta `prefers-color-scheme`.
 *
 * El atributo `data-admin-theme` en `<html>` (lo consumen los tokens
 * `--admin-*` de admin-theme-variables.css) se decide SOLO por la URL actual
 * (`router.on('navigate')`), nunca por `onMounted`/`onUnmounted` de un
 * componente: una página puede usar `layout: null`, así que entrar a él
 * desmonta el `AdminLayout` persistente, y el `onUnmounted` de ese layout
 * corre DESPUÉS de que el `<script setup>` de la página nueva ya se ejecutó
 * (los hooks `unmounted` se encolan como post-render effect) — cualquier
 * intento de reponer el atributo desde el componente que monta pierde esa
 * carrera. Decidir por ruta, en un único listener global, la evita del todo.
 */

const STORAGE_KEY = 'mp-admin-theme';

// Debe coincidir con --admin-bg (claro/oscuro) de admin-theme-variables.css.
const APP_BG = { light: '#F7F7FA', dark: '#16161F' };

function prefiereOscuroDelSistema() {
    return typeof window !== 'undefined' && (window.matchMedia?.('(prefers-color-scheme: dark)').matches ?? false);
}

const theme = useStorage(STORAGE_KEY, () => (prefiereOscuroDelSistema() ? 'dark' : 'light'));

function estaEnAdmin() {
    return typeof window !== 'undefined' && window.location.pathname.startsWith('/admin');
}

function aplicar() {
    if (typeof document === 'undefined') return;

    if (estaEnAdmin()) {
        document.documentElement.dataset.adminTheme = theme.value;
        document.documentElement.style.backgroundColor = APP_BG[theme.value] ?? '';
    } else {
        // Fuera del admin (storefront): sin el atributo, a propósito (ver admin-theme-variables.css).
        delete document.documentElement.dataset.adminTheme;
        document.documentElement.style.backgroundColor = '';
    }
}

let iniciado = false;

function iniciar() {
    if (iniciado || typeof window === 'undefined') return;
    iniciado = true;

    aplicar(); // estado inicial de esta carga (recarga completa o boot del SPA)
    watch(theme, aplicar); // el usuario cambia el tema desde el topbar
    router.on('navigate', aplicar); // cada visita de Inertia decide de nuevo por la URL resultante
}

export function useAdminTheme() {
    iniciar();

    function setTheme(value) {
        theme.value = value;
    }

    function toggleTheme() {
        setTheme(theme.value === 'dark' ? 'light' : 'dark');
    }

    return { theme, setTheme, toggleTheme };
}
