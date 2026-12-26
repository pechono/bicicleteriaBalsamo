<div class="w-11/12 mx-auto sm:px-6 lg:px-8 mt-4">
    <div class="bg-white dark:bg-gray-800 rounded-lg border p-4">
        <div class="text-xl font-semibold text-gray-700 dark:text-gray-200 mb-3">Historial por bicicleta</div>
        <x-input type="search" wire:model.live.debounce.300ms="q" class="w-full md:w-1/2" placeholder="Buscar por cliente, teléfono, marca o color (mínimo 2 letras)" />

        @if ($bicis->isNotEmpty())
            <table class="w-full text-sm mt-4">
                <tr class="text-left text-gray-500"><th class="py-1">Cliente</th><th>Teléfono</th><th>Bici</th><th class="text-center">Visitas</th><th></th></tr>
                @foreach ($bicis as $b)
                    <tr class="border-t {{ $biciId == $b->id ? 'bg-green-50' : '' }}">
                        <td class="py-1">{{ $b->cliente->apellido ?? '' }}, {{ $b->cliente->nombre ?? '' }}</td>
                        <td>{{ $b->cliente->telefono ?? '' }}</td>
                        <td>{{ $b->tipoBike->tipo ?? '' }} {{ $b->marca->marca ?? '' }} · {{ $b->color }}</td>
                        <td class="text-center">{{ $b->visitas }}</td>
                        <td class="text-right"><button wire:click="verBici({{ $b->id }})" class="text-blue-600 underline">Ver historial</button></td>
                    </tr>
                @endforeach
            </table>
        @elseif (mb_strlen(trim($q)) >= 2)
            <p class="mt-4 text-sm text-gray-500">No se encontraron bicis.</p>
        @endif
    </div>

    @if ($bici)
        <div class="bg-white dark:bg-gray-800 rounded-lg border p-4 mt-4">
            <div class="text-lg font-semibold text-gray-700 dark:text-gray-200">
                {{ $bici->tipoBike->tipo ?? '' }} {{ $bici->marca->marca ?? '' }} · {{ $bici->color }}
                <span class="text-sm font-normal text-gray-500">— {{ $bici->cliente->apellido ?? '' }}, {{ $bici->cliente->nombre ?? '' }}</span>
            </div>
            @if ($bici->detalles && $bici->detalles !== '-') <div class="text-sm text-gray-500">{{ $bici->detalles }}</div> @endif

            @forelse ($visitas as $v)
                <div class="border rounded mt-3 p-3 text-sm">
                    <div class="flex flex-wrap justify-between gap-2">
                        <div><b>Ingreso N° {{ $v['nro'] }}</b> · {{ $v['fecha'] }} · {{ $v['estado'] }}</div>
                        <div class="text-gray-600">
                            @if ($v['mecanico']) Mecánico: {{ $v['mecanico'] }} · @endif
                            @if ($v['operacion']) Venta N° {{ $v['operacion'] }}: ${{ number_format($v['cobrado'], 0, ',', '.') }} @endif
                        </div>
                    </div>
                    @if ($v['pedido']) <div class="mt-1"><span class="text-gray-500">Pedido:</span> {{ implode(', ', $v['pedido']) }}</div> @endif
                    @if (trim($v['detalles'])) <div class="mt-1"><span class="text-gray-500">Notas:</span> {{ $v['detalles'] }}</div> @endif
                    @if ($v['hecho'])
                        <div class="mt-1 text-gray-500">Hecho:</div>
                        <ul class="ml-4 list-disc">
                            @foreach ($v['hecho'] as $h)
                                <li>{{ rtrim(rtrim(number_format($h['cantidad'], 2, ',', ''), '0'), ',') }} × {{ $h['articulo'] }} — ${{ number_format($h['precio'], 0, ',', '.') }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @empty
                <p class="mt-3 text-sm text-gray-500">Esta bici todavía no tiene ingresos.</p>
            @endforelse
        </div>
    @endif
</div>
