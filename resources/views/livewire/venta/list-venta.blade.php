@php $pesos = fn ($n) => '$' . number_format($n, 0, ',', '.'); @endphp
<div class="bg-white rounded-lg shadow-xl p-4 sm:p-6">

    {{-- Encabezado y filtros --}}
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <div class="text-sm text-gray-500">Ventas</div>
            <div class="text-2xl font-semibold">{{ $this->titulo() }}</div>
        </div>

        <div class="flex flex-wrap items-end gap-2">
            <div class="flex rounded-md border overflow-hidden text-sm">
                <button wire:click="$set('modo','dia')" class="px-3 py-2 {{ $modo === 'dia' ? 'bg-blue-600 text-white' : 'bg-white' }}">Día</button>
                <button wire:click="$set('modo','rango')" class="px-3 py-2 border-l {{ $modo === 'rango' ? 'bg-blue-600 text-white' : 'bg-white' }}">Entre fechas</button>
                <button wire:click="$set('modo','mes')" class="px-3 py-2 border-l {{ $modo === 'mes' ? 'bg-blue-600 text-white' : 'bg-white' }}">Mes</button>
            </div>

            @if ($modo === 'dia')
                <div class="flex items-center gap-1">
                    <button wire:click="moverDia(-1)" class="px-3 py-2 rounded-md border bg-white" title="Día anterior">‹</button>
                    <input type="date" wire:model.live="dia" class="rounded-md border-gray-300 text-sm">
                    <button wire:click="moverDia(1)" class="px-3 py-2 rounded-md border bg-white" title="Día siguiente">›</button>
                    <button wire:click="hoy" class="px-3 py-2 rounded-md border bg-white text-sm">Hoy</button>
                </div>
            @elseif ($modo === 'rango')
                <div class="flex items-center gap-1 text-sm">
                    <input type="date" wire:model.live="desde" class="rounded-md border-gray-300 text-sm">
                    <span>a</span>
                    <input type="date" wire:model.live="hasta" class="rounded-md border-gray-300 text-sm">
                </div>
            @else
                <input type="month" wire:model.live="mes" class="rounded-md border-gray-300 text-sm">
            @endif

            <select wire:model.live="vendedor" class="rounded-md border-gray-300 text-sm">
                <option value="">Todos los vendedores</option>
                @foreach ($vendedores as $u)
                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Resumen --}}
    <div class="mt-6 grid grid-cols-2 md:grid-cols-4 gap-3">
        <div class="rounded-lg border p-4 bg-blue-50">
            <div class="text-sm text-gray-500">Total vendido</div>
            <div class="text-2xl font-semibold">{{ $pesos($totalGeneral) }}</div>
            <div class="text-sm text-gray-500">{{ $ops->count() }} {{ $ops->count() === 1 ? 'venta' : 'ventas' }}</div>
        </div>
        @foreach ($porMedio as $medio => $monto)
            <div class="rounded-lg border p-4">
                <div class="text-sm text-gray-500">{{ $medio }}</div>
                <div class="text-xl font-semibold">{{ $pesos($monto) }}</div>
            </div>
        @endforeach
        @if ($pendientes)
            <div class="rounded-lg border p-4">
                <div class="text-sm text-gray-500">A cuenta corriente</div>
                <div class="text-xl font-semibold">{{ $pendientes }} sin cobrar</div>
            </div>
        @endif
    </div>

    {{-- Una línea por venta --}}
    <div class="mt-6 overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-gray-500 border-b">
                    <th class="py-2 pr-3">{{ $variosDias ? 'Fecha' : 'Hora' }}</th>
                    <th class="py-2 pr-3">N°</th>
                    <th class="py-2 pr-3">Cliente</th>
                    <th class="py-2 pr-3">Artículos</th>
                    <th class="py-2 pr-3">Vendedor</th>
                    <th class="py-2 pr-3">Medio de pago</th>
                    <th class="py-2 text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($ops as $op)
                    @php
                        $renglones = $lineas[$op->id] ?? collect();
                        $abierta   = in_array($op->id, $abiertas);
                        $pendiente = $op->tipoVenta?->clave() === 'cuentaCorriente' && (int) $op->venta === 0;
                    @endphp
                    <tr wire:key="op-{{ $op->id }}" wire:click="alternar({{ $op->id }})" class="border-b cursor-pointer hover:bg-gray-50">
                        <td class="py-2 pr-3 whitespace-nowrap">{{ $op->created_at->format($variosDias ? 'd/m H:i' : 'H:i') }}</td>
                        <td class="py-2 pr-3">{{ $op->id }}</td>
                        <td class="py-2 pr-3">{{ $op->cliente ? $op->cliente->apellido . ', ' . $op->cliente->nombre : '—' }}</td>
                        <td class="py-2 pr-3 text-gray-600">
                            {{ $renglones->map(fn ($l) => rtrim(rtrim(number_format($l->cantidad, 2, ',', ''), '0'), ',') . ' ' . $l->articulo)->implode(', ') }}
                        </td>
                        <td class="py-2 pr-3">{{ $op->vendedor }}</td>
                        <td class="py-2 pr-3">{{ $op->medioPago() }}</td>
                        <td class="py-2 text-right font-semibold whitespace-nowrap">
                            @if ($pendiente)
                                <span class="text-gray-500 font-normal">sin cobrar</span>
                            @else
                                {{ $pesos($op->venta) }}
                            @endif
                        </td>
                    </tr>
                    @if ($abierta)
                        <tr wire:key="det-{{ $op->id }}" class="bg-gray-50">
                            <td colspan="7" class="px-4 py-3">
                                <table class="w-full text-sm">
                                    <tr class="text-gray-500">
                                        <td class="pb-1">Artículo</td>
                                        <td class="pb-1 text-right">Cant.</td>
                                        <td class="pb-1 text-right">Precio</td>
                                        <td class="pb-1 text-right">Desc.</td>
                                        <td class="pb-1 text-right">Subtotal</td>
                                    </tr>
                                    @foreach ($renglones as $l)
                                        <tr>
                                            <td>{{ $l->articulo }}</td>
                                            <td class="text-right">{{ rtrim(rtrim(number_format($l->cantidad, 2, ',', ''), '0'), ',') }}</td>
                                            <td class="text-right">{{ $pesos($l->precioF) }}</td>
                                            <td class="text-right">{{ $l->descuento ? $l->descuento . '%' : '—' }}</td>
                                            <td class="text-right">{{ $pesos($l->cantidad * $l->precioF * (1 - ($l->descuento ?? 0) / 100)) }}</td>
                                        </tr>
                                    @endforeach
                                </table>
                                @if ($op->pagos->isNotEmpty())
                                    <div class="mt-2 text-gray-600">
                                        Pagó: {{ $op->pagos->map(fn ($p) => ($p->tipoVenta->tipoVenta ?? '—') . ' ' . $pesos($p->monto))->implode(' + ') }}
                                    </div>
                                @endif
                                <a href="{{ route('comprobante', $op->id) }}" target="_blank" class="inline-block mt-2 text-blue-600 hover:underline" wire:click.stop>Ver comprobante</a>
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr><td colspan="7" class="py-6 text-center text-gray-500">No hay ventas en este período.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
