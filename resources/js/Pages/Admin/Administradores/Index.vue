<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { watchDebounced } from '@/Composables/useDebounce.js';
import { usePermisos } from '@/Composables/usePermisos.js';
import AdminPageHeader from '@/Components/Admin/common/AdminPageHeader.vue';
import AdminCard from '@/Components/Admin/common/AdminCard.vue';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';
import AdminTable from '@/Components/Admin/DataTable/AdminTable.vue';
import AdminPagination from '@/Components/Admin/DataTable/AdminPagination.vue';
import AdminBadge from '@/Components/Admin/Feedback/AdminBadge.vue';
import AdminEmptyState from '@/Components/Admin/Feedback/AdminEmptyState.vue';
import AdministradorFormModal from '@/Components/Admin/Forms/AdministradorFormModal.vue';

/**
 * Personal del panel (Sistema › Usuarios del panel). Aparte de las cuentas públicas.
 * No se elimina a nadie: se inactiva (pierde el acceso y conserva su historial). Un usuario puede tener varios
 * roles (sus permisos se suman); los roles se definen en Accesos › Roles y permisos.
 */
const props = defineProps({
    administradores: { type: Array, required: true },
    meta: { type: Object, required: true },
    resumen: { type: Object, required: true },
    filtros: { type: Object, required: true },
    filterOptions: { type: Object, required: true },
    puedeAsignarSuper: { type: Boolean, default: false },
    rolSuper: { type: String, default: 'Super administrador' },
});

const { puedeGestionar } = usePermisos();

const buscar = ref(props.filtros.buscar ?? '');
const estado = ref(props.filtros.estado ?? '');
const rol = ref(props.filtros.rol ?? '');

function visitar(extra = {}) {
    router.get(route('admin.administradores.index'), {
        buscar: buscar.value || undefined,
        estado: estado.value || undefined,
        rol: rol.value || undefined,
        ...extra,
    }, { preserveState: true, preserveScroll: true, replace: true });
}

watchDebounced(buscar, () => visitar(), 350);
watch([estado, rol], () => visitar());

const hayFiltros = computed(() => Boolean(buscar.value || estado.value || rol.value));

function limpiarFiltros() {
    buscar.value = '';
    estado.value = '';
    rol.value = '';
}

const modalAbierto = ref(false);
const enEdicion = ref(null);

function abrirAlta() {
    enEdicion.value = null;
    modalAbierto.value = true;
}

function abrirEdicion(administrador) {
    enEdicion.value = administrador;
    modalAbierto.value = true;
}

function alternarEstado(administrador) {
    router.put(route('admin.administradores.toggle', administrador.id), {}, { preserveScroll: true });
}

const subtitulo = computed(() => {
    const { total, activos } = props.resumen;
    if (total === 0) return 'Todavía no hay usuarios';

    return `${total} usuario${total === 1 ? '' : 's'} · ${activos} activo${activos === 1 ? '' : 's'}`;
});

const columnas = [
    { key: 'nombre', label: 'Usuario' },
    { key: 'rol', label: 'Roles' },
    { key: 'ultimoAcceso', label: 'Último acceso' },
    { key: 'estado', label: 'Estado' },
    { key: 'acciones', label: '', align: 'right' },
];
</script>

