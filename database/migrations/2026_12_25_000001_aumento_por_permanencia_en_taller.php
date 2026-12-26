<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Aumento (%) por permanencia de una bici lista y no retirada, y descuento de cada trabajo terminado. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nro_ingresos', function (Blueprint $table) {
            $table->decimal('aumento_porcentaje', 6, 2)->default(0);
            $table->timestamp('aumento_at')->nullable();
            $table->unsignedBigInteger('aumento_usuario_id')->nullable();
        });
        // El descuento puesto al terminar se perdía al entregar: se avisaba un monto y se cobraba otro.
        Schema::table('egreso_bicis', function (Blueprint $table) {
            $table->decimal('descuento', 5, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('nro_ingresos', fn (Blueprint $t) => $t->dropColumn(['aumento_porcentaje', 'aumento_at', 'aumento_usuario_id']));
        Schema::table('egreso_bicis', fn (Blueprint $t) => $t->dropColumn('descuento'));
    }
};
