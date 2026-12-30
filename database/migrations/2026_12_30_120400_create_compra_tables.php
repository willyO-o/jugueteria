<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Último número usado de cada serie de documentos (compra, pedido).
        Schema::create('numeracion', function (Blueprint $table) {
            $table->string('serie', 20)->primary();
            $table->unsignedBigInteger('ultimo')->default(0);
            $table->timestamps();
        });

        Schema::create('proveedor', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150)->unique();
            $table->string('contacto', 120)->nullable();
            $table->string('telefono', 30)->nullable();
            $table->string('correo', 150)->nullable();
            $table->string('nit', 30)->nullable();
            $table->string('direccion', 200)->nullable();
            $table->string('nota', 500)->nullable();
            $table->string('estado', 20)->default('ACTIVO'); // ACTIVO | INACTIVO
            $table->timestamps();
        });

        Schema::create('compra', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 20)->unique();
            $table->foreignId('proveedor_id')->constrained('proveedor')->restrictOnDelete();
            $table->foreignId('administrador_id')->nullable()->constrained('administrador')->nullOnDelete();
            $table->date('fecha');
            $table->string('numero_documento', 60)->nullable(); // factura o nota del proveedor
            $table->string('estado', 20)->default('BORRADOR'); // BORRADOR | RECIBIDA | ANULADA
            $table->decimal('total', 12, 2)->default(0);
            $table->string('nota', 500)->nullable();
            $table->timestamp('recibida_en')->nullable();
            $table->timestamp('anulada_en')->nullable();
            $table->timestamps();

            $table->index(['estado', 'fecha']);
            $table->index('fecha');
        });

        Schema::create('compra_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('compra_id')->constrained('compra')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('producto')->restrictOnDelete();
            $table->unsignedInteger('cantidad');
            $table->decimal('costo_unitario', 10, 2);
            $table->decimal('subtotal', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compra_item');
        Schema::dropIfExists('compra');
        Schema::dropIfExists('proveedor');
        Schema::dropIfExists('numeracion');
    }
};
