<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Datos de la plataforma (fila única — singleton): identidad de marca, contacto y SEO. Los ajustes propios del
 * negocio se agregan en migraciones nuevas cuando se definan. Ver skill `convenciones-base-datos`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empresa', function (Blueprint $table) {
            $table->id();

            // ---------- Identidad de marca ----------
            $table->string('nombre_comercial')->default('Mariplace');
            $table->string('eslogan')->nullable();
            $table->string('logo')->nullable();
            $table->string('logo_oscuro')->nullable();
            $table->string('favicon')->nullable();

            // ---------- Regional ----------
            $table->string('moneda', 3)->default('BOB');
            $table->string('idioma', 5)->default('es-BO');
            $table->string('zona_horaria')->default('America/La_Paz');

            // ---------- Contacto público ----------
            $table->string('correo_contacto')->nullable();
            $table->string('telefono')->nullable();
            $table->string('whatsapp')->nullable();
            $table->string('horario_atencion')->nullable();
            $table->json('redes_sociales')->nullable();

            // ---------- Entidad legal ----------
            $table->string('razon_social')->nullable();
            $table->string('nit')->nullable();
            $table->string('domicilio_fiscal')->nullable();
            $table->string('ciudad_fiscal')->nullable();
            $table->string('departamento_fiscal')->nullable();

            // ---------- SEO ----------
            $table->string('meta_titulo')->nullable();
            $table->string('meta_descripcion')->nullable();
            $table->string('imagen_og')->nullable();
            $table->string('verificacion_google')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empresa');
    }
};
