<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marca', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100)->unique();
            $table->string('slug', 140)->unique();
            $table->string('logo')->nullable();
            $table->string('estado', 20)->default('ACTIVO'); // ACTIVO | INACTIVO
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marca');
    }
};
