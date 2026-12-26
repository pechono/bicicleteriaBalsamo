<?php

namespace App\Livewire\Service;
use App\Models\Articulo;
use App\Models\Car;
use App\Models\Cliente;
use App\Models\Ofertas;
use App\Models\Operacion;
use App\Models\Stock;
use App\Models\TipoVenta;
use App\Models\Venta;
use App\Models\EgresoBici;
use app\Models\Bici;
use App\Models\NroEgreso;
use App\Models\NroIngreso;
use Carbon\CarbonPeriod;
use Illuminate\Validation\ValidationException;

use Illuminate\Support\Facades\DB;
use Livewire\WithPagination;
use PhpParser\Node\Stmt\If_;

use Livewire\Component;
use App\Livewire\Traits\PagoDividido;
use App\Services\Permanencia;
use App\Services\RegistroVenta;

class TerminarVentaProceso extends Component
{
    use WithPagination;
    use PagoDividido;

    public $active=1;
    public $q;

    public $sortBy='id';
    public $sortAsc=true;
    public $f;

    public $a;
    public $suel=0;
    public $cad='No';
    public $total=0;
    // public $inTheCar=[];

    protected $queryString = [
        'q'=>['except'=>''],
        'sortBy'=>['except'=>'id'],
        'sortAsc'=>['except'=>true],
    ];

    
    public $BloquearBoton;
    public function cancelarBoton(){
        if (Car::where('user_id', auth()->user()->id)->exists()) {
              $this->BloquearBoton=true;
        } else {
            $this->BloquearBoton=false;
        }
    }
    public $nroI, $clienteAp, $clienteNom, $clienteId,$clienteDni;
   public function mount($nro_ingreso)
    {
        $this->nroI = $nro_ingreso;

        // Si ya se entregó, no se deja cargar nada: se vuelve al listado con el aviso.
        if (NroIngreso::whereKey($nro_ingreso)->value('estado') === 'Entregado') {
            session()->flash('error', "La bici del ingreso #{$nro_ingreso} ya fue entregada y cobrada.");
            $this->redirectRoute('service.egresoBici');
            return;
        }

        $clientes = Cliente::select('clientes.id', 'clientes.apellido', 'clientes.nombre', 'clientes.dni')
            ->join('bicis', 'bicis.cliente_id', '=', 'clientes.id')
            ->join('ingreso_bicis', 'ingreso_bicis.bici_id', '=', 'bicis.id')
            ->where('ingreso_bicis.nro_ingreso', $nro_ingreso)
            ->distinct() // Por si un cliente tiene múltiples bicis en el mismo ingreso
            ->first();
            $this->clienteAp=$clientes->apellido;
            $this->clienteNom=$clientes->nombre;
            $this->clienteDni=$clientes->dni;
            $this->clienteId=$clientes->id;

        $procesos =  EgresoBici::select(
                'articulos.id',  // Importante para distinguir
                'ingreso_bicis.nro_ingreso',
                'stocks.codigo_proveedor',
                'articulos.codigo',
                'articulos.articulo',
                'egreso_bicis.precio_inicial',
                'egreso_bicis.precio_final',
                'egreso_bicis.cantidad',
                'egreso_bicis.descuento',
                'ingreso_bicis.bici_id'
            )
            ->join('articulos', 'articulos.id', '=', 'egreso_bicis.articulo_id')
            ->leftJoin('stocks', 'stocks.articulo_id', '=', 'articulos.id')
            ->join('ingreso_bicis', 'ingreso_bicis.id', '=', 'egreso_bicis.ingreso_bici_id')
            ->where('ingreso_bicis.nro_ingreso', $nro_ingreso)
            ->distinct('egreso_bicis.id')  // Distinct por ID de egreso
            ->get();
        
          Car::where('user_id', auth()->user()->id)->delete();
        $this->aumento = Permanencia::porcentaje($nro_ingreso);
        foreach($procesos as $aCard){
            Car::create([
                'articulo_id'=>$aCard->id,
                'operacionCar'=>0, // 0 = viene del taller (ya descontó stock); 100 = agregado ahora
                'cantidad'=>$aCard->cantidad,
                // conserva el precio definido al terminar (incluye mano de obra), con el aumento por permanencia
                'precio'=>Permanencia::precio($aCard->precio_final, $this->aumento),
                'descuento'=>$aCard->descuento,
                'user_id'=>auth()->user()->id,

            ]);
        }




    }
    /** % de aumento por permanencia con el que se cargó esta pantalla. */
    #[\Livewire\Attributes\Locked]
    public $aumento = 0;
    public $estaEnCarrito;
    public function render()
    {
        $articulos = collect(); // Colección vacía por defecto

        if ($this->q) {
            $articulos = Articulo::where('activo', $this->active)
                ->where(fn($query) => \App\Support\Busqueda::palabras($query, $this->q, ['articulo', 'codigo', 'detalles', 'categoria', 'codigo_proveedor']))
                ->orderBy($this->sortBy, $this->sortAsc ? 'ASC' : 'DESC')
                ->select('articulos.id','articulos.codigo', 'articulos.articulo', 'categorias.categoria', 'articulos.presentacion', 'unidads.unidad',
                    'articulos.descuento', 'articulos.unidadVenta', 'articulos.precioF', 'articulos.precioI', 'articulos.caducidad', 'articulos.detalles',
                    'articulos.suelto', 'articulos.activo', 'stocks.stock', 'stocks.stockMinimo', 'stocks.codigo_proveedor')
                ->join('categorias', 'categorias.id', '=', 'articulos.categoria_id')
                ->join('unidads', 'unidads.id', '=', 'articulos.unidad_id')
                ->join('stocks', 'stocks.articulo_id', '=', 'articulos.id')
                ->get();
        }

        $inTheCar = Car::where('user_id', auth()->user()->id)
        ->join('articulos', 'cars.articulo_id', '=', 'articulos.id')
        ->join('categorias', 'categorias.id', '=', 'articulos.categoria_id')
        ->join('unidads', 'unidads.id', '=', 'articulos.unidad_id')
        ->join('stocks', 'stocks.articulo_id', '=', 'articulos.id')
        ->select('articulos.id','articulos.codigo', 'articulos.articulo', 'categorias.categoria', 'articulos.presentacion', 'unidads.unidad',
            'articulos.descuento', 'articulos.unidadVenta', DB::raw('COALESCE(cars.precio, articulos.precioF) as precioF'), 'articulos.precioI', 'articulos.caducidad', 'articulos.detalles',
            'articulos.suelto', 'articulos.activo', 'stocks.stock', 'stocks.stockMinimo', 'cars.cantidad', 'cars.articulo_id', 'cars.descuento','stocks.codigo_proveedor')
        ->get();
    
        
        $countCar = $inTheCar->count();
        $tipoVentas=TipoVenta::seleccionables();
        $clientes=Cliente::all();
        $this->cancelarBoton();

        return view('livewire.service.terminar-venta-proceso',compact('inTheCar','articulos','countCar','tipoVentas','clientes'));
    }
    public function Total(){
        $inTheCar = Car::where('user_id', auth()->user()->id)
        ->join('articulos', 'cars.articulo_id', '=', 'articulos.id')
        ->join('categorias', 'categorias.id', '=', 'articulos.categoria_id')
        ->join('unidads', 'unidads.id', '=', 'articulos.unidad_id')
        ->join('stocks', 'stocks.articulo_id', '=', 'articulos.id')
        ->select('articulos.id', 'articulos.articulo', 'categorias.categoria', 'articulos.presentacion', 'unidads.unidad',
            'articulos.descuento', 'articulos.unidadVenta', DB::raw('COALESCE(cars.precio, articulos.precioF) as precioF'), 'articulos.precioI', 'articulos.caducidad', 'articulos.detalles',
            'articulos.suelto', 'articulos.activo', 'stocks.stock', 'stocks.stockMinimo', 'cars.cantidad', 'cars.articulo_id', 'cars.descuento', 'stocks.codigo_proveedor')
        ->get();

        
        $this->total=0;
        foreach($inTheCar as $car){
            $this->total+= ($car->cantidad*$car->precioF)-($car->cantidad*$car->precioF)*$car->descuento/100;
        }
    }
    public $id;
    public $art;
    public $categoria;
    public $presentacion;
    public $unidad;
    public $descuento;
    public $unidadVenta;
    public $precioF;
    public $precioI;
    public $caducidad;
    public $detalles;
    public $suelto;
    public $porcentaje;
    public $msj;
    public $descArt=0;
    public $cantidadArt;
    public $esMdO = false;   // el ítem es el artículo 1 "Mano de Obra" (precio a definir)
    public $precioMdO;       // precio a cobrar por esa mano de obra
    public $proveedor_id;
    public $stock;
    public $stockMinimo;



