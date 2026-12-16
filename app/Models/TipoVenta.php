<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TipoVenta extends Model
{
    use HasFactory;
    protected $guarded=[];

    /**
     * Qué medio de pago es, según su NOMBRE (no según el número de id, que
     * puede variar entre bases): efectivo, transferencia, debito, tarjeta,
     * cuentaCorriente u otro.
     */
    public function clave(): string
    {
        $nombre = Str::lower(Str::ascii((string) $this->tipoVenta));

        return match (true) {
            str_contains($nombre, 'corriente')                                     => 'cuentaCorriente',
            str_contains($nombre, 'transf')                                        => 'transferencia',
            str_contains($nombre, 'debito')                                        => 'debito',
            str_contains($nombre, 'tarjeta') || str_contains($nombre, 'credito')   => 'tarjeta',
            str_contains($nombre, 'efectivo') || str_contains($nombre, 'contado')  => 'efectivo',
            default                                                                => 'otro',
        };
    }

    public static function esCuentaCorriente($id): bool
    {
        return $id && static::find($id)?->clave() === 'cuentaCorriente';
    }
}
