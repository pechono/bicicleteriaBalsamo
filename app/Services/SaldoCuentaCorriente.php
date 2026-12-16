<?php

namespace App\Services;

use App\Models\CuentaCorriente;
use App\Models\Operacion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Saldo de cuenta corriente, igual para la web y la app del celular.
 *
 * Una compra está pendiente mientras su venta está en 0. Se cobra al precio
 * de HOY del artículo (la Mano de Obra, al precio acordado), con su descuento.
 * Las entregas abiertas (cerrado = 0) se descuentan.
 * Saldo > 0: el cliente debe. Saldo < 0: tiene a favor.
 */
class SaldoCuentaCorriente
{
    /** Renglones pendientes de uno o varios clientes, a precio de hoy. */
    public static function lineas($clienteIds): Collection
    {
        return Operacion::join('ventas', 'ventas.operacion', '=', 'operacions.id')
            ->join('articulos', 'articulos.id', '=', 'ventas.articulo_id')
            ->whereIn('operacions.cliente_id', (array) $clienteIds)
            ->where('operacions.venta', 0)
            ->where('ventas.precioF', 0)
            ->select('operacions.id', 'operacions.cliente_id', 'operacions.created_at', 'ventas.cantidad', 'ventas.descuento',
                DB::raw('COALESCE(ventas.precio_pactado, articulos.precioF) as precioF'))
            ->get();
    }

    public static function subtotal($linea): float
    {
        return $linea->cantidad * $linea->precioF * (1 - ($linea->descuento ?? 0) / 100);
    }

    /** [cliente_id => saldo] */
    public static function saldos($clienteIds): array
    {
        $ids = collect($clienteIds)->map(fn ($i) => (int) $i)->all();
        $deuda = self::lineas($ids)->groupBy('cliente_id')
            ->map(fn ($l) => $l->sum(fn ($x) => self::subtotal($x)));
        $entregado = CuentaCorriente::whereIn('cliente_id', $ids)->where('cerrado', 0)
            ->groupBy('cliente_id')->selectRaw('cliente_id, SUM(entrega) as total')->pluck('total', 'cliente_id');

        $out = [];
        foreach ($ids as $id) {
            $out[$id] = (int) round(($deuda[$id] ?? 0) - ($entregado[$id] ?? 0));
        }
        return $out;
    }

    public static function saldo($clienteId): int
    {
        return self::saldos([$clienteId])[(int) $clienteId];
    }

    /** Compras pendientes, una por operación: [id, fecha, importe]. */
    public static function compras($clienteId): Collection
    {
        return self::lineas($clienteId)->groupBy('id')->map(fn ($l, $id) => [
            'operacion_id' => (int) $id,
            'created_at'   => $l->first()->created_at,
            'importe'      => (int) round($l->sum(fn ($x) => self::subtotal($x))),
        ])->values();
    }
}