    public $agregarCant=false;
    public $articulosMuestra=[];
    public function addCar($id)
    {
        $this->articulosMuestra = Articulo::select('articulos.id','articulos.articulo','categorias.categoria','articulos.presentacion','unidads.unidad','articulos.descuento','articulos.unidadVenta',
            'articulos.precioF','articulos.precioI','articulos.caducidad','articulos.detalles','articulos.suelto','articulos.activo','stocks.stock','stocks.stockMinimo','stocks.codigo_proveedor')
        ->join('categorias', 'categorias.id', '=', 'articulos.categoria_id')
        ->join('unidads', 'unidads.id', '=', 'articulos.unidad_id')
        ->join('stocks', 'stocks.articulo_id', '=', 'articulos.id')
        ->where('articulos.activo', $this->active)
        ->find($id);

        $this->esMdO = Articulo::esManoDeObra($id);
        $this->precioMdO = $this->articulosMuestra->precioF;
        if ($this->esMdO) { $this->cantidadArt = 1; }

        $this->agregarCant=1;
    }
    public function modCar($id){
        $this->articulosMuestra = Articulo::select('articulos.id','articulos.articulo','categorias.categoria','articulos.presentacion','unidads.unidad','articulos.descuento','articulos.unidadVenta',
        'articulos.precioF','articulos.precioI','articulos.caducidad','articulos.detalles','articulos.suelto','articulos.activo','stocks.stock','stocks.stockMinimo','stocks.codigo_proveedor')
        ->join('categorias', 'categorias.id', '=', 'articulos.categoria_id')
        ->join('unidads', 'unidads.id', '=', 'articulos.unidad_id')
        ->join('stocks', 'stocks.articulo_id', '=', 'articulos.id')
        ->where('articulos.activo', $this->active)
        ->find($id);

        $update=Car::where('user_id', auth()->user()->id)->where('articulo_id','=',$id)->first();
        $this->cantidadArt=$update->cantidad;

        $this->esMdO = Articulo::esManoDeObra($id);
        $this->precioMdO = $update->precio ?? $this->articulosMuestra->precioF;
        if ($this->esMdO) { $this->cantidadArt = 1; }

    $this->agregarCant=2;

    }
    public function updateSave($idart,$stockArt){
        $cantidad = $this->esMdO ? 1 : $this->cantidadArt;
        if ($stockArt >= $cantidad) {
            $this->esMdO
                ? $this->validate(['precioMdO' => 'required|numeric|min:1'])
                : $this->validate(['cantidadArt' => 'required|numeric|gt:0']);

            $data = ['cantidad' => $cantidad];
            if ($this->esMdO) { $data['precio'] = (int) round($this->precioMdO); }

            Car::where('user_id', auth()->user()->id)
               ->where('articulo_id', '=', $idart)
               ->update($data);
            $this->agregarCant = false;
            $this->Total();
            $this->q = '';
        } else {
            $this->modCar($idart);
            $this->majStock = $this->cantidadArt;//"Stock Insuficiente para realizar esta operacion";
        }
    }

