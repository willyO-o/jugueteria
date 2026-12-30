<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';

/**
 * Metadatos de la página al navegar: título, descripción, canonical y Open Graph. Los arma el servidor en el prop
 * `seoMeta` (`App\Support\MetaPublica`), que también los pinta en el HTML inicial; aquí no se escribe ninguno.
 */
const page = usePage();
const meta = computed(() => page.props.seoMeta);
const canonical = computed(() => page.props.seo.canonical);
</script>

<template>
    <Head :title="meta.titulo">
        <meta v-if="meta.descripcion" head-key="description" name="description" :content="meta.descripcion" />
        <meta v-if="meta.descripcion" head-key="og:description" property="og:description" :content="meta.descripcion" />
        <meta head-key="robots" name="robots" :content="meta.noindex ? 'noindex, nofollow' : 'index, follow'" />
        <link head-key="canonical" rel="canonical" :href="canonical" />
        <meta head-key="og:title" property="og:title" :content="meta.titulo" />
        <meta head-key="og:type" property="og:type" :content="meta.tipo" />
        <meta head-key="og:url" property="og:url" :content="canonical" />
        <meta v-if="meta.imagen" head-key="og:image" property="og:image" :content="meta.imagen" />
    </Head>
</template>
