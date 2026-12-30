<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { usePermisos } from '@/Composables/usePermisos.js';
import AdminPageHeader from '@/Components/Admin/common/AdminPageHeader.vue';
import AdminCard from '@/Components/Admin/common/AdminCard.vue';
import AdminFontIcon from '@/Components/Admin/common/AdminFontIcon.vue';
import AdminField from '@/Components/Admin/Forms/AdminField.vue';
import AdminBadge from '@/Components/Admin/Feedback/AdminBadge.vue';

/**
 * Alta / edición de un rol con su matriz de permisos, agrupada por área del panel. Gestionar (o un permiso
 * especial) implica ver: marcarlo marca «Ver» y desmarcar «Ver» quita el resto del módulo — el servidor aplica
 * la misma regla (`GuardarRol::normalizar`). El súper administrador se muestra sólo para mirar.
 */
const props = defineProps({
    // null = alta; objeto = edición (RolResource con `permisos`).
    rol: { type: Object, default: null },
    matriz: { type: Array, required: true },
    // Permisos sugeridos de un rol base (para «Restablecer sugeridos»), o null.
    sugeridos: { type: Array, default: null },
});

const { puedeGestionar } = usePermisos();

const esEdicion = computed(() => props.rol !== null);
const soloLectura = computed(() => !puedeGestionar('roles') || (props.rol !== null && !props.rol.editable));

const form = useForm({
    nombre: props.rol?.nombre ?? '',
    descripcion: props.rol?.descripcion ?? '',
    permisos: [...(props.rol?.permisos ?? [])],
});

const marcados = computed(() => new Set(form.permisos));
const buscar = ref('');

function tiene(nombre) {
    return marcados.value.has(nombre);
}

function permisosDe(modulo) {
    return modulo.permisos.map((p) => p.nombre);
}

function poner(nombres, activo) {
    const conjunto = new Set(form.permisos);
    nombres.forEach((nombre) => (activo ? conjunto.add(nombre) : conjunto.delete(nombre)));
    form.permisos = [...conjunto];
}

function alternar(modulo, permiso) {
    if (soloLectura.value) return;

    const activar = !tiene(permiso.nombre);
    const ver = `${modulo.clave}.ver`;

    if (permiso.tipo === 'ver' && !activar) {
        // Sin «Ver» no tiene sentido gestionar ni lo especial: se quita todo el módulo.
        poner(permisosDe(modulo), false);
        return;
    }

    poner(activar && permiso.tipo !== 'ver' ? [permiso.nombre, ver] : [permiso.nombre], activar);
}

function estadoDe(modulos) {
    const nombres = modulos.flatMap(permisosDe);
    const cuantos = nombres.filter(tiene).length;

    return { cuantos, total: nombres.length, todos: cuantos === nombres.length && nombres.length > 0 };
}

function alternarArea(area) {
    if (soloLectura.value) return;
    poner(area.modulos.flatMap(permisosDe), !estadoDe(area.modulos).todos);
}

function alternarModulo(modulo) {
    if (soloLectura.value) return;
    poner(permisosDe(modulo), !estadoDe([modulo]).todos);
}

const todosLosModulos = computed(() => props.matriz.flatMap((area) => area.modulos));
const resumen = computed(() => estadoDe(todosLosModulos.value));

function marcarTodo(activo) {
    if (soloLectura.value) return;
    poner(todosLosModulos.value.flatMap(permisosDe), activo);
}

const areasVisibles = computed(() => {
    const termino = buscar.value.trim().toLowerCase();
    if (!termino) return props.matriz;

    return props.matriz
        .map((area) => ({
            ...area,
            modulos: area.modulos.filter((m) => m.etiqueta.toLowerCase().includes(termino) || area.area.toLowerCase().includes(termino)),
        }))
        .filter((area) => area.modulos.length > 0);
});