    public $majStock='--';
    public function save($idart,$stockArt){
        $cantidad = $this->esMdO ? 1 : $this->cantidadArt;
        if ($stockArt >= $cantidad){
            $this->esMdO
                ? $this->validate(['precioMdO' => 'required|numeric|min:1'])
                : $this->validate(['cantidadArt'=>'required|numeric|gt:0']);

            Car::create([
                'articulo_id'=>$idart,
                'cantidad'=>$cantidad,
                'precio'=> $this->esMdO ? (int) round($this->precioMdO) : null,
                'user_id'=>auth()->user()->id,
                'operacionCar'=>100
            ]);
            $this->agregarCant=false;
            $this->Total();
            $this->q='';

        }else{
            $this->addCar($idart);
            $this->majStock="Stock Insuficiente para realizar esta operacion";
        }
    }

    public function deletCar($id){
        Car::where('articulo_id', '=', $id)
            ->where('user_id', auth()->user()->id)
            ->delete();
    
        $this->cancelarBoton();
        $this->Total();
        $this->render();
    }

    public $cDescuento=false;
    public function descuentoArt($id){

        $articulos=Articulo::select('articulos.id','articulos.articulo','categorias.categoria','articulos.presentacion','unidads.unidad','articulos.descuento','articulos.unidadVenta',
                                    'articulos.precioF','articulos.precioI','articulos.caducidad','articulos.detalles','articulos.suelto','articulos.activo','stocks.stock','stocks.stockMinimo','stocks.codigo_proveedor')
            ->join('categorias', 'categorias.id', '=', 'articulos.categoria_id')
            ->join('unidads', 'unidads.id', '=', 'articulos.unidad_id')
            ->join('stocks', 'stocks.articulo_id', '=', 'articulos.id')
            ->where('articulos.activo', $this->active)
            ->find($id);

            $this->id=$articulos->id;
            $this->art=$articulos->articulo;
            $this->categoria=$articulos->categoria;
            $this->presentacion=$articulos->presentacion;
            $this->unidad=$articulos->unidad;
            $this->descuento=$articulos->descuento;
            $this->unidadVenta=$articulos->unidadVenta;
            $this->precioF=$articulos->precioF;
            $this->precioI=$articulos->precioI;
            $this->caducidad=$articulos->caducidad;
            $this->detalles=$articulos->detalles;
            $this->suelto=$articulos->suelto;
            $this->stockMinimo=$articulos->stockMinimo;
            $this->stock=$articulos->stock;
            $this->proveedor_id=$articulos->proveedor_id;

            $this->cDescuento=true;
            // $this->Total();
    }

