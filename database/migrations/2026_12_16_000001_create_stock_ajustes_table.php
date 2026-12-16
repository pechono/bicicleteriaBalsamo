<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Registro de los cambios de stock hechos a mano: quién, cuándo, de cuánto a cuánto y por qué. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_ajustes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('articulo_id');
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->decimal('anterior', 12, 2);
            $table->decimal('nuevo', 12, 2);
            $table->string('motivo', 255);
            $table->timestamps();
            $table->index('articulo_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_ajustes');
    }
};
