{{-- Dos medios de pago, o entrega + resto a cuenta corriente. Espera $tipoVentas, $total y un componente con el trait PagoDividido. --}}
@php
    $medioUno = $tipoVentas->firstWhere('id', (int) $tipo_id);
    $esCtaCte = $medioUno && $medioUno->clave() === 'cuentaCorriente';
    $resto    = (int) round($total) - (int) $monto2;
    $medioDos = $tipoVentas->firstWhere('id', (int) $tipo_id2)?->tipoVenta;
@endphp
@if ($medioUno)
    <div class="mt-4 px-2">
        <label class="flex items-center space-x-2 cursor-pointer">
            <input type="checkbox" wire:model.live="dividirPago" class="rounded border-gray-300">
            <span>{{ $esCtaCte ? 'Deja una entrega' : 'Pagar con dos medios' }}</span>
        </label>

        @if ($dividirPago)
            <label for="tipo_id2" class="block mt-4 text-sm text-gray-500">{{ $esCtaCte ? 'Medio de la entrega' : 'Segundo medio de pago' }}</label>
            <select id="tipo_id2" wire:model.live="tipo_id2" class="block w-full rounded-md">
                <option value="">Seleccionar...</option>
                @foreach ($tipoVentas as $tipo)
                    @if ($tipo->id !== $medioUno->id && $tipo->clave() !== 'cuentaCorriente')
                        <option value="{{ $tipo->id }}">{{ $tipo->tipoVenta }}</option>
                    @endif
                @endforeach
            </select>
            <x-input-error for="tipo_id2" class="mt-2" />

            <label for="monto2" class="block mt-4 text-sm text-gray-500">{{ $esCtaCte ? 'Importe de la entrega' : 'Importe con el segundo medio' }}</label>
            <input id="monto2" type="number" min="1" step="1" inputmode="numeric" wire:model.live.debounce.300ms="monto2"
                   class="block w-full rounded-md" placeholder="0">
            <x-input-error for="monto2" class="mt-2" />

            @if ((int) $monto2 > 0 && $resto > 0)
                <p class="mt-2 font-semibold">
                    @if ($esCtaCte)
                        Entrega {{ $medioDos ?? '' }}: ${{ number_format((int) $monto2, 0, ',', '.') }}
                        + a cuenta corriente: ${{ number_format($resto, 0, ',', '.') }}
                    @else
                        {{ $medioUno->tipoVenta }}: ${{ number_format($resto, 0, ',', '.') }}
                        + {{ $medioDos ?? 'segundo medio' }}: ${{ number_format((int) $monto2, 0, ',', '.') }}
                    @endif
                </p>
                @if ($esCtaCte)
                    <p class="text-sm text-gray-500">Lo que queda en cuenta corriente se cobra al precio del día en que se pague.</p>
                @endif
            @endif
        @endif
    </div>
@endif
<x-input-error for="carrito" class="mt-2" />
