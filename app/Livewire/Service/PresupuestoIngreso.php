<?php

namespace App\Livewire\Service;

use App\Models\NroIngreso;
use App\Models\TipoVenta;
use App\Services\Sena;
use Livewire\Component;

/** Cuadro de presupuesto y seña de un ingreso del taller. */
class PresupuestoIngreso extends Component
{
    public int $nro;
    public $monto = '', $detalle = '';
    public $senaMonto = '', $senaMedio = '';

    public function mount(int $nro): void
    {
        $this->nro = $nro;
        $n = NroIngreso::find($nro);
        $this->monto = $n?->presupuesto !== null ? (int) $n->presupuesto : '';
        $this->detalle = $n?->presupuesto_detalle ?? '';
    }

    public function guardarPresupuesto(): void
    {
        $this->validate(['monto' => 'required|numeric|min:1', 'detalle' => 'nullable|string|max:255'],
            ['monto.required' => 'Ingresá el importe del presupuesto.']);
        $n = NroIngreso::findOrFail($this->nro);
        $cambio = (float) $n->presupuesto !== (float) $this->monto;
        $n->update([
            'presupuesto' => $this->monto,
            'presupuesto_detalle' => $this->detalle ?: null,
            // Si cambia el importe, hay que volver a preguntarle al cliente.
            'presupuesto_estado' => $cambio || !$n->presupuesto_estado ? 'pendiente' : $n->presupuesto_estado,
            'presupuesto_respondido_at' => $cambio ? null : $n->presupuesto_respondido_at,
        ]);
        $this->dispatch('notify', message: 'Presupuesto guardado. Queda pendiente de aprobación del cliente.');
    }

    public function responder(string $estado): void
    {
        abort_unless(in_array($estado, ['aprobado', 'rechazado'], true), 400);
        $n = NroIngreso::findOrFail($this->nro);
        if ($n->presupuesto === null) {
            $this->addError('monto', 'Primero cargá el presupuesto.');
            return;
        }
        $n->update(['presupuesto_estado' => $estado, 'presupuesto_respondido_at' => now()]);
    }

    public function cobrarSena(): void
    {
        $this->validate(['senaMonto' => 'required|numeric|min:1', 'senaMedio' => 'required|integer'],
            ['senaMonto.required' => 'Ingresá el importe de la seña.', 'senaMedio.required' => 'Elegí con qué medio paga.']);
        Sena::cobrar($this->nro, (float) $this->senaMonto, (int) $this->senaMedio);
        $this->reset(['senaMonto', 'senaMedio']);
        $this->dispatch('notify', message: 'Seña cobrada. Entra en tu cierre de caja de hoy y se descuenta al entregar la bici.');
    }

    public function render()
    {
        return view('livewire.service.presupuesto-ingreso', [
            'ing'    => NroIngreso::find($this->nro),
            'medios' => TipoVenta::seleccionables()->reject(fn ($t) => in_array($t->clave(), ['cuentaCorriente', 'otro'], true)),
            'senaDisponible' => Sena::disponible($this->nro),
        ]);
    }
}
