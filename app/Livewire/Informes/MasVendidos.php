<?php
// app/Livewire/Informes/MasVendidos.php

namespace App\Livewire\Informes;

use Livewire\Component;
use App\Models\Venta;
use App\Models\Articulo;
use App\Models\Categoria;
use App\Models\TipoVenta;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MasVendidos extends Component
{
    public $articulosMasVendidos;
    public $fechaInicio;
    public $fechaFin;
    public $categoriaId = '';
    public $tipoVentaId = '';
    public $periodo = 'mes';
    public $topCantidad = 10;
    public $metricoTipo = 'ingresos';
    
    // Métricas
    public $totalIngresos = 0;
    public $totalVentas = 0;
    public $totalProductos = 0;
    public $ticketPromedio = 0;
    public $tendencia = 0;
    
    public $categorias = [];
    public $tiposVenta = [];
    
    public function mount()
    {
        $this->categorias = Categoria::all();
        $this->tiposVenta = TipoVenta::seleccionables();
        $this->setPeriodo('mes');
        $this->actualizarDatos();
    }
    
    public function setPeriodo($periodo)
    {
        $this->periodo = $periodo;
        
        switch($periodo) {
            case 'semana':
                $this->fechaInicio = Carbon::now()->startOfWeek()->format('Y-m-d');
                $this->fechaFin = Carbon::now()->endOfWeek()->format('Y-m-d');
                break;
            case 'mes':
                $this->fechaInicio = Carbon::now()->startOfMonth()->format('Y-m-d');
                $this->fechaFin = Carbon::now()->endOfMonth()->format('Y-m-d');
                break;
            case 'anio':
                $this->fechaInicio = Carbon::now()->startOfYear()->format('Y-m-d');
                $this->fechaFin = Carbon::now()->endOfYear()->format('Y-m-d');
                break;
            case 'personalizado':
                // No cambiar fechas
                break;
        }
        
        $this->actualizarDatos();
    }
    
    public function updated($propertyName)
    {
        if (in_array($propertyName, ['fechaInicio', 'fechaFin', 'categoriaId', 'tipoVentaId', 'topCantidad', 'metricoTipo', 'periodo'])) {
            $this->actualizarDatos();
        }
    }
    
    public function actualizarDatos()
    {
        $this->calcularMetricas();
        $this->cargarTopProductos();
    }
    
    /** Importe de un renglón con su descuento. */
    private const IMPORTE = 'ventas.cantidad * ventas.precioF * (1 - COALESCE(ventas.descuento, 0) / 100)';

    /** Ventas con los mismos filtros que la tabla: fechas, categoría y medio de pago. */
    private function ventasFiltradas($desde = null, $hasta = null)
    {
        $desde ??= $this->fechaInicio ? $this->fechaInicio . ' 00:00:00' : null;
        $hasta ??= $this->fechaFin ? $this->fechaFin . ' 23:59:59' : null;

        return Venta::query()
            ->join('articulos', 'ventas.articulo_id', '=', 'articulos.id')
            ->when($desde && $hasta, fn ($q) => $q->whereBetween('ventas.created_at', [$desde, $hasta]))
            ->when($this->categoriaId, fn ($q) => $q->where('articulos.categoria_id', $this->categoriaId))
            ->when($this->tipoVentaId, fn ($q) => $q->whereExists(fn ($o) => $o->from('operacions')
                ->whereColumn('operacions.id', 'ventas.operacion')
                ->where(fn ($w) => $w->where('operacions.tipoVenta_id', $this->tipoVentaId)
                    ->orWhereExists(fn ($p) => $p->from('operacion_pagos')
                        ->whereColumn('operacion_pagos.operacion_id', 'operacions.id')
                        ->where('operacion_pagos.tipoVenta_id', $this->tipoVentaId)))));
    }

    public function calcularMetricas()
    {
        $base = $this->ventasFiltradas();

        // Los ingresos descuentan los descuentos; las tarjetas respetan los mismos filtros que la tabla.
        $this->totalIngresos  = (float) (clone $base)->sum(DB::raw(self::IMPORTE));
        $this->totalVentas    = (int) (clone $base)->distinct()->count('ventas.operacion');
        $this->totalProductos = (float) (clone $base)->sum('ventas.cantidad');
        $this->ticketPromedio = $this->totalVentas > 0 ? $this->totalIngresos / $this->totalVentas : 0;

        $this->calcularTendencia();
    }

    public function calcularTendencia()
    {
        if (!$this->fechaInicio || !$this->fechaFin) {
            $this->tendencia = 0;
            return;
        }
        
        $inicio = Carbon::parse($this->fechaInicio);
        $fin = Carbon::parse($this->fechaFin);
        $diasPeriodo = $inicio->diffInDays($fin);
        
        $inicioAnterior = $inicio->copy()->subDays($diasPeriodo + 1);
        $finAnterior = $inicio->copy()->subDay();
        
        $ingresosAnterior = (float) $this->ventasFiltradas($inicioAnterior->startOfDay(), $finAnterior->endOfDay())
            ->sum(DB::raw(self::IMPORTE));
            
        if ($ingresosAnterior > 0) {
            $this->tendencia = (($this->totalIngresos - $ingresosAnterior) / $ingresosAnterior) * 100;
        } else {
            $this->tendencia = $this->totalIngresos > 0 ? 100 : 0;
        }
    }
    
    public function cargarTopProductos()
    {
        $query = Venta::select(
                'articulos.id',
                'articulos.articulo',
                'categorias.categoria',
                DB::raw('SUM(ventas.cantidad) as total_cantidad'),
                DB::raw('SUM(' . self::IMPORTE . ') as total_ingresos'),
                DB::raw('SUM(' . self::IMPORTE . ' - ventas.cantidad * ventas.precioI) as total_ganancia'),
                DB::raw('AVG(ventas.precioF) as precio_promedio'),
                DB::raw('COUNT(DISTINCT ventas.operacion) as numero_ventas')
            )
            ->join('articulos', 'ventas.articulo_id', '=', 'articulos.id')
            ->join('categorias', 'articulos.categoria_id', '=', 'categorias.id');
        
        // Filtro de fechas
        if ($this->fechaInicio && $this->fechaFin) {
            $query->whereBetween('ventas.created_at', [$this->fechaInicio . ' 00:00:00', $this->fechaFin . ' 23:59:59']);
        }
        
        // Filtro de categoría
        if ($this->categoriaId) {
            $query->where('articulos.categoria_id', $this->categoriaId);
        }
        
        // Filtro de tipo de venta
        if ($this->tipoVentaId) {
            $query->join('operacions', 'ventas.operacion', '=', 'operacions.id')
                  ->where(fn ($q) => $q->where('operacions.tipoVenta_id', $this->tipoVentaId)
                      ->orWhereExists(fn ($p) => $p->from('operacion_pagos')
                          ->whereColumn('operacion_pagos.operacion_id', 'operacions.id')
                          ->where('operacion_pagos.tipoVenta_id', $this->tipoVentaId)));
        }
        
        // Ordenar según métrica seleccionada
        switch($this->metricoTipo) {
            case 'ingresos':
                $query->orderBy('total_ingresos', 'desc');
                break;
            case 'ganancia':
                $query->orderBy('total_ganancia', 'desc');
                break;
            case 'cantidad':
            default:
                $query->orderBy('total_cantidad', 'desc');
                break;
        }
        
        $this->articulosMasVendidos = $query->groupBy('articulos.id', 'articulos.articulo', 'categorias.categoria')
            ->take($this->topCantidad)
            ->get();
    }
    
    /** Filas de la tabla, tal como se ven con los filtros actuales. */
    private function filasExport(): array
    {
        $this->cargarTopProductos();
        return collect($this->articulosMasVendidos)->map(fn ($a, $i) => [
            $i + 1, $a->articulo, $a->categoria, (float) $a->total_cantidad,
            round((float) $a->total_ingresos), round((float) $a->total_ganancia), (int) $a->numero_ventas,
        ])->all();
    }

    private const COLUMNAS = ['#', 'Artículo', 'Categoría', 'Unidades', 'Ingresos', 'Ganancia', 'Ventas'];

    public function exportarExcel()
    {
        // Sin PhpSpreadsheet instalado (composer install), sale un CSV que Excel abre igual.
        if (!class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            $filas = array_merge([self::COLUMNAS], $this->filasExport());
            return response()->streamDownload(function () use ($filas) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF"); // para que Excel lea bien los acentos
                foreach ($filas as $f) {
                    fputcsv($out, $f, ';');
                }
                fclose($out);
            }, 'mas-vendidos.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $libro = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $hoja = $libro->getActiveSheet();
        $hoja->setTitle('Más vendidos');
        $hoja->fromArray([['Más vendidos ' . $this->periodoTexto()], [], self::COLUMNAS], null, 'A1');
        $hoja->fromArray($this->filasExport(), null, 'A4');
        foreach (range('A', 'G') as $col) {
            $hoja->getColumnDimension($col)->setAutoSize(true);
        }
        $archivo = tempnam(sys_get_temp_dir(), 'mv');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($libro))->save($archivo);

        return response()->download($archivo, 'mas-vendidos.xlsx')->deleteFileAfterSend();
    }

    public function exportarPDF()
    {
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('livewire.print.mas-vendidos-pdf', [
            'titulo'   => 'Más vendidos ' . $this->periodoTexto(),
            'columnas' => self::COLUMNAS,
            'filas'    => $this->filasExport(),
            'total'    => $this->totalIngresos,
        ]);

        return response()->streamDownload(fn () => print($pdf->output()), 'mas-vendidos.pdf');
    }

    private function periodoTexto(): string
    {
        return $this->fechaInicio && $this->fechaFin
            ? Carbon::parse($this->fechaInicio)->format('d/m/Y') . ' al ' . Carbon::parse($this->fechaFin)->format('d/m/Y')
            : '(todo el historial)';
    }

    public function render()
    {
        return view('livewire.informes.mas-vendidos', [
            'articulosMasVendidos' => $this->articulosMasVendidos,
            'categorias' => $this->categorias,
            'tiposVenta' => $this->tiposVenta
        ]);
    }
}