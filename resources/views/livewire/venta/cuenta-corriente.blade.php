<div class="bg-white dark:bg-gray-800 overflow-hidden shadow-xl sm:rounded-lg ">
    <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-xl sm:rounded-lg ">
        <div class="w-full p-2 sm:px-5 bg-white dark:bg-gray-800 dark:bg-gradient-to-bl dark:from-gray-700/50 dark:via-transparent border-b border-gray-200 dark:border-gray-700">
            <div class="mt-4 text-2xl flex justify-between shadow-inner">
                <div>Operaciones Por Cliente- Cuenta Corriente</div>

            </div>
            <table class="table-auto w-full">
                <thead>
                    <tr>
                        <td class="px-4 py-2">
                            <div class="flex items-center" >
                               <button wire:click="sortby('id')">id</button>
                             <x-sort-icon sortFiel='id': sortBy=$sortBy, sortAsc=$sortAsc/>
                            </div>
                        </td>
                        <td class="px-4 py-2">
                            <div class="flex items-center">
                                <Button wire:click="sortby('apellido')">Apellido</Button>
                                <x-sort-icon sortFiel='apellido': sort-by='$sortBy' : sort-asc='$sortAsc'>

                            </div>
                        </td>
                        <td class="px-4 py-2">
                            <div class="flex items-center">
                                <Button wire:click="sortby('nombre')">Nombre</Button>
                                <x-sort-icon sortFiel='nombre': sort-by='$sortBy' : sort-asc='$sortAsc'/>
                            </div>
                        </td>
                        <td class="px-4 py-2">
                            <div class="flex items-center">
                                <Button wire:click="sortby('telefono')">telefono</Button>
                                <x-sort-icon sortFiel='telefono': sort-by='$sortBy' : sort-asc='$sortAsc'/>
                            </div>
                        </td>

                        <td class="px-4 py-2">
                            <div class="flex items-center">Accion</div>
                        </td>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($clientes as $cliente)
                    <tr>
                        <td class="rounder border px-4 py-2">{{ $cliente->id }}</td>
                        <td class="rounder border px-4 py-2">{{ $cliente->apellido }}</td>
                        <td class="rounder border px-4 py-2">{{ $cliente->nombre }}</td>
                        <td class="rounder border px-4 py-2">{{ $cliente->telefono }}</td>
                        <td class="rounder border px-4 py-2">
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
             <!-- Delete User Confirmation Modal -->

        </div>
    </div>
    <x-dialog-modal wire:model.live="verOperacion" >
        <x-slot name="title">
            <div class="mt-4 text-2xl flex justify-between shadow-inner">
                <div>Cuenta Corriente</div>

            </div>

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
     {{-- ---- Fin modal confirmar Pago---- --}}
</div>
