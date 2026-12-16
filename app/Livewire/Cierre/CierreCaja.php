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

    public function mount()
    {
        $this->hoy = Carbon::today();
        $r = Caja::resumen(auth()->id());

        $this->efectivo        = $r['efectivo'];
        $this->tranferencia    = $r['transferencia'];
        $this->debito          = $r['debito'];
        $this->tarjeta         = $r['tarjeta'];
        $this->cuentaCorientes = $r['cuentaCorriente'];
        $this->ventasPorTipo   = $r['cantidad'];

        $this->totalProductos = $r['productos'];
        $this->totalMdO       = $r['manoDeObra'];
        $this->mdoTarjDeb     = $r['mdoTarjDeb'];
        $this->totalDia       = $this->totalProductos + $this->totalMdO;
        $this->totalContador  = $this->totalProductos + $this->mdoTarjDeb;

        $fecha = Carbon::create(date('y-m-d'));
        Carbon::setLocale('es');
        $this->fecha_formateada = ucfirst($fecha->isoFormat('dddd, D [de] MMMM [de] YYYY'));

    }
    public $confirmarCierre=false;
    public function cerrarModal(){
        $this->confirmarCierre=true;
    }
    public function realizarCierre()
{
    // Vuelve a sumar al momento de cerrar y cierra solo lo de este usuario.
    Caja::cerrar(auth()->id());

    auth()->guard('web')->logout();

    // Redirige a la página de inicio de sesión
    return redirect('/');
}

    public function render()
    {
        return view('livewire.cierre.cierre-caja');
    }
}
