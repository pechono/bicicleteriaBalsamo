{{-- Operaciones pendientes de un cliente, para elegir cuáles se pagan. Componente con el trait CobraCuentaCorriente. --}}
<div class="w-full" wire:key="cobro-{{ $IdCliente }}">
    <div class="flex justify-between items-center">
        <div></div>
        <button wire:click="mostrar()" class="ml-auto text-white bg-blue-500 hover:bg-blue-700 rounded-md p-2">Colocar Precio</button>
    </div>

    @forelse ($operacions->groupBy('id') as $opId => $lineas)
        @php $op = $lineas->first(); @endphp
        <div class="mt-4 overflow-x-auto" wire:key="op-{{ $opId }}">
            <div class="flex justify-between items-center px-4 py-2 bg-slate-300 rounded">
                <div>
                    <div>Operacion: {{ $opId }} · {{ $op->created_at->format('d/m/Y H:i') }}</div>
                    <div>Cliente: {{ $op->apellido }}, {{ $op->nombre }} · Usuario: {{ $op->name }}</div>
                </div>
                <div>
                    @if ($boton)
                        @if ($this->estaDentro($opId))
                            <button wire:key="q-{{ $opId }}" wire:click="eliminar({{ $opId }})" class="text-white bg-red-700 hover:bg-red-500 rounded-md px-2">Quitar</button>
                        @else
                            <button wire:key="p-{{ $opId }}" wire:click="PonerPrecio({{ $opId }})" class="text-white bg-green-700 hover:bg-green-500 rounded-md px-2">Pagar</button>
                        @endif
                    @endif
                </div>
            </div>
            <table class="table-auto w-full border-collapse border">
                <thead>
                    <tr>
                        <th class="border px-4 py-2 text-left">Articulo</th>
                        <th class="border px-4 py-2 text-left">Cantidad</th>
                        <th class="border px-4 py-2 text-left">Precio Actual</th>
                        <th class="border px-4 py-2 text-left">Sub Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lineas as $linea)
                        <tr wire:key="linea-{{ $linea->venta_id }}">
                            <td class="border px-4 py-2">{{ $linea->articulo }} {{ $linea->presentacion }}-{{ $linea->unidad }}</td>
                            <td class="border px-4 py-2">{{ $linea->cantidad }}</td>
                            <td class="border px-4 py-2">${{ number_format($linea->precioF, 0, ',', '.') }}</td>
                            <td class="border px-4 py-2">${{ number_format($this->subtotal($linea), 0, ',', '.') }}{{ $linea->descuento > 0 ? " (-{$linea->descuento}%)" : '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <p class="mt-4">No hay operaciones pendientes.</p>
    @endforelse

    <div class="mt-4 px-4 py-2 bg-slate-300 rounded text-right text-lg">
        <div>Total elegido: ${{ number_format($total, 0, ',', '.') }}</div>
        @if ($entregado > 0)
            <div>Ya entregó: ${{ number_format($entregado, 0, ',', '.') }}</div>
        @endif
        <div class="font-semibold">A cobrar ahora: ${{ number_format($aCobrar, 0, ',', '.') }}</div>
    </div>
    <x-input-error for="seleccion" class="mt-2" />
</div>