    public function saveDescuento($idart){
        $this->validate(['descArt'=>'required|numeric|min:0|max:100']);
        Car::where('user_id', auth()->user()->id)->where('articulo_id',$idart)->update([
            'descuento'=>$this->descArt
        ]);
        $this->cDescuento=false;
        $this->Total();
    }
    public $confirmingArticuloOperacion=false;

    public $totalV=0;
    public $cuentaCorriente=0;
    public $tipo_id;
    public $cliente_id;
    public $ac='display:none';
    public $operacion;
    // -----------op
    public function tipoVenta(){
        if(TipoVenta::esCuentaCorriente($this->tipo_id)){
             $this->ac='';
        }else{
             $this->cuentaCorriente=0;
             $this->ac='display:none';
        }
     }

     /** Renglones del carrito de este usuario, con el precio que se va a cobrar. */
     private function renglones()
     {
        return Car::where('user_id', auth()->user()->id)
        ->join('articulos', 'cars.articulo_id', '=', 'articulos.id')
        ->join('categorias', 'categorias.id', '=', 'articulos.categoria_id')
        ->join('unidads', 'unidads.id', '=', 'articulos.unidad_id')
        ->join('stocks', 'stocks.articulo_id', '=', 'articulos.id')
        ->select('articulos.id', 'articulos.articulo', 'categorias.categoria', 'articulos.presentacion', 'unidads.unidad',
            'articulos.descuento', 'articulos.unidadVenta', DB::raw('COALESCE(cars.precio, articulos.precioF) as precioF'), 'cars.precio as precioPactado', 'articulos.categoria_id', 'articulos.precioI', 'articulos.caducidad', 'articulos.detalles',
            'articulos.suelto', 'articulos.activo', 'stocks.stock', 'stocks.stockMinimo', 'cars.cantidad', 'cars.operacionCar', 'cars.articulo_id', 'cars.descuento','stocks.codigo_proveedor')
        ->get()
        // Con aumento, en cuenta corriente también se respeta el precio avisado al cliente.
        ->each(fn ($c) => $c->conservarPrecio = $this->aumento > 0 && (int) $c->operacionCar === 0);
     }

