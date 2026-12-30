<script setup>
import { Head } from '@inertiajs/vue3';

/**
 * Marco de las pantallas del panel SIN sesión (hoy sólo el login). Hereda los tokens
 * `--admin-*` (claro por defecto) pero no carga sidebar, topbar ni búsqueda.
 */
</script>

<template>
    <div class="mp-admin-guest">
        <Head>
            <meta name="robots" content="noindex, nofollow" />
        </Head>
        <slot />
    </div>
</template>
