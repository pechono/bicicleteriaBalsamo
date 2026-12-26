<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Devoluciones y anulación de ventas, y movimientos de caja que no son ventas:
 * fondo inicial, gastos, retiros, otros ingresos y devoluciones de dinero.
 * El cierre guarda además el efectivo esperado, el contado y la diferencia.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('operacions', function (Blueprint $table) {
            $table->boolean('anulada')->default(false)->after('cerrado');
        });

        Schema::create('devoluciones', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('operacion_id');
            $table->unsignedBigInteger('venta_id');
            $table->unsignedBigInteger('articulo_id');
            $table->decimal('cantidad', 12, 2);
            $table->decimal('importe', 12, 2)->default(0); // dinero devuelto (0 si era cuenta corriente sin cobrar)
            $table->string('medio', 20)->nullable();
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->string('motivo', 255);
            $table->timestamps();
            $table->index('operacion_id');
        });

        Schema::create('caja_movimientos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('usuario_id');
            $table->string('tipo', 20);   // apertura | ingreso | gasto | retiro | devolucion
            $table->string('medio', 20)->default('efectivo');
            $table->decimal('monto', 12, 2);
            $table->string('detalle', 255)->nullable();
            $table->unsignedBigInteger('operacion_id')->nullable();
            $table->unsignedBigInteger('cierre_caja_id')->nullable(); // null = todavía no cerrado
            $table->timestamps();
            $table->index(['usuario_id', 'cierre_caja_id']);
        });

        Schema::table('cierre_cajas', function (Blueprint $table) {
            $table->decimal('fondo_inicial', 12, 2)->default(0);
            $table->decimal('ingresos', 12, 2)->default(0);
            $table->decimal('gastos', 12, 2)->default(0);
            $table->decimal('retiros', 12, 2)->default(0);
            $table->decimal('devoluciones', 12, 2)->default(0);
            $table->decimal('efectivo_esperado', 12, 2)->nullable();
            $table->decimal('efectivo_contado', 12, 2)->nullable();
            $table->decimal('diferencia', 12, 2)->nullable();
            $table->string('observaciones', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cierre_cajas', fn (Blueprint $t) => $t->dropColumn(['fondo_inicial', 'ingresos', 'gastos', 'retiros',
            'devoluciones', 'efectivo_esperado', 'efectivo_contado', 'diferencia', 'observaciones']));
        Schema::dropIfExists('caja_movimientos');
        Schema::dropIfExists('devoluciones');
        Schema::table('operacions', fn (Blueprint $t) => $t->dropColumn('anulada'));
    }
};
