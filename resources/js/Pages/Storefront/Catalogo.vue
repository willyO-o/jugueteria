<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import SeoHead from '@/Components/Storefront/Seo/SeoHead.vue';
import JsonLd from '@/Components/Storefront/Seo/JsonLd.vue';
import { breadcrumbSchema } from '@/Components/Storefront/Seo/structuredData.js';
import FiltrosCatalogo from '@/Components/Storefront/Catalogo/FiltrosCatalogo.vue';
import Migas from '@/Components/Storefront/Catalogo/Migas.vue';
import ProductoTarjeta from '@/Components/Storefront/Catalogo/ProductoTarjeta.vue';
import PanelLateral from '@/Components/Storefront/common/PanelLateral.vue';
import StorefrontIcon from '@/Components/Storefront/common/StorefrontIcon.vue';
import { whatsappCon } from '@/Utils/tienda.js';

const props = defineProps({
    titulo: { type: String, required: true },
    productos: { type: Array, required: true },
    meta: { type: Object, required: true },
    filtros: { type: Object, required: true },
    categoria: { type: Object, default: null },
    camino: { type: Array, required: true },
    marcas: { type: Array, required: true },
    ordenes: { type: Array, required: true },
});

const page = usePage();
const panelFiltros = ref(false);

// La URL manda: los filtros se leen de los props y cada cambio pide otra página al servidor.
const urlBase = computed(() => (props.categoria ? route('storefront.categoria', props.categoria.slug) : route('storefront.catalogo')));
const consulta = (cambios = {}) => Object.fromEntries(
    Object.entries({ ...props.filtros, ...cambios })
        .map(([clave, valor]) => [clave, clave === 'oferta' ? (valor ? 1 : null) : valor])
        .filter(([clave, valor]) => valor !== null && valor !== '' && !(clave === 'orden' && valor === 'recientes')),
);
const aplicar = (cambios) => router.get(urlBase.value, consulta(cambios), { preserveState: true, preserveScroll: true, replace: true });
const pagina = (numero) => `${urlBase.value}?${new URLSearchParams(consulta({ page: numero }))}`;

const chips = computed(() => {
    const f = props.filtros;
    return [
        f.buscar && { label: `«${f.buscar}»`, quitar: { buscar: null } },
        f.edad !== null && { label: f.edad === 0 ? 'Bebés' : `${f.edad} ${f.edad === 1 ? 'año' : 'años'}`, quitar: { edad: null } },
        (f.precio_min !== null || f.precio_max !== null) && {
            label: f.precio_min === null ? `Hasta Bs ${f.precio_max}` : f.precio_max === null ? `Desde Bs ${f.precio_min}` : `Bs ${f.precio_min} a ${f.precio_max}`,
            quitar: { precio_min: null, precio_max: null },
        },
        f.marca && { label: props.marcas.find((m) => m.slug === f.marca)?.nombre ?? f.marca, quitar: { marca: null } },
        f.oferta && { label: 'Ofertas', quitar: { oferta: false } },
    ].filter(Boolean);
});
const whatsapp = computed(() => whatsappCon(page.props.tienda.whatsappUrl, props.filtros.buscar ? `¡Hola! Busco «${props.filtros.buscar}» y no lo encontré en la tienda.` : '¡Hola! Busco un juguete que no encontré en la tienda.'));
</script>

