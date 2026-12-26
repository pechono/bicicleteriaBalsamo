<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Movimiento de caja que no es una venta: fondo inicial, ingreso, gasto, retiro o devolución. */
class CajaMovimiento extends Model
{
    protected $table = 'caja_movimientos';
    protected $guarded = [];

    public const TIPOS = [
        'apertura'   => 'Fondo inicial',
        'ingreso'    => 'Otro ingreso',
        'gasto'      => 'Gasto',
        'retiro'     => 'Retiro',
        'devolucion' => 'Devolución a cliente',
    ];

    /** Los que sacan plata de la caja. */
    public const SALIDAS = ['gasto', 'retiro', 'devolucion'];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function esSalida(): bool
    {
        return in_array($this->tipo, self::SALIDAS, true);
    }
}
