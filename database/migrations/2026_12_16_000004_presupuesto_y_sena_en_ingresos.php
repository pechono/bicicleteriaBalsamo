<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Presupuesto del taller (con aprobación del cliente) y seña cobrada por adelantado. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nro_ingresos', function (Blueprint $table) {
            $table->decimal('presupuesto', 12, 2)->nullable();
            $table->string('presupuesto_detalle', 255)->nullable();
            $table->string('presupuesto_estado', 20)->nullable(); // pendiente | aprobado | rechazado
            $table->timestamp('presupuesto_respondido_at')->nullable();
            $table->decimal('sena', 12, 2)->default(0);
            $table->unsignedBigInteger('sena_cc_id')->nullable(); // la seña se guarda como entrega a cuenta del cliente
        });

        // El medio interno "Seña (cobrada antes)" se crea solo la primera vez que se usa (TipoVenta::sena()),
        // para no correr los números de los medios de pago en una instalación nueva.
    }

    public function down(): void
    {
        Schema::table('nro_ingresos', fn (Blueprint $t) => $t->dropColumn(['presupuesto', 'presupuesto_detalle', 'presupuesto_estado',
            'presupuesto_respondido_at', 'sena', 'sena_cc_id']));
    }
};
