<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('producto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('categoria_id')->constrained('categoria')->restrictOnDelete();
            $table->foreignId('marca_id')->nullable()->constrained('marca')->restrictOnDelete();
            $table->string('nombre', 160);
            $table->string('slug', 200)->unique();
            $table->string('codigo', 40)->unique();
            $table->string('codigo_barras', 60)->nullable()->unique();
            $table->text('descripcion')->nullable();

            $table->decimal('precio', 10, 2);
            $table->decimal('precio_oferta', 10, 2)->nullable();
            // El que se cobra: la oferta si existe, si no el precio. Lo calcula el modelo al guardar; existe para
            // filtrar y ordenar por precio con índice.
            $table->decimal('precio_venta', 10, 2);
            $table->decimal('costo', 10, 2)->default(0); // promedio ponderado, lo actualizan las compras

            // Sólo lo cambia `LibroDeInventario`.
            $table->integer('stock')->default(0);
            $table->unsignedInteger('stock_minimo')->default(0);

            $table->unsignedTinyInteger('edad_desde')->nullable(); // años
            $table->unsignedTinyInteger('edad_hasta')->nullable(); // años
            $table->boolean('destacado')->default(false);
            $table->string('estado', 20)->default('BORRADOR'); // BORRADOR | PUBLICADO | ARCHIVADO
            $table->timestamp('publicado_en')->nullable();
            $table->timestamps();

            $table->index(['estado', 'publicado_en']);
            $table->index(['estado', 'precio_venta']);
            $table->index(['estado', 'destacado']);
            $table->index('nombre');
        });

        Schema::create('producto_imagen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('producto')->cascadeOnDelete();
            $table->string('imagen');
            $table->unsignedInteger('orden')->default(0); // 0 = portada
            $table->timestamps();

            $table->index(['producto_id', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('producto_imagen');
        Schema::dropIfExists('producto');
    }
};
