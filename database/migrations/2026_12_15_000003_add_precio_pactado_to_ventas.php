<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Venta a cuenta corriente: los productos se cobran al precio del día, pero la
 * mano de obra se cobra al precio que se acordó al vender. Se guarda acá.
 * NULL = usa el precio actual del artículo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->unsignedInteger('precio_pactado')->nullable()->after('precioF');
        });
    }

    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->dropColumn('precio_pactado');
        });
    }
};