<template>
    <Head title="Usuarios del panel" />

    <AdminPageHeader
        title="Usuarios del panel"
        :subtitle="subtitulo"
        :breadcrumbs="[{ label: 'Sistema' }, { label: 'Accesos' }, { label: 'Usuarios del panel' }]"
    >
        <template v-if="puedeGestionar('usuarios')" #actions>
            <button type="button" class="btn-admin btn-admin-primary" @click="abrirAlta()">
                <AdminFontIcon name="plus" :size="14" />
                Nuevo usuario
            </button>
        </template>
    </AdminPageHeader>

    <AdminCard flush>
        <div class="flex flex-col gap-3 border-b border-admin-border px-5 py-4 sm:flex-row sm:flex-wrap sm:items-end">
            <div>
                <label for="administradores-buscar" class="label-admin">Buscar</label>
                <div class="relative">
                    <AdminFontIcon
                        name="search"
                        :size="15"
                        class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-admin-text-muted"
                    />
                    <input
                        id="administradores-buscar"
                        v-model="buscar"
                        type="search"
                        class="input-admin w-full pl-8 sm:w-64"
                        placeholder="Nombre o correo…"
                    />
                </div>
            </div>
            <div class="min-w-[10rem]">
                <label for="administradores-rol" class="label-admin">Rol</label>
                <select id="administradores-rol" v-model="rol" class="input-admin">
                    <option value="">Todos</option>
                    <option v-for="opcion in filterOptions.roles" :key="opcion.value" :value="opcion.value">{{ opcion.label }}</option>
                </select>
            </div>
            <div class="min-w-[9rem]">
                <label for="administradores-estado" class="label-admin">Estado</label>
                <select id="administradores-estado" v-model="estado" class="input-admin">
                    <option value="">Todos</option>
                    <option v-for="opcion in filterOptions.estados" :key="opcion.value" :value="opcion.value">{{ opcion.label }}</option>
                </select>
            </div>
            <button v-if="hayFiltros" type="button" class="btn-admin btn-admin-ghost" @click="limpiarFiltros">
                <AdminFontIcon name="x" :size="14" />
                Limpiar
            </button>
        </div>

        <AdminTable v-if="administradores.length" :columns="columnas" :rows="administradores">
            <template #cell-nombre="{ row }">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-admin-primary-soft text-xs font-semibold text-admin-primary-dark">
                        {{ row.iniciales }}
                    </span>
                    <div class="min-w-0">
                        <p class="font-medium text-admin-text">
                            {{ row.nombre }}
                            <AdminBadge v-if="row.esYo" tone="primary" :dot="false" class="ml-1">Tú</AdminBadge>
                        </p>
                        <p class="truncate text-xs text-admin-text-muted">{{ row.email }}</p>
                    </div>
                </div>
            </template>

            <template #cell-rol="{ row }">
                <div class="flex flex-wrap gap-1">
                    <AdminBadge
                        v-for="nombre in row.roles"
                        :key="nombre"
                        :tone="nombre === rolSuper ? 'primary' : 'neutral'"
                        :dot="false"
                    >
                        {{ nombre }}
                    </AdminBadge>
                    <span v-if="!row.roles?.length" class="text-xs text-admin-text-muted">Sin rol</span>
                </div>
            </template>

            <template #cell-ultimoAcceso="{ row }">
                <span class="text-admin-text-secondary">{{ row.ultimoAcceso ?? 'Nunca' }}</span>
            </template>

            <template #cell-estado="{ row }">
                <AdminBadge :tone="row.activo ? 'success' : 'neutral'">{{ row.estadoLabel }}</AdminBadge>
            </template>

            <template #cell-acciones="{ row }">
                <div v-if="puedeGestionar('usuarios')" class="flex items-center justify-end gap-1">
                    <button
                        type="button"
                        class="mp-admin-icon-btn h-8 w-8 disabled:cursor-not-allowed disabled:opacity-40"
                        :disabled="row.esYo && row.activo"
                        :aria-label="row.activo ? `Inactivar a ${row.nombre}` : `Activar a ${row.nombre}`"
                        :title="row.esYo && row.activo ? 'No puedes inactivar tu propia cuenta' : (row.activo ? 'Inactivar' : 'Activar')"
                        @click="alternarEstado(row)"
                    >
                        <AdminFontIcon :name="row.activo ? 'moon' : 'sun'" :size="15" />
                    </button>
                    <button
                        type="button"
                        class="mp-admin-icon-btn h-8 w-8"
                        :aria-label="`Editar a ${row.nombre}`"
                        title="Editar"
                        @click="abrirEdicion(row)"
                    >
                        <AdminFontIcon name="pencil" :size="15" />
                    </button>
                </div>
            </template>
        </AdminTable>

        <AdminEmptyState
            v-else
            icon="users"
            :title="hayFiltros ? 'Ningún usuario coincide' : 'Todavía no hay usuarios'"
            :description="hayFiltros ? 'Prueba con otra búsqueda o quita los filtros.' : 'Crea al personal que entrará al panel.'"
        >
            <template #actions>
                <button v-if="hayFiltros" type="button" class="btn-admin btn-admin-secondary" @click="limpiarFiltros">Limpiar filtros</button>
                <button v-else-if="puedeGestionar('usuarios')" type="button" class="btn-admin btn-admin-primary" @click="abrirAlta()">
                    <AdminFontIcon name="plus" :size="14" />
                    Nuevo usuario
                </button>
            </template>
        </AdminEmptyState>

        <template #footer>
            <AdminPagination :meta="meta" @change="(pagina) => visitar({ page: pagina })" />
        </template>
    </AdminCard>

    <AdministradorFormModal
        :open="modalAbierto"
        :administrador="enEdicion"
        :roles="filterOptions.roles"
        :estados="filterOptions.estados"
        :puede-asignar-super="puedeAsignarSuper"
        :rol-super="rolSuper"
        @close="modalAbierto = false"
    />
</template>
