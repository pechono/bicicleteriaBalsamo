<?php

namespace App\Livewire\Venta;

use App\Livewire\Traits\CobraCuentaCorriente;
use App\Models\Cliente;
use App\Models\CuentaCorriente;
use App\Models\Operacion;
use App\Models\TipoVenta;
use Livewire\Component;

class ListCuentaCorriente extends Component
{
    use CobraCuentaCorriente;

    public $entrega;
    /** Medio con que se recibe la entrega. */
    public $tipoEntrega = '';
    /** Aviso cuando las entregas alcanzaron para cancelar la deuda. */
    public $aviso = '';
    public $verCuentaCorriente = false;
    public $confirmarPago = false;

    public function modalCuenta($clienteId)
    {
        $this->IdCliente = $clienteId;
        $this->entrega = null;
        $this->tipoEntrega = '';
        $this->aviso = '';
        $this->resetErrorBag();
        $this->verCuentaCorriente = true;
    }

    public function modalCuentaCorriente($id)
    {
        $this->abrirCobro($id);
    }

    public function render()
    {
        // Clientes que deben algo o que tienen plata entregada sin aplicar (saldo a favor).
        $conDeuda = Operacion::join('ventas', 'ventas.operacion', '=', 'operacions.id')
            ->where('operacions.venta', 0)->where('ventas.precioF', 0)
            ->pluck('operacions.cliente_id');
        $conEntregas = CuentaCorriente::where('cerrado', 0)->pluck('cliente_id');
        $clientes = Cliente::whereIn('id', $conDeuda->merge($conEntregas)->unique())
            ->orderBy('apellido')
            ->get(['id', 'apellido', 'nombre', 'telefono']);

        $pendientes = $this->verCuentaCorriente ? $this->pendientes() : collect();

        return view('livewire.venta.list-cuenta-corriente', [
            'clientes'   => $clientes,
            'clienteCuenta' => $this->verCuentaCorriente ? Cliente::find($this->IdCliente) : null,
            'deuda'      => $this->importe($pendientes),
            // Compras sin pagar, una por operación, a precio de hoy.
            'compras'    => $pendientes->groupBy('id')->map(fn ($l) => (object) [
                'id'        => $l->first()->id,
                'fecha'     => $l->first()->created_at,
                'detalle'   => $l->map(fn ($r) => rtrim(rtrim(number_format($r->cantidad, 2, ',', ''), '0'), ',') . ' ' . $r->articulo)->implode(', '),
                'importe'   => $this->importe($l),
            ])->sortBy('id')->values(),
            // Últimas compras ya pagadas, para ver qué se canceló.
            'pagadas'    => $this->verCuentaCorriente
                ? CuentaCorriente::where('cliente_id', $this->IdCliente)->where('deuda', '>', 0)->orderByDesc('id')->limit(10)->get()
                : collect(),
            'entregaSum' => $this->verCuentaCorriente ? $this->entregasAbiertas()->with('tipoVenta')->orderBy('id')->get() : collect(),
            'mediosEntrega' => TipoVenta::seleccionables()->reject(fn ($t) => $t->clave() === 'cuentaCorriente'),
        ] + $this->datosCobro());
    }

    private function validarEntrega(): void
    {
        $this->validate([
            'entrega'     => 'required|integer|min:1',
            'tipoEntrega' => 'required|integer|exists:tipo_ventas,id',
        ], [
            'tipoEntrega.required' => 'Elegí con qué medio paga.',
            'entrega.required' => 'Ingresá el importe.',
            'entrega.integer'  => 'Ingresá el importe sin puntos ni centavos.',
            'entrega.min'      => 'El importe tiene que ser mayor a 0.',
        ]);
    }

    public function pagar()
    {
        $this->validarEntrega();
        $this->confirmarPago = true;
    }

    public function entregaCuentaCorriente()
    {
        $this->validarEntrega();
        if (TipoVenta::esCuentaCorriente($this->tipoEntrega)) {
            $this->addError('tipoEntrega', 'Elegí con qué medio paga.');
            $this->confirmarPago = false;
            return;
        }
        CuentaCorriente::create([
            'usuario_id'   => auth()->id(),
            'cliente_id'   => $this->IdCliente,
            'entrega'      => (int) $this->entrega,
            'tipoVenta_id' => (int) $this->tipoEntrega,
            'deuda'        => 0,
            'operacion_id' => 0,
            'cerrado'      => 0,
        ]);

        $this->entrega = null;
        $this->tipoEntrega = '';
        $this->confirmarPago = false;

        // Si lo acumulado ya cubre la deuda (a precio de hoy), se cancela sola; lo que sobre queda a favor.
        $pendientes = $this->pendientes();
        $deuda      = $this->importe($pendientes);
        $entregado  = (int) $this->entregasAbiertas()->sum('entrega');
        if ($pendientes->isNotEmpty() && $entregado >= $deuda) {
            $this->seleccion = $pendientes->pluck('id')->unique()->values()->all();
            $this->ConfirmarPago();
            $this->aviso = 'Con esta entrega se canceló toda la deuda'
                . ($entregado > $deuda ? '. Le quedan $' . number_format($entregado - $deuda, 0, ',', '.') . ' a favor.' : '.');
        }
    }
}
