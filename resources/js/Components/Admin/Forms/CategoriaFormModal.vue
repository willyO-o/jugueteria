<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AdminModal from '@/Components/Admin/Feedback/AdminModal.vue';
import AdminField from '@/Components/Admin/Forms/AdminField.vue';
import AdminImageUploader from '@/Components/Admin/Forms/AdminImageUploader.vue';
import AdminSelectArbol from '@/Components/Admin/Forms/AdminSelectArbol.vue';

/** Alta y edición de categorías. También se abre desde el formulario de producto (`preservarEstado`). */
const props = defineProps({
    open: { type: Boolean, default: false },
    categoria: { type: Object, default: null },
    /** Padre ya elegido al crear una subcategoría desde su fila. */
    padreId: { type: Number, default: null },
    /** [{ value, label, nivel, ruta }] en orden de árbol. */
    categorias: { type: Array, required: true },
    estados: { type: Array, required: true },
    preservarEstado: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'guardada']);

const form = useForm({ nombre: '', categoria_padre_id: null, descripcion: '', orden: 0, estado: 'ACTIVO', imagen: null, quitar_imagen: false });

watch(() => props.open, (abierto) => {
    if (!abierto) return;
    const c = props.categoria;
    form.clearErrors();
    form.defaults({
        nombre: c?.nombre ?? '',
        categoria_padre_id: c ? c.padreId : props.padreId,
        descripcion: c?.descripcion ?? '',
        orden: c?.orden ?? 0,
        estado: c?.estado ?? 'ACTIVO',
        imagen: null,
        quitar_imagen: false,
    });
    form.reset();
});

// Una categoría no puede colgar de sí misma ni de su propia rama.
const padres = computed(() => (props.categoria ? props.categorias.filter((c) => !c.ruta.startsWith(props.categoria.ruta)) : props.categorias));
const imagenActual = computed(() => (form.quitar_imagen ? null : props.categoria?.imagenUrl ?? null));

function guardar() {
    const opciones = {
        preserveScroll: true,
        preserveState: props.preservarEstado ? true : 'errors',
        forceFormData: true,
        onSuccess: (page) => {
            if (page.props.flash?.error) return;
            if (!props.categoria && page.props.flash?.creada) emit('guardada', page.props.flash.creada.id);
            emit('close');
        },
    };

    // Los archivos sólo viajan por POST: la edición simula el PUT.
    if (props.categoria) {
        form.transform((datos) => ({ ...datos, _method: 'put' })).post(route('admin.categorias.update', props.categoria.id), opciones);
    } else {
        form.transform((datos) => datos).post(route('admin.categorias.store'), opciones);
    }
}
</script>

<template>
    <AdminModal :open="open" :title="categoria ? 'Editar categoría' : 'Nueva categoría'" @close="emit('close')">
        <form id="form-categoria" class="space-y-4" @submit.prevent="guardar">
            <AdminField label="Nombre" for="categoria-nombre" :error="form.errors.nombre" required>
                <input id="categoria-nombre" v-model="form.nombre" type="text" class="input-admin" maxlength="100" required />
            </AdminField>
            <AdminField label="Dentro de" for="categoria-padre" hint="Déjalo en «Categoría principal» para que salga en el primer nivel." :error="form.errors.categoria_padre_id">
                <AdminSelectArbol id="categoria-padre" v-model="form.categoria_padre_id" :options="padres" vacio-label="Categoría principal" buscar-placeholder="Buscar categoría…" />
            </AdminField>
            <AdminField label="Descripción" for="categoria-descripcion" hint="Se ve en la página de la categoría y en Google." :error="form.errors.descripcion">
                <textarea id="categoria-descripcion" v-model="form.descripcion" rows="2" maxlength="300" class="input-admin" />
            </AdminField>
            <div class="form-grid-admin">
                <AdminField label="Orden" for="categoria-orden" hint="Menor número sale primero." :error="form.errors.orden">
                    <input id="categoria-orden" v-model="form.orden" type="number" min="0" class="input-admin" />
                </AdminField>
                <AdminField label="Estado" for="categoria-estado" hint="Inactiva oculta también sus productos." :error="form.errors.estado">
                    <select id="categoria-estado" v-model="form.estado" class="input-admin">
                        <option v-for="e in estados" :key="e.value" :value="e.value">{{ e.label }}</option>
                    </select>
                </AdminField>
            </div>
            <AdminImageUploader v-model="form.imagen" label="Imagen" :current-url="imagenActual" :error="form.errors.imagen" removable @remove="form.quitar_imagen = true" />
        </form>
        <template #footer>
            <button type="button" class="btn-admin btn-admin-secondary" @click="emit('close')">Cancelar</button>
            <button type="submit" form="form-categoria" class="btn-admin btn-admin-primary" :disabled="form.processing">{{ form.processing ? 'Guardando…' : 'Guardar' }}</button>
        </template>
    </AdminModal>
</template>
