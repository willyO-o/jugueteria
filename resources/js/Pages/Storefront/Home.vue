<script setup>
import SeoHead from '@/Components/Storefront/Seo/SeoHead.vue';
import { useMarca } from '@/Composables/useMarca.js';

/** Portada provisional: se reemplaza al definir el marketplace. */
const { nombre } = useMarca();
</script>

<template>
    <SeoHead :title="nombre" noindex />

    <section class="mp-section">
        <h1 class="mp-page-title">{{ nombre }}</h1>
        <p class="mp-page-lede">Estamos preparando la tienda.</p>
    </section>
</template>
