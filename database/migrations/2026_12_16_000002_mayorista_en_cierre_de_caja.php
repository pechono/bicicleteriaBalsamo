<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Las ventas y los pagos mayoristas pasan a entrar en el cierre de caja de quien los cobró.
 * Lo que ya existía queda marcado como cerrado, para que no aparezca en la caja de hoy.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventas_mayoristas', function (Blueprint $table) {
            $table->unsignedBigInteger('usuario_id')->nullable()->after('cliente_mayorista_id');
            $table->boolean('cerrado')->default(false)->after('pagado');
        });
        Schema::table('cuenta_corriente_mayorista', function (Blueprint $table) {
            $table->unsignedBigInteger('usuario_id')->nullable()->after('cliente_mayorista_id');
            $table->string('medio', 20)->nullable()->after('monto'); // efectivo | transferencia (solo pagos)
            $table->boolean('cerrado')->default(false)->after('medio');
        });
        DB::table('ventas_mayoristas')->update(['cerrado' => 1]);
        DB::table('cuenta_corriente_mayorista')->update(['cerrado' => 1]);
    }

    public function down(): void
    {
        Schema::table('ventas_mayoristas', fn (Blueprint $t) => $t->dropColumn(['usuario_id', 'cerrado']));
        Schema::table('cuenta_corriente_mayorista', fn (Blueprint $t) => $t->dropColumn(['usuario_id', 'medio', 'cerrado']));
    }
};
