{{-- Confirmación del cobro de cuenta corriente, con el medio de pago. Componente con el trait CobraCuentaCorriente. --}}
<p>¿Confirmás el cobro de ${{ number_format($aCobrar, 0, ',', '.') }}?</p>
@if ($aCobrar > 0)
    <label for="tipoCobro" class="block mt-4 text-sm text-gray-500">Medio de pago</label>
    <select id="tipoCobro" wire:model="tipoCobro" class="block w-full rounded-md">
        <option value="">Seleccionar...</option>
        @foreach (\App\Models\TipoVenta::all() as $medio)
            @if ($medio->clave() !== 'cuentaCorriente')
                <option value="{{ $medio->id }}">{{ $medio->tipoVenta }}</option>
            @endif
        @endforeach
    </select>
    <x-input-error for="tipoCobro" class="mt-2" />
@endif
