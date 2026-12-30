<script setup>
import { watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AdminModal from '@/Components/Admin/Feedback/AdminModal.vue';
import AdminField from '@/Components/Admin/Forms/AdminField.vue';

/** Alta y edición (el mismo formulario). `guardada` avisa el id de un alta hecha desde otra pantalla. */
const props = defineProps({
    open: { type: Boolean, default: false },
    proveedor: { type: Object, default: null },
    estados: { type: Array, required: true },
    preservarEstado: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'guardada']);

const VACIO = { nombre: '', contacto: '', telefono: '', correo: '', nit: '', direccion: '', nota: '', estado: 'ACTIVO' };
const form = useForm({ ...VACIO });

watch(() => props.open, (abierto) => {
    if (!abierto) return;
    form.clearErrors();
    form.defaults(Object.fromEntries(Object.entries(VACIO).map(([campo, vacio]) => [campo, props.proveedor?.[campo] ?? vacio])));
    form.reset();
});

function guardar() {
    const opciones = {
        preserveScroll: true,
        preserveState: props.preservarEstado ? true : 'errors',
        onSuccess: (page) => {
            if (page.props.flash?.error) return;
            if (!props.proveedor && page.props.flash?.creada) emit('guardada', page.props.flash.creada.id);
            emit('close');
        },
    };

    if (props.proveedor) {
        form.put(route('admin.proveedores.update', props.proveedor.id), opciones);
    } else {
        form.post(route('admin.proveedores.store'), opciones);
    }
}
</script>

<template>
    <AdminModal :open="open" :title="proveedor ? 'Editar proveedor' : 'Nuevo proveedor'" @close="emit('close')">
        <form id="form-proveedor" class="form-grid-admin" @submit.prevent="guardar">
            <AdminField label="Nombre" for="proveedor-nombre" :error="form.errors.nombre" required>
                <input id="proveedor-nombre" v-model="form.nombre" type="text" class="input-admin" required />
            </AdminField>
            <AdminField label="Persona de contacto" for="proveedor-contacto" :error="form.errors.contacto">
                <input id="proveedor-contacto" v-model="form.contacto" type="text" class="input-admin" />
            </AdminField>
            <AdminField label="Teléfono" for="proveedor-telefono" :error="form.errors.telefono">
                <input id="proveedor-telefono" v-model="form.telefono" type="text" class="input-admin" />
            </AdminField>
            <AdminField label="Correo" for="proveedor-correo" :error="form.errors.correo">
                <input id="proveedor-correo" v-model="form.correo" type="email" class="input-admin" />
            </AdminField>
            <AdminField label="NIT" for="proveedor-nit" :error="form.errors.nit">
                <input id="proveedor-nit" v-model="form.nit" type="text" class="input-admin" />
            </AdminField>
            <AdminField label="Dirección" for="proveedor-direccion" :error="form.errors.direccion">
                <input id="proveedor-direccion" v-model="form.direccion" type="text" class="input-admin" />
            </AdminField>
            <AdminField label="Nota" for="proveedor-nota" :error="form.errors.nota">
                <textarea id="proveedor-nota" v-model="form.nota" rows="2" maxlength="500" class="input-admin" />
            </AdminField>
            <AdminField label="Estado" for="proveedor-estado" :error="form.errors.estado">
                <select id="proveedor-estado" v-model="form.estado" class="input-admin">
                    <option v-for="e in estados" :key="e.value" :value="e.value">{{ e.label }}</option>
                </select>
            </AdminField>
        </form>
        <template #footer>
            <button type="button" class="btn-admin btn-admin-secondary" @click="emit('close')">Cancelar</button>
            <button type="submit" form="form-proveedor" class="btn-admin btn-admin-primary" :disabled="form.processing">{{ form.processing ? 'Guardando…' : 'Guardar' }}</button>
        </template>
    </AdminModal>
</template>
