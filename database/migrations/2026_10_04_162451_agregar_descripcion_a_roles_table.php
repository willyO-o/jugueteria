<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Roles dinámicos del panel: además de los base (que siembra `RolesYPermisosSeeder`), se crean y editan en
 * Sistema › Accesos › Roles y permisos. `descripcion` explica para qué sirve cada uno al asignarlo a un usuario.
 * La tabla es de spatie/laravel-permission (exenta de la convención de nombres); la columna nueva va en español.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table(config('permission.table_names.roles', 'roles'), function (Blueprint $table) {
            $table->string('descripcion', 255)->nullable()->after('guard_name');
        });
    }

    public function down(): void
    {
        Schema::table(config('permission.table_names.roles', 'roles'), function (Blueprint $table) {
            $table->dropColumn('descripcion');
        });
    }
};
