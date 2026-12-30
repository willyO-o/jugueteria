<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Categorías en árbol. `ruta` es el camino de ids desde la raíz («/3/8/»): una rama completa se filtra con
 * `ruta like '/3/%'`, que usa el índice y no necesita consultas recursivas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categoria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('categoria_padre_id')->nullable()->constrained('categoria')->restrictOnDelete();
            $table->string('nombre', 100);
            $table->string('slug', 140)->unique();
            $table->string('descripcion', 300)->nullable();
            $table->string('imagen')->nullable();
            $table->unsignedTinyInteger('nivel')->default(0); // 0 = raíz
            $table->string('ruta')->default('/')->index();
            $table->unsignedInteger('orden')->default(0);
            $table->string('estado', 20)->default('ACTIVO'); // ACTIVO | INACTIVO
            $table->timestamps();

            $table->index(['categoria_padre_id', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categoria');
    }
};
