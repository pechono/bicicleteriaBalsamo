<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class RetiroController extends Controller
{
    /**
     * Vista pública y liviana del monto a retirar (link del WhatsApp de "bici lista").
     * Sin login, sin PDF. La ruta valida el hash antes de llamar acá.
     */
    public function show($nro)
    {
        $info = DB::table('ingreso_bicis as ib')
            ->join('bicis as b', 'b.id', '=', 'ib.bici_id')
            ->join('clientes as c', 'c.id', '=', 'b.cliente_id')
            ->join('marcas as m', 'm.id', '=', 'b.marca_id')
            ->leftJoin('nro_ingresos as ni', 'ni.id', '=', 'ib.nro_ingreso')
            ->where('ib.nro_ingreso', $nro)
            ->select('c.nombre', 'b.color', 'm.marca', 'ib.nro_ingreso', 'ni.estado')
            ->first();

        abort_if(!$info, 404);

        // Lo mismo que se va a cobrar: trabajo + aumento por permanencia - seña.
        $detalle = \App\Services\Permanencia::monto($nro);
        $sena    = $detalle ? min(\App\Services\Sena::disponible((int) $nro), $detalle['total']) : 0;
        $monto   = $detalle ? $detalle['total'] - $sena : null;

        return view('retiro.monto', compact('info', 'monto', 'detalle', 'sena'));
    }
}
