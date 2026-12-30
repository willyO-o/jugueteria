<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AdminModal from '@/Components/Admin/Feedback/AdminModal.vue';
import AdminField from '@/Components/Admin/Forms/AdminField.vue';

/**
 * Formulario del personal del panel — el MISMO para crear y editar, dentro de un modal.
 * En edición la contraseña es opcional: vacía = se conserva la actual. Un usuario puede tener
 * VARIOS roles (al menos uno): sus permisos son la suma de todos. Sólo un súper administrador
 * puede dar o quitar el rol súper (el servidor lo vuelve a exigir).
 */
const props = defineProps({
    open: { type: Boolean, default: false },
    // null = alta. Objeto = edición (AdministradorResource).
    administrador: { type: Object, default: null },
    // [{ value, label, descripcion }] — roles dinámicos (base + creados en Roles y permisos).
    roles: { type: Array, required: true },
    estados: { type: Array, required: true },
    puedeAsignarSuper: { type: Boolean, default: false },
    rolSuper: { type: String, default: 'Super administrador' },
});

const emit = defineEmits(['close']);

const esEdicion = computed(() => props.administrador !== null);

const form = useForm({
    nombre: '',
    email: '',
    telefono: '',
    roles: [],
    estado: 'ACTIVO',
    password: '',
    password_confirmation: '',
});

watch(
    () => [props.open, props.administrador?.id],
    ([abierto]) => {
        if (!abierto) return;

        const a = props.administrador;

        form.defaults({
            nombre: a?.nombre ?? '',
            email: a?.email ?? '',
            telefono: a?.telefono ?? '',
            roles: a?.roles?.length ? [...a.roles] : [],
            estado: a?.estado ?? 'ACTIVO',
            password: '',
            password_confirmation: '',
        });
        form.reset();
        form.clearErrors();
    },
    { immediate: true },
);

const idFormulario = 'formulario-administrador';

// El rol súper sólo lo da o lo quita otro súper administrador: para el resto queda fijo (marcado o no).
function rolBloqueado(rol) {
    return rol.value === props.rolSuper && !props.puedeAsignarSuper;
}

const errorRoles = computed(() => form.errors.roles ?? Object.entries(form.errors).find(([campo]) => campo.startsWith('roles.'))?.[1] ?? null);

function enviar() {
    const opciones = {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    };

    if (esEdicion.value) {
        form.put(route('admin.administradores.update', props.administrador.id), opciones);
        return;
    }

    form.post(route('admin.administradores.store'), opciones);
}
</script>

<template>
    <AdminModal :open="open" :title="esEdicion ? 'Editar usuario del panel' : 'Nuevo usuario del panel'" @close="emit('close')">
        <form :id="idFormulario" class="space-y-4" @submit.prevent="enviar">
            <AdminField label="Nombre" for="administrador-nombre" required :error="form.errors.nombre">
                <input id="administrador-nombre" v-model="form.nombre" type="text" class="input-admin" maxlength="150" required />
            </AdminField>

            <div class="row gap-y-4">
                <div class="col-12 col-md-7">
                    <AdminField label="Correo" for="administrador-email" required :error="form.errors.email">
                        <input
                            id="administrador-email"
                            v-model="form.email"
                            type="email"
                            class="input-admin"
                            autocomplete="off"
                            maxlength="150"
                            required
                        />
                    </AdminField>
                </div>
                <div class="col-12 col-md-5">
                    <AdminField label="Teléfono" for="administrador-telefono" :error="form.errors.telefono">
                        <input id="administrador-telefono" v-model="form.telefono" type="tel" class="input-admin" maxlength="30" />
                    </AdminField>
                </div>
            </div>

            <AdminField
                label="Roles"
                for="administrador-rol-0"
                required
                :error="errorRoles"
                hint="Puede tener varios: sus permisos se suman. Los roles se definen en Accesos › Roles y permisos."
            >
                <div class="grid gap-2 sm:grid-cols-2">
                    <label
                        v-for="(rol, indice) in roles"
                        :key="rol.value"
                        :for="`administrador-rol-${indice}`"
                        class="flex cursor-pointer items-start gap-2 rounded-admin border border-admin-border px-3 py-2 text-[13px] has-[:checked]:border-admin-primary has-[:checked]:bg-admin-primary-soft"
                        :class="{ 'cursor-not-allowed opacity-60': rolBloqueado(rol) }"
                        :title="rolBloqueado(rol) ? 'Sólo un súper administrador puede dar o quitar este rol' : undefined"
                    >
                        <input
                            :id="`administrador-rol-${indice}`"
                            v-model="form.roles"
                            type="checkbox"
                            :value="rol.value"
                            :disabled="rolBloqueado(rol)"
                            class="mt-0.5 rounded border-admin-border"
                        />
                        <span class="min-w-0">
                            <span class="block font-medium text-admin-text">{{ rol.label }}</span>
                            <span v-if="rol.descripcion" class="block text-xs text-admin-text-muted">{{ rol.descripcion }}</span>
                        </span>
                    </label>
                </div>
            </AdminField>

            <div class="row gap-y-4">
                <div class="col-12 col-md-5">
                    <AdminField label="Estado" for="administrador-estado" :error="form.errors.estado">
                        <select id="administrador-estado" v-model="form.estado" class="input-admin">
                            <option v-for="estado in estados" :key="estado.value" :value="estado.value">{{ estado.label }}</option>
                        </select>
                    </AdminField>
                </div>
            </div>

            <div class="row gap-y-4">
                <div class="col-12 col-md-6">
                    <AdminField
                        :label="esEdicion ? 'Nueva contraseña' : 'Contraseña'"
                        for="administrador-password"
                        :required="!esEdicion"
                        :error="form.errors.password"
                    >
                        <input
                            id="administrador-password"
                            v-model="form.password"
                            type="password"
                            class="input-admin"
                            autocomplete="new-password"
                            :required="!esEdicion"
                        />
                        <template #hint>{{ esEdicion ? 'Déjala vacía para conservar la actual.' : 'Mínimo 8 caracteres.' }}</template>
                    </AdminField>
                </div>
                <div class="col-12 col-md-6">
                    <AdminField label="Repite la contraseña" for="administrador-password-confirmation">
                        <input
                            id="administrador-password-confirmation"
                            v-model="form.password_confirmation"
                            type="password"
                            class="input-admin"
                            autocomplete="new-password"
                        />
                    </AdminField>
                </div>
            </div>
        </form>

        <template #footer>
            <button type="button" class="btn-admin btn-admin-secondary" @click="emit('close')">Cancelar</button>
            <button type="submit" :form="idFormulario" class="btn-admin btn-admin-primary" :disabled="form.processing">
                {{ esEdicion ? 'Guardar cambios' : 'Crear usuario' }}
            </button>
        </template>
    </AdminModal>
</template>
