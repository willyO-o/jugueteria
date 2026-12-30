<?php

namespace App\Domain\Acceso\Support;

use App\Http\Middleware\AutorizarPermisoAdmin;

/**
 * Catálogo único de PERMISOS del panel (guard `admin`) y de los ROLES BASE que se siembran. Los slugs son los
 * mismos que usa `resources/js/Components/Admin/Navigation/adminNavigation.js` (y `usePermisos()`) para mostrar u
 * ocultar secciones y botones: `{modulo}.ver` para entrar y mirar, `{modulo}.gestionar` para crear, editar,
 * activar y eliminar, más los permisos especiales de {@see self::permisosEspeciales()}.
 *
 * Los permisos son fijos (los define el código); los ROLES son dinámicos: además de los base, se crean y
 * editan en Sistema › Accesos › Roles y permisos. {@see self::roles()} sólo es la asignación SUGERIDA de cada
 * rol base (la que siembra `RolesYPermisosSeeder` y la que restaura «Restablecer sugeridos»).
 *
 * Se aplican en servidor con {@see AutorizarPermisoAdmin}, declarado en cada controlador del panel con
 * `#[Middleware('permiso:{modulo}')]`. Para añadir un módulo: sumarlo a {@see self::MODULOS} y a
 * {@see self::modulos()}, declararlo en su controlador y volver a correr `RolesYPermisosSeeder`.
 */
final class CatalogoPermisos
{
    public const ROL_SUPER = 'Super administrador';

    public const ROL_ADMINISTRADOR = 'Administrador';

    public const ROL_VENDEDOR = 'Vendedor';

    public const ROL_ALMACEN = 'Encargado de almacén';

    public const ROL_CATALOGO = 'Editor de catálogo';

    /**
     * Módulos con `ver` + `gestionar`.
     *
     * @var list<string>
     */
    public const MODULOS = [
        'pedidos', 'ventas', 'clientes',
        'productos', 'categorias', 'marcas',
        'inventario', 'compras', 'proveedores',
        'configuracion', 'usuarios', 'roles',
    ];

    /**
     * Módulos de sólo lectura (no tienen `gestionar`).
     *
     * @var list<string>
     */
    public const MODULOS_SOLO_VER = ['dashboard'];

    /**
     * Áreas del panel, en el orden en que la pantalla «Roles y permisos» agrupa los módulos (las mismas
     * secciones del sidebar, `adminNavigation.js`).
     *
     * @var list<string>
     */
    public const AREAS = ['General', 'Ventas', 'Catálogo', 'Almacén', 'Sistema'];

    /**
     * Cada módulo del catálogo con su nombre en español y su área. `pronto` = todavía no tiene pantalla real
     * (su permiso existe para que el menú «Pronto» ya sepa a quién mostrárselo). `NavegacionAdminTest`/el test
     * del catálogo exigen que todo módulo de {@see self::MODULOS} y {@see self::MODULOS_SOLO_VER} esté aquí.
     *
     * @return array<string, array{etiqueta: string, area: string, pronto?: bool}>
     */
    public static function modulos(): array
    {
        return [
            'dashboard' => ['etiqueta' => 'Dashboard', 'area' => 'General'],

            'pedidos' => ['etiqueta' => 'Pedidos', 'area' => 'Ventas'],
            'ventas' => ['etiqueta' => 'Ventas', 'area' => 'Ventas'],
            'clientes' => ['etiqueta' => 'Clientes', 'area' => 'Ventas'],

            'productos' => ['etiqueta' => 'Productos', 'area' => 'Catálogo'],
            'categorias' => ['etiqueta' => 'Categorías', 'area' => 'Catálogo'],
            'marcas' => ['etiqueta' => 'Marcas', 'area' => 'Catálogo'],

            'inventario' => ['etiqueta' => 'Inventario', 'area' => 'Almacén'],
            'compras' => ['etiqueta' => 'Compras', 'area' => 'Almacén'],
            'proveedores' => ['etiqueta' => 'Proveedores', 'area' => 'Almacén'],

            'configuracion' => ['etiqueta' => 'Configuración', 'area' => 'Sistema'],
            'usuarios' => ['etiqueta' => 'Usuarios del panel', 'area' => 'Sistema'],
            'roles' => ['etiqueta' => 'Roles y permisos', 'area' => 'Sistema'],
        ];
    }

    /**
     * Permisos de acción concreta (fuera de `ver`/`gestionar`), con el módulo bajo el que se muestran.
     *
     * @return array<string, array{modulo: string, etiqueta: string}>
     */
    public static function permisosEspeciales(): array
    {
        return [
            'pedidos.cobrar' => ['modulo' => 'pedidos', 'etiqueta' => 'Registrar pagos'],
            'pedidos.cancelar' => ['modulo' => 'pedidos', 'etiqueta' => 'Cancelar pedidos y anular pagos'],
            'ventas.descuento' => ['modulo' => 'ventas', 'etiqueta' => 'Dar descuentos'],
            'productos.costos' => ['modulo' => 'productos', 'etiqueta' => 'Ver costos y ganancias'],
            'compras.anular' => ['modulo' => 'compras', 'etiqueta' => 'Anular compras'],
        ];
    }

