<?php

namespace App\Livewire\Cierre;

use App\Services\Caja;
use Livewire\Component;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;


class CierreCaja extends Component
{
    public $fecha_formateada;
    public $efectivo,$tranferencia;
    public $debito;
    public $tarjeta;
    public $cuentaCorientes;
    public $ventasPorTipo ;
    public $hoy;

    // Totales del día separando Mano de Obra (categoría 1)
    public $totalDia = 0;        // todo lo vendido (productos + mano de obra)
    public $totalProductos = 0;  // todo menos mano de obra
    public $totalMdO = 0;        // solo mano de obra
    public $mdoTarjDeb = 0;      // mano de obra pagada con tarjeta/débito
    public $totalContador = 0;   // productos + mano de obra con tarjeta/débito
    public $totalMayorista = 0;  // ventas y pagos mayoristas cobrados (ya están en efectivo/transferencia)

    // Caja completa: movimientos que no son ventas y conteo del efectivo al cerrar.
    public $movimientos = [];
    public $fondoInicial = 0, $ingresos = 0, $gastos = 0, $retiros = 0, $devoluciones = 0, $efectivoEsperado = 0;
    public $movTipo = 'gasto', $movMedio = 'efectivo', $movMonto = '', $movDetalle = '';
    public $efectivoContado = '', $observacionesCierre = '';

    public function mount()
    {
        $this->cargar();
    }

    private function cargar(): void
    {
        $this->hoy = Carbon::today();
        $r = Caja::resumen(auth()->id());
        $this->fondoInicial     = $r['fondoInicial'];
        $this->ingresos         = $r['ingresos'];
        $this->gastos           = $r['gastos'];
        $this->retiros          = $r['retiros'];
        $this->devoluciones     = $r['devoluciones'];
        $this->efectivoEsperado = $r['efectivoEsperado'];
        $this->movimientos = Caja::listaMovimientos(auth()->id())->map(fn ($m) => [
            'id' => $m->id, 'hora' => $m->created_at->format('H:i'), 'tipo' => \App\Models\CajaMovimiento::TIPOS[$m->tipo] ?? $m->tipo,
            'medio' => $m->medio, 'monto' => (float) $m->monto, 'detalle' => $m->detalle, 'salida' => $m->esSalida(),
            'borrable' => $m->tipo !== 'devolucion',
        ])->all();

        $this->efectivo        = $r['efectivo'];
        $this->tranferencia    = $r['transferencia'];
        $this->debito          = $r['debito'];
        $this->tarjeta         = $r['tarjeta'];
        $this->cuentaCorientes = $r['cuentaCorriente'];
        $this->ventasPorTipo   = $r['cantidad'];

        $this->totalProductos = $r['productos'];
        $this->totalMdO       = $r['manoDeObra'];
        $this->mdoTarjDeb     = $r['mdoTarjDeb'];
        $this->totalMayorista = $r['mayorista'];
        $this->totalDia       = $this->totalProductos + $this->totalMdO;
        $this->totalContador  = $this->totalProductos + $this->mdoTarjDeb;

        $fecha = Carbon::create(date('y-m-d'));
        Carbon::setLocale('es');
        $this->fecha_formateada = ucfirst($fecha->isoFormat('dddd, D [de] MMMM [de] YYYY'));

    }
    public function agregarMovimiento(): void
    {
        $this->validate([
            'movTipo'    => 'required|in:apertura,ingreso,gasto,retiro',
            'movMedio'   => 'required|in:efectivo,transferencia,debito,tarjeta',
            'movMonto'   => 'required|numeric|min:1',
            'movDetalle' => $this->movTipo === 'apertura' ? 'nullable|string|max:255' : 'required|string|min:3|max:255',
        ], ['movDetalle.required' => 'Poné en qué fue (ej: flete, artículos de limpieza, retiro del dueño).']);
        \App\Models\CajaMovimiento::create([
            'usuario_id' => auth()->id(),
            'tipo'       => $this->movTipo,
            'medio'      => $this->movMedio,
            'monto'      => $this->movMonto,
            'detalle'    => $this->movDetalle ?: null,
        ]);
        $this->reset(['movMonto', 'movDetalle']);
        $this->cargar();
    }

    public function borrarMovimiento(int $id): void
    {
        // Solo los propios, sin cerrar; las devoluciones se hacen y deshacen desde la venta.
        \App\Models\CajaMovimiento::where('id', $id)->where('usuario_id', auth()->id())
            ->whereNull('cierre_caja_id')->where('tipo', '!=', 'devolucion')->delete();
        $this->cargar();
    }

    public $confirmarCierre=false;
    public function cerrarModal(){
        $this->confirmarCierre=true;
    }
    public function realizarCierre()
{
    // Vuelve a sumar al momento de cerrar y cierra solo lo de este usuario.
    $this->validate(['efectivoContado' => 'required|numeric|min:0', 'observacionesCierre' => 'nullable|string|max:255'],
        ['efectivoContado.required' => 'Contá el efectivo del cajón y escribí cuánto hay.']);
    Caja::cerrar(auth()->id(), $this->efectivoContado, $this->observacionesCierre);

    auth()->guard('web')->logout();

    // Redirige a la página de inicio de sesión
    return redirect('/');
}

    public function render()
    {
        return view('livewire.cierre.cierre-caja');
    }
}
