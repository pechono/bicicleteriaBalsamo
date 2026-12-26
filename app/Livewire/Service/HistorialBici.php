<?php

namespace App\Livewire\Service;

use App\Models\Bici;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/** Historial por bicicleta: cada vez que entró al taller, qué se pidió, qué se hizo y cuánto se cobró. */
class HistorialBici extends Component
{
    public $q = '';
    public $biciId = null;

    public function verBici(int $id): void
    {
        $this->biciId = $id;
    }

    private function bicis()
    {
        if (mb_strlen(trim($this->q)) < 2) {
            return collect();
        }
        $q = '%' . trim($this->q) . '%';
        return Bici::with(['cliente', 'marca', 'tipoBike'])
            ->whereHas('cliente', fn ($c) => $c->where('apellido', 'like', $q)->orWhere('nombre', 'like', $q)->orWhere('telefono', 'like', $q))
            ->orWhereHas('marca', fn ($m) => $m->where('marca', 'like', $q))
            ->orWhere('color', 'like', $q)
            ->orderByDesc('id')->limit(30)->get()
            ->map(function ($b) {
                $b->visitas = DB::table('ingreso_bicis')->where('bici_id', $b->id)->distinct()->count('nro_ingreso');
                return $b;
            });
    }

    /** Las visitas de la bici, de la más nueva a la más vieja. */
    private function visitas(): array
    {
        if (!$this->biciId) {
            return [];
        }
        $ingresos = DB::table('ingreso_bicis as i')
            ->join('nro_ingresos as n', 'n.id', '=', 'i.nro_ingreso')
            ->leftJoin('articulos as a', 'a.id', '=', 'i.articulo_id')
            ->where('i.bici_id', $this->biciId)
            ->select('i.id', 'i.nro_ingreso', 'n.estado', 'n.created_at', 'n.fecha_retiro', 'n.detalles as nDetalles', 'i.detalles', 'a.articulo')
            ->orderByDesc('i.nro_ingreso')->get()->groupBy('nro_ingreso');

        $out = [];
        foreach ($ingresos as $nro => $filas) {
            $ids = $filas->pluck('id');
            $hecho = DB::table('egreso_bicis as e')
                ->leftJoin('articulos as a', 'a.id', '=', 'e.articulo_id')
                ->leftJoin('nro_egresos as ne', 'ne.id', '=', 'e.nro_egreso')
                ->leftJoin('mecanicos as m', 'm.id', '=', 'ne.mecanico_id')
                ->whereIn('e.ingreso_bici_id', $ids)
                ->select('a.articulo', 'e.cantidad', 'e.precio_final', 'e.detalles', 'ne.operacion', 'ne.created_at', 'm.nombre as mecanico')
                ->get();
            $op = $hecho->pluck('operacion')->filter()->first();
            $f = $filas->first();
            $out[] = [
                'nro'       => $nro,
                'fecha'     => \Carbon\Carbon::parse($f->created_at)->format('d/m/Y'),
                'estado'    => $f->estado,
                'retiro'    => $f->fecha_retiro ? \Carbon\Carbon::parse($f->fecha_retiro)->format('d/m/Y') : null,
                'pedido'    => $filas->pluck('articulo')->filter()->unique()->values()->all(),
                'detalles'  => trim(($f->nDetalles && $f->nDetalles !== '-' ? $f->nDetalles : '') . ' ' . $filas->pluck('detalles')->filter(fn ($d) => $d && $d !== '-')->unique()->implode(' · ')),
                'hecho'     => $hecho->map(fn ($h) => ['articulo' => $h->articulo, 'cantidad' => (float) $h->cantidad, 'precio' => (float) $h->precio_final])->all(),
                'mecanico'  => $hecho->pluck('mecanico')->filter()->unique()->implode(', '),
                'operacion' => $op,
                'cobrado'   => $op ? (float) DB::table('operacions')->where('id', $op)->value('venta') : null,
            ];
        }
        return $out;
    }

    public function render()
    {
        $bici = $this->biciId ? Bici::with(['cliente', 'marca', 'tipoBike'])->find($this->biciId) : null;
        return view('livewire.service.historial-bici', [
            'bicis'   => $this->bicis(),
            'bici'    => $bici,
            'visitas' => $this->visitas(),
        ]);
    }
}
