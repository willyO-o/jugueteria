<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';

/**
 * Metadatos SEO por página: título, descripción, canonical, Open Graph y
 * Twitter Card. Se apoya en el prop compartido `seo` (HandleInertiaRequests):
 * `siteName`, `baseUrl`, `canonical`, `locale`.
 *
 * Nota: sin SSR estos tags se inyectan en cliente. Googlebot renderiza JS, pero
 * para robustez de SEO conviene habilitar Inertia SSR o render server-side de
 * los metadatos (ver skill `storefront-seo`).
 */
const props = defineProps({
    title: { type: String, required: true },
    description: { type: String, default: '' },
    /** Ruta absoluta o relativa de la imagen para compartir. */
    image: { type: String, default: '' },
    /** website | product | article */
    type: { type: String, default: 'website' },
    /** Si true, se emite noindex,nofollow (páginas de cuenta, checkout, resultados). */
    noindex: { type: Boolean, default: false },
    /** Canonical explícito; por defecto la URL actual. */
    canonical: { type: String, default: '' },
});

const page = usePage();
const seo = computed(() => page.props.seo ?? {});

const siteName = computed(() => seo.value.siteName ?? 'Mariplace');
const fullTitle = computed(() =>
    props.title.includes(siteName.value) ? props.title : `${props.title} | ${siteName.value}`,
);
const canonicalUrl = computed(() => props.canonical || seo.value.canonical || '');
const absoluteImage = computed(() => {
    if (!props.image) {
        return '';
    }
    if (/^https?:\/\//.test(props.image)) {
        return props.image;
    }
    return `${seo.value.baseUrl ?? ''}${props.image.startsWith('/') ? '' : '/'}${props.image}`;
});
</script>

<template>
    <Head :title="fullTitle">
        <meta v-if="description" head-key="description" name="description" :content="description" />
        <meta head-key="robots" name="robots" :content="noindex ? 'noindex, nofollow' : 'index, follow'" />

        <link v-if="canonicalUrl" head-key="canonical" rel="canonical" :href="canonicalUrl" />

        <meta head-key="og:title" property="og:title" :content="fullTitle" />
        <meta v-if="description" head-key="og:description" property="og:description" :content="description" />
        <meta head-key="og:type" property="og:type" :content="type" />
        <meta v-if="canonicalUrl" head-key="og:url" property="og:url" :content="canonicalUrl" />
        <meta v-if="absoluteImage" head-key="og:image" property="og:image" :content="absoluteImage" />

        <meta head-key="tw:title" name="twitter:title" :content="fullTitle" />
        <meta v-if="description" head-key="tw:description" name="twitter:description" :content="description" />
        <meta v-if="absoluteImage" head-key="tw:image" name="twitter:image" :content="absoluteImage" />
    </Head>
</template>
