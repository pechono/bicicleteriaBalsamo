<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Medio con que se recibió una entrega de cuenta corriente (null = sin dato, entregas viejas). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cuenta_corrientes', function (Blueprint $table) {
            $table->unsignedBigInteger('tipoVenta_id')->nullable()->after('entrega');
        });
    }

    public function down(): void
    {
        Schema::table('cuenta_corrientes', function (Blueprint $table) {
            $table->dropColumn('tipoVenta_id');
        });
    }
};
