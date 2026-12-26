<div class="mt-3 w-full rounded-lg border shadow-lg p-4 bg-white">
    <div class="flex flex-wrap justify-between items-center gap-2">
        <h4 class="font-semibold text-gray-700">Presupuesto y seña</h4>
        @if ($ing?->presupuesto_estado)
            @php $color = ['pendiente' => 'bg-yellow-100 text-yellow-800', 'aprobado' => 'bg-green-100 text-green-800', 'rechazado' => 'bg-red-100 text-red-800'][$ing->presupuesto_estado] ?? ''; @endphp
            <span class="text-xs font-bold px-2 py-1 rounded {{ $color }}">
                {{ ['pendiente' => 'Esperando respuesta del cliente', 'aprobado' => 'Aprobado por el cliente', 'rechazado' => 'Rechazado por el cliente'][$ing->presupuesto_estado] }}
                @if ($ing->presupuesto_respondido_at) · {{ \Carbon\Carbon::parse($ing->presupuesto_respondido_at)->format('d/m H:i') }} @endif
            </span>
        @endif
    </div>

    <div class="flex flex-wrap items-end gap-2 mt-3 text-sm">
        <div>
            <x-label value="Importe presupuestado" />
            <x-input type="number" min="1" step="1" wire:model="monto" class="mt-1 w-36 p-1" />
        </div>
        <div class="flex-1 min-w-[220px]">
            <x-label value="Qué incluye" />
            <x-input type="text" wire:model="detalle" class="mt-1 w-full p-1" placeholder="Ej: cambio de cadena, piñón y service" />
        </div>
        <x-primary-button wire:click="guardarPresupuesto">Guardar presupuesto</x-primary-button>
        @if ($ing?->presupuesto !== null)
            <x-secondary-button wire:click="responder('aprobado')">El cliente aprobó</x-secondary-button>
            <x-danger-button wire:click="responder('rechazado')">El cliente rechazó</x-danger-button>
        @endif
    </div>
    <x-input-error for="monto" class="mt-1" />

    <div class="border-t mt-4 pt-3 text-sm">
        @if ($ing?->sena > 0)
            <div>Seña cobrada: <b>${{ number_format($ing->sena, 0, ',', '.') }}</b>
                @if ($senaDisponible > 0) — se descuenta al entregar la bici. @else — ya se usó. @endif
            </div>
        @elseif ($ing?->estado !== 'Entregado')
            <div class="flex flex-wrap items-end gap-2">
                <div>
                    <x-label value="Seña" />
                    <x-input type="number" min="1" step="1" wire:model="senaMonto" class="mt-1 w-32 p-1" />
                </div>
                <div>
                    <x-label value="Medio" />
                    <select wire:model="senaMedio" class="mt-1 border rounded p-1">
                        <option value="">Elegir…</option>
                        @foreach ($medios as $m)
                            <option value="{{ $m->id }}">{{ $m->tipoVenta }}</option>
                        @endforeach
                    </select>
                </div>
                <x-secondary-button wire:click="cobrarSena">Cobrar seña</x-secondary-button>
            </div>
            <x-input-error for="senaMonto" class="mt-1" />
            <x-input-error for="senaMedio" class="mt-1" />
        @endif
    </div>
</div>
