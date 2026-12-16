<?php

namespace App\Livewire\Venta;

use App\Livewire\Traits\CobraCuentaCorriente;
use App\Models\Cliente;
use Livewire\Component;

class CuentaCorriente extends Component
{
    use CobraCuentaCorriente;

    public function modalCuenta($id)
    {
        $this->abrirCobro($id);
    }

    public function render()
    {
        $clientes = Cliente::join('operacions', 'operacions.cliente_id', 'clientes.id')
            ->join('ventas', 'ventas.operacion', 'operacions.id')
            ->select('clientes.id', 'clientes.apellido', 'clientes.nombre', 'clientes.telefono')
            ->where('operacions.venta', 0)->where('ventas.precioF', 0)
            ->distinct()->get();

        return view('livewire.venta.cuenta-corriente', ['clientes' => $clientes] + $this->datosCobro());
    }
}
