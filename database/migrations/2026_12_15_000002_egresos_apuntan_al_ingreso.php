<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * egreso_bicis.ingreso_bici_id tenía dos significados: la web guardaba el id de
 * la BICI (bicis.id) y la app móvil el id del INGRESO (ingreso_bicis.id). Si una
 * bici volvía al taller, el trabajo nuevo mostraba también lo de la visita anterior.
 * Desde ahora siempre es ingreso_bicis.id; acá se corrigen las filas guardadas.
 *
 * Cada trabajo terminado (nro_egreso) se asigna al ingreso de esa bici que:
 *  - entró antes de que se terminara el trabajo,
 *  - ya no está Pendiente (tiene un trabajo terminado),
 *  - no fue asignado a otro trabajo; entre varios, el más reciente.
 * Lo que no se puede decidir queda como estaba y se anota en el log.
 *
 * ANTES DE CORRER EN PRODUCCIÓN: hacer backup de la base.
 */
return new class extends Migration
{
    public function up(): void
    {
        $grupos = DB::table('egreso_bicis')
            ->selectRaw('nro_egreso, MIN(ingreso_bici_id) as valor, MAX(ingreso_bici_id) as valor2, MIN(created_at) as hecho')
            ->groupBy('nro_egreso')
            ->orderBy('hecho')
            ->get();

        $ingresos = DB::table('ingreso_bicis')
            ->join('nro_ingresos', 'nro_ingresos.id', '=', 'ingreso_bicis.nro_ingreso')
            ->select('ingreso_bicis.id', 'ingreso_bicis.bici_id', 'ingreso_bicis.created_at', 'nro_ingresos.estado')
            ->get();

        $usados = [];
        $dudosos = [];

        foreach ($grupos as $g) {
            if ($g->valor != $g->valor2) {
                $dudosos[] = "nro_egreso {$g->nro_egreso}: renglones con valores distintos";
                continue;
            }
            $v = (int) $g->valor;

            // Candidatos: el ingreso con ese id (app) y los ingresos de la bici con ese id (web).
            $candidatos = $ingresos
                ->filter(fn ($i) => (int) $i->id === $v || (int) $i->bici_id === $v)
                ->filter(fn ($i) => $i->estado !== 'Pendiente')
                ->filter(fn ($i) => !$g->hecho || $i->created_at <= $g->hecho)
                ->reject(fn ($i) => isset($usados[$i->id]))
                ->sortByDesc('created_at');

            $elegido = $candidatos->first();
            if (!$elegido) {
                $dudosos[] = "nro_egreso {$g->nro_egreso}: sin ingreso posible (valor $v), quedó igual";
                continue;
            }
            if ($candidatos->pluck('id')->unique()->count() > 1) {
                $dudosos[] = "nro_egreso {$g->nro_egreso}: varios ingresos posibles (" . $candidatos->pluck('id')->implode(', ')
                    . "), se eligió el más reciente ({$elegido->id})";
            }

            $usados[$elegido->id] = true;
            if ((int) $elegido->id !== $v) {
                DB::table('egreso_bicis')->where('nro_egreso', $g->nro_egreso)->update(['ingreso_bici_id' => $elegido->id]);
            }
        }

        if ($dudosos) {
            Log::warning("Migración egresos → ingreso: revisar\n" . implode("\n", $dudosos));
        }
    }

    public function down(): void
    {
        // Sin vuelta atrás automática: restaurar el backup si hiciera falta.
    }
};
