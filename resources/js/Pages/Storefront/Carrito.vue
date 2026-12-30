<script setup>
import { computed, nextTick, ref } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import SeoHead from '@/Components/Storefront/Seo/SeoHead.vue';
import FotoProducto from '@/Components/Storefront/common/FotoProducto.vue';
import SelectorCantidad from '@/Components/Storefront/common/SelectorCantidad.vue';
import StorefrontIcon from '@/Components/Storefront/common/StorefrontIcon.vue';

/** Carrito y cierre del pedido en una sola página: no hay pago en línea, se sigue por WhatsApp. */
defineProps({
    lineas: { type: Array, required: true },
    total: { type: String, required: true },
    avisos: { type: Array, required: true },
    ciudades: { type: Array, required: true },
    departamentos: { type: Array, required: true },
});

const page = usePage();
const mensajeEntrega = computed(() => page.props.tienda.mensajeEntrega);
const actualizando = ref(false);
const formulario = ref(null);
const form = useForm({ nombre: '', telefono: '', metodo_entrega: 'coordinada', ciudad_entrega: 'la_paz', departamento: '', ciudad: '', direccion: '', nota: '' });

function fijar(linea, cantidad) {
    router.put(route('storefront.carrito.actualizar', linea.id), { cantidad }, {
        preserveScroll: true,
        preserveState: true,
        onStart: () => (actualizando.value = true),
        onFinish: () => (actualizando.value = false),
    });
}

const enviar = () => form.post(route('storefront.pedido.crear'), {
    preserveScroll: 'errors',
    onError: () => nextTick(() => formulario.value?.querySelector('[aria-invalid="true"]')?.focus()),
});
</script>

