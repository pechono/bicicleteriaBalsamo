<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Operacion;
use App\Services\Caja;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CierreMobileController extends Controller
{
    /**
     * GET /api/mobile/cierre/resumen
     * Totales del día del usuario autenticado, aún sin cerrar.
     */
    public function resumen(Request $request)
    {
        $r = Caja::resumen($request->user()->id);

        return response()->json([
            'fecha'           => Carbon::today()->isoFormat('dddd, D [de] MMMM [de] YYYY'),
            'por_tipo'        => $r['porTipo'],
            'total_productos' => $r['productos'],
            'total_mdo'       => $r['manoDeObra'],
            'mdo_tarj_deb'    => $r['mdoTarjDeb'],
            'total_dia'       => $r['productos'] + $r['manoDeObra'],
            'total_contador'  => $r['productos'] + $r['mdoTarjDeb'],
            'cuenta_corriente'=> $r['cuentaCorriente'],
            'fondo_inicial'   => $r['fondoInicial'],
            'gastos'          => $r['gastos'],
            'retiros'         => $r['retiros'],
            'devoluciones'    => $r['devoluciones'],
            'efectivo_esperado' => $r['efectivoEsperado'],
        ]);
    }

    /**
     * POST /api/mobile/cierre
     * Registra el cierre y marca las operaciones como cerradas.
     * SOLO Admin.
     */
    public function cerrar(Request $request)
    {
        if ($request->user()->user_type !== 'Admin') {
            return response()->json(['message' => 'Sin permisos.'], 403);
        }

        $request->validate(['efectivo_contado' => 'nullable|numeric|min:0']);
        Caja::cerrar($request->user()->id, $request->input('efectivo_contado'), $request->input('observaciones'));

        return response()->json(['message' => 'Cierre realizado.']);
    }

    /**
     * GET /api/mobile/ventas?fecha=hoy|ayer|YYYY-MM-DD&page=
     * Historial de ventas/operaciones del usuario autenticado.
     */
    public function historial(Request $request)
    {
        $fechaParam = $request->input('fecha', 'hoy');
        $fecha = match($fechaParam) {
            'hoy'  => Carbon::today(),
            'ayer' => Carbon::yesterday(),
            default => Carbon::parse($fechaParam)->startOfDay(),
        };

        $operaciones = Operacion::with(['tipoVenta', 'pagos.tipoVenta', 'cliente'])
            ->where('usuario_id', $request->user()->id)
            ->whereDate('created_at', $fecha)
            ->orderByDesc('created_at')
            ->paginate(30);

        $items = collect($operaciones->items())->map(fn($op) => [
            'id'         => $op->id,
            'total'      => (int) $op->venta,
            'tipo'       => $op->medioPago(),
            'cliente'    => $op->cliente
                ? "{$op->cliente->apellido}, {$op->cliente->nombre}"
                : '—',
            'cerrado'    => (bool) $op->cerrado,
            'hora'       => $op->created_at?->format('H:i'),
        ]);

        $totalDia = (int) Operacion::where('usuario_id', $request->user()->id)
            ->whereDate('created_at', $fecha)
            ->sum('venta');

        return response()->json([
            'fecha'        => $fecha->isoFormat('D [de] MMMM'),
            'total_dia'    => $totalDia,
            'data'         => $items,
            'current_page' => $operaciones->currentPage(),
            'last_page'    => $operaciones->lastPage(),
            'total'        => $operaciones->total(),
        ]);
    }
}
