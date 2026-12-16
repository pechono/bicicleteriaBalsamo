<div class="flex flex-col md:flex-row">
    <div class=" h-auto  md:w-[70%]  mx-3 md:mx-5 mb-3 md:mb-5 ">

                <div class=" rounded-lg">
                    <div class=" bg-white p-4 rounded-lg shadow-lg w-auto border">
                    {{-- articulos --}}
                        <div class="text-2xl flex justify-between shadow-inner">
                            <div>Articulo</div>
                        </div>
                        <div>
                            <!-- Campo de búsqueda -->
                            <div class="mt-3">
                                <input wire:model.live="q" type="search" placeholder="Buscar" class="shadow appearance-none border rounded w-full py-2 px-3
                                    text-gray-700 leading-tight focus:outline-none focus:shadow-outline placeholder-blue-400">
                            </div>
                            @if (!$q)
                                <p class="text-gray-500 mt-2">Ingrese algún texto para buscar un artículo.</p>
                            @endif
                        </div>
                        <div class="mt-3 w-full rounded-lg border shadow-lg p-4">
                        @if ($q)

                            <div class="hidden md:block overflow-x-auto">
                            <table class="table-auto w-full">
                                <thead>
                                    <tr>
                                        <th class="px-4 py-2">Id</th>
                                        <th class="px-4 py-2">Codigo</th>
                                        <th class="px-4 py-2">Artículo</th>
                                        <th class="px-4 py-2">Unidad Cantidad</th>
                                        <th class="px-4 py-2">Precio Final</th>
                                        <th class="px-4 py-2">Stock</th>
                                        <th class=" py-2">Acción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($articulos as $articulo)                
                                    
                                        @if (!$this->stockInsufisinte($articulo->id) || (isset($sueltoLinks[$articulo->id]) && $sueltoLinks[$articulo->id]->caja_stock >= 1))
                                            <tr wire:key="{{ $articulo->id }}"
                                                class="cursor-pointer {{ $this->estaEnCarrito($articulo->id) ? 'hover:text-white hover:bg-red-400' : 'hover:text-white hover:bg-green-300' }}"
                                                wire:dblclick="{{ $estaEnCarrito ? 'deletCar('.$articulo->id.')' : 'addCar('.$articulo->id.')' }}"
                                                wire:loading.attr="disabled">
                                                <td class="rounder border px-4 py-2 {{ $this->Ofeta($articulo->id) ? 'text-green-500 font-bold':'' }}">{{ $articulo->id }}</td>
                                                <td class="rounder border px-4 py-2 {{ $this->Ofeta($articulo->id) ? 'text-green-500 font-bold':'' }}">{{$articulo->codigo_proveedor}}-{{ $articulo->codigo }}</td>

                                                <td class="rounder border px-4 py-2 {{ $this->Ofeta($articulo->id) ? 'text-green-500 font-bold':'' }}">{{ $articulo->articulo }}-{{ $articulo->presentacion }}-{{ $articulo->unidad }}</td>
                                                <td class="rounder border px-4 py-2 {{ $this->Ofeta($articulo->id) ? 'text-green-500 font-bold':'' }}">{{ $articulo->unidadVenta }}</td>
                                                <td class="rounder border px-4 py-2 {{ $this->Ofeta($articulo->id) ? 'text-green-500 font-bold':'' }}">{{ $articulo->precioF }}</td>
                                                <td class="rounder border px-4 py-2">
                                                    @php
                                                        $link = $sueltoLinks[$articulo->id] ?? null;
                                                        $bajo = $articulo->stock <= $articulo->stockMinimo;
                                                        $puedeAbrir = $articulo->suelto == 1 && $link && $link->caja_stock >= 1;
                                                    @endphp
                                                    @if ($puedeAbrir && $bajo)
                                                        <button type="button"
                                                            wire:click.stop="abrirCajaVenta({{ $articulo->id }})"
                                                            wire:confirm="Queda poco suelto. ¿Abrir una caja? (+{{ $link->cantidad }} unidades · quedan {{ $link->caja_stock }} caja(s))"
                                                            title="Abrir caja (+{{ $link->cantidad }} unidades)"
                                                            class="inline-flex items-center gap-1 min-w-[2.5rem] h-9 px-2.5 rounded-xl bg-red-500 hover:bg-red-600 text-white font-bold animate-pulse">🔓 {{ $articulo->stock }}</button>
                                                    @else
                                                        <span class="{{ $bajo ? 'text-red-600 font-bold' : ($articulo->suelto == 1 ? 'text-emerald-600 font-semibold' : '') }}">{{ $articulo->stock }}</span>
                                                        @if ($articulo->suelto == 1)<span class="text-xs text-gray-400"> u.</span>@endif
                                                    @endif
                                                </td>
                                                <td class="rounder border p-1">
                                                    <div class="flex items-center justify-center gap-1">
                                                        @if ($this->estaEnCarrito($articulo->id))
                                                            <button wire:click="deletCar({{ $articulo->id }})" wire:loading.attr="disabled" title="Quitar"
                                                                class="h-9 w-9 flex items-center justify-center rounded-xl bg-red-500 hover:bg-red-600 text-white text-base">🗑️</button>
                                                            <button wire:click="modCar({{ $articulo->id }})" wire:loading.attr="disabled" title="Modificar"
                                                                class="h-9 w-9 flex items-center justify-center rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-base">✏️</button>
                                                        @else
                                                            <button wire:click="addCar({{ $articulo->id }})" wire:loading.attr="disabled" title="Agregar"
                                                                class="h-9 w-9 flex items-center justify-center rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-base">➕</button>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>      
                                        @endif
                                      
                                    @endforeach
                                </tbody>
                            </table>
                            </div>

                            {{-- tarjetas mobile (resultados de búsqueda) --}}
                            <div class="md:hidden space-y-2">
                                @foreach ($articulos as $articulo)
                                    @if (!$this->stockInsufisinte($articulo->id) || (isset($sueltoLinks[$articulo->id]) && $sueltoLinks[$articulo->id]->caja_stock >= 1))
                                        <div wire:key="m{{ $articulo->id }}" class="rounded-xl border p-3 {{ $this->estaEnCarrito($articulo->id) ? 'border-brand-300 bg-brand-50' : 'border-gray-200' }}">
                                            <div class="flex justify-between gap-2">
                                                <div class="min-w-0">
                                                    <div class="font-semibold {{ $this->Ofeta($articulo->id) ? 'text-green-600' : 'text-gray-800' }}">{{ $articulo->articulo }} {{ $articulo->presentacion }}</div>
                                                    <div class="text-xs text-gray-400 font-mono">{{ $articulo->codigo_proveedor }}-{{ $articulo->codigo }}</div>
                                                </div>
                                                <div class="text-right shrink-0">
                                                    <div class="font-bold text-gray-800">${{ $articulo->precioF }}</div>
                                                    @php
                                                        $link = $sueltoLinks[$articulo->id] ?? null;
                                                        $bajo = $articulo->stock <= $articulo->stockMinimo;
                                                        $puedeAbrir = $articulo->suelto == 1 && $link && $link->caja_stock >= 1;
                                                    @endphp
                                                    @if ($puedeAbrir && $bajo)
                                                        <button type="button"
                                                            wire:click.stop="abrirCajaVenta({{ $articulo->id }})"
                                                            wire:confirm="Queda poco suelto. ¿Abrir una caja? (+{{ $link->cantidad }} unidades · quedan {{ $link->caja_stock }} caja(s))"
                                                            class="mt-1 px-2.5 h-8 rounded-xl bg-red-500 hover:bg-red-600 text-white text-xs font-bold animate-pulse inline-flex items-center gap-1">🔓 {{ $articulo->stock }}</button>
                                                    @else
                                                        <div class="text-[10px] uppercase {{ $bajo ? 'text-red-600 font-bold' : 'text-gray-400' }}">Stock {{ $articulo->stock }}@if($articulo->suelto == 1) u.@endif</div>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="mt-3 flex gap-2">
                                                @if ($this->estaEnCarrito($articulo->id))
                                                    <button wire:click="deletCar({{ $articulo->id }})" wire:loading.attr="disabled" class="flex-1 h-10 rounded-xl bg-red-500 hover:bg-red-600 text-white font-bold flex items-center justify-center gap-1">🗑️ Quitar</button>
                                                    <button wire:click="modCar({{ $articulo->id }})" wire:loading.attr="disabled" class="flex-1 h-10 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold flex items-center justify-center gap-1">✏️ Modificar</button>
                                                @else
                                                    <button wire:click="addCar({{ $articulo->id }})" wire:loading.attr="disabled" class="flex-1 h-10 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold flex items-center justify-center gap-1">➕ Agregar</button>
                                                @endif
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>

                        @endif
                        </div>
                    {{-- fin articulos --}}
                </div>
                </div>
                <div class=" bg-white p-4 rounded-lg shadow-lg w-auto mt-10">
                        {{-- seleccionados --}}
                        <div class="mt-3 w-full rounded-lg border shadow-lg p-4 overflow-x-auto">
                            <table class="w-full">
                                <thead>
                                    <tr>
                                        <td class="px-4 py-2"><div class="flex items-center" >Id</div></td>
                                        <td class="px-4 py-2"><div class="flex items-center">Codigo</div></td>
                                        <td class="px-4 py-2"><div class="flex items-center">Articulo</div></td>
                                        <td class="px-4 py-2"><div class="flex items-center">Precio Final</div></td>
                                        <td class="px-4 py-2"><div class="flex items-center">S Min.</div></td>
                                        <td class="px-4 py-2"><div class="flex items-center">Stock</div></td>
                                        <td class="px-4 py-2"><div class="flex items-center">Cant.</div></td>
                                        <td class="px-4 py-2"><div class="flex items-center">Descuento.</div></td>
                                        <td class="px-4 py-2"><div class="flex items-center">Sub Total</div></td>
                                        <td class="px-4 py-2"><div class="flex items-center">Accion</div></td>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php
                                        $subtotal=0;
                                        $total=0;
                                    @endphp
                                        @foreach ($inTheCar as $item)
                                            <tr class="{{ $this->Ofeta($item->articulo_id) ? 'text-green-500 font-bold':'' }}">
                                                <td class="rounder border px-4 py-2">{{ $item->articulo_id }}</td>
                                                 <td class="rounder border px-4 py-2">{{ $item->codigo_proveedor }}-{{ $item->codigo }}</td>

                                                <td class="rounder border px-4 py-2">{{ $item->articulo }} {{ $item->presentacion }} - {{ $item->unidad  }}</td>
                                                <td class="rounder border px-4 py-2">{{ $item->precioF  }}</td>
                                                <td class="rounder border px-4 py-2">{{ $item->stockMinimo }}</td>
                                                <td class="rounder border px-4 py-2">{{ $item->stock }}</td>
                                                <td class="rounder border px-4 py-2">{{ $item->cantidad }}</td>
                                                <td class="rounder border px-4 py-2">
                                                    <div class="flex items-center ">
                                                        <div class="w-6">{{ $item->descuento }}</div>
                                                        <div class="w-5">
                                                            <button class=' h-18 w-16 text-white text-l rounded-md bg-brand-600 hover:bg-brand-500' wire:click="descuentoArt({{ $item->articulo_id }})" wire:loading.attr="disabled" >
                                                            Desc.
                                                            </button>
                                                        </div>
                                                    </div>
                                                </td>
                                                @php
                                                $subtotal=($item->cantidad * $item->precioF)-($item->cantidad * $item->precioF)*$item->descuento/100;
                                                $total+=$subtotal;
                                                @endphp
                                                <td class="rounder border px-4 py-2">{{ $subtotal}}</td>
                                                <td class="rounder border  py-1 flex p-1 flex-wrap">
                                                        <button wire:click="deletCar({{$item->articulo_id}})" wire:loading.attr="disabled" class="flex-1 bg-red-500 hover:bg-red-700 text-white font-bold py-2 px-2 rounded-lg ">
                                                            Elim
                                                        </button>
                                                        <button wire:click="modCar({{$item->articulo_id}})" wire:loading.attr="disabled" class="ml-1 flex-1 bg-brand-600 hover:bg-brand-700 text-white font-bold py-2 px-2 rounded-lg "">
                                                            Mod
                                                        </button> 
                                                       
                                                   
                                                </td>
                                            </tr>
                                        @endforeach

                                </tbody>
                            </table>
                        </div>
                        {{-- fin seleccionados --}}
                </div>
    </div>

    <div class="w-full bg-white  rounded-lg shadow-md   md:w-[25%]  m-3 md:m-5 h-3/4">
                 {{-- operacion --}}
        <div class=" w-auto rounded-lg shadow-md m-5 p-4">
         <!-- Buscador de clientes -->
            <div class="col-span-6 sm:col-span-4 rounded-lg border shadow-lg p-4">
                <!-- Buscador de clientes con botón para agregar - SOLO si NO hay cliente confirmado -->
                @if(!$clienteConfirmado)
                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Buscar Cliente</label>
                        <div class="flex space-x-2">
                            <div class="relative flex-1">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                    </svg>
                                </div>
                                <input type="text" 
                                       wire:model.live="d" 
                                       placeholder="Escriba para buscar..." 
                                       class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            
                        </div>
                    </div>
                    
                    <!-- Resultados de búsqueda (solo cuando hay texto) -->
                    @if(!empty($d))
                        <div class="mt-4">
                            <div class="text-sm text-gray-600 mb-2">
                                Resultados encontrados: {{ $clientes->count() }}
                            </div>
                            
                            @if($clientes->isNotEmpty())
                                <div class="max-h-60 overflow-y-auto border border-gray-200 rounded-lg">
                                    @foreach ($clientes as $cliente)
                                        <div wire:click="seleccionarCliente({{ $cliente->id }})" 
                                             class="p-3 hover:bg-blue-50 cursor-pointer border-b border-gray-100 last:border-0 transition {{ $cliente_id == $cliente->id ? 'bg-blue-100' : '' }}">
                                            <div class="flex items-center justify-between">
                                                <div>
                                                    <div class="font-medium text-gray-900">
                                                        {{ $cliente->apellido }}, {{ $cliente->nombre }}
                                                    </div>
                                                    <div class="text-xs text-gray-500 mt-1">
                                                        @if($cliente->dni) DNI: {{ $cliente->dni }} @endif
                                                        @if($cliente->telefono) | Tel: {{ $cliente->telefono }} @endif
                                                    </div>
                                                </div>
                                                @if($cliente_id == $cliente->id)
                                                    <svg class="h-5 w-5 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                    </svg>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="text-center py-8 bg-gray-50 rounded-lg">
                                    <svg class="mx-auto h-10 w-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <p class="mt-2 text-gray-500">No se encontraron clientes para "{{ $d }}"</p>
                                    <button wire:click="$set('d', '')" class="mt-2 text-sm text-blue-500 hover:text-blue-700">
                                        Limpiar búsqueda
                                    </button>
                                    <br>
                                    <button wire:click="abrirModalCliente" 
                                        class="mt-4 inline-flex items-center px-4 py-2 bg-blue-500 text-white text-sm font-medium rounded-lg hover:bg-blue-600 transition">
                                        <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                        </svg>
                                        Crear nuevo cliente
                                    </button
                                </div>
                            @endif
                        </div>
                    @endif
                    
                    <!-- Botón confirmar cliente (solo cuando hay cliente seleccionado y NO confirmado) -->
                    @if($cliente_id && !$clienteConfirmado)
                        @php
                            $clienteSeleccionado = $clientes->firstWhere('id', $cliente_id);
                        @endphp
                        @if($clienteSeleccionado)
                            <div class="mt-4 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <span class="text-xs text-blue-600">Cliente a confirmar:</span>
                                        <div class="font-medium text-blue-800">
                                            {{ $clienteSeleccionado->apellido }}, {{ $clienteSeleccionado->nombre }}
                                        </div>
                                    </div>
                                    <button wire:click="limpiarCliente" class="text-red-500 hover:text-red-700">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        @endif
                        
                        <button wire:click="confirmarClienteAdd" 
                                class="text-white bg-green-500 hover:bg-green-600 rounded-md w-full py-2 px-5 mt-3 transition duration-200">
                            <svg class="inline-block h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                            Confirmar Cliente
                        </button>
                    @endif
                    
                    <!-- Mensaje inicial cuando no hay búsqueda ni cliente seleccionado -->
                    @if(empty($d) && !$cliente_id)
                        <div class="text-center py-12">
                            <svg class="mx-auto h-16 w-16 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                            <p class="mt-4 text-gray-500">Buscar cliente</p>
                            <p class="text-sm text-gray-400 mt-1">Escriba nombre, apellido, DNI o teléfono</p>
                            <button wire:click="abrirModalCliente" 
                                    class="mt-4 inline-flex items-center px-4 py-2 bg-blue-500 text-white text-sm font-medium rounded-lg hover:bg-blue-600 transition">
                                <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                </svg>
                                Crear nuevo cliente
                            </button>
                        </div>
                    @endif
                    
                @else
                    <!-- CLIENTE CONFIRMADO - Tarjeta con información -->
                    <div class="p-4 bg-green-50 border border-green-200 rounded-lg">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <div class="w-12 h-12 rounded-full bg-green-500 flex items-center justify-center">
                                    <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                </div>
                                <div>
                                    <div class="text-sm text-green-600 font-medium">Cliente confirmado</div>
                                    <div class="text-lg font-bold text-gray-800">{{ $clienteSeleccionadoApellido }}, {{ $clienteSeleccionadoNombre }}</div>
                                    @if($clienteSeleccionadoId)
                                        <div class="text-xs text-gray-500">ID: {{ $clienteSeleccionadoId }}</div>
                                    @endif
                                </div>
                            </div>
                            <button wire:click="limpiarCliente" 
                                    class="text-red-500 hover:text-red-700 bg-white rounded-full p-2 shadow-sm"
                                    title="Cambiar cliente">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                @endif
                
                <x-input-error for="cliente_id" class="mt-2" />
            </div> 






                    

                    <div class="col-span-6 sm:col-span-4 mt-4 rounded-lg border shadow-lg ">
                        <div class="text-lg mt-4 px-5">Tipo de Venta</div>
                        <select id="tipo_id"  class="block  w-full mt-4 text-1xl" wire:model='tipo_id'  wire:click='tipoVenta()' class="rounded-md "/>
                            <option value="">Seleccionar...</option>
                            @foreach ($tipoVentas as $tipo)
                                <option value="{{ $tipo->id}}"  >
                                    {{ $tipo->id}}-{{ $tipo->tipoVenta}}
                                </option>
                            @endforeach
                        </select>

                        <x-input-error for="tipo_id" class="mt-2" />
                        @include('livewire.venta.partials.pago-dividido')
                    </div>

                    <div class="flex bg-gray-100 pr-4 mb-10 mt-10 h-20 items-center border-gray-300 rounded-lg border  shadow-lg">
                        <div class="text-3xl flex items-end justify-end flex-grow mr-10">
                            Total:
                        </div>
                        <div class="text-4xl rounded-md shadow-sm flex items-center justify-end">
                            {{ $total }}
                        </div>
                    </div>
        </div>
                
        @if ($BloquearBoton)
        <div class=' rounded-lg border shadow-lg bg-green-400 m-4 p-2 flex justify-between'>
                    <x-danger-button wire:click="cancelarOperacion()" wire:loading.attr="disabled">
                        {{ __('Cancelar') }}
                    </x-danguer-button>
                        @if ($cliente_id && $tipo_id)
                        <x-secondary-button class="ms-3" wire:click="PreguntaConfirmarVenta()" wire:loading.attr="disabled">
                            {{ __('Confirmar') }}
                        </x-secondary-button>
                        @endif
        </div>
         @endif
                {{-- fin operacion --}}
    </div>

            {{-- modal --}}
            @if ($agregarCant)
            <x-dialog-modal wire:model.live="agregarCant" maxWidth="2xl">
                <x-slot name="title">
                {{ __('Selecionar Articulo') }}
            </x-slot>
            <x-slot name="content">
                {{-- Datos del artículo --}}
                <div class="rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden mb-4">
                    <div class="bg-gray-50 dark:bg-gray-700 px-4 py-2 text-sm">
                        <span class="font-mono text-xs text-gray-500">#{{ $articulosMuestra->id }}</span>
                        <span class="font-semibold text-gray-800 dark:text-gray-200 ml-2">{{ $articulosMuestra->articulo }}</span>
                    </div>
                    <div class="grid grid-cols-2 divide-x divide-gray-200 dark:divide-gray-700 text-sm">
                        <div class="px-4 py-2"><div class="text-xs text-gray-500 uppercase tracking-wide">Stock actual</div><div class="font-semibold text-gray-800 dark:text-gray-200">{{ $articulosMuestra->stock }}</div></div>
                        <div class="px-4 py-2"><div class="text-xs text-gray-500 uppercase tracking-wide">Precio final</div><div class="font-semibold text-gray-800 dark:text-gray-200">${{ $articulosMuestra->precioF }}</div></div>
                    </div>
                </div>

                {{-- Cantidad / Precio (mano de obra) --}}
                <div class="text-center">
                    <label class="block text-sm font-semibold text-gray-600 dark:text-gray-300 uppercase mb-2">{{ $esMdO ? 'Precio a cobrar' : 'Ingresar cantidad' }}</label>
                    @if ($esMdO)
                        <input id="precioMdO" wire:model="precioMdO"
                            @if ($agregarCant === 1) wire:keydown.enter="save({{ $articulosMuestra->id }}, {{ $articulosMuestra->stock }})"
                            @elseif ($agregarCant === 2) wire:keydown.enter="updateSave({{ $articulosMuestra->id }}, {{ $articulosMuestra->stock }})" @endif
                            type="text" placeholder="0" class="text-center text-4xl shadow appearance-none border rounded w-40 h-20 py-2 px-3"/>
                        <x-input-error for="precioMdO" class="mt-2" />
                        <div class="text-xs text-gray-500 mt-1">Mano de obra: la cantidad queda en 1.</div>
                    @else
                        <input id="cantidadArt" wire:model="cantidadArt"
                            @if ($agregarCant === 1) wire:keydown.enter="save({{ $articulosMuestra->id }}, {{ $articulosMuestra->stock }})"
                            @elseif ($agregarCant === 2) wire:keydown.enter="updateSave({{ $articulosMuestra->id }}, {{ $articulosMuestra->stock }})" @endif
                            type="text" placeholder="0" class="text-center text-4xl shadow appearance-none border rounded w-40 h-20 py-2 px-3"/>
                        <x-input-error for="cantidadArt" class="mt-2" />
                    @endif
                </div>
                <div>{{ $majStock }}</div>
            </x-slot>

            <x-slot name="footer">
                <x-danger-button wire:click="$toggle('agregarCant', false)" wire:loading.attr="disabled">
                    {{ __('Cancelar') }}
                </x-danger-button>
                @if ($agregarCant==1 )
                    <x-secondary-button class="ms-3" wire:click="save({{ $articulosMuestra->id }}, {{ $articulosMuestra->stock }})" wire:loading.attr="disabled">
                    {{ $esMdO ? __('Agregar') : __('Agregar Cantidad') }}
                    </x-secondary-button>
                @else<x-secondary-button class="ms-3" wire:click="updateSave({{ $articulosMuestra->id }}, {{ $articulosMuestra->stock }})" wire:loading.attr="disabled">
                    {{ $esMdO ? __('Guardar precio') : __('Modificar Cantidad') }}
                    </x-secondary-button>
                    
                @endif
                
            </x-slot>
        </x-dialog-modal>
        @endif

        <x-dialog-modal wire:model.live="cDescuento" maxWidth="2xl">
            <x-slot name="title">
                {{ __('Seleecionar Articulo') }}
            </x-slot>
            <x-slot name="content">
                {{-- Datos del artículo --}}
                <div class="rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden mb-4">
                    <div class="bg-gray-50 dark:bg-gray-700 px-4 py-2 text-sm">
                        <span class="font-mono text-xs text-gray-500">#{{ $id }}</span>
                        <span class="font-semibold text-gray-800 dark:text-gray-200 ml-2">{{ $art }}</span>
                        @if($categoria && $categoria !== '-')<span class="text-gray-500 ml-1">{{ $categoria }}</span>@endif
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-x-6 gap-y-1 text-sm p-4">
                        <div><span class="text-gray-500">Precio inicial:</span> <b class="text-gray-800 dark:text-gray-200">${{ $precioI }}</b>@unless($iva_incluido)<span class="text-xs text-gray-500 font-semibold ml-1">+IVA</span>@endunless</div>
                        <div><span class="text-gray-500">Precio final:</span> <b class="text-gray-800 dark:text-gray-200">${{ $precioF }}</b></div>
                        <div><span class="text-gray-500">Descuento:</span> <b class="text-gray-800 dark:text-gray-200">{{ $descuento }}</b></div>
                        <div><span class="text-gray-500">Stock:</span> <b class="text-gray-800 dark:text-gray-200">{{ $stock }}</b></div>
                        <div><span class="text-gray-500">Stock mín.:</span> <b class="text-gray-800 dark:text-gray-200">{{ $stockMinimo }}</b></div>
                        @if($caducidad && $caducidad !== '-' && $caducidad !== 'No')<div><span class="text-gray-500">Caducidad:</span> <b class="text-gray-800 dark:text-gray-200">{{ $caducidad }}</b></div>@endif
                    </div>
                </div>

                {{-- Descuento --}}
                <div class="text-center">
                    <label class="block text-sm font-semibold text-gray-600 dark:text-gray-300 uppercase mb-2">Aplicar descuento (%)</label>
                    <input id="descArt" wire:model='descArt' type="text" placeholder="0" class="text-center text-4xl shadow appearance-none border rounded w-40 h-20 py-2 px-3">
                    <x-input-error for="descArt" class="mt-2" />
                </div>
            </x-slot>
            <x-slot name="footer">
                <x-danger-button wire:click="$toggle('cDescuento', false)" wire:loading.attr="disabled">
                    {{ __('Cancelar') }}
                </x-danger-button>

            <x-secondary-button class="ms-3" wire:click="saveDescuento({{ $id }})" wire:loading.attr="disabled">
                    {{ __('Aceptar Descuento') }}
                </x-secondary-button>
            </x-slot>
        </x-dialog-modal>

        {{-- ----modal confirmar venta---- --}}
        <x-dialog-modal wire:model.live="confirmarOpVenta" maxWidth="2xl">
            <x-slot name="title">
                {{ __('Confirmar venta') }}
            </x-slot>

            <x-slot name="content">
                {{ __('¿Confirmás esta venta?') }}
            </x-slot>

            <x-slot name="footer">
                <x-danger-button wire:click="$toggle('confirmarOpVenta', false)" wire:loading.attr="disabled">
                    {{ __('Cancelar') }}
                </x-danguer-button>

                <x-secondary-button class="ms-3" wire:click="ConfirmarVenta()" wire:loading.attr="disabled">
                    {{ __('Realizar Venta') }}
                </x-secondary-button>
            </x-slot>
        </x-dialog-modal>
        {{-- ---- Fin modal confirmar venta---- --}}
        <!-- aDD User Confirmation Modal -->
        <x-dialog-modal wire:model.live="confirmingClienteAdd" maxWidth="2xl">
            <x-slot name="title">
                {{ __('Cargar Cliente') }}
            </x-slot>
            <x-slot name="content">
                <div class="col-span-6 sm:col-span-4">
                    <x-label for="apellido" value="{{ __('Apellido') }}" />
                    <x-input id="apellido" type="text" class="mt-1 block w-full" wire:model="apellido" name='apellido' />
                    <x-input-error for="apellido" class="mt-2" />
                </div>
                <div class="col-span-6 sm:col-span-4 mt-2">
                    <x-label for="nombre" value="{{ __('Nombre') }}" />
                    <x-input id="nombre" type="text" class="mt-1 block w-full" wire:model="nombre" name='nombre' />
                    <x-input-error for="nombre" class="mt-2" />


                </div>
                
                <div class="col-span-6 sm:col-span-4 mt-2">
                    <div>
                        <x-label for="dni" value="DNI " />
                        <x-input id="dni" type="text" class="mt-1 block w-full" wire:model='dni' placeholder="DNI"/>
                        <x-input-error for="dni" class="mt-2" />
                    </div>
                </div>
                <div class="col-span-6 sm:col-span-4 mt-2">
                    <x-label for="telefono" value="{{ __('Telefono') }}" />
                    <x-input id="telefono" type="text" class="mt-1 block w-full" wire:model="telefono"  />
                    <x-input-error for="telefono" class="mt-2" />
                </div>
            </x-slot>
            <x-slot name="footer">
                <x-danger-button wire:click="$toggle('confirmingClienteAdd', false)" wire:loading.attr="disabled">
                    {{ __('Cancelar') }}
                </x-danger-button>

                <x-secondary-button class="ms-3" wire:click="saveCliente()" wire:loading.attr="disabled">
                    {{ __('Guardar') }}
                </x-secondary-button>
            </x-slot>
        </x-dialog-modal>

        {{-- toast --}}
        <div x-data="{ show:false, message:'', type:'success' }"
             x-on:notify.window="show=true; message=$event.detail[0]; type=$event.detail[1]||'success'; setTimeout(()=>show=false,4000)"
             x-show="show" x-transition x-cloak
             class="fixed bottom-4 right-4 p-4 rounded-lg shadow-lg z-50 text-white"
             :class="{ 'bg-green-500': type==='success', 'bg-yellow-500': type==='warning', 'bg-red-500': type==='error' }">
            <p x-text="message"></p>
        </div>

</div>