     public function ConfirmarVenta()
     {
        $operacion = $this->cerrandoModal(function () {
            $this->validate(['tipo_id'=>'required|integer|exists:tipo_ventas,id']);

            return DB::transaction(function () {
                // Bloqueado: la misma bici no se puede entregar (ni cobrar) dos veces.
                $ingreso = NroIngreso::lockForUpdate()->findOrFail($this->nroI);
                if ($ingreso->estado === 'Entregado') {
                    throw ValidationException::withMessages(['carrito' => 'Esta bici ya fue entregada.']);
                }

                if ((float) $ingreso->aumento_porcentaje !== (float) $this->aumento) {
                    throw ValidationException::withMessages(['carrito' => 'Cambió el aumento por permanencia de esta bici. Volvé a abrir la entrega para cobrar el monto nuevo.']);
                }

                // Lo usado en el taller ya descontó stock al terminar; acá solo lo agregado ahora (100).
                $operacion = RegistroVenta::registrar((int) $this->clienteId, (int) $this->tipo_id, $this->renglones(),
                    $this->segundoPago(), '-', fn ($car) => (int) $car->operacionCar === 100);

                // Vincula los egresos de este ingreso con la operación
                NroEgreso::join('egreso_bicis', 'egreso_bicis.nro_egreso', '=', 'nro_egresos.id')
                    ->join('ingreso_bicis', 'ingreso_bicis.id', '=', 'egreso_bicis.ingreso_bici_id')
                    ->where('ingreso_bicis.nro_ingreso', $this->nroI)
                    ->update(['nro_egresos.operacion' => $operacion->id]);

                // La seña cobrada antes cubre parte de esta venta (no vuelve a sumar en la caja).
                \App\Services\Sena::aplicar((int) $this->nroI, $operacion);

                $ingreso->update(['estado' => 'Entregado']);

                return $operacion;
            });
        });

         Car::where('user_id', auth()->user()->id)->delete(); //Car::truncate();
         $this->tipo_id='';
         $this->cancelarBoton();

         return redirect()->route('venta.reporte',['operacion'=>$operacion,'volver'=>'venta.ventaExpress']);
     }

     public $activo=1;

     public $confirmingClienteAdd=false; 
     public $confirmarOpVenta=false;

     public function PreguntaConfirmarVenta(){
        $this->revisarPagos($this->renglones());
        $this->confirmarOpVenta=true;
      }

     public function cancelarOperacion()
     {   $this->cancelarBoton();
         Car::where('user_id', auth()->user()->id)->delete();
        
         return redirect()->route('venta.ventaExpress');
     }
     public function Ofeta($id){
        $ofertaArt = Ofertas::where('articulo_id', $id)->exists();
        return $ofertaArt ? true : false;
    }
    public function stockInsufisinte($id){
        $stock=Stock::where('articulo_id',$id)->first();

        return $stock->stock<=0 ? true : false;
    }
    public function estaEnCarrito ($articulo){
       return $inTheCar = Car::where('user_id', auth()->user()->id)->get()->contains('articulo_id', $articulo);

   }

    public function desdeProcesos($id)
    {
        // ✅ Versión mínima corregida (solo arregla el error, pero mantiene N+1)

        return EgresoBici::join('articulos', 'articulos.id', '=', 'egreso_bicis.articulo_id')
            ->join('ingreso_bicis', 'ingreso_bicis.id', '=', 'egreso_bicis.ingreso_bici_id')
            ->where('ingreso_bicis.nro_ingreso', $this->nroI)
            ->where('articulos.id', $id)
            ->exists();
    }
    




}
