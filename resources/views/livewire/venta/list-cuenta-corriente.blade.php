<div class="bg-white dark:bg-gray-800 overflow-hidden shadow-xl sm:rounded-lg">
    <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-xl sm:rounded-lg">
        <div class="w-full p-2 sm:px-5 bg-white dark:bg-gray-800 dark:bg-gradient-to-bl dark:from-gray-700/50 dark:via-transparent border-b border-gray-200 dark:border-gray-700">
            <div class="mt-4 text-2xl flex justify-between shadow-inner">
                <div>Pagos - Cuenta Corriente</div>

            </div>
            <table class="table-auto w-full">
                <thead>

                    <tr>
                        <td class="px-4 py-2">
                            <div class="flex items-center">Id</div>
                        </td>
                        <td class="px-4 py-2">
                            <div class="flex items-center">Apellido</div>
                        </td>
                        <td class="px-4 py-2">
                            <div class="flex items-center">Nombre</div>
                        </td>
                        <td class="px-4 py-2">
                            <div class="flex items-center">Telefono</div>
                        </td>
                        <td class="px-4 py-2">
                            <div class="flex items-center">Accion</div>
                        </td>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($clientes as $cliente)
                    <tr>
                        <td class="rounded border px-4 py-2">{{ $cliente->id }}</td>
                        <td class="rounded border px-4 py-2">{{ $cliente->apellido }}</td>
                        <td class="rounded border px-4 py-2">{{ $cliente->nombre }}</td>
                        <td class="rounded border px-4 py-2">{{ $cliente->telefono }}</td>
                        <td class="rounded border px-4 py-2">
                            <x-secondary-button wire:click='modalCuenta({{ $cliente->id }})'>
                                Ver
                            </x-secondary-button>
                        </td>
                    </tr>
                    @empty
                    <tr><td class="px-4 py-2" colspan="5">No hay clientes con deuda</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-dialog-modal wire:model.live="verCuentaCorriente" maxWidth="2xl">
        <x-slot name="title">
            <div class="mt-4 text-2xl flex justify-between shadow-inner">
                <div>Cuenta Corriente</div>
            </div>
        </x-slot>
        <x-slot name="content">
            <div class="rounded-t-lg">
                @if ($aviso)
                    <div class="mb-3 rounded border bg-green-100 px-4 py-2 text-green-800">{{ $aviso }}</div>
                @endif
                @if ($clienteCuenta)
                @php
                    $aFavor = (int) $entregaSum->sum('entrega');
                    $saldo  = $deuda - $aFavor;
                    $pesos  = fn ($n) => '$' . number_format($n, 0, ',', '.');
                @endphp
                <div class="text-lg font-semibold">{{ $clienteCuenta->apellido }}, {{ $clienteCuenta->nombre }}</div>

                {{-- Estado de cuenta: compras, total de la deuda y cada entrega restando --}}
                @php $corre = $deuda; @endphp
                <table class="table-auto w-full mt-4">
                    <thead>
                        <tr class="bg-slate-300">
                            <th class="px-4 py-2 text-left">Fecha</th>
                            <th class="px-4 py-2 text-left">Detalle</th>
                            <th class="px-4 py-2 text-right">Importe</th>
                            <th class="px-4 py-2 text-right">Saldo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($compras as $c)
                            <tr wire:key="compra-{{ $c->id }}">
                                <td class="border px-4 py-2 whitespace-nowrap">{{ $c->fecha->format('d/m/Y') }}</td>
                                <td class="border px-4 py-2">Compra Op. {{ $c->id }}: {{ $c->detalle }}</td>
                                <td class="border px-4 py-2 text-right whitespace-nowrap">{{ $pesos($c->importe) }}</td>
                                <td class="border px-4 py-2"></td>
                            </tr>
                        @empty
                            <tr><td class="border px-4 py-2" colspan="4">No debe compras.</td></tr>
                        @endforelse
                        <tr class="bg-slate-300 font-semibold">
                            <td class="px-4 py-2" colspan="3">Total de la deuda (a precio de hoy)</td>
                            <td class="px-4 py-2 text-right whitespace-nowrap">{{ $pesos($deuda) }}</td>
                        </tr>
                        @foreach ($entregaSum as $ent)
                            @php $corre -= (int) $ent->entrega; @endphp
                            <tr wire:key="ent-{{ $ent->id }}">
                                <td class="border px-4 py-2 whitespace-nowrap">{{ $ent->created_at->format('d/m/Y H:i') }}</td>
                                <td class="border px-4 py-2">
                                    @if ((int) $ent->operacion_id === -1)
                                        Saldo a favor de un pago anterior
                                    @elseif ((int) $ent->operacion_id > 0)
                                        Entrega al comprar (Op. {{ $ent->operacion_id }}){{ $ent->tipoVenta ? ' · ' . $ent->tipoVenta->tipoVenta : '' }}
                                    @else
                                        Entrega{{ $ent->tipoVenta ? ' · ' . $ent->tipoVenta->tipoVenta : '' }}
                                    @endif
                                </td>
                                <td class="border px-4 py-2 text-right whitespace-nowrap">− {{ $pesos($ent->entrega) }}</td>
                                <td class="border px-4 py-2 text-right whitespace-nowrap">{{ $corre < 0 ? 'a favor ' . $pesos(-$corre) : $pesos($corre) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                {{-- Resultado --}}
                <div class="mt-4 px-4 py-3 rounded bg-slate-300 flex justify-between items-center">
                    <div class="text-xl font-semibold">
                        @if ($saldo > 0)
                            Saldo a pagar: {{ $pesos($saldo) }}
                        @elseif ($saldo < 0)
                            Saldo a favor del cliente: {{ $pesos(-$saldo) }}
                        @else
                            Sin saldo
                        @endif
                    </div>
                    @if ($deuda > 0)
                        <x-secondary-button wire:click='modalCuentaCorriente({{ $IdCliente }})'>
                            Cancelar deuda
                        </x-secondary-button>
                    @endif
                </div>
                <p class="mt-2 text-sm text-gray-500">Las compras se cobran al precio del día. Cuando lo entregado alcanza el total, la deuda se cancela sola.</p>

                {{-- Nueva entrega --}}
                <div class="mt-4 grid grid-cols-3 gap-2 items-start">
                    <div>
                        <select wire:model="tipoEntrega" class="block w-full rounded-md">
                            <option value="">Medio de pago...</option>
                            @foreach ($mediosEntrega as $medio)
                                <option value="{{ $medio->id }}">{{ $medio->tipoVenta }}</option>
                            @endforeach
                        </select>
                        <x-input-error for="tipoEntrega" class="mt-2" />
                    </div>
                    <div>
                        <x-input id="entrega" type="text" class="block w-full" wire:model='entrega' placeholder="Importe"/>
                        <x-input-error for="entrega" class="mt-2" />
                    </div>
                    <div>
                        <button wire:click='pagar()' class="px-4 py-2 bg-green-600 hover:bg-green-300 text-white rounded">Entregar</button>
                    </div>
                </div>

                {{-- Lo ya cancelado --}}
                @if ($pagadas->isNotEmpty())
                    <div class="mt-4 px-4 py-2 bg-slate-300 rounded font-semibold">Últimas compras pagadas</div>
                    <table class="table-auto w-full">
                        @foreach ($pagadas as $p)
                            <tr wire:key="pag-{{ $p->id }}">
                                <td class="border px-4 py-2 whitespace-nowrap">{{ $p->created_at->format('d/m/Y H:i') }}</td>
                                <td class="border px-4 py-2">Op. {{ $p->operacion_id }}</td>
                                <td class="border px-4 py-2 text-right whitespace-nowrap">{{ $pesos($p->deuda) }}</td>
                            </tr>
                        @endforeach
                    </table>
                @endif
                @endif
            </div>
        </x-slot>
        <x-slot name="footer">
            <x-danger-button wire:click="$toggle('verCuentaCorriente', false)" wire:loading.attr="disabled">
                {{ __('Cancelar') }}
            </x-danger-button>
        </x-slot>
    </x-dialog-modal>

    <x-dialog-modal wire:model.live="confirmarPago">
        <x-slot name="title">
            Confirmar Pago
        </x-slot>
        <x-slot name="content">
            ¿Estás seguro de que deseas realizar esta entrega?
        </x-slot>
        <x-slot name="footer">
            <x-secondary-button wire:click="$toggle('confirmarPago', false)" wire:loading.attr="disabled">
                {{ __('Cancelar') }}
            </x-secondary-button>
            <x-danger-button class="ml-2" wire:click="entregaCuentaCorriente()" wire:loading.attr="disabled">
                {{ __('Confirmar') }}
            </x-danger-button>
        </x-slot>
    </x-dialog-modal>
    {{-- ------ --}}
    <x-dialog-modal wire:model.live="verOperacion" >
        <x-slot name="title">
            <h1>Cuenta Corriente</h1>
        </x-slot>
        <x-slot name="content" class="w-full">
            @include('livewire.venta.partials.cobro-operaciones')
        </x-slot>
        <x-slot name="footer">
            <div class="flex justify-between mt-2">
                <div class="flex space-x-2">
                    <button class="h-9 px-4 py-2 bg-red-600 hover:bg-red-300 text-white rounded flex items-center justify-center"
                        wire:click="$toggle('verOperacion', false)" wire:loading.attr="disabled">
                            Cancelar
                    </button>
                    <button class="h-9 px-4 py-2 bg-green-600 hover:bg-green-300 text-white rounded flex items-center justify-center"
                        wire:click="confirmarCuenta()" wire:loading.attr="disabled">
                            Realizar Pago
                    </button>
                </div>
            </div>
        </x-slot>
    </x-dialog-modal>
    {{-- ----modal confirmar Pago---- --}}
    <x-dialog-modal wire:model.live="confirmar" maxWidth="2xl">
        <x-slot name="title">
            {{ __('Cobrar cuenta corriente') }}
        </x-slot>

        <x-slot name="content">
            @include('livewire.venta.partials.cobro-confirmar')
        </x-slot>

        <x-slot name="footer">
            <x-danger-button wire:click="cancelar()" wire:loading.attr="disabled">
                {{ __('Cancelar') }}
            </x-danger-button>

            <x-secondary-button class="ms-3" wire:click="ConfirmarPago()" wire:loading.attr="disabled">
                {{ __('Realizar Pago') }}
            </x-secondary-button>
        </x-slot>
    </x-dialog-modal>
</div>

