<?php

namespace App\Livewire\Print;

use App\Models\Empresa;
use Livewire\Component;
use App\Models\Operacion;
use App\Models\TipoVenta;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportVentaO extends Component
{
    public $datos=[];
    public $total;
    public $emp=[];


    private function build($operacion)
    {


        $ventaOp=Operacion::join('ventas','ventas.operacion','=','operacions.id')
        ->join('tipo_ventas','tipo_ventas.id','=','operacions.tipoVenta_id')
        ->join('users','users.id','=','operacions.usuario_id')
        ->join('clientes','clientes.id','=','operacions.cliente_id')
        ->join('articulos','articulos.id','=', 'ventas.articulo_id')
        ->join('unidads','unidads.id','=','articulos.unidad_id')
        ->select('operacions.id','operacions.venta','clientes.apellido','clientes.nombre',
        'users.name','operacions.created_at AS Fecha', 'tipo_ventas.tipoVenta','ventas.articulo_id',
        'articulos.articulo', 'ventas.precioF','ventas.cantidad', 'articulos.presentacion','unidads.unidad','ventas.descuento',
        DB::raw('COALESCE(ventas.precio_pactado, articulos.precioF) as precioActual'))
        ->where('operacions.id',$operacion)->get();

        $datos=Operacion::join('ventas','ventas.operacion','=','operacions.id')
        ->join('tipo_ventas','tipo_ventas.id','=','operacions.tipoVenta_id')
        ->join('users','users.id','=','operacions.usuario_id')
        ->join('clientes','clientes.id','=','operacions.cliente_id')
        ->join('articulos','articulos.id','=', 'ventas.articulo_id')
        ->join('unidads','unidads.id','=','articulos.unidad_id')
        ->select('operacions.id','operacions.venta','clientes.apellido','clientes.nombre', 'clientes.telefono',
        'users.name','operacions.created_at AS Fecha', 'tipo_ventas.tipoVenta',
        'articulos.articulo', 'ventas.precioF','ventas.cantidad', 'articulos.presentacion','unidads.unidad','ventas.descuento')
        ->where('operacions.id',$operacion)->first();

        $emp=Empresa::first();


        $op    = Operacion::with(['tipoVenta', 'pagos.tipoVenta'])->find($operacion);
        $medio = $op?->medioPago();
        $pagos = $op?->pagos ?? collect(); // solo si se pagó con dos medios
        $entrega = $op?->entregaInicial()->with('tipoVenta')->first(); // cuenta corriente con entrega

        // Cuenta corriente sin cobrar: se guarda en 0, así que se muestra a precio del día.
        $pendiente = $op && (int) $op->venta === 0 && TipoVenta::esCuentaCorriente($op->tipoVenta_id);
        if ($pendiente) {
            $ventaOp->each(fn ($l) => $l->precioF = $l->precioActual);
        }
        $total = $pendiente
            ? (int) round($ventaOp->sum(fn ($l) => $l->cantidad * $l->precioF * (1 - ($l->descuento ?? 0) / 100)))
            : (int) ($datos->venta ?? 0);

        return Pdf::loadView('livewire.print.report-venta-o', compact('ventaOp','emp','datos','medio','pagos','entrega','pendiente','total'));
    }

    public function generateReport($operacion)
    {
        return $this->build($operacion)->stream();
    }

    /** Devuelve el comprobante como bytes (para enviarlo por WhatsApp). */
    public function pdfBytes($operacion)
    {
        return $this->build($operacion)->output();
    }
}
