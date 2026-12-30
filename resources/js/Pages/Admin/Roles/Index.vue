<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminPageHeader from '@/Components/Admin/common/AdminPageHeader.vue';
import AdminCard from '@/Components/Admin/common/AdminCard.vue';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';
import AdminBadge from '@/Components/Admin/Feedback/AdminBadge.vue';
import AdminModal from '@/Components/Admin/Feedback/AdminModal.vue';

/**
 * Sistema › Accesos › Roles y permisos. Los roles base (se siembran solos) no se eliminan ni se renombran pero sus
 * permisos sí se ajustan; los creados a mano se eliminan si nadie los tiene. El súper administrador tiene todo y
 * no se edita. Un usuario puede tener varios roles (Usuarios del panel). Todo lo valida el servidor.
 */
defineProps({
    roles: { type: Array, required: true },
    totalPermisos: { type: Number, required: true },
    puedeGestionar: { type: Boolean, default: false },
});

const rolPorEliminar = ref(null);
const eliminando = ref(false);

function eliminar() {
    if (!rolPorEliminar.value) return;

    eliminando.value = true;
    router.delete(route('admin.roles.destroy', rolPorEliminar.value.id), {
        preserveScroll: true,
        onFinish: () => {
            eliminando.value = false;
            rolPorEliminar.value = null;
        },
    });
}

function porcentaje(rol, total) {
    return total > 0 ? Math.round((rol.cantidadPermisos / total) * 100) : 0;
}
</script>

<template>
    <Head title="Roles y permisos" />

    <AdminPageHeader
        title="Roles y permisos"
        subtitle="Qué puede ver y hacer cada rol del panel. Un usuario puede tener varios roles: sus permisos se suman."
        :breadcrumbs="[{ label: 'Sistema' }, { label: 'Accesos' }, { label: 'Roles y permisos' }]"
    >
        <template v-if="puedeGestionar" #actions>
            <Link :href="route('admin.roles.create')" class="btn-admin btn-admin-primary">
                <AdminFontIcon name="plus" :size="14" />
                Nuevo rol
            </Link>
        </template>
    </AdminPageHeader>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        <AdminCard v-for="rol in roles" :key="rol.id">
            <div class="flex h-full flex-col gap-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="truncate text-[15px] font-semibold text-admin-text">{{ rol.nombre }}</h2>
                        <div class="mt-1 flex flex-wrap gap-1.5">
                            <AdminBadge v-if="rol.esSuper" tone="primary" :dot="false">Acceso total</AdminBadge>
                            <AdminBadge v-else-if="rol.esBase" tone="info" :dot="false">Rol base</AdminBadge>
                            <AdminBadge v-else tone="neutral" :dot="false">Personalizado</AdminBadge>
                        </div>
                    </div>
                    <AdminFontIcon name="shield" :size="20" class="shrink-0 text-admin-text-muted" />
                </div>

                <p class="flex-1 text-[13px] text-admin-text-secondary">
                    {{ rol.descripcion || 'Sin descripción.' }}
                </p>

                <div>
                    <div class="flex items-baseline justify-between text-xs text-admin-text-muted">
                        <span>{{ rol.cantidadPermisos }} de {{ totalPermisos }} permisos</span>
                        <span>{{ rol.cantidadUsuarios }} {{ rol.cantidadUsuarios === 1 ? 'usuario' : 'usuarios' }}</span>
                    </div>
                    <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-admin-surface-alt">
                        <div class="h-full rounded-full bg-admin-primary" :style="{ width: `${Math.max(2, porcentaje(rol, totalPermisos))}%` }" />
                    </div>
                </div>

                <div class="flex flex-wrap gap-2 border-t border-admin-border pt-3">
                    <Link :href="route('admin.roles.edit', rol.id)" class="btn-admin btn-admin-secondary">
                        <AdminFontIcon :name="rol.editable && puedeGestionar ? 'pencil' : 'eye'" :size="14" />
                        {{ rol.editable && puedeGestionar ? 'Editar permisos' : 'Ver permisos' }}
                    </Link>
                    <button
                        v-if="puedeGestionar && rol.eliminable"
                        type="button"
                        class="btn-admin btn-admin-ghost text-admin-danger"
                        @click="rolPorEliminar = rol"
                    >
                        <AdminFontIcon name="trash" :size="14" />
                        Eliminar
                    </button>
                </div>
            </div>
        </AdminCard>
    </div>

    <AdminModal :open="rolPorEliminar !== null" :title="`Eliminar el rol «${rolPorEliminar?.nombre ?? ''}»`" @close="rolPorEliminar = null">
        <p class="text-[13px] text-admin-text-secondary">
            El rol desaparece y sus permisos dejan de estar disponibles para asignar. Nadie lo tiene asignado, así que
            ningún usuario pierde acceso.
        </p>
        <template #footer>
            <button type="button" class="btn-admin btn-admin-secondary" @click="rolPorEliminar = null">Cancelar</button>
            <button type="button" class="btn-admin btn-admin-danger" :disabled="eliminando" @click="eliminar">
                {{ eliminando ? 'Eliminando…' : 'Eliminar rol' }}
            </button>
        </template>
    </AdminModal>
</template>
