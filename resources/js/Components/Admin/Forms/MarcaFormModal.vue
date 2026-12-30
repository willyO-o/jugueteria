<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AdminModal from '@/Components/Admin/Feedback/AdminModal.vue';
import AdminField from '@/Components/Admin/Forms/AdminField.vue';
import AdminImageUploader from '@/Components/Admin/Forms/AdminImageUploader.vue';

/** Alta y edición de marcas. También se abre desde el formulario de producto (`preservarEstado`). */
const props = defineProps({
    open: { type: Boolean, default: false },
    marca: { type: Object, default: null },
    estados: { type: Array, required: true },
    preservarEstado: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'guardada']);

const form = useForm({ nombre: '', estado: 'ACTIVO', logo: null, quitar_logo: false });

watch(() => props.open, (abierto) => {
    if (!abierto) return;
    form.clearErrors();
    form.defaults({ nombre: props.marca?.nombre ?? '', estado: props.marca?.estado ?? 'ACTIVO', logo: null, quitar_logo: false });
    form.reset();
});

const logoActual = computed(() => (form.quitar_logo ? null : props.marca?.logoUrl ?? null));

function guardar() {
    const opciones = {
        preserveScroll: true,
        preserveState: props.preservarEstado ? true : 'errors',
        forceFormData: true,
        onSuccess: (page) => {
            if (page.props.flash?.error) return;
            if (!props.marca && page.props.flash?.creada) emit('guardada', page.props.flash.creada.id);
            emit('close');
        },
    };

    if (props.marca) {
        form.transform((datos) => ({ ...datos, _method: 'put' })).post(route('admin.marcas.update', props.marca.id), opciones);
    } else {
        form.transform((datos) => datos).post(route('admin.marcas.store'), opciones);
    }
}
</script>

<template>
    <AdminModal :open="open" :title="marca ? 'Editar marca' : 'Nueva marca'" @close="emit('close')">
        <form id="form-marca" class="space-y-4" @submit.prevent="guardar">
            <AdminField label="Nombre" for="marca-nombre" :error="form.errors.nombre" required>
                <input id="marca-nombre" v-model="form.nombre" type="text" class="input-admin" maxlength="100" required />
            </AdminField>
            <AdminField label="Estado" for="marca-estado" :error="form.errors.estado">
                <select id="marca-estado" v-model="form.estado" class="input-admin">
                    <option v-for="e in estados" :key="e.value" :value="e.value">{{ e.label }}</option>
                </select>
            </AdminField>
            <AdminImageUploader v-model="form.logo" label="Logo" :current-url="logoActual" :error="form.errors.logo" removable @remove="form.quitar_logo = true" />
        </form>
        <template #footer>
            <button type="button" class="btn-admin btn-admin-secondary" @click="emit('close')">Cancelar</button>
            <button type="submit" form="form-marca" class="btn-admin btn-admin-primary" :disabled="form.processing">{{ form.processing ? 'Guardando…' : 'Guardar' }}</button>
        </template>
    </AdminModal>
</template>
