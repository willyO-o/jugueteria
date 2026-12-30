<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Personal del panel administrativo (guard `admin`). Va APARTE de `users` (las cuentas de la
 * tienda): un cliente nunca queda a un error de permisos de entrar al panel, y las dos tablas
 * evolucionan por separado. Los roles y permisos (spatie) cuelgan de esta tabla con
 * `guard_name = 'admin'`; los clientes no llevan roles.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('administrador', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150);
            $table->string('email', 150)->unique();
            $table->string('password');
            $table->string('telefono', 30)->nullable();
            $table->string('estado', 10)->default('ACTIVO'); // ACTIVO | INACTIVO
            $table->timestamp('ultimo_acceso_en')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();

            $table->index('estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('administrador');
    }
};
