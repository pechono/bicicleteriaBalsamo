<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Detalle de medios de pago de una venta cobrada con DOS medios.
 * Las ventas con un solo medio no tienen filas acá: vale operacions.tipoVenta_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operacion_pagos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('operacion_id')->index();
            $table->unsignedBigInteger('tipoVenta_id');
            $table->bigInteger('monto');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operacion_pagos');
    }
};