// Un rol base cuyos permisos ya no son los sugeridos (para avisar y ofrecer restablecerlos).
const difiereDeSugeridos = computed(() => {
    if (!props.sugeridos) return false;
    const sugeridos = new Set(props.sugeridos);

    return sugeridos.size !== marcados.value.size || [...sugeridos].some((p) => !marcados.value.has(p));
});

function restablecer() {
    router.post(route('admin.roles.restablecer', props.rol.id), {}, {
        preserveScroll: true,
        onSuccess: () => {
            form.permisos = [...props.sugeridos];
            form.defaults('permisos', [...props.sugeridos]);
        },
    });
}

function enviar() {
    if (soloLectura.value) return;

    if (esEdicion.value) {
        form.put(route('admin.roles.update', props.rol.id), { preserveScroll: true });
        return;
    }

    form.post(route('admin.roles.store'), { preserveScroll: true });
}

const titulo = computed(() => {
    if (!esEdicion.value) return 'Nuevo rol';

    return soloLectura.value ? `Permisos de «${props.rol.nombre}»` : `Editar «${props.rol.nombre}»`;
});
</script>

<template>
    <Head :title="titulo" />

    <AdminPageHeader
        :title="titulo"
        :subtitle="rol?.esSuper ? 'Acceso total al panel: no se puede modificar.' : 'Marca lo que este rol puede ver y hacer. Gestionar incluye ver.'"
        :breadcrumbs="[
            { label: 'Sistema' },
            { label: 'Accesos' },
            { label: 'Roles y permisos', href: route('admin.roles.index') },
            { label: esEdicion ? rol.nombre : 'Nuevo' },
        ]"
    >
        <template #actions>
            <Link :href="route('admin.roles.index')" class="btn-admin btn-admin-ghost">
                {{ soloLectura ? 'Volver' : 'Cancelar' }}
            </Link>
            <button v-if="!soloLectura" type="submit" form="formulario-rol" class="btn-admin btn-admin-primary" :disabled="form.processing">
                {{ form.processing ? 'Guardando…' : (esEdicion ? 'Guardar cambios' : 'Crear rol') }}
            </button>
        </template>
    </AdminPageHeader>

    <form id="formulario-rol" class="space-y-6" @submit.prevent="enviar">
        <AdminCard>
            <div class="row gap-y-4">
                <div class="col-12 col-md-5">
                    <AdminField
                        label="Nombre del rol"
                        for="rol-nombre"
                        required
                        :error="form.errors.nombre"
                        :hint="rol?.esBase ? 'Los roles base no se renombran: el sistema los reconoce por su nombre.' : null"
                    >
                        <input
                            id="rol-nombre"
                            v-model="form.nombre"
                            type="text"
                            class="input-admin"
                            maxlength="60"
                            placeholder="Ej.: Supervisor de tienda"
                            :disabled="soloLectura || rol?.esBase"
                            required
                        />
                    </AdminField>
                </div>
                <div class="col-12 col-md-7">
                    <AdminField label="Descripción" for="rol-descripcion" :error="form.errors.descripcion" hint="Se muestra al asignar el rol a un usuario.">
                        <input
                            id="rol-descripcion"
                            v-model="form.descripcion"
                            type="text"
                            class="input-admin"
                            maxlength="255"
                            placeholder="Para qué sirve este rol"
                            :disabled="soloLectura"
                        />
                    </AdminField>
                </div>
            </div>

            <div v-if="rol" class="mt-4 flex flex-wrap items-center gap-2 text-xs text-admin-text-muted">
                <AdminBadge v-if="rol.esSuper" tone="primary" :dot="false">Acceso total</AdminBadge>
                <AdminBadge v-else-if="rol.esBase" tone="info" :dot="false">Rol base</AdminBadge>
                <AdminBadge v-else tone="neutral" :dot="false">Personalizado</AdminBadge>
                <span>{{ rol.cantidadUsuarios }} {{ rol.cantidadUsuarios === 1 ? 'usuario tiene' : 'usuarios tienen' }} este rol.</span>
            </div>
        </AdminCard>

        <div
            v-if="sugeridos && !soloLectura && difiereDeSugeridos"
            class="flex flex-wrap items-center justify-between gap-3 rounded-admin-lg border border-admin-border bg-admin-surface px-4 py-3 text-[13px]"
        >
            <span class="text-admin-text-secondary">
                <AdminFontIcon name="alertTriangle" :size="14" class="mr-1 text-admin-warning" />
                Los permisos de este rol base son distintos de los sugeridos.
            </span>
            <button type="button" class="btn-admin btn-admin-secondary" @click="restablecer">
                <AdminFontIcon name="restore" :size="14" />
                Restablecer sugeridos
            </button>
        </div>

        <AdminCard flush>
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-admin-border px-5 py-4">
                <div>
                    <h2 class="text-[15px] font-semibold text-admin-text">Permisos</h2>
                    <p class="text-xs text-admin-text-muted">{{ resumen.cuantos }} de {{ resumen.total }} marcados</p>
                    <p v-if="form.errors.permisos" class="error-admin">{{ form.errors.permisos }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <div class="relative">
                        <AdminFontIcon name="search" :size="15" class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-admin-text-muted" />
                        <input v-model="buscar" type="search" class="input-admin w-56 pl-8" placeholder="Buscar módulo…" aria-label="Buscar módulo" />
                    </div>
                    <template v-if="!soloLectura">
                        <button type="button" class="btn-admin btn-admin-ghost" @click="marcarTodo(true)">Marcar todo</button>
                        <button type="button" class="btn-admin btn-admin-ghost" @click="marcarTodo(false)">Quitar todo</button>
                    </template>
                </div>
            </div>

            <section v-for="area in areasVisibles" :key="area.area" class="border-b border-admin-border last:border-b-0">
                <header class="flex items-center justify-between gap-3 bg-admin-surface-alt px-5 py-2.5">
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-admin-text-secondary">{{ area.area }}</h3>
                    <div class="flex items-center gap-3">
                        <span class="text-xs tabular-nums text-admin-text-muted">{{ estadoDe(area.modulos).cuantos }}/{{ estadoDe(area.modulos).total }}</span>
                        <button v-if="!soloLectura" type="button" class="text-xs font-medium text-admin-primary hover:underline" @click="alternarArea(area)">
                            {{ estadoDe(area.modulos).todos ? 'Quitar área' : 'Toda el área' }}
                        </button>
                    </div>
                </header>

                <div class="divide-y divide-admin-border">
                    <div v-for="modulo in area.modulos" :key="modulo.clave" class="mp-admin-rol-modulo">
                        <div class="min-w-0">
                            <button
                                type="button"
                                class="text-left text-[13px] font-medium text-admin-text disabled:cursor-default"
                                :disabled="soloLectura"
                                :title="soloLectura ? undefined : 'Marcar o quitar todo el módulo'"
                                @click="alternarModulo(modulo)"
                            >
                                {{ modulo.etiqueta }}
                            </button>
                            <AdminBadge v-if="modulo.pronto" tone="neutral" :dot="false" class="ml-2">Pronto</AdminBadge>
                        </div>
                        <div class="flex flex-wrap gap-x-5 gap-y-2">
                            <label
                                v-for="permiso in modulo.permisos"
                                :key="permiso.nombre"
                                class="mp-admin-rol-permiso"
                                :class="{ 'mp-admin-rol-permiso-especial': permiso.tipo === 'especial' }"
                            >
                                <input
                                    type="checkbox"
                                    class="rounded border-admin-border"
                                    :checked="tiene(permiso.nombre)"
                                    :disabled="soloLectura"
                                    @change="alternar(modulo, permiso)"
                                />
                                {{ permiso.etiqueta }}
                            </label>
                        </div>
                    </div>
                </div>
            </section>

            <p v-if="!areasVisibles.length" class="px-5 py-6 text-center text-[13px] text-admin-text-muted">Ningún módulo coincide.</p>
        </AdminCard>
    </form>
</template>
