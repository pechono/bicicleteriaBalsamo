<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Operacion extends Model
{
    use HasFactory;
    protected $guarded=[];

    public function ventas()
    {
        return $this->hasMany(Venta::class, 'operacion');
    }

    /** Medio de pago único, o el primero de los dos. */
    public function tipoVenta()
    {
        return $this->belongsTo(TipoVenta::class, 'tipoVenta_id');
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    /** Solo tiene filas cuando la venta se cobró con dos medios. */
    public function pagos()
    {
        return $this->hasMany(OperacionPago::class, 'operacion_id');
    }

    /** Entrega que dejó el cliente al comprar en cuenta corriente. */
    public function entregaInicial()
    {
        return $this->hasOne(CuentaCorriente::class, 'operacion_id')->where('deuda', 0);
    }

    /** Cuánto entró por cada medio: [['tipo' => TipoVenta|null, 'monto' => int], ...] */
    public function desglosePagos(): array
    {
        if ($this->pagos->isEmpty()) {
            return [['tipo' => $this->tipoVenta, 'monto' => (int) $this->venta]];
        }

        return $this->pagos
            ->map(fn ($p) => ['tipo' => $p->tipoVenta, 'monto' => (int) $p->monto])
            ->all();
    }

    /** Ej.: "Contado Efectivo" o "Contado Efectivo + Transferencia". */
    public function medioPago(): string
    {
        return collect($this->desglosePagos())
            ->map(fn ($p) => $p['tipo']?->tipoVenta ?? '—')
            ->implode(' + ');
    }

    /** Textos de medioPago() para varias operaciones: [id => texto]. */
    public static function mediosPago(iterable $ids): array
    {
        return static::with(['tipoVenta', 'pagos.tipoVenta'])
            ->whereIn('id', collect($ids)->unique())
            ->get()
            ->mapWithKeys(fn ($op) => [$op->id => $op->medioPago()])
            ->all();
    }
}
