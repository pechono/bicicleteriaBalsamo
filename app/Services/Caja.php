<?php

namespace App\Services;

use App\Models\CierreCaja;
use App\Models\CuentaCorriente;
use App\Models\Operacion;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** Caja del día de UN usuario: la usan la web y la app móvil. */
class Caja
{
    private static function operaciones(int $usuarioId)
    {
        return Operacion::whereDate('created_at', Carbon::today())
            ->where('cerrado', 0)
            ->where('usuario_id', $usuarioId);
    }

    private static function entregas(int $usuarioId)
    {
        return CuentaCorriente::whereDate('created_at', Carbon::today())
            ->where('cierreCaja', 0)
            ->where('usuario_id', $usuarioId);
    }

    public static function resumen(int $usuarioId): array
    {
        return self::calcular(
            self::operaciones($usuarioId)->with(['tipoVenta', 'pagos.tipoVenta'])->get(),
            self::entregas($usuarioId)->with('tipoVenta')->get()
        );
    }

    private static function calcular($ops, $entregas): array
    {
        $medios   = ['efectivo' => 0, 'transferencia' => 0, 'debito' => 0, 'tarjeta' => 0, 'cuentaCorriente' => 0, 'otro' => 0];
        $porTipo  = [];
        $cantidad = [];
        $productos = $mdo = $mdoTarjDeb = 0.0;

        // Importe de cada operación separando mano de obra (categoría 1).
        $lineas = DB::table('ventas as v')
            ->join('articulos as a', 'a.id', '=', 'v.articulo_id')
            ->whereIn('v.operacion', $ops->pluck('id'))
            ->selectRaw('v.operacion as op, a.categoria_id as cat, SUM(v.cantidad * v.precioF * (1 - COALESCE(v.descuento,0)/100.0)) as monto')
            ->groupBy('v.operacion', 'a.categoria_id')
            ->get()
            ->groupBy('op');

        foreach ($ops as $op) {
            $cantidad[$op->medioPago()] = ($cantidad[$op->medioPago()] ?? 0) + 1;

            $bancario = 0;
            $partes   = $op->desglosePagos();
            foreach ($partes as $p) {
                $clave = $p['tipo']?->clave() ?? 'otro';
                $medios[$clave] += $p['monto'];
                if ($p['tipo']) {
                    $porTipo[$p['tipo']->id] ??= ['id' => $p['tipo']->id, 'tipoVenta' => $p['tipo']->tipoVenta, 'total' => 0, 'cantidad' => 0];
                    $porTipo[$p['tipo']->id]['total'] += $p['monto'];
                    $porTipo[$p['tipo']->id]['cantidad']++;
                }
                if (in_array($clave, ['debito', 'tarjeta'])) {
                    $bancario += $p['monto'];
                }
            }
            // Con dos medios, la mano de obra se reparte en la misma proporción que el pago.
            $proporcion = $op->venta > 0 ? $bancario / $op->venta : 0;

            foreach ($lineas[$op->id] ?? [] as $l) {
                if ((int) $l->cat === 1) {
                    $mdo        += $l->monto;
                    $mdoTarjDeb += $l->monto * $proporcion;
                } else {
                    $productos += $l->monto;
                }
            }
        }

        // Entregas de cuenta corriente: las que tienen medio suman a ese medio; las viejas, sin medio, aparte.
        $sinMedio = 0;
        foreach ($entregas as $e) {
            $clave = $e->tipoVenta?->clave();
            if (in_array($clave, ['efectivo', 'transferencia', 'debito', 'tarjeta'], true)) {
                $medios[$clave] += (int) $e->entrega;
            } else {
                $sinMedio += (int) $e->entrega;
            }
        }

        return [
            'efectivo'        => $medios['efectivo'],
            'transferencia'   => $medios['transferencia'],
            'debito'          => $medios['debito'],
            'tarjeta'         => $medios['tarjeta'],
            'cuentaCorriente' => $sinMedio, // entregas sin medio registrado, no ventas
            'porTipo'         => array_values($porTipo),
            'cantidad'        => $cantidad,
            'productos'       => (int) round($productos),
            'manoDeObra'      => (int) round($mdo),
            'mdoTarjDeb'      => (int) round($mdoTarjDeb),
        ];
    }

    /** Guarda el cierre y marca como cerrado exactamente lo que se sumó, y solo de este usuario. */
    public static function cerrar(int $usuarioId): CierreCaja
    {
        return DB::transaction(function () use ($usuarioId) {
            $ops      = self::operaciones($usuarioId)->with(['tipoVenta', 'pagos.tipoVenta'])->lockForUpdate()->get();
            $entregas = self::entregas($usuarioId)->with('tipoVenta')->lockForUpdate()->get();
            $r        = self::calcular($ops, $entregas);

            $cierre = CierreCaja::create([
                'efectivo'        => $r['efectivo'],
                'transferencia'   => $r['transferencia'],
                'debito'          => $r['debito'],
                'tarjeta'         => $r['tarjeta'],
                'cuentaCorriente' => $r['cuentaCorriente'],
                'usuario'         => $usuarioId,
            ]);

            Operacion::whereIn('id', $ops->pluck('id'))->update(['cerrado' => 1]);
            CuentaCorriente::whereIn('id', $entregas->pluck('id'))->update(['cierreCaja' => 1]);

            return $cierre;
        });
    }
}
