<script setup>
import { watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AdminModal from '@/Components/Admin/Feedback/AdminModal.vue';
import AdminField from '@/Components/Admin/Forms/AdminField.vue';

/** Alta y edición (el mismo formulario). `guardada` avisa el id de un alta hecha desde otra pantalla. */
const props = defineProps({
    open: { type: Boolean, default: false },
    cliente: { type: Object, default: null },
    preservarEstado: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'guardada']);

const VACIO = { nombre: '', telefono: '', correo: '', nit: '', ciudad: '', direccion: '', nota: '' };
const form = useForm({ ...VACIO });

watch(() => props.open, (abierto) => {
    if (!abierto) return;
    form.clearErrors();
    form.defaults(Object.fromEntries(Object.entries(VACIO).map(([campo, vacio]) => [campo, props.cliente?.[campo] ?? vacio])));
    form.reset();
});

function guardar() {
    const opciones = {
        preserveScroll: true,
        preserveState: props.preservarEstado ? true : 'errors',
        onSuccess: (page) => {
            if (page.props.flash?.error) return;
            if (!props.cliente && page.props.flash?.creada) emit('guardada', page.props.flash.creada.id);
            emit('close');
        },
    };

    if (props.cliente) {
        form.put(route('admin.clientes.update', props.cliente.id), opciones);
    } else {
        form.post(route('admin.clientes.store'), opciones);
    }
}
</script>

<template>
    <AdminModal :open="open" :title="cliente ? 'Editar cliente' : 'Nuevo cliente'" @close="emit('close')">
        <form id="form-cliente" class="form-grid-admin" @submit.prevent="guardar">
            <AdminField label="Nombre" for="cliente-nombre" :error="form.errors.nombre" required>
                <input id="cliente-nombre" v-model="form.nombre" type="text" class="input-admin" required />
            </AdminField>
            <AdminField label="Celular" for="cliente-telefono" :error="form.errors.telefono" required>
                <input id="cliente-telefono" v-model="form.telefono" type="tel" class="input-admin" required />
            </AdminField>
            <AdminField label="Correo" for="cliente-correo" :error="form.errors.correo">
                <input id="cliente-correo" v-model="form.correo" type="email" class="input-admin" />
            </AdminField>
            <AdminField label="NIT o CI" for="cliente-nit" :error="form.errors.nit">
                <input id="cliente-nit" v-model="form.nit" type="text" class="input-admin" />
            </AdminField>
            <AdminField label="Ciudad" for="cliente-ciudad" :error="form.errors.ciudad">
                <input id="cliente-ciudad" v-model="form.ciudad" type="text" class="input-admin" />
            </AdminField>
            <AdminField label="Dirección" for="cliente-direccion" :error="form.errors.direccion">
                <input id="cliente-direccion" v-model="form.direccion" type="text" class="input-admin" />
            </AdminField>
            <AdminField label="Nota" for="cliente-nota" :error="form.errors.nota">
                <textarea id="cliente-nota" v-model="form.nota" rows="2" maxlength="500" class="input-admin" />
            </AdminField>
        </form>
        <template #footer>
            <button type="button" class="btn-admin btn-admin-secondary" @click="emit('close')">Cancelar</button>
            <button type="submit" form="form-cliente" class="btn-admin btn-admin-primary" :disabled="form.processing">{{ form.processing ? 'Guardando…' : 'Guardar' }}</button>
        </template>
    </AdminModal>
</template>
