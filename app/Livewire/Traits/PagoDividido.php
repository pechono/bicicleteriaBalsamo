<?php

namespace App\Livewire\Traits;

use App\Services\RegistroVenta;
use Illuminate\Validation\ValidationException;

/**
 * Cobrar una venta con dos medios de pago. El cajero carga cuánto entra por el
 * segundo medio; el resto del total corresponde al primero ($tipo_id).
 * Vista: livewire.venta.partials.pago-dividido
 */
trait PagoDividido
{
    public $dividirPago = false;
    public $tipo_id2 = '';
    public $monto2 = '';

    public function updatedDividirPago(): void
    {
        $this->reset(['tipo_id2', 'monto2']);
        $this->resetErrorBag(['tipo_id2', 'monto2']);
    }

    protected function segundoPago(): ?array
    {
        // En cuenta corriente el segundo medio es la entrega que deja el cliente.
        if (!$this->dividirPago) {
            return null;
        }
        $this->validate([
            'tipo_id2' => 'required|integer',
            'monto2'   => 'required|integer|min:1',
        ], [
            'tipo_id2.required' => 'Elegí con qué medio se paga.',
            'monto2.required'   => 'Ingresá el importe.',
            'monto2.integer'    => 'Ingresá el importe sin puntos ni centavos.',
            'monto2.min'        => 'El importe tiene que ser mayor a 0.',
        ]);

        return ['tipo_id' => (int) $this->tipo_id2, 'monto' => (int) $this->monto2];
    }

    /** Revisa los pagos antes de abrir el "¿está seguro?" para que el error se vea en el formulario. */
    protected function revisarPagos(iterable $items): void
    {
        $this->validate(['tipo_id' => 'required|integer|exists:tipo_ventas,id'], [
            'tipo_id.required' => 'Elegí el tipo de venta.',
        ]);
        RegistroVenta::validarSegundoPago((int) $this->tipo_id, RegistroVenta::total($items), $this->segundoPago());
    }

    /** Si algo falla al confirmar, cierra el modal para que se lea el mensaje. */
    protected function cerrandoModal(callable $accion)
    {
        try {
            return $accion();
        } catch (ValidationException $e) {
            $this->confirmarOpVenta = false;
            throw $e;
        }
    }
}
