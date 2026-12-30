<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { usePermisos } from '@/Composables/usePermisos.js';
import AdminPageHeader from '@/Components/Admin/common/AdminPageHeader.vue';
import AdminCard from '@/Components/Admin/common/AdminCard.vue';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';
import AdminField from '@/Components/Admin/Forms/AdminField.vue';
import AdminGaleria from '@/Components/Admin/Forms/AdminGaleria.vue';
import AdminSelectArbol from '@/Components/Admin/Forms/AdminSelectArbol.vue';
import AdminSwitch from '@/Components/Admin/Forms/AdminSwitch.vue';
import CategoriaFormModal from '@/Components/Admin/Forms/CategoriaFormModal.vue';
import MarcaFormModal from '@/Components/Admin/Forms/MarcaFormModal.vue';
import { calcularMargen, formatoBob } from '@/Utils/dinero.js';
import { confirmarEliminar } from '@/Utils/confirmarAccion.js';

/** Carga y edición de un producto. El stock se fija sólo en el alta; después lo mueven compras, ventas y ajustes. */
const props = defineProps({
    producto: { type: Object, default: null },
    opciones: { type: Object, required: true },
    estadosRegistro: { type: Array, required: true },
});

const { puede } = usePermisos();
const p = props.producto;

const galeria = ref((p?.imagenes ?? []).map((i) => ({ clave: `g${i.id}`, id: i.id, url: i.url })));
const form = useForm({
    nombre: p?.nombre ?? '',
    categoria_id: p?.categoriaId ?? null,
    marca_id: p?.marcaId ?? '',
    codigo: p?.codigo ?? '',
    codigo_barras: p?.codigoBarras ?? '',
    descripcion: p?.descripcion ?? '',
    precio: p?.precio ?? '',
    precio_oferta: p?.precioOferta ?? '',
    costo: p?.costo ?? '',
    stock_inicial: '',
    stock_minimo: p?.stockMinimo ?? 1,
    edad_desde: p?.edadDesde ?? '',
    edad_hasta: p?.edadHasta ?? '',
    destacado: p?.destacado ?? false,
    estado: p?.estado ?? 'PUBLICADO',
});

const margen = computed(() => calcularMargen(form.precio_oferta || form.precio, form.costo));
const errorGaleria = computed(() => Object.entries(form.errors).find(([campo]) => campo.startsWith('nuevas') || campo.startsWith('galeria'))?.[1] ?? null);
const modal = ref(null); // 'categoria' | 'marca'

function guardar() {
    const nuevas = galeria.value.filter((f) => f.archivo);
    form.transform((datos) => ({
        ...datos,
        destacado: datos.destacado ? 1 : 0,
        galeria: galeria.value.map((f) => (f.id ? String(f.id) : `nueva:${nuevas.indexOf(f)}`)),
        nuevas: nuevas.map((f) => f.archivo),
        ...(props.producto ? { _method: 'put' } : {}),
    })).post(props.producto ? route('admin.productos.update', props.producto.id) : route('admin.productos.store'), {
        forceFormData: true,
        preserveScroll: true,
        // Al guardar bien, la página se vuelve a montar con las fotos ya numeradas por el servidor.
        preserveState: 'errors',
    });
}

async function eliminar() {
    if (await confirmarEliminar('Eliminar producto', 'Se borrarán también sus fotos. Si ya tiene ventas o compras, archívalo en su lugar.')) {
        router.delete(route('admin.productos.destroy', props.producto.id));
    }
}
</script>

