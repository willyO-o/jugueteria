<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import SeoHead from '@/Components/Storefront/Seo/SeoHead.vue';
import JsonLd from '@/Components/Storefront/Seo/JsonLd.vue';
import { organizationSchema, websiteSchema } from '@/Components/Storefront/Seo/structuredData.js';
import ProductoTarjeta from '@/Components/Storefront/Catalogo/ProductoTarjeta.vue';
import BloquesIlustracion from '@/Components/Storefront/common/BloquesIlustracion.vue';
import StorefrontIcon from '@/Components/Storefront/common/StorefrontIcon.vue';
import { useMarca } from '@/Composables/useMarca.js';
import { colorLadrillo } from '@/Utils/tienda.js';

defineProps({
    destacados: { type: Array, required: true },
    recientes: { type: Array, required: true },
});

const page = usePage();
const { nombre } = useMarca();
const tienda = computed(() => page.props.tienda);
const titular = computed(() => tienda.value.eslogan || 'Juguetes para armar, abrazar y compartir');

const PASOS = [
    { titulo: 'Elige los juguetes', texto: 'Agrégalos al carrito y deja tu nombre y tu celular. No necesitas crear una cuenta.' },
    { titulo: 'Envíanos el pedido por WhatsApp', texto: 'El mensaje ya va escrito. Por ahí te confirmamos que hay stock y cómo pagar.' },
    { titulo: 'Coordinamos la entrega', texto: 'En La Paz y El Alto acordamos lugar y hora. A otras ciudades enviamos por pagar.' },
];
</script>

<template>
    <SeoHead />
    <JsonLd :data="[organizationSchema(nombre, page.props.seo.baseUrl), websiteSchema(nombre, page.props.seo.baseUrl)]" />

    <section class="bg-primary text-white">
        <div class="mp-container grid items-center gap-8 pt-10 sm:pt-14 md:grid-cols-[1.2fr_1fr]">
            <div class="md:pb-14">
                <h1 class="font-display text-4xl font-semibold leading-[1.08] sm:text-5xl lg:text-6xl" style="text-wrap: balance">{{ titular }}</h1>
                <p class="mt-5 max-w-lg text-lg leading-relaxed text-white/90">Arma tu carrito y envíanos el pedido por WhatsApp. Entregamos en La Paz y El Alto, y enviamos por pagar a todo el país.</p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <Link :href="route('storefront.catalogo')" class="btn btn-accent btn-lg">Ver el catálogo</Link>
                    <a v-if="tienda.whatsappUrl" :href="tienda.whatsappUrl" target="_blank" rel="noopener" class="btn btn-lg border-white/50 text-white hover:bg-white/10"><StorefrontIcon name="whatsapp" class="h-5 w-5" /> Escríbenos</a>
                </div>
            </div>
            <BloquesIlustracion class="mx-auto h-56 w-auto sm:h-72 lg:h-[380px]" />
        </div>
    </section>

    <section v-if="tienda.categorias.length" class="mp-section" aria-labelledby="titulo-categorias">
        <h2 id="titulo-categorias" class="mp-section-title mb-8">¿Qué buscas hoy?</h2>
        <ul class="grid grid-cols-2 gap-x-4 gap-y-6 sm:grid-cols-3 lg:grid-cols-4">
            <li v-for="(categoria, i) in tienda.categorias" :key="categoria.id">
                <Link :href="route('storefront.categoria', categoria.slug)" class="mp-ladrillo" :class="colorLadrillo(i)">
                    <img v-if="categoria.imagenUrl" :src="categoria.imagenUrl" alt="" loading="lazy" class="h-14 w-14 shrink-0 rounded-sm bg-white object-cover" />
                    <span class="min-w-0">{{ categoria.nombre }}</span>
                </Link>
            </li>
        </ul>
    </section>

    <section v-if="destacados.length" class="mp-section !pt-0" aria-labelledby="titulo-destacados">
        <h2 id="titulo-destacados" class="mp-section-title mb-6">Destacados</h2>
        <div class="mp-grilla"><ProductoTarjeta v-for="producto in destacados" :key="producto.id" :producto="producto" /></div>
    </section>

    <section class="mp-section !pt-0" aria-labelledby="titulo-recientes">
        <div class="mb-6 flex items-end justify-between gap-4">
            <h2 id="titulo-recientes" class="mp-section-title">Recién llegados</h2>
            <Link v-if="recientes.length" :href="route('storefront.catalogo')" class="mp-link shrink-0">Ver todos</Link>
        </div>
        <div v-if="recientes.length" class="mp-grilla"><ProductoTarjeta v-for="producto in recientes" :key="producto.id" :producto="producto" /></div>
        <p v-else class="rounded bg-light px-6 py-12 text-center text-muted">Estamos acomodando los juguetes en el estante. Vuelve pronto.</p>
    </section>

    <section class="bg-light" aria-labelledby="titulo-comprar">
        <div class="mp-section">
            <h2 id="titulo-comprar" class="mp-section-title mb-8">Cómo comprar</h2>
            <ol class="grid gap-8 md:grid-cols-3">
                <li v-for="(paso, i) in PASOS" :key="paso.titulo" class="flex gap-4">
                    <span class="mp-ladrillo !min-h-0 h-11 w-11 shrink-0 !items-center justify-center !p-0 !text-xl before:!left-1.5 before:!w-3 after:!right-1.5 after:!w-3 hover:!translate-y-0" :class="colorLadrillo(i)" aria-hidden="true">{{ i + 1 }}</span>
                    <div>
                        <h3 class="font-display text-lg font-semibold">{{ paso.titulo }}</h3>
                        <p class="mt-1 leading-relaxed text-muted">{{ paso.texto }}</p>
                    </div>
                </li>
            </ol>
        </div>
    </section>
</template>