<template>
    <SeoHead />

    <div class="mp-container py-6 sm:py-10">
        <h1 class="mp-page-title">Tu carrito</h1>
        <ul v-if="avisos.length" class="alert alert-light mt-5 space-y-1" role="status"><li v-for="aviso in avisos" :key="aviso">{{ aviso }}</li></ul>

        <div v-if="!lineas.length" class="mt-6 rounded bg-light px-6 py-14 text-center">
            <p class="font-display text-xl font-semibold">Todavía no elegiste ningún juguete</p>
            <Link :href="route('storefront.catalogo')" class="btn btn-primary mt-5">Ver el catálogo</Link>
        </div>

        <div v-else class="mt-6 grid items-start gap-10 lg:grid-cols-[1fr_440px]">
            <section aria-label="Juguetes elegidos">
                <ul class="divide-y divide-border border-y border-border">
                    <li v-for="linea in lineas" :key="linea.id" class="flex gap-4 py-5">
                        <Link :href="route('storefront.producto', linea.slug)" class="mp-foto h-24 w-24 shrink-0 sm:h-28 sm:w-28" tabindex="-1" aria-hidden="true"><FotoProducto :src="linea.imagenUrl" /></Link>
                        <div class="flex min-w-0 flex-1 flex-col">
                            <div class="flex items-start justify-between gap-3">
                                <h2 class="min-w-0 font-bold leading-snug"><Link :href="route('storefront.producto', linea.slug)" class="hover:text-primary">{{ linea.nombre }}</Link></h2>
                                <span class="mp-precio shrink-0">{{ linea.subtotal }}</span>
                            </div>
                            <p class="mt-0.5 text-sm text-muted">{{ linea.precio }} c/u</p>
                            <div class="mt-auto flex items-center gap-2 pt-3">
                                <SelectorCantidad :model-value="linea.cantidad" :maximo="linea.maximo" :disabled="actualizando" :etiqueta="`Cantidad de ${linea.nombre}`" @update:model-value="(cantidad) => fijar(linea, cantidad)" />
                                <button type="button" class="mp-boton-icono" :disabled="actualizando" :aria-label="`Quitar ${linea.nombre}`" title="Quitar" @click="fijar(linea, 0)"><StorefrontIcon name="trash" class="h-5 w-5" /></button>
                            </div>
                        </div>
                    </li>
                </ul>
                <p class="mt-5 flex items-baseline justify-between text-lg"><span class="font-bold">Total</span><span class="mp-precio text-3xl">{{ total }}</span></p>
                <Link :href="route('storefront.catalogo')" class="mp-link mt-4 inline-block">Seguir eligiendo</Link>
            </section>

            <form ref="formulario" class="card space-y-5 p-5 sm:p-6" novalidate @submit.prevent="enviar">
                <h2 class="font-display text-2xl font-semibold">Termina tu pedido</h2>
                <div>
                    <label for="pedido-nombre" class="mp-label">Tu nombre</label>
                    <input id="pedido-nombre" v-model="form.nombre" type="text" autocomplete="name" maxlength="150" class="mp-field" :aria-invalid="Boolean(form.errors.nombre)" aria-describedby="error-nombre" />
                    <p v-if="form.errors.nombre" id="error-nombre" class="mp-error">{{ form.errors.nombre }}</p>
                </div>
                <div>
                    <label for="pedido-telefono" class="mp-label">Tu celular con WhatsApp</label>
                    <input id="pedido-telefono" v-model="form.telefono" type="tel" inputmode="tel" autocomplete="tel-national" placeholder="7XXXXXXX" class="mp-field" :aria-invalid="Boolean(form.errors.telefono)" aria-describedby="error-telefono" />
                    <p v-if="form.errors.telefono" id="error-telefono" class="mp-error">{{ form.errors.telefono }}</p>
                </div>

                <fieldset>
                    <legend class="mp-label">¿Cómo lo recibes?</legend>
                    <div class="space-y-3">
                        <label class="mp-opcion">
                            <input v-model="form.metodo_entrega" type="radio" name="metodo_entrega" value="coordinada" class="mt-1 text-primary focus:ring-0" />
                            <span><strong class="block">Entrega en La Paz o El Alto</strong><span class="text-sm text-muted">Coordinamos lugar y hora por WhatsApp.</span></span>
                        </label>
                        <label class="mp-opcion">
                            <input v-model="form.metodo_entrega" type="radio" name="metodo_entrega" value="envio_por_pagar" class="mt-1 text-primary focus:ring-0" />
                            <span><strong class="block">Envío por pagar</strong><span class="text-sm text-muted">A cualquier ciudad. El flete lo pagas a la transportadora al recibir.</span></span>
                        </label>
                    </div>
                </fieldset>

                <div v-if="form.metodo_entrega === 'coordinada'">
                    <label for="pedido-ciudad-entrega" class="mp-label">Ciudad</label>
                    <select id="pedido-ciudad-entrega" v-model="form.ciudad_entrega" class="mp-field" :aria-invalid="Boolean(form.errors.ciudad_entrega)"><option v-for="c in ciudades" :key="c.value" :value="c.value">{{ c.label }}</option></select>
                    <p v-if="form.errors.ciudad_entrega" class="mp-error">{{ form.errors.ciudad_entrega }}</p>
                </div>
                <div v-else class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="pedido-departamento" class="mp-label">Departamento</label>
                        <select id="pedido-departamento" v-model="form.departamento" class="mp-field" :aria-invalid="Boolean(form.errors.departamento)"><option value="" disabled>Elige uno</option><option v-for="d in departamentos" :key="d.value" :value="d.value">{{ d.label }}</option></select>
                        <p v-if="form.errors.departamento" class="mp-error">{{ form.errors.departamento }}</p>
                    </div>
                    <div>
                        <label for="pedido-ciudad" class="mp-label">Ciudad</label>
                        <input id="pedido-ciudad" v-model="form.ciudad" type="text" maxlength="80" autocomplete="address-level2" class="mp-field" :aria-invalid="Boolean(form.errors.ciudad)" />
                        <p v-if="form.errors.ciudad" class="mp-error">{{ form.errors.ciudad }}</p>
                    </div>
                </div>
                <p v-if="mensajeEntrega" class="rounded-control bg-light px-4 py-3 text-sm">{{ mensajeEntrega }}</p>
                <div>
                    <label for="pedido-direccion" class="mp-label">Zona o dirección <span class="font-normal text-muted">(opcional)</span></label>
                    <input id="pedido-direccion" v-model="form.direccion" type="text" maxlength="250" autocomplete="street-address" class="mp-field" />
                    <p v-if="form.errors.direccion" class="mp-error">{{ form.errors.direccion }}</p>
                </div>
                <div>
                    <label for="pedido-nota" class="mp-label">Algo que debamos saber <span class="font-normal text-muted">(opcional)</span></label>
                    <textarea id="pedido-nota" v-model="form.nota" rows="2" maxlength="500" class="mp-field" placeholder="Es para regalo, lo necesito el sábado…" />
                    <p v-if="form.errors.nota" class="mp-error">{{ form.errors.nota }}</p>
                </div>
                <button type="submit" class="btn btn-primary btn-lg w-full" :disabled="form.processing || actualizando">{{ form.processing ? 'Guardando…' : 'Hacer el pedido' }}</button>
                <p class="text-center text-sm text-muted">No pagas nada ahora. El pago lo acordamos por WhatsApp.</p>
            </form>
        </div>
    </div>
</template>
