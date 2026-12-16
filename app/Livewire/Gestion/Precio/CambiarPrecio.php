<?php

namespace App\Livewire\Gestion\Precio;

use App\Models\Articulo;
use Livewire\Component;

class CambiarPrecio extends Component
{
    public $active=1;
    public $q;

    public $sortBy='id';
    public $sortAsc=true;
    public $f;

    public $a;
    public $suel=0;
    public $cad='No';

    protected $queryString = [
        'q'=>['except'=>''],
        'sortBy'=>['except'=>'id'],
        'sortAsc'=>['except'=>true],
    ];
    public function render()
    {
        $articulos=Articulo::where('articulos.activo',$this->active)
            ->when($this->q, function ($query){
                               return $query->where( function($query){
                                            \App\Support\Busqueda::palabras($query, $this->q, ['articulo','codigo','detalles','categoria','codigo_proveedor']);
                                        });
                                    })
            ->orderBy($this->sortBy, $this->sortAsc ? 'ASC' : 'DESC')
            ->select('articulos.id', 'articulos.articulo', 'categorias.categoria', 'articulos.presentacion', 'unidads.unidad','articulos.descuento', 'articulos.unidadVenta', 'articulos.precioF', 'articulos.precioI', 'articulos.caducidad', 'articulos.detalles',
            'articulos.suelto', 'articulos.activo','stocks.stock','stocks.stockMinimo','proveedors.iva_incluido')
            ->join('categorias', 'categorias.id', '=', 'articulos.categoria_id')->join('unidads', 'unidads.id', '=', 'articulos.unidad_id')->join('stocks', 'stocks.articulo_id','=','articulos.id')
            ->leftJoin('proveedors', 'proveedors.id', '=', 'stocks.proveedor_id')
            ->get();

        return view('livewire.gestion.precio.cambiar-precio',compact('articulos'));
    }
    
    public $modalPrecio=false;
    public $art=[];
    public function cambiarPrecio($id)
    {

        $this->modalPrecio=$id;
        $this->art=Articulo::select('articulos.id', 'articulos.articulo', 'categorias.categoria', 'articulos.presentacion', 'unidads.unidad','articulos.descuento', 'articulos.unidadVenta', 'articulos.precioF', 'articulos.precioI', 'articulos.caducidad', 'articulos.detalles',
        'articulos.suelto', 'articulos.activo','stocks.stock','stocks.stockMinimo')
        ->join('categorias', 'categorias.id', '=', 'articulos.categoria_id')->join('unidads', 'unidads.id', '=', 'articulos.unidad_id')->join('stocks', 'stocks.articulo_id','=','articulos.id')
        ->find($id);

        // El formulario arranca con los precios de ESTE artículo, no con los del anterior.
        $this->precioI = $this->art?->precioI;
        $this->precioF = $this->art?->precioF;
        $this->porcentaje = null;
        $this->resetErrorBag();
    }
    public $precioF, $precioI, $porcentaje;

    protected $rules=[
        'precioI'=>'required|numeric|min:0',
        'precioF'=>'required|numeric|min:0',

    ];

    public function calcular()
    {   $this->validate([ 'precioI'=>'required|numeric', 'porcentaje'=>'required|numeric',]);
        $this->precioF=(($this->precioI *$this->porcentaje)/(100))+$this->precioI;

        $this->art=Articulo::select('articulos.id', 'articulos.articulo', 'categorias.categoria', 'articulos.presentacion', 'unidads.unidad','articulos.descuento', 'articulos.unidadVenta', 'articulos.precioF', 'articulos.precioI', 'articulos.caducidad', 'articulos.detalles',
        'articulos.suelto', 'articulos.activo','stocks.stock','stocks.stockMinimo')
        ->join('categorias', 'categorias.id', '=', 'articulos.categoria_id')->join('unidads', 'unidads.id', '=', 'articulos.unidad_id')->join('stocks', 'stocks.articulo_id','=','articulos.id')
        ->find($this->modalPrecio);

    }

    public function nuevoPrecio($id)
    {
        $this->validate();
        $cambio=Articulo::findOrFail($id);
        $antes = [(int) $cambio->precioI, (int) $cambio->precioF];
        $cambio->update([
            'precioI'=>$this->precioI,
            'precioF'=>$this->precioF,
        ]);
        // Mismo historial que al editar desde Stock.
        if ($antes !== [(int) $this->precioI, (int) $this->precioF]) {
            \App\Models\HistoriasPrecio::create(['articulo_id' => $id, 'precioIcial' => (int) $this->precioI, 'precioFinal' => (int) $this->precioF]);
        }
        $this->modalPrecio=false;
        
    }
    public function cerrar(){
        $this->modalPrecio=false;
    }




}
         