<template>
    <SeoHead />
    <JsonLd v-if="camino.length" :data="breadcrumbSchema([{ label: 'Catálogo', url: '/catalogo' }, ...camino.map((c) => ({ label: c.nombre, url: `/categoria/${c.slug}` }))], page.props.seo.baseUrl)" />

    <div class="mp-container grid gap-8 py-6 sm:py-8 lg:grid-cols-[250px_1fr]">
        <aside class="hidden lg:block" aria-label="Filtros"><FiltrosCatalogo prefijo="lateral" :filtros="filtros" :marcas="marcas" :camino="camino" @cambiar="aplicar" /></aside>

        <div class="min-w-0">
            <Migas v-if="camino.length" :camino="camino" class="mb-2" />
            <h1 class="mp-page-title">{{ titulo }}</h1>
            <p v-if="categoria?.descripcion" class="mp-page-lede">{{ categoria.descripcion }}</p>

            <div class="mt-5 flex flex-wrap items-center gap-3">
                <button type="button" class="btn btn-outline-light px-4 py-2.5 lg:hidden" @click="panelFiltros = true"><StorefrontIcon name="sliders" class="h-4 w-4" /> Filtros</button>
                <p class="mr-auto text-[15px] text-muted" aria-live="polite">{{ meta.total }} {{ meta.total === 1 ? 'juguete' : 'juguetes' }}</p>
                <select class="mp-field w-auto pr-10" aria-label="Ordenar por" :value="filtros.orden" @change="aplicar({ orden: $event.target.value })">
                    <option v-for="orden in ordenes" :key="orden.value" :value="orden.value">{{ orden.label }}</option>
                </select>
            </div>
            <ul v-if="chips.length" class="mt-4 flex flex-wrap gap-2" aria-label="Filtros aplicados">
                <li v-for="chip in chips" :key="chip.label"><button type="button" class="mp-chip" :aria-label="`Quitar filtro ${chip.label}`" @click="aplicar(chip.quitar)">{{ chip.label }} <StorefrontIcon name="close" class="h-3.5 w-3.5" /></button></li>
                <li v-if="chips.length > 1"><Link :href="urlBase" class="mp-link inline-flex min-h-[36px] items-center px-2 text-sm">Quitar todos</Link></li>
            </ul>

            <h2 class="sr-only">Juguetes</h2>
            <div v-if="productos.length" class="mp-grilla mt-6"><ProductoTarjeta v-for="(producto, i) in productos" :key="producto.id" :producto="producto" :prioridad="i < 2" /></div>
            <div v-else class="mt-6 rounded bg-light px-6 py-14 text-center">
                <p class="font-display text-xl font-semibold">No encontramos juguetes así</p>
                <p class="mt-2 text-muted">{{ chips.length ? 'Prueba quitando algún filtro.' : 'Pronto sumaremos juguetes aquí.' }}<template v-if="whatsapp"> O pregúntanos: quizá lo conseguimos.</template></p>
                <div class="mt-5 flex flex-wrap justify-center gap-3">
                    <Link :href="route('storefront.catalogo')" class="btn btn-primary">Ver todo el catálogo</Link>
                    <a v-if="whatsapp" :href="whatsapp" target="_blank" rel="noopener" class="btn btn-outline-light"><StorefrontIcon name="whatsapp" class="h-5 w-5" /> Preguntar</a>
                </div>
            </div>

            <nav v-if="meta.last_page > 1" aria-label="Páginas" class="mt-10 flex items-center justify-center gap-4">
                <Link v-if="meta.current_page > 1" :href="pagina(meta.current_page - 1)" rel="prev" class="btn btn-outline-light px-4 py-2.5">Anterior</Link>
                <span class="text-[15px] text-muted">Página {{ meta.current_page }} de {{ meta.last_page }}</span>
                <Link v-if="meta.current_page < meta.last_page" :href="pagina(meta.current_page + 1)" rel="next" class="btn btn-outline-light px-4 py-2.5">Siguiente</Link>
            </nav>
        </div>
    </div>

    <PanelLateral v-model="panelFiltros" titulo="Filtros" :cerrar-al-navegar="false">
        <FiltrosCatalogo prefijo="panel" :filtros="filtros" :marcas="marcas" :camino="camino" @cambiar="aplicar" />
        <template #pie><button type="button" class="btn btn-primary w-full" @click="panelFiltros = false">Ver {{ meta.total }} {{ meta.total === 1 ? 'juguete' : 'juguetes' }}</button></template>
    </PanelLateral>
</template>
