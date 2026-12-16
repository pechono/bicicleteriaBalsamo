<?php


namespace App\Livewire\Stock;

use Illuminate\Database\Eloquent\ModelNotFoundException;

use App\Models\Pedido;
use App\Models\PedidoCar;
use App\Models\Proveedor;
use Livewire\Component;

class ConfirmarPedido extends Component
{
    public function render()
    {

        $inTheCar=PedidoCar::select('articulos.id','articulos.codigo','articulos.articulo',
        'categorias.categoria','articulos.presentacion','unidads.unidad',
        'pedido_cars.cantidad','stocks.codigo_proveedor','articulos.precioI')
        
        ->join('articulos','articulos.id','pedido_cars.articulo_id')
        ->join('stocks','stocks.articulo_id','articulos.id')
        ->join('categorias','categorias.id','articulos.categoria_id')
        ->join('unidads','unidads.id','articulos.unidad_id')->get();
        $proveedores=Proveedor::all();
        return view('livewire.stock.confirmar-pedido',compact('inTheCar','proveedores'));
    }
    public $proveedor_id;
    protected $rules=['proveedor_id'=>'required'];
    public $operacion;
    public $modal=false;
    public function guardarPedido()
    {
        $this->validate();
        if (PedidoCar::count() === 0) {
            $this->addError('proveedor_id', 'El pedido no tiene artículos.');
            return;
        }
        // Número de pedido y renglones en una sola transacción; el carrito se vacía al grabar,
        // así recargar la página no manda el mismo pedido dos veces.
        $this->operacion = \Illuminate\Support\Facades\DB::transaction(function () {
            $nro = (int) Pedido::lockForUpdate()->max('pedido') + 1;
            foreach (PedidoCar::lockForUpdate()->get() as $car) {
                Pedido::create([
                    'articulo_id'=>$car->articulo_id,
                    'cantidad'=>$car->cantidad,
                    'proveedor_id'=>$this->proveedor_id,
                    'pedido'=>$nro
                ]);
            }
            PedidoCar::query()->delete();
            return $nro;
        });
       $this->modal=true;

    }

    public function cerrar(){

        PedidoCar::truncate();
        $this->modal=false;
        return redirect()->route('stock.pedido');
    }
}
