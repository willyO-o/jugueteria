<script setup>
import { computed, ref, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import SeoHead from '@/Components/Storefront/Seo/SeoHead.vue';
import JsonLd from '@/Components/Storefront/Seo/JsonLd.vue';
import { breadcrumbSchema, productSchema } from '@/Components/Storefront/Seo/structuredData.js';
import Migas from '@/Components/Storefront/Catalogo/Migas.vue';
import ProductoTarjeta from '@/Components/Storefront/Catalogo/ProductoTarjeta.vue';
import FotoProducto from '@/Components/Storefront/common/FotoProducto.vue';
import SelectorCantidad from '@/Components/Storefront/common/SelectorCantidad.vue';
import StorefrontIcon from '@/Components/Storefront/common/StorefrontIcon.vue';
import { whatsappCon } from '@/Utils/tienda.js';

const props = defineProps({
    producto: { type: Object, required: true },
    camino: { type: Array, required: true },
    relacionados: { type: Array, required: true },
});

const page = usePage();
const baseUrl = page.props.seo.baseUrl;
const foto = ref(0);
const form = useForm({ producto_id: props.producto.id, cantidad: 1 });

// Al pasar a un juguete relacionado Inertia reutiliza la página: hay que empezar de cero.
watch(() => props.producto.id, (id) => {
    foto.value = 0;
    form.producto_id = id;
    form.cantidad = 1;
});

const agregar = () => form.post(route('storefront.carrito.agregar'), { preserveScroll: true, onSuccess: () => (form.cantidad = 1) });
const whatsapp = computed(() => whatsappCon(page.props.tienda.whatsappUrl, `¡Hola! Quiero saber más de «${props.producto.nombre}» (${props.producto.codigo}).`));
</script>

<template>
    <SeoHead />
    <JsonLd :data="[productSchema(producto, baseUrl), breadcrumbSchema([{ label: 'Catálogo', url: '/catalogo' }, ...camino.map((c) => ({ label: c.nombre, url: `/categoria/${c.slug}` })), { label: producto.nombre, url: `/producto/${producto.slug}` }], baseUrl)]" />

    <article class="mp-container py-6 sm:py-8">
        <Migas :camino="camino" :actual="producto.nombre" />

        <div class="mt-4 grid gap-8 md:grid-cols-2 lg:grid-cols-[1.1fr_1fr] lg:gap-12">
            <div>
                <div class="mp-foto"><FotoProducto :src="producto.imagenes[foto]" :alt="producto.nombre" prioridad /></div>
                <ul v-if="producto.imagenes.length > 1" class="mt-3 flex gap-3 overflow-x-auto p-0.5">
                    <li v-for="(url, i) in producto.imagenes" :key="url" class="shrink-0">
                        <button type="button" class="mp-foto h-16 w-16 sm:h-20 sm:w-20" :class="{ 'ring-2 ring-primary': foto === i }" :aria-label="`Ver foto ${i + 1}`" :aria-pressed="foto === i" @click="foto = i"><img :src="url" alt="" /></button>
                    </li>
                </ul>
            </div>

            <div>
                <Link v-if="producto.marcaSlug" :href="route('storefront.catalogo', { marca: producto.marcaSlug })" class="mp-link text-[15px]">{{ producto.marca }}</Link>
                <h1 class="mp-page-title mt-1">{{ producto.nombre }}</h1>
                <p class="mt-4 flex flex-wrap items-baseline gap-x-3 gap-y-1">
                    <span class="mp-precio text-4xl" :class="{ 'mp-precio-oferta': producto.precioAntes }">{{ producto.precio }}</span>
                    <template v-if="producto.precioAntes">
                        <s class="text-lg text-muted"><span class="sr-only">Antes </span>{{ producto.precioAntes }}</s>
                        <span class="badge badge-accent">−{{ producto.descuento }}%</span>
                    </template>
                </p>

                <template v-if="!producto.agotado">
                    <p v-if="producto.quedanPocos" class="mt-3 font-bold text-secondary">{{ producto.quedanPocos === 1 ? 'Queda sólo uno' : `Quedan ${producto.quedanPocos}` }}</p>
                    <div class="mt-6 flex flex-wrap gap-3">
                        <SelectorCantidad v-model="form.cantidad" :maximo="producto.maximo" />
                        <button type="button" class="btn btn-primary flex-1" :disabled="form.processing" @click="agregar"><StorefrontIcon name="cart" class="h-5 w-5" /> Agregar al carrito</button>
                    </div>
                    <p v-if="form.errors.cantidad" class="mp-error">{{ form.errors.cantidad }}</p>
                </template>
                <p v-else class="mt-6 rounded-control bg-light px-4 py-3 font-bold">Agotado por ahora.</p>
                <a v-if="whatsapp" :href="whatsapp" target="_blank" rel="noopener" class="btn btn-outline-light mt-3 w-full"><StorefrontIcon name="whatsapp" class="h-5 w-5" /> {{ producto.agotado ? 'Preguntar cuándo llega' : 'Preguntar por WhatsApp' }}</a>

                <ul class="mt-8 space-y-3 border-t border-border pt-6 text-[15px]">
                    <li class="flex gap-3"><StorefrontIcon name="mapPin" class="mt-0.5 h-5 w-5 shrink-0 text-primary" /> Entrega a coordinar en La Paz y El Alto</li>
                    <li class="flex gap-3"><StorefrontIcon name="truck" class="mt-0.5 h-5 w-5 shrink-0 text-primary" /> Envío por pagar al resto del país: el flete se paga al recibir</li>
                </ul>

                <dl class="mt-6 grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 border-t border-border pt-6 text-[15px]">
                    <template v-if="producto.edad"><dt class="text-muted">Edad recomendada</dt><dd class="font-bold">{{ producto.edad }}</dd></template>
                    <dt class="text-muted">Código</dt><dd class="font-bold">{{ producto.codigo }}</dd>
                </dl>
            </div>
        </div>

        <section v-if="producto.descripcion" class="mt-10 max-w-3xl">
            <h2 class="mp-section-title">Descripción</h2>
            <p class="mt-3 whitespace-pre-line text-base leading-relaxed">{{ producto.descripcion }}</p>
        </section>
        <section v-if="relacionados.length" class="mt-14">
            <h2 class="mp-section-title mb-6">También te puede gustar</h2>
            <div class="mp-grilla"><ProductoTarjeta v-for="otro in relacionados" :key="otro.id" :producto="otro" /></div>
        </section>
    </article>
</template>
