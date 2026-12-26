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

    /** Ventas mayoristas cobradas en el momento (efectivo o transferencia) por este usuario. */
    private static function mayoristas(int $usuarioId)
    {
        return \App\Models\VentaMayorista::whereDate('created_at', Carbon::today())
            ->where('cerrado', 0)->where('usuario_id', $usuarioId)
            ->whereIn('tipo_pago', ['efectivo', 'transferencia']);
    }

    /** Pagos de cuenta corriente mayorista cobrados por este usuario. */
    private static function pagosMayoristas(int $usuarioId)
    {
        return \App\Models\CuentaCorrienteMayorista::whereDate('created_at', Carbon::today())
            ->where('cerrado', 0)->where('usuario_id', $usuarioId)->where('tipo', 'pago');
    }

    /** Fondo inicial, gastos, retiros, otros ingresos y devoluciones todavía sin cerrar. */
    private static function movimientos(int $usuarioId)
    {
        return \App\Models\CajaMovimiento::where('usuario_id', $usuarioId)->whereNull('cierre_caja_id');
    }

    public static function resumen(int $usuarioId): array
    {
        return self::calcular(
            self::operaciones($usuarioId)->with(['tipoVenta', 'pagos.tipoVenta'])->get(),
            self::entregas($usuarioId)->with('tipoVenta')->get(),
            self::mayoristas($usuarioId)->get(),
            self::pagosMayoristas($usuarioId)->get(),
            self::movimientos($usuarioId)->get()
        );
    }

    /** Movimientos sin cerrar del usuario, para listarlos. */
    public static function listaMovimientos(int $usuarioId)
    {
        return self::movimientos($usuarioId)->orderBy('id')->get();
    }

    private static function calcular($ops, $entregas, $mayoristas = null, $pagosMay = null, $movs = null): array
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

        // Mayorista: ventas cobradas en el momento y pagos de su cuenta corriente.
        $mayorista = 0.0;
        foreach ($mayoristas ?? [] as $v) {
            $medios[$v->tipo_pago] += (float) $v->total;
            $mayorista += (float) $v->total;
        }
        foreach ($pagosMay ?? [] as $p) {
            $clave = in_array($p->medio, ['efectivo', 'transferencia'], true) ? $p->medio : 'efectivo';
            $medios[$clave] += (float) $p->monto;
            $mayorista += (float) $p->monto;
        }

        // Movimientos que no son ventas. El efectivo esperado es lo que tiene que haber en el cajón.
        $mov = ['apertura' => 0.0, 'ingreso' => 0.0, 'gasto' => 0.0, 'retiro' => 0.0, 'devolucion' => 0.0];
        $movEfectivo = 0.0;
        foreach ($movs ?? [] as $m) {
            $mov[$m->tipo] = ($mov[$m->tipo] ?? 0) + (float) $m->monto;
            if ($m->medio === 'efectivo') {
                $movEfectivo += $m->esSalida() ? -(float) $m->monto : (float) $m->monto;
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
            'mayorista'       => (int) round($mayorista), // ya sumado en efectivo/transferencia
            'fondoInicial'    => $mov['apertura'],
            'ingresos'        => $mov['ingreso'],
            'gastos'          => $mov['gasto'],
            'retiros'         => $mov['retiro'],
            'devoluciones'    => $mov['devolucion'],
            'efectivoEsperado'=> round($medios['efectivo'] + $movEfectivo, 2),
        ];
    }

    /** Guarda el cierre y marca como cerrado exactamente lo que se sumó, y solo de este usuario. */
    public static function cerrar(int $usuarioId, $efectivoContado = null, ?string $observaciones = null): CierreCaja
    {
        return DB::transaction(function () use ($usuarioId, $efectivoContado, $observaciones) {
            $ops      = self::operaciones($usuarioId)->with(['tipoVenta', 'pagos.tipoVenta'])->lockForUpdate()->get();
            $entregas = self::entregas($usuarioId)->with('tipoVenta')->lockForUpdate()->get();
            $may      = self::mayoristas($usuarioId)->lockForUpdate()->get();
            $pagosMay = self::pagosMayoristas($usuarioId)->lockForUpdate()->get();
            $movs     = self::movimientos($usuarioId)->lockForUpdate()->get();
            $r        = self::calcular($ops, $entregas, $may, $pagosMay, $movs);
            $contado  = ($efectivoContado === null || $efectivoContado === '') ? null : round((float) $efectivoContado, 2);

            $cierre = CierreCaja::create([
                'efectivo'        => $r['efectivo'],
                'transferencia'   => $r['transferencia'],
                'debito'          => $r['debito'],
                'tarjeta'         => $r['tarjeta'],
                'cuentaCorriente' => $r['cuentaCorriente'],
                'usuario'         => $usuarioId,
                'fondo_inicial'   => $r['fondoInicial'],
                'ingresos'        => $r['ingresos'],
                'gastos'          => $r['gastos'],
                'retiros'         => $r['retiros'],
                'devoluciones'    => $r['devoluciones'],
                'efectivo_esperado' => $r['efectivoEsperado'],
                'efectivo_contado'  => $contado,
                'diferencia'      => $contado === null ? null : round($contado - $r['efectivoEsperado'], 2),
                'observaciones'   => $observaciones ? mb_substr($observaciones, 0, 255) : null,
            ]);
            \App\Models\CajaMovimiento::whereIn('id', $movs->pluck('id'))->update(['cierre_caja_id' => $cierre->id]);

            Operacion::whereIn('id', $ops->pluck('id'))->update(['cerrado' => 1]);
            CuentaCorriente::whereIn('id', $entregas->pluck('id'))->update(['cierreCaja' => 1]);
            \App\Models\VentaMayorista::whereIn('id', $may->pluck('id'))->update(['cerrado' => 1]);
            \App\Models\CuentaCorrienteMayorista::whereIn('id', $pagosMay->pluck('id'))->update(['cerrado' => 1]);

            return $cierre;
        });
    }
}
