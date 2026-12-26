<div class="space-y-6 p-4 ">
    <!-- Controles (full width, compacto) -->
    <div class="bg-white rounded-xl shadow-sm p-4 border border-gray-200 w-full">
        <div class="flex flex-col lg:flex-row lg:items-end gap-3">
            <!-- Buscar por N° -->
            <div class="lg:w-40">
                <label class="text-xs font-medium text-gray-500 mb-1 block">N° de Ingreso</label>
                <input
                    wire:model.live="searchIngreso"
                    type="text"
                    placeholder="Ej: 8, 15..."
                    class="w-full text-sm border-gray-300 focus:border-brand-500 focus:ring-brand-500 rounded-lg shadow-sm"
                />
            </div>

            <!-- Buscar por cliente -->
            <div class="flex-1 min-w-[200px]">
                <label class="text-xs font-medium text-gray-500 mb-1 block">Cliente (nombre, apellido, DNI, teléfono)</label>
                <input
                    wire:model.live="searchCliente"
                    type="text"
                    placeholder="Buscar por datos del cliente..."
                    class="w-full text-sm border-gray-300 focus:border-brand-500 focus:ring-brand-500 rounded-lg shadow-sm"
                />
            </div>

            <!-- Estado -->
            <div>
                <label class="text-xs font-medium text-gray-500 mb-1 block">Estado</label>
                <div class="flex flex-wrap gap-1.5">
                    @foreach(['todo'=>'Todas','pendiente'=>'Pendiente','terminado'=>'Terminado','entregado'=>'Entregadas'] as $val => $label)
                        <button type="button" wire:click="$set('filtroEstado','{{ $val }}')"
                            class="px-3 py-2 rounded-lg text-sm font-medium transition whitespace-nowrap
                                {{ $filtroEstado === $val ? 'bg-brand-600 text-white shadow' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
        
        <!-- Indicadores de búsqueda activa -->
        <div class="flex flex-wrap gap-2 mt-3">
            @if($searchIngreso)
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-brand-100 text-blue-800">
                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"></path>
                    </svg>
                    Ingreso: {{ $searchIngreso }}
                    <button wire:click="$set('searchIngreso', '')" class="ml-1 hover:text-brand-600">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </span>
            @endif
            
            @if($searchCliente)
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                    Cliente: {{ $searchCliente }}
                    <button wire:click="$set('searchCliente', '')" class="ml-1 hover:text-brand-600">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </span>
            @endif
        </div>
    </div>

    <!-- Tabla de resultados -->
    <div class="w-full">
        <div class="bg-white rounded-xl shadow-lg overflow-hidden border border-gray-200">
            <div class="bg-gradient-to-r from-brand-600 to-brand-700 px-6 py-4 flex justify-between items-center">
                <h3 class="text-lg font-semibold text-white flex items-center">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                    </svg>
                    Listado de Ingresos
                </h3>
                
                <!-- Contador de resultados -->
                <span class="px-3 py-1 bg-white/20 text-white rounded-full text-sm">
                     resultados
                </span>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-gray-50 border-b-2 border-gray-200">
                            <th class="px-4 py-3 text-sm font-semibold text-gray-700 text-center border-r " rowspan="2">N° Ingreso</th>
                            <th class="px-4 py-3 text-sm font-semibold text-gray-700 text-center border-r" rowspan="2">Fecha<div class="text-[10px] font-normal normal-case text-gray-400">ingreso || listo</div></th>
                            <th class="px-4 py-3 text-sm font-semibold text-gray-700 text-center border-r" colspan="3">Propietario</th>
                            <th class="px-4 py-3 text-sm font-semibold text-gray-700 text-center" colspan="4">Bicicleta</th>
                            <th class="px-4 py-3 text-sm font-semibold text-gray-700 text-center border-l" rowspan="2">Acción</th>
                        </tr>

                        <tr class="bg-gray-50 border-b border-gray-200">
                            <th class="px-4 py-2 text-xs font-medium text-gray-600 uppercase tracking-wider border-r">Nombre</th>
                            <th class="px-4 py-2 text-xs font-medium text-gray-600 uppercase tracking-wider border-r">Apellido</th>
                            <th class="px-4 py-2 text-xs font-medium text-gray-600 uppercase tracking-wider border-r">Teléfono</th>
                            <th class="px-4 py-2 text-xs font-medium text-gray-600 uppercase tracking-wider border-r">Marca</th>
                            <th class="px-4 py-2 text-xs font-medium text-gray-600 uppercase tracking-wider border-r">Tipo</th>
                            <th class="px-4 py-2 text-xs font-medium text-gray-600 uppercase tracking-wider border-r">Color</th>
                            <th class="px-4 py-2 text-xs font-medium text-gray-600 uppercase tracking-wider border-r">Estado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($clientes as $cliente)
                        <!-- Fila principal -->
                        <tr id="fila-{{ $cliente->nro_ingreso }}" class="hover:bg-brand-50 transition-colors duration-150 {{ $ver == $cliente->nro_ingreso ? 'bg-brand-50' : '' }}">
                            <td class="px-4 py-3 text-sm font-medium text-gray-900 border-r">
                                <span class="inline-flex items-center gap-1">
                                    <span class="px-2 py-1 bg-brand-100 text-brand-700 rounded-full text-xs font-medium">
                                        #{{ $cliente->nro_ingreso }}
                                    </span>
                                    {{-- Aviso WhatsApp: 📵 no se envió (error) · ⏳ en cola --}}
                                    @isset($whatsapp[$cliente->nro_ingreso])
                                        @if($whatsapp[$cliente->nro_ingreso] === 'error')
                                            <span title="WhatsApp NO enviado. Abrí «Ver» para reenviarlo." class="cursor-help text-base leading-none">📵</span>
                                        @elseif($whatsapp[$cliente->nro_ingreso] === 'cola')
                                            <span title="WhatsApp en cola (todavía no se envió)." class="cursor-help text-base leading-none">⏳</span>
                                        @endif
                                    @endisset
                                </span>
                                @isset($precios[$cliente->nro_ingreso])
                                    @php $mt = $montos[$cliente->nro_ingreso] ?? null; @endphp
                                    <div class="text-xs font-semibold text-emerald-600 mt-1">${{ number_format($mt['total'] ?? $precios[$cliente->nro_ingreso]->monto, 0, ',', '.') }}</div>
                                    @if ($mt && $mt['porcentaje'] > 0)
                                        <div class="text-xs font-semibold text-amber-700">+{{ \App\Services\Permanencia::formato($mt['porcentaje']) }}%</div>
                                    @endif
                                @endisset
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-700 border-r text-center whitespace-nowrap">
                                {{ $cliente->fecha_ingreso ? \Carbon\Carbon::parse($cliente->fecha_ingreso)->format('d/m/y') : '—' }}
                                @isset($precios[$cliente->nro_ingreso])@if($precios[$cliente->nro_ingreso]->fecha_listo)<span class="text-emerald-600 font-semibold"> || {{ \Carbon\Carbon::parse($precios[$cliente->nro_ingreso]->fecha_listo)->format('d/m/y') }}</span>
                                    @if($cliente->estado === 'Terminado')
                                        @php $dias = (int) \Carbon\Carbon::parse($precios[$cliente->nro_ingreso]->fecha_listo)->startOfDay()->diffInDays(today()); @endphp
                                        <div class="{{ $dias > \App\Services\Permanencia::DIAS_SIN_CARGO ? 'text-red-600 font-semibold' : 'text-gray-500' }}">lista hace {{ $dias }} {{ $dias === 1 ? 'día' : 'días' }}</div>
                                    @endif
                                @endif @endisset
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700 border-r">{{ $cliente->nombre }}</td>
                            <td class="px-4 py-3 text-sm text-gray-700 border-r">{{ $cliente->apellido }}</td>
                            <td class="px-4 py-3 text-sm text-gray-700 border-r">{{ $cliente->telefono }}</td>
                            <td class="px-4 py-3 text-sm text-gray-700 border-r">
                                <span class="px-2 py-1 bg-purple-100 text-purple-700 rounded-full text-xs font-medium">{{ $cliente->marca }}</span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700 border-r">
                                <span class="px-2 py-1 bg-brand-100 text-brand-700 rounded-full text-xs font-medium">{{ $cliente->tipo }}</span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700 border-r ">
                                <span class="flex items-center">
                                    <span class="w-3 h-3 rounded-full mr-2" style="background-color: {{ $cliente->color }}"></span>
                                    {{ $cliente->color }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700 border-r">{{ $cliente->estado }}</td>

                            <td class="px-4 py-3 text-sm text-gray-700 border-r min-w-fit">
                                    
                                    @if ($ver == $cliente->nro_ingreso)
                                        @if($cliente->estado=='Pendiente' || $cliente->estado=='pendiente')
                                            <button 
                                                wire:click="terminarProceso({{ $cliente->nro_ingreso }})" placeholder="Terminar Proceso"
                                                class="inline-flex items-center px-3 py-1.5 bg-gradient-to-r from-brand-500 to-brand-600 text-white text-xs font-medium rounded-lg hover:from-brand-600 hover:to-brand-700 transition-all duration-200 shadow-sm hover:shadow" >
                                            Terminar 
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />    
                                                </svg>
                                            </button>
                                        @endif
                                        @if($cliente->estado=='Completado' || $cliente->estado=='completado')
                                            <button 
                                                wire:click="cerrarDetalles" placeholder="Terminar Proceso"
                                                class="inline-flex items-center px-3 py-1.5 bg-gradient-to-r from-brand-500 to-brand-600 text-white text-xs font-medium rounded-lg hover:from-brand-600 hover:to-brand-700 transition-all duration-200 shadow-sm hover:shadow" >
                                                <h3>cerrar</h3>
                                            </button>
                                        @endif


                                        @if(($cliente->estado != 'Pendiente' && $cliente->estado != 'pendiente' && 
                                            $cliente->estado != 'Completado' && $cliente->estado != 'completado') && 
                                            isset($operacionNro) && !is_null($operacionNro))
                                            <a href="{{ route('comprobante',['operacion'=>$operacionNro]) }}" 
                                            target="_blank" 
                                            class="inline-flex items-center px-3 py-1.5 bg-gradient-to-r from-brand-500 to-brand-600 text-white text-xs font-medium rounded-lg hover:from-brand-600 hover:to-brand-700 transition-all duration-200 shadow-sm hover:shadow">
                                                Imprimir Comprobante
                                            </a>
                                        @endif
                                    @else
                                        <button
                                        wire:click="verCliente({{ $cliente->nro_ingreso }})"
                                        class="inline-flex items-center px-3 py-1.5 bg-gradient-to-r from-brand-500 to-brand-600 text-white text-xs font-medium rounded-lg hover:from-brand-600 hover:to-brand-700 transition-all duration-200 shadow-sm hover:shadow">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                        Ver
                                    </button>
                                    @endif
                                    


                                </td>
                            </tr>

                            <!-- Fila expandible con artículos -->
                            @if ($ver == $cliente->nro_ingreso)
                                    {{-- Acción destacada: eliminar / cliente retiró (roja, separada, para no tocarla por error).
                                         Solo cuando está PENDIENTE: si ya está Terminada, se reparó y no puede retirarse sin proceso. --}}
                                    @if($cliente->estado=='Pendiente' || $cliente->estado=='pendiente')
                                    <tr class="bg-red-50">
                                        <td colspan="10" class="px-6 py-3">
                                            <div class="flex items-center justify-between gap-3 flex-wrap">
                                                <span class="text-sm text-red-700">Si el cliente retira la bici sin repararla, sacala de la lista:</span>
                                                <button
                                                    wire:click="marcarRetirado({{ $cliente->nro_ingreso }})"
                                                    wire:confirm="¿ELIMINAR el ingreso #{{ $cliente->nro_ingreso }}? El cliente retiró la bici → el registro se desactiva y sale de la lista (no se borra: queda como Entregado)."
                                                    class="inline-flex items-center gap-1.5 px-5 py-2.5 bg-red-600 hover:bg-red-700 text-white text-sm font-bold rounded-lg shadow-md ring-2 ring-red-300">
                                                    🗑️ Eliminar (cliente retiró)
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    @endif

                                    {{-- WhatsApp (siempre visible). Enviar/recordar usa el teléfono ACTUAL del cliente. --}}
                                    <tr>
                                        <td colspan="10" class="px-6 py-1.5 text-xs text-gray-600 border-b border-gray-100">
                                            <span class="mr-1">WhatsApp:</span>
                                            @isset($whatsapp[$cliente->nro_ingreso])
                                                @php $wa = $whatsapp[$cliente->nro_ingreso]; @endphp
                                                @if($wa === 'enviado')
                                                    <span class="text-green-600">✓ enviado</span>
                                                    <button wire:click="reenviarWhatsApp({{ $cliente->nro_ingreso }})" wire:confirm="{{ $cliente->estado === 'Terminado' ? '¿Reenviar el mensaje con el monto actual?' : '¿Volver a reenviar el mismo mensaje?' }}" class="ml-1 text-gray-400 hover:text-blue-600 underline">reenviar</button>
                                                @elseif($wa === 'error')
                                                    <span class="text-red-500">✗ no se envió</span>
                                                    <button wire:click="reenviarWhatsApp({{ $cliente->nro_ingreso }})" class="ml-1 text-blue-500 hover:text-blue-700 underline">reenviar</button>
                                                @else
                                                    <span class="text-amber-600">⏳ en cola…</span>
                                                @endif
                                            @else
                                                <span class="text-gray-400">sin enviar</span>
                                            @endisset

                                            @if($cliente->estado == 'Terminado')
                                                <button wire:click="recordarRetiro({{ $cliente->nro_ingreso }})"
                                                    wire:confirm="¿Enviar por WhatsApp que la bici está lista para retirar, con el monto a abonar de hoy? (al número actual)"
                                                    class="ml-2 text-amber-700 hover:text-amber-900 underline font-semibold">🔔 {{ isset($whatsapp[$cliente->nro_ingreso]) ? 'reenviar' : 'enviar' }} mensaje con el monto actual</button>
                                            @else
                                                <button wire:click="enviarIngreso({{ $cliente->nro_ingreso }})"
                                                    wire:confirm="¿Enviar el aviso de ingreso por WhatsApp? (al número actual)"
                                                    class="ml-2 text-blue-600 hover:text-blue-800 underline font-semibold">📲 enviar aviso de ingreso</button>
                                            @endif

                                            <button wire:click="verMensajes" class="ml-3 text-gray-500 hover:text-gray-800 underline">📨 ver mensajes</button>
                                        </td>
                                    </tr>

                                    @if($cliente->estado=='Terminado')
                                    @php $mt = $montos[$cliente->nro_ingreso] ?? null; @endphp
                                    @if ($mt)
                                    <tr class="bg-amber-50">
                                        <td colspan="10" class="px-6 py-3 text-sm text-gray-700">
                                            <div class="flex flex-wrap items-center gap-3">
                                                <span class="font-semibold">Aumento por permanencia</span>
                                                <span class="flex items-center gap-1">
                                                    <input type="number" min="0" max="500" step="0.5" wire:model.live.debounce.300ms="aumento" placeholder="0" class="w-20 text-sm border-gray-300 rounded-lg p-1 text-center"> %
                                                </span>
                                                @php $nuevo = is_numeric($aumento) && $aumento >= 0 ? (float) $aumento : 0; @endphp
                                                <span>Trabajo ${{ number_format($mt['base'], 0, ',', '.') }}
                                                    → con {{ \App\Services\Permanencia::formato($nuevo) }}%: <b>${{ number_format(\App\Services\Permanencia::montoCon($cliente->nro_ingreso, $nuevo), 0, ',', '.') }}</b></span>
                                                <button wire:click="aplicarAumento({{ $cliente->nro_ingreso }})" wire:loading.attr="disabled"
                                                    class="px-3 py-1.5 bg-brand-600 hover:bg-brand-700 text-white text-xs font-medium rounded-lg">Aplicar</button>
                                            </div>
                                            <x-input-error for="aumento" class="mt-1" />
                                            @if ($aumentoInfo)
                                                <div class="text-xs font-semibold text-amber-800 mt-1">
                                                    Aumentada un {{ \App\Services\Permanencia::formato($aumentoInfo->aumento_porcentaje) }}% (+${{ number_format($mt['aumento'], 0, ',', '.') }})
                                                    el {{ \Carbon\Carbon::parse($aumentoInfo->aumento_at)->format('d/m/Y H:i') }}@if ($aumentoInfo->name) por {{ $aumentoInfo->name }}@endif.
                                                </div>
                                            @endif
                                            <div class="text-xs text-gray-500 mt-1">Solo lo ves vos: al cliente le sale el total actualizado cuando reenviás el mensaje. Se calcula sobre el precio original; con 0 se saca.</div>
                                        </td>
                                    </tr>
                                    @endif
                                    <tr> 
                                        
                                        <td colspan="7" class="px-6 py-4">
                                            <div class="flex flex-col w-full">
                                                <div class="flex items-start gap-4">
                                                    <!-- Tabla -->
                                                    <table class="w-10/12 border-collapse border border-gray-300 rounded-lg overflow-hidden">
                                                        <thead>
                                                            <tr class="bg-gray-100">
                                                                <th class="border border-gray-300 px-4 py-2 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">ID</th>
                                                                <th class="border border-gray-300 px-4 py-2 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Código</th>
                                                                <th class="border border-gray-300 px-4 py-2 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Artículo</th>
                                                                <th class="border border-gray-300 px-4 py-2 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Cantidad</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @forelse ($procesosTerminado as $item)
                                                            <tr class="hover:bg-gray-50">
                                                                <td class="border border-gray-300 px-4 py-2">{{$item->id ?? 'N/A'}}</td>
                                                                <td class="border border-gray-300 px-4 py-2">{{$item->codigo_proveedor}}-{{$item->codigo}}</td>
                                                                <td class="border border-gray-300 px-4 py-2">{{$item->articulo}}</td>
                                                                <td class="border border-gray-300 px-4 py-2">
                                                                    <span class="bg-brand-100 text-blue-800 px-2 py-1 rounded-full text-sm">
                                                                        {{$item->cantidad}}
                                                                    </span>
                                                                </td>
                                                            </tr>
                                                            @empty
                                                            <tr>
                                                                <td colspan="4" class="border border-gray-300 px-6 py-8">
                                                                    <div class="bg-white rounded-lg p-6 text-center">
                                                                        <div class="flex flex-col items-center justify-center space-y-3">
                                                                            <svg class="w-16 h-16 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                                                                            </svg>
                                                                            <h1 class="text-xl font-bold text-gray-800">¡Sin procesos terminados!</h1>
                                                                            <p class="text-gray-600">No hay datos disponibles para mostrar en este momento.</p>
                                                                        </div>
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                            @endforelse
                                                        </tbody>
                                                    </table>

                                                    <!-- Botón a la par de la tabla -->
                                                    <div class="flex-1 justify-center">
                                                        <button
                                                            wire:click="terminarProcesoVenta({{ $cliente->nro_ingreso }})" placeholder="Terminar Proceso"
                                                            class="inline-flex items-center px-3 py-1.5 bg-gradient-to-r from-brand-500 to-brand-600 text-white text-xs font-medium rounded-lg hover:from-brand-600 hover:to-brand-700 transition-all duration-200 shadow-sm hover:shadow" >
                                                            <h3>Entregar</h3>
                                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="m11.99 7.5 3.75-3.75m0 0 3.75 3.75m-3.75-3.75v16.499H4.49" />
                                                            </svg>

                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    @else    
                                        <tr class="bg-brand-50 border-t-2 border-blue-200">
                                                <td colspan="7" class="px-6 py-4">
                                                    <div class="bg-white rounded-lg shadow-inner p-4">
                                                        <div class="flex items-center mb-3 justify-between">
                                                            <div>
                                                                <svg class="w-5 h-5 text-brand-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                                                </svg>
                                                                <h4 class="text-md font-semibold text-gray-800">Artículos del ingreso #{{ $cliente->nro_ingreso }}</h4>
                                                            </div>
                                                            <div>
                                                                <button 
                                                                    wire:click="cerrarDetalles()"
                                                                    class="ml-auto inline-flex items-center px-2 py-1 bg-gray-200 text-gray-700 text-xs font-medium rounded-full hover:bg-gray-300 transition-colors duration-150">
                                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                                                    </svg>
                                                                    Cerrar
                                                                </button>
                                                            </div>
                                                        </div>
                                                        @forelse ($procesos as $item)
                                                        <span class="inline-flex items-center bg-gray-100 rounded-full px-3 py-1 text-sm font-medium text-gray-700 mr-2 mb-2">
                                                            <span class="w-2 h-2 bg-brand-500 rounded-full mr-2"></span>
                                                            #{{ $item->id }} - {{ $item->articulo }}
                                                        </span>
                                                        @empty
                                                        <div class="text-center py-4">
                                                            <p class="text-gray-500">No hay artículos asociados a este ingreso</p>
                                                        </div>
                                                        @endforelse
                                                    </div>
                                                </td>
                                                
                                                <td colspan="3" class="px-6 py-4">
                                                    <div class="bg-white rounded-lg shadow-inner p-4">
                                                        <div class="flex items-center mb-3 justify-between">
                                                            <div>
                                                                <svg class="w-5 h-5 text-brand-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                                </svg>
                                                                <h4 class="text-md font-semibold text-gray-800">Detalles del ingreso #{{ $nDetalles->detalles }}</h4>
                                                            </div>
                                                            <div>
                                                                <button 
                                                                    wire:click="cerrarDetalles()"
                                                                    class="ml-auto inline-flex items-center px-2 py-1 bg-gray-200 text-gray-700 text-xs font-medium rounded-full hover:bg-gray-300 transition-colors duration-150">
                                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                                                    </svg>
                                                                    Cerrar
                                                                </button>
                                                            </div>

                                                </td>

                                            </tr>
                                    @endif
                            @endif
                        @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center">
                                <svg class="w-16 h-16 mx-auto text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <p class="mt-4 text-gray-500 text-lg">No se encontraron ingresos</p>
                                <p class="text-gray-400">Probá con otros términos de búsqueda</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Paginación -->
    <div class="mt-4">
    </div>

    {{-- ===== Modal: historial de mensajes del ingreso abierto ===== --}}
    @if($modalMsjs && $ver)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" wire:click.self="cerrarMsjs">
            <div class="bg-white w-full max-w-2xl rounded-xl shadow-lg max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between px-5 py-3 border-b sticky top-0 bg-white">
                    <h3 class="font-semibold">📨 Mensajes del ingreso #{{ str_pad($ver, 4, '0', STR_PAD_LEFT) }}</h3>
                    <button wire:click="cerrarMsjs" class="text-gray-400 hover:text-gray-700 text-xl leading-none">✕</button>
                </div>
                <div class="p-5">
                    @if($historialWa->count())
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-left text-gray-500 border-b">
                                    <th class="py-1 pr-3">Fecha</th>
                                    <th class="pr-3">Teléfono</th>
                                    <th class="pr-3">Tipo</th>
                                    <th class="pr-3">Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($historialWa as $m)
                                    @php
                                        $txt = (string) $m->mensaje;
                                        $tipo = str_contains($txt, 'ingresó') ? 'Ingreso'
                                              : ((str_contains($txt, 'lista para retirar') || str_contains($txt, 'recordamos')) ? 'Lista / recordatorio' : 'Mensaje');
                                    @endphp
                                    <tr class="border-b border-gray-50">
                                        <td class="py-1.5 pr-3 whitespace-nowrap">{{ \Carbon\Carbon::parse($m->created_at)->format('d/m/Y H:i') }}</td>
                                        <td class="pr-3 whitespace-nowrap">{{ $m->telefono }}</td>
                                        <td class="pr-3">{{ $tipo }}</td>
                                        <td class="pr-3 whitespace-nowrap">
                                            @if($m->enviado)
                                                <span class="text-green-600">✓ enviado</span>@if($m->enviado_en)<span class="text-gray-400"> {{ \Carbon\Carbon::parse($m->enviado_en)->format('d/m H:i') }}</span>@endif
                                            @elseif($m->error)
                                                <span class="text-red-500" title="{{ $m->error }}">✗ falló</span>
                                            @else
                                                <span class="text-amber-600">⏳ en cola</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <p class="text-gray-500 text-sm text-center py-6">No hay mensajes registrados para este ingreso.</p>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Scroll al expandir "Ver": lleva la fila y su detalle a la vista (soluciona que quede abajo del borde) --}}
    <script>
        document.addEventListener('livewire:init', () => {
            Livewire.on('scroll-ingreso', (e) => {
                const nro = (e && e.nro !== undefined) ? e.nro : (Array.isArray(e) ? (e[0] && e[0].nro !== undefined ? e[0].nro : e[0]) : e);
                setTimeout(() => {
                    const el = document.getElementById('fila-' + nro);
                    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }, 150);
            });
        });
    </script>
</div>