<template>
    <Head :title="producto ? producto.nombre : 'Nuevo producto'" />

    <AdminPageHeader
        :title="producto ? producto.nombre : 'Nuevo producto'"
        :breadcrumbs="[{ label: 'Catálogo' }, { label: 'Productos', href: route('admin.productos.index') }, { label: producto ? 'Editar' : 'Nuevo' }]"
    >
        <template #actions>
            <a v-if="producto?.estado === 'PUBLICADO'" :href="route('storefront.producto', producto.slug)" target="_blank" class="btn-admin btn-admin-secondary">
                <AdminFontIcon name="externalLink" :size="14" /> Ver en la tienda
            </a>
            <button v-if="producto" type="button" class="btn-admin btn-admin-ghost" @click="eliminar">
                <AdminFontIcon name="trash" :size="14" /> Eliminar
            </button>
        </template>
    </AdminPageHeader>

    <form class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3" @submit.prevent="guardar">
        <div class="space-y-6 lg:col-span-2">
            <AdminCard title="Producto">
                <div class="space-y-4">
                    <AdminField label="Nombre" for="producto-nombre" :error="form.errors.nombre" required>
                        <input id="producto-nombre" v-model="form.nombre" type="text" maxlength="160" class="input-admin" required />
                    </AdminField>
                    <AdminField label="Descripción" for="producto-descripcion" hint="Qué trae, de qué material es, si usa pilas…" :error="form.errors.descripcion">
                        <textarea id="producto-descripcion" v-model="form.descripcion" rows="6" maxlength="5000" class="input-admin" />
                    </AdminField>
                </div>
            </AdminCard>

            <AdminCard title="Fotos">
                <AdminGaleria v-model="galeria" :error="errorGaleria" />
            </AdminCard>

            <AdminCard title="Precio">
                <div class="form-grid-admin-3">
                    <AdminField label="Precio (Bs)" for="producto-precio" :error="form.errors.precio" required>
                        <input id="producto-precio" v-model="form.precio" type="number" min="0.01" step="0.01" class="input-admin" required />
                    </AdminField>
                    <AdminField label="Precio de oferta (Bs)" for="producto-oferta" hint="Vacío si no está en oferta." :error="form.errors.precio_oferta">
                        <input id="producto-oferta" v-model="form.precio_oferta" type="number" min="0.01" step="0.01" class="input-admin" />
                    </AdminField>
                    <AdminField v-if="puede('productos.costos')" label="Costo (Bs)" for="producto-costo" hint="Cada compra recibida lo actualiza." :error="form.errors.costo">
                        <input id="producto-costo" v-model="form.costo" type="number" min="0" step="0.01" class="input-admin" />
                    </AdminField>
                </div>
                <p v-if="puede('productos.costos') && margen.porcentaje !== null" class="mt-3 text-[13px] text-admin-text-secondary">
                    Ganas <strong :class="margen.ganancia < 0 ? 'text-admin-danger' : 'text-admin-text'">{{ formatoBob(margen.ganancia) }}</strong> por unidad ({{ margen.porcentaje }}% sobre el costo).
                </p>
            </AdminCard>

            <AdminCard title="Código y stock">
                <div class="form-grid-admin">
                    <AdminField label="Código" for="producto-codigo" hint="Vacío para generarlo solo." :error="form.errors.codigo">
                        <input id="producto-codigo" v-model="form.codigo" type="text" maxlength="40" class="input-admin" />
                    </AdminField>
                    <AdminField label="Código de barras" for="producto-barras" :error="form.errors.codigo_barras">
                        <!-- El lector manda Enter al final: no debe enviar el formulario. -->
                        <input id="producto-barras" v-model="form.codigo_barras" type="text" maxlength="60" class="input-admin" @keydown.enter.prevent />
                    </AdminField>
                    <AdminField v-if="!producto" label="Stock inicial" for="producto-stock" hint="Lo que tienes hoy en tienda." :error="form.errors.stock_inicial">
                        <input id="producto-stock" v-model="form.stock_inicial" type="number" min="0" class="input-admin" />
                    </AdminField>
                    <div v-else>
                        <p class="label-admin">Stock actual</p>
                        <p class="text-lg font-semibold text-admin-text">{{ producto.stock }}</p>
                        <Link v-can="'inventario.gestionar'" :href="route('admin.inventario.index', { buscar: producto.codigo })" class="text-xs text-admin-primary underline">Ajustar en Inventario</Link>
                    </div>
                    <AdminField label="Avisar cuando queden" for="producto-minimo" :error="form.errors.stock_minimo" required>
                        <input id="producto-minimo" v-model="form.stock_minimo" type="number" min="0" class="input-admin" required />
                    </AdminField>
                </div>
            </AdminCard>
        </div>

        <div class="space-y-6 lg:sticky lg:top-24">
            <AdminCard title="Publicación">
                <div class="space-y-4">
                    <AdminField label="Estado" for="producto-estado" hint="Sólo lo publicado se ve en la tienda." :error="form.errors.estado">
                        <select id="producto-estado" v-model="form.estado" class="input-admin">
                            <option v-for="e in opciones.estados" :key="e.value" :value="e.value">{{ e.label }}</option>
                        </select>
                    </AdminField>
                    <AdminSwitch v-model="form.destacado" label="Destacado" description="Sale en la portada de la tienda." />
                    <button type="submit" class="btn-admin btn-admin-primary w-full justify-center" :disabled="form.processing">
                        {{ form.processing ? (form.progress ? `Subiendo fotos… ${form.progress.percentage}%` : 'Guardando…') : 'Guardar producto' }}
                    </button>
                    <p v-if="form.hasErrors" class="error-admin" role="alert">Revisa los campos marcados en rojo.</p>
                </div>
            </AdminCard>

            <AdminCard title="Organización">
                <div class="space-y-4">
                    <AdminField label="Categoría" for="producto-categoria" :error="form.errors.categoria_id" required>
                        <template #accion>
                            <button v-can="'categorias.gestionar'" type="button" class="mp-admin-field-accion" @click="modal = 'categoria'">+ Nueva</button>
                        </template>
                        <AdminSelectArbol id="producto-categoria" v-model="form.categoria_id" :options="opciones.categorias" vacio-label="Elige una categoría" buscar-placeholder="Buscar categoría…" />
                    </AdminField>
                    <AdminField label="Marca" for="producto-marca" :error="form.errors.marca_id">
                        <template #accion>
                            <button v-can="'marcas.gestionar'" type="button" class="mp-admin-field-accion" @click="modal = 'marca'">+ Nueva</button>
                        </template>
                        <select id="producto-marca" v-model="form.marca_id" class="input-admin">
                            <option value="">Sin marca</option>
                            <option v-for="m in opciones.marcas" :key="m.value" :value="m.value">{{ m.label }}</option>
                        </select>
                    </AdminField>
                    <div class="form-grid-admin">
                        <AdminField label="Edad desde" for="producto-edad-desde" :error="form.errors.edad_desde">
                            <input id="producto-edad-desde" v-model="form.edad_desde" type="number" min="0" max="99" class="input-admin" placeholder="años" />
                        </AdminField>
                        <AdminField label="Edad hasta" for="producto-edad-hasta" :error="form.errors.edad_hasta">
                            <input id="producto-edad-hasta" v-model="form.edad_hasta" type="number" min="0" max="99" class="input-admin" placeholder="años" />
                        </AdminField>
                    </div>
                </div>
            </AdminCard>
        </div>
    </form>

    <CategoriaFormModal :open="modal === 'categoria'" :categorias="opciones.categorias" :estados="estadosRegistro" preservar-estado @guardada="(id) => (form.categoria_id = id)" @close="modal = null" />
    <MarcaFormModal :open="modal === 'marca'" :estados="estadosRegistro" preservar-estado @guardada="(id) => (form.marca_id = id)" @close="modal = null" />
</template>
