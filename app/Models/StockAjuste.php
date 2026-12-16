<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockAjuste extends Model
{
    protected $guarded = [];

    public static function registrar(int $articuloId, $anterior, $nuevo, string $motivo): void
    {
        if ((float) $anterior === (float) $nuevo) {
            return;
        }
        self::create([
            'articulo_id' => $articuloId,
            'usuario_id'  => auth()->id(),
            'anterior'    => (float) $anterior,
            'nuevo'       => (float) $nuevo,
            'motivo'      => $motivo,
        ]);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
