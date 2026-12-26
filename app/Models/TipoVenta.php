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

    /** Medio interno para la parte de una venta del taller que ya se pagó con la seña. No se elige al vender. */
    public const SENA = 'Seña (cobrada antes)';

    /** Medios que se pueden elegir al cobrar (sin la seña interna). */
    public static function seleccionables($columnas = ['*'])
    {
        return static::where('tipoVenta', '!=', self::SENA)->get($columnas);
    }

    public static function sena(): self
    {
        return static::firstOrCreate(['tipoVenta' => self::SENA]);
    }

    public static function esCuentaCorriente($id): bool
    {
        return $id && static::find($id)?->clave() === 'cuentaCorriente';
    }
}
