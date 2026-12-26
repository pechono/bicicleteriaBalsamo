<div class=" flex flex-col  w-3/4 ">
    <div class=" bg-white p-4 rounded-lg border">
        <div class=" bg-white p-4 rounded-lg shadow-lg w-auto border">
            <div class="mt-4 text-2xl flex justify-between shadow-inner">
                <div>Cierre de Caja</div>
            </div>
            <div class="mt-10 text-xl flex justify-between ">
                <p>{{ $fecha_formateada }}</p>
            </div>
        </div>
    </div>

    <div class="flex mt-5 justify-between">
        <div class="flex-1 bg-white  p-4 rounded-lg border mr-2">
            <div class="bg-white p-4 rounded-lg shadow-lg w-full border">
                <div class="mt-4 text-2xl flex justify-between shadow-inner">
                    <div>Efectivo</div>
                </div>
                <div class="mt-10 text-xl flex justify-between">
                    <p>Total: ${{ $this->efectivo }}</p>
                </div>
            </div>
            
             <div class="bg-white p-4 rounded-lg shadow-lg w-full border mt-5">
                <div class="mt-4 text-2xl flex justify-between shadow-inner">
                    <div>Transferencia</div>
                </div>
                <div class="mt-10 text-xl flex justify-between">
                    <p>Total: ${{ $this->tranferencia}}</p>
                </div>
            </div>
            
            
            
            
            
            
            
            <div class="bg-white p-4 rounded-lg shadow-lg w-full border mt-5">
                <div class="mt-4 text-2xl flex justify-between shadow-inner">
                    <div>Debito</div>
                </div>
                <div class="mt-10 text-xl flex justify-between">
                    <p>Total: ${{ $this->debito }}</p>
                </div>
            </div>
        </div>

        <div class="flex-1 bg-white p-4 rounded-lg border mx-2">
            <div class="bg-white p-4 rounded-lg shadow-lg w-full border">
                <div class="mt-4 text-2xl flex justify-between shadow-inner">
                    <div>Tarjeta</div>
                </div>
                <div class="mt-10 text-xl flex justify-between">
                    <p> Total: ${{ $this->tarjeta }}</p>
                </div>
            </div>
            <div class="bg-white p-4 rounded-lg shadow-lg w-full border mt-5">
                <div class="mt-4 text-2xl flex justify-between shadow-inner">
                    <div>Cuenta Corriente</div>
                </div>
                <div class="mt-10 text-xl flex justify-between">
                    <p>Total: ${{ $this->cuentaCorientes}}</p>
                </div>
            </div>
        </div>
        <div class="flex-1 bg-white p-4 rounded-lg border ml-2 ">
            <div class="bg-white p-4 rounded-lg shadow-lg w-full border">
                <div class="mt-4 text-2xl flex justify-between shadow-inner">
                    <div>Operaciones realizadas</div>
                </div>
                <div class="mt-10 text-xl flex justify-between">
                    <table class="table-auto w-full">
                             @foreach ($ventasPorTipo as $medio => $cantidad)
                            <tr>
                                <th class="px-4 py-2 text-left">{{ $medio }}:</th>
                                <th class="px-4 py-2 text-left">{{ $cantidad }}</th>

                            </tr>
                            @endforeach
                    </table>
                </div>
            </div>
        </div>
        <div class="flex-1 bg-white p-4 rounded-lg border ml-2 ">
            <div class=" bg-white px-4 rounded-lg shadow-lg w-auto border">
                <div class="mt-4 text-2xl flex justify-between shadow-inner">
                    <div>Cierre de Caja con un Ingreso de</div>
                </div>
                <div class="mt-10 text-4xl flex justify-between ">
                    <p>${{ $this->efectivo+$this->debito+$this->tarjeta+$this->cuentaCorientes + $this->tranferencia}}</p>
                </div>
            </div>
            <div class=" bg-white p-4 rounded-lg shadow-lg w-auto border mt-5">

                <div class="mt-2 text-2xl flex justify-center shadow-inner">
                    <button wire:click='cerrarModal()' class=" p-3 bg-green-600 hover:bg-green-300 text-white rounded-md">Cierre De Caja</button>
                </div>

            </div>
        </div>
    </div>
    <div class="bg-white p-4 rounded-lg border mt-5">
        <div class="text-xl font-semibold text-gray-700 mb-4">Ventas del día</div>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="p-4 rounded-lg border bg-gray-50">
                <div class="text-sm text-gray-500">Total del día (todo)</div>
                <div class="text-2xl font-bold text-gray-800">${{ number_format($totalDia, 0, ',', '.') }}</div>
            </div>
            <div class="p-4 rounded-lg border bg-blue-50">
                <div class="text-sm text-blue-600">Sin mano de obra (productos)</div>
                <div class="text-2xl font-bold text-blue-800">${{ number_format($totalProductos, 0, ',', '.') }}</div>
            </div>
            <div class="p-4 rounded-lg border bg-amber-50">
                <div class="text-sm text-amber-600">Solo mano de obra</div>
                <div class="text-2xl font-bold text-amber-800">${{ number_format($totalMdO, 0, ',', '.') }}</div>
            </div>
            <div class="p-4 rounded-lg border bg-green-50">
                <div class="text-sm text-green-700 font-semibold">Para el contador</div>
                <div class="text-2xl font-bold text-green-800">${{ number_format($totalContador, 0, ',', '.') }}</div>
                <div class="text-[11px] text-green-600 mt-1">Productos + mano de obra pagada con tarjeta/débito (${{ number_format($mdoTarjDeb, 0, ',', '.') }})</div>
            </div>
        </div>
        @if ($totalMayorista > 0)
            <div class="mt-3 text-sm text-gray-600">
                Mayorista cobrado hoy (ventas y pagos de cuenta corriente): <b>${{ number_format($totalMayorista, 0, ',', '.') }}</b>
                — ya está sumado en efectivo y transferencia.
            </div>
        @endif
    </div>
    {{-- Caja: movimientos que no son ventas --}}
    <div class="bg-white p-4 rounded-lg border mt-5">
        <div class="text-xl font-semibold text-gray-700 mb-3">Movimientos de caja</div>
        <div class="flex flex-wrap items-end gap-2 text-sm">
            <div>
                <x-label value="Tipo" />
                <select wire:model.live="movTipo" class="mt-1 border rounded p-1">
                    <option value="apertura">Fondo inicial</option>
                    <option value="ingreso">Otro ingreso</option>
                    <option value="gasto">Gasto</option>
                    <option value="retiro">Retiro</option>
                </select>
            </div>
            <div>
                <x-label value="Medio" />
                <select wire:model="movMedio" class="mt-1 border rounded p-1">
                    <option value="efectivo">Efectivo</option>
                    <option value="transferencia">Transferencia</option>
                    <option value="debito">Débito</option>
                    <option value="tarjeta">Tarjeta</option>
                </select>
            </div>
            <div>
                <x-label value="Monto" />
                <x-input type="number" min="1" step="1" wire:model="movMonto" class="mt-1 w-32 p-1" />
            </div>
            <div class="flex-1 min-w-[200px]">
                <x-label value="Detalle" />
                <x-input type="text" wire:model="movDetalle" class="mt-1 w-full p-1" placeholder="Ej: flete, limpieza, retiro del dueño" />
            </div>
            <x-primary-button wire:click="agregarMovimiento">Agregar</x-primary-button>
        </div>
        <x-input-error for="movMonto" class="mt-1" />
        <x-input-error for="movDetalle" class="mt-1" />

        @if (!empty($movimientos))
            <table class="w-full text-sm mt-4">
                <tr class="text-left text-gray-500"><th>Hora</th><th>Tipo</th><th>Medio</th><th>Detalle</th><th class="text-right">Monto</th><th></th></tr>
                @foreach ($movimientos as $m)
                    <tr class="border-t">
                        <td class="py-1">{{ $m['hora'] }}</td>
                        <td>{{ $m['tipo'] }}</td>
                        <td>{{ ucfirst($m['medio']) }}</td>
                        <td>{{ $m['detalle'] }}</td>
                        <td class="text-right {{ $m['salida'] ? 'text-red-600' : 'text-green-700' }}">{{ $m['salida'] ? '−' : '+' }}${{ number_format($m['monto'], 0, ',', '.') }}</td>
                        <td class="text-right">
                            @if ($m['borrable'])
                                <button wire:click="borrarMovimiento({{ $m['id'] }})" class="text-xs text-red-600 underline">Quitar</button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
        @endif

        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-4 text-sm">
            <div class="p-3 rounded border bg-gray-50">Fondo inicial<br><b>${{ number_format($fondoInicial, 0, ',', '.') }}</b></div>
            <div class="p-3 rounded border bg-gray-50">Otros ingresos<br><b>${{ number_format($ingresos, 0, ',', '.') }}</b></div>
            <div class="p-3 rounded border bg-gray-50">Gastos y retiros<br><b>${{ number_format($gastos + $retiros, 0, ',', '.') }}</b></div>
            <div class="p-3 rounded border bg-gray-50">Devoluciones<br><b>${{ number_format($devoluciones, 0, ',', '.') }}</b></div>
        </div>
        <div class="mt-3 p-3 rounded border bg-green-50 text-green-800">
            <b>Efectivo que tiene que haber en el cajón: ${{ number_format($efectivoEsperado, 0, ',', '.') }}</b>
            <div class="text-xs">Fondo inicial + ventas y cobros en efectivo + otros ingresos − gastos, retiros y devoluciones en efectivo.</div>
        </div>
    </div>
    {{-- --modal --}}
    <x-dialog-modal wire:model.live="confirmarCierre" maxWidth="2xl">
        <x-slot name="title">
            {{ __('Cierre de Caja') }}
        </x-slot>

        <x-slot name="content">
            <p class="mb-3">Contá el efectivo del cajón antes de cerrar.</p>
            <p class="text-sm text-gray-600">Tiene que haber: <b>${{ number_format($efectivoEsperado, 0, ',', '.') }}</b></p>
            <div class="mt-3">
                <x-label value="Efectivo contado" />
                <x-input type="number" min="0" step="1" wire:model.live="efectivoContado" class="mt-1 block w-48" />
                <x-input-error for="efectivoContado" class="mt-1" />
            </div>
            @if ($efectivoContado !== '' && is_numeric($efectivoContado))
                @php $dif = (float) $efectivoContado - $efectivoEsperado; @endphp
                <p class="mt-2 text-sm font-semibold {{ abs($dif) < 1 ? 'text-green-700' : 'text-red-600' }}">
                    {{ abs($dif) < 1 ? 'La caja da justo.' : ($dif > 0 ? 'Sobran' : 'Faltan') . ' $' . number_format(abs($dif), 0, ',', '.') }}
                </p>
            @endif
            <div class="mt-3">
                <x-label value="Observaciones (opcional)" />
                <x-input type="text" wire:model="observacionesCierre" class="mt-1 block w-full" />
            </div>
        </x-slot>

        <x-slot name="footer">
            <x-danger-button wire:click="$toggle('confirmarCierre', false)" wire:loading.attr="disabled">
                {{ __('Cancelar') }}
            </x-danger-button>

            <x-secondary-button class="ms-3" wire:click="realizarCierre()" wire:loading.attr="disabled">
                {{ __('Cerrar caja') }}
            </x-secondary-button>
        </x-slot>
    </x-dialog-modal>
</div>

