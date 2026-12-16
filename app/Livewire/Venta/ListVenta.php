<?php

namespace App\Livewire\Venta;

use App\Models\Operacion;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * Ventas por período: resumen por medio de pago y una línea por venta;
 * el detalle de artículos se abre al tocar la venta.
 */
class ListVenta extends Component
{
    /** dia | rango | mes */
    public $modo = 'dia';
    public $dia;
    public $desde;
    public $hasta;
    public $mes;
    public $vendedor = '';
    /** Ids de las ventas abiertas para ver el detalle. */
    public $abiertas = [];
    public $totalGeneral = 0;

    public function mount(): void
    {
        $this->dia   = today()->toDateString();
        $this->desde = today()->startOfMonth()->toDateString();
        $this->hasta = today()->toDateString();
        $this->mes   = today()->format('Y-m');
    }

    public function hoy(): void
    {
        $this->modo = 'dia';
        $this->dia  = today()->toDateString();
    }

    public function moverDia(int $dias): void
    {
        $this->modo = 'dia';
        $this->dia  = Carbon::parse($this->dia ?: today())->addDays($dias)->toDateString();
    }

    public function alternar($id): void
    {
        $id = (int) $id;
        $this->abiertas = in_array($id, $this->abiertas)
            ? array_values(array_diff($this->abiertas, [$id]))
            : [...$this->abiertas, $id];
    }

    /** [desde, hasta] como fechas, según el modo elegido. */
    private function periodo(): array
    {
        try {
            return match ($this->modo) {
                'rango' => [Carbon::parse($this->desde)->startOfDay(), Carbon::parse($this->hasta)->endOfDay()],
                'mes'   => [Carbon::parse($this->mes . '-01')->startOfMonth(), Carbon::parse($this->mes . '-01')->endOfMonth()],
                default => [Carbon::parse($this->dia)->startOfDay(), Carbon::parse($this->dia)->endOfDay()],
            };
        } catch (\Throwable) {
            return [today()->startOfDay(), today()->endOfDay()];
        }
    }

    public function titulo(): string
    {
        [$d, $h] = $this->periodo();
        return match ($this->modo) {
            'rango' => 'Del ' . $d->format('d/m/Y') . ' al ' . $h->format('d/m/Y'),
            'mes'   => ucfirst($d->locale('es')->translatedFormat('F Y')),
            default => $d->isToday() ? 'Hoy, ' . $d->format('d/m/Y') : ucfirst($d->locale('es')->translatedFormat('l d/m/Y')),
        };
    }

    public function render()
    {
        [$d, $h] = $this->periodo();

        $ops = Operacion::with(['tipoVenta', 'pagos.tipoVenta', 'cliente'])
            ->join('users', 'users.id', '=', 'operacions.usuario_id')
            ->whereBetween('operacions.created_at', [$d, $h])
            ->when($this->vendedor, fn ($q) => $q->where('operacions.usuario_id', $this->vendedor))
            ->orderByDesc('operacions.id')
            ->get(['operacions.*', 'users.name as vendedor']);

        // Renglones de todas las ventas del período, en una sola consulta.
        $lineas = DB::table('ventas')
            ->join('articulos', 'articulos.id', '=', 'ventas.articulo_id')
            ->whereIn('ventas.operacion', $ops->pluck('id'))
            ->select('ventas.operacion', 'articulos.articulo', 'ventas.cantidad', 'ventas.precioF', 'ventas.descuento')
            ->get()
            ->groupBy('operacion');

        // Totales por medio de pago (con dos medios, cada parte en el suyo).
        $porMedio = [];
        $pendientes = 0;
        foreach ($ops as $op) {
            $esCtaCte = $op->tipoVenta?->clave() === 'cuentaCorriente';
            if ($esCtaCte && (int) $op->venta === 0) {
                $pendientes++;
                continue;
            }
            foreach ($op->desglosePagos() as $p) {
                $nombre = $p['tipo']?->tipoVenta ?? 'Sin medio';
                $porMedio[$nombre] = ($porMedio[$nombre] ?? 0) + $p['monto'];
            }
        }
        arsort($porMedio);

        $this->totalGeneral = (int) $ops->sum('venta');

        return view('livewire.venta.list-venta', [
            'ops'        => $ops,
            'lineas'     => $lineas,
            'porMedio'   => $porMedio,
            'pendientes' => $pendientes,
            'vendedores' => User::orderBy('name')->get(['id', 'name']),
            'variosDias' => $d->toDateString() !== $h->toDateString(),
        ]);
    }
}