    /**
     * Para qué sirve cada rol base (se guarda en `roles.descripcion` al sembrarlo).
     *
     * @return array<string, string>
     */
    public static function descripcionesDeRoles(): array
    {
        return [
            self::ROL_SUPER => 'Acceso total al panel, incluidos los usuarios y los roles. No se puede modificar.',
            self::ROL_ADMINISTRADOR => 'Todo el panel salvo administrar al personal y los roles.',
            self::ROL_VENDEDOR => 'Atiende pedidos, registra ventas y cobra. No ve costos, no da descuentos ni cancela.',
            self::ROL_ALMACEN => 'Compras, proveedores e inventario. No entra a ventas ni pedidos.',
            self::ROL_CATALOGO => 'Carga productos, categorías y marcas. No ve costos.',
        ];
    }

    /**
     * Matriz de la pantalla «Roles y permisos»: las áreas con sus módulos y, por módulo, sus permisos (`Ver`,
     * `Gestionar` y los especiales). Lista de listas, sin claves enteras (ver `.ai/rules/resources.md`).
     *
     * @return list<array{area: string, modulos: list<array{clave: string, etiqueta: string, pronto: bool,
     *     permisos: list<array{nombre: string, etiqueta: string, tipo: string}>}>}>
     */
    public static function matriz(): array
    {
        $especiales = self::permisosEspeciales();
        $areas = array_fill_keys(self::AREAS, []);

        foreach (self::modulos() as $clave => $modulo) {
            $permisos = [['nombre' => "{$clave}.ver", 'etiqueta' => 'Ver', 'tipo' => 'ver']];

            if (! in_array($clave, self::MODULOS_SOLO_VER, true)) {
                $permisos[] = ['nombre' => "{$clave}.gestionar", 'etiqueta' => 'Gestionar', 'tipo' => 'gestionar'];
            }

            foreach ($especiales as $nombre => $especial) {
                if ($especial['modulo'] === $clave) {
                    $permisos[] = ['nombre' => $nombre, 'etiqueta' => $especial['etiqueta'], 'tipo' => 'especial'];
                }
            }

            $areas[$modulo['area']][] = [
                'clave' => $clave,
                'etiqueta' => $modulo['etiqueta'],
                'pronto' => (bool) ($modulo['pronto'] ?? false),
                'permisos' => $permisos,
            ];
        }

        return array_values(array_map(
            fn (string $area, array $modulos) => ['area' => $area, 'modulos' => $modulos],
            array_keys($areas),
            array_values($areas),
        ));
    }

    /** Un rol base del catálogo: se siembra solo, no se elimina ni se renombra. */
    public static function esRolBase(string $nombre): bool
    {
        return array_key_exists($nombre, self::roles());
    }

    /** @return list<string> todos los permisos, `modulo.accion`. */
    public static function permisos(): array
    {
        $permisos = [];

        foreach (self::MODULOS_SOLO_VER as $modulo) {
            $permisos[] = "{$modulo}.ver";
        }

        foreach (self::MODULOS as $modulo) {
            $permisos[] = "{$modulo}.ver";
            $permisos[] = "{$modulo}.gestionar";
        }

        return [...$permisos, ...array_keys(self::permisosEspeciales())];
    }

    /**
     * Permisos de cada rol. El super administrador no necesita lista: pasa por `Gate::before`.
     *
     * @return array<string, list<string>>
     */
    public static function roles(): array
    {
        $todos = self::permisos();

        return [
            self::ROL_SUPER => $todos,
            // Todo, salvo administrar al personal y los roles: eso es del super administrador.
            self::ROL_ADMINISTRADOR => array_values(array_diff($todos, ['usuarios.gestionar', 'roles.gestionar'])),
            self::ROL_VENDEDOR => [
                'dashboard.ver', 'pedidos.ver', 'pedidos.gestionar', 'pedidos.cobrar', 'ventas.ver', 'ventas.gestionar',
                'clientes.ver', 'clientes.gestionar', 'productos.ver', 'inventario.ver',
            ],
            self::ROL_ALMACEN => [
                'dashboard.ver', 'productos.ver', 'productos.costos', 'inventario.ver', 'inventario.gestionar',
                'compras.ver', 'compras.gestionar', 'proveedores.ver', 'proveedores.gestionar',
            ],
            self::ROL_CATALOGO => [
                'dashboard.ver', 'productos.ver', 'productos.gestionar', 'categorias.ver', 'categorias.gestionar',
                'marcas.ver', 'marcas.gestionar', 'inventario.ver',
            ],
        ];
    }

    /** @return list<string> */
    public static function nombresDeRoles(): array
    {
        return array_keys(self::roles());
    }
}
