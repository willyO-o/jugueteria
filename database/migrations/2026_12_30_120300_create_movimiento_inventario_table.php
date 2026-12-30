<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Libro de inventario: una fila inmutable por cada cambio de stock. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimiento_inventario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('producto')->restrictOnDelete();
            $table->foreignId('administrador_id')->nullable()->constrained('administrador')->nullOnDelete();
            // stock_inicial | compra | anulacion_compra | venta | anulacion_venta | ajuste_entrada | ajuste_salida
            $table->string('tipo', 30);
            $table->integer('cantidad'); // con signo: + entra, - sale
            $table->integer('stock_anterior');
            $table->integer('stock_nuevo');
            $table->decimal('costo_unitario', 10, 2)->nullable();
            $table->string('documento', 30)->nullable(); // número de la compra o del pedido que lo causó
            $table->string('nota', 255)->nullable();
            $table->timestamps();

            $table->index(['producto_id', 'id']);
            $table->index('created_at');
            $table->index('tipo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimiento_inventario');
    }
};
