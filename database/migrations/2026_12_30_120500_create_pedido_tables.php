<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pedidos y ventas son el mismo documento: una venta es un pedido confirmado (`vendido_en` con fecha, stock
 * descontado). Así la venta de mostrador y el pedido de la web se cobran y se reportan igual.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cliente', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150);
            $table->string('telefono', 20)->unique(); // sólo dígitos, sin el 591
            $table->string('correo', 150)->nullable();
            $table->string('nit', 30)->nullable();
            $table->string('ciudad', 80)->nullable();
            $table->string('direccion', 250)->nullable();
            $table->string('nota', 500)->nullable();
            $table->timestamps();

            $table->index('nombre');
        });

        Schema::create('pedido', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 20)->unique();
            $table->uuid('token')->unique(); // enlace público del pedido: no se puede adivinar
            $table->foreignId('cliente_id')->nullable()->constrained('cliente')->nullOnDelete();
            $table->foreignId('administrador_id')->nullable()->constrained('administrador')->nullOnDelete(); // quien lo registró
            $table->string('canal', 20); // web | whatsapp | mostrador
            // PENDIENTE | CONFIRMADO | PREPARANDO | EN_CAMINO | ENTREGADO | CANCELADO
            $table->string('estado', 20)->default('PENDIENTE');
            $table->string('estado_pago', 20)->default('PENDIENTE'); // PENDIENTE | PARCIAL | PAGADO
            $table->string('metodo_entrega', 20); // coordinada | envio_por_pagar | en_tienda

            // Copia de los datos al momento de pedir: no cambian aunque se edite el cliente.
            $table->string('nombre_cliente', 150)->nullable();
            $table->string('telefono_cliente', 20)->nullable();
            $table->string('ciudad', 80)->nullable();
            $table->string('departamento', 20)->nullable();
            $table->string('direccion', 250)->nullable();
            $table->string('transportadora', 100)->nullable();
            $table->string('numero_guia', 60)->nullable();

            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('descuento', 10, 2)->default(0);
            $table->decimal('costo_envio', 10, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->decimal('monto_pagado', 12, 2)->default(0);
            $table->decimal('costo_total', 12, 2)->default(0); // costo de lo vendido, fijado al confirmar

            $table->string('nota_cliente', 500)->nullable();
            $table->string('nota_interna', 500)->nullable();
            $table->string('motivo_cancelacion', 255)->nullable();
            $table->timestamp('vendido_en')->nullable();
            $table->timestamp('entregado_en')->nullable();
            $table->timestamp('cancelado_en')->nullable();
            $table->timestamps();

            $table->index(['estado', 'created_at']);
            $table->index('created_at');
            $table->index('vendido_en');
            $table->index('telefono_cliente');
        });

        Schema::create('pedido_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedido')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('producto')->restrictOnDelete();
            $table->string('nombre', 160);
            $table->string('codigo', 40);
            $table->unsignedInteger('cantidad');
            $table->decimal('precio_unitario', 10, 2);
            $table->decimal('costo_unitario', 10, 2)->default(0);
            $table->decimal('subtotal', 12, 2);
            $table->timestamps();
        });

        Schema::create('pago', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedido')->restrictOnDelete();
            $table->foreignId('administrador_id')->nullable()->constrained('administrador')->nullOnDelete();
            $table->string('metodo', 20); // efectivo | qr | transferencia
            $table->decimal('monto', 12, 2);
            $table->string('referencia', 100)->nullable();
            $table->string('estado', 20)->default('REGISTRADO'); // REGISTRADO | ANULADO
            $table->timestamp('anulado_en')->nullable();
            $table->timestamps();

            $table->index(['estado', 'created_at']);
        });

        Schema::table('empresa', function (Blueprint $table) {
            $table->string('direccion')->nullable()->after('whatsapp');
            $table->string('mensaje_entrega', 300)->nullable()->after('horario_atencion');
        });
    }

    public function down(): void
    {
        Schema::table('empresa', fn (Blueprint $table) => $table->dropColumn(['direccion', 'mensaje_entrega']));
        Schema::dropIfExists('pago');
        Schema::dropIfExists('pedido_item');
        Schema::dropIfExists('pedido');
        Schema::dropIfExists('cliente');
    }
};
