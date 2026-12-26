<?php

namespace App\Livewire\Service;

use Livewire\Component;
use App\Models\Bici;
use App\Models\Cliente;
use App\Models\EgresoBici;
use App\Models\NroEgreso;
use App\Models\NroIngreso;
use App\Services\Permanencia;
use Illuminate\Support\Facades\DB;

use Livewire\WithPagination;

class Egreso extends Component
{
    public $clienteBici;
    public $procesos;
    public $nro_ingreso = 8;
    public $msj = '';
    public $cliente;
    public $bicicleta;
    
    public $searchIngreso = '';     // Búsqueda por número de ingreso
    public $searchCliente = '';
    public $active=1;
    public $q;
    use WithPagination;
    
    public $filtroEstado = 'todo'; // Valor por defecto
    
    protected $paginationTheme = 'tailwind';
    
    public function actualizarFiltro()
    {
        $this->resetPage(); // Resetear paginación al cambiar filtro
    }
    
    // También puedes usar updatedFiltroEstado para detectar cambios automáticos
    public function updatedFiltroEstado()
    {
        $this->resetPage();
    }
public $operacionNro;
    public function operacion($nro)
{
    $operacion = DB::table('nro_egresos')
        ->join('egreso_bicis', 'egreso_bicis.nro_egreso', '=', 'nro_egresos.id')
        ->join('ingreso_bicis', 'egreso_bicis.ingreso_bici_id', '=', 'ingreso_bicis.id')
        ->where('ingreso_bicis.nro_ingreso', $nro)
        ->select('nro_egresos.operacion')
        ->first();

    // Verificar si existe la operación y no es null
    if ($operacion && !is_null($operacion->operacion)) {
        $this->operacionNro = $operacion->operacion;
    } else {
        $this->operacionNro = null; // Explícitamente establecer como null
    }
}
    public function render()
    {
        // Livewire recarga estos modelos sin el join (mostraba texto crudo): se vuelven a consultar.
        if ($this->ver) {
            $this->ingresoProceso($this->ver);
            $this->mostrarProcesosTerminado($this->ver);
        }

        $clientes = Cliente::where('clientes.activo', $this->active)
            ->join('bicis', 'bicis.cliente_id', '=', 'clientes.id')
            ->join('marcas', 'marcas.id', '=', 'bicis.marca_id')
            ->join('tipo_bikes', 'tipo_bikes.id', '=', 'bicis.tipo_id')
            ->join('ingreso_bicis', 'ingreso_bicis.bici_id', '=', 'bicis.id')
            ->join('nro_ingresos', 'nro_ingresos.id', '=', 'ingreso_bicis.nro_ingreso')

            // Por defecto muestra SOLO Pendiente y Terminado (oculta Entregado).
            // Si se elige el filtro "Entregadas", se permite verlas.
            ->when($this->filtroEstado !== 'entregado', function ($query) {
                return $query->whereIn('nro_ingresos.estado', ['Pendiente', 'Terminado']);
            })

            // FILTRO POR ESTADO (NUEVO)
            ->when($this->filtroEstado != 'todo', function ($query) {
                return $query->where('nro_ingresos.estado', $this->filtroEstado);
            })
            
            ->when($this->searchIngreso != '', function ($query) {
                return $query->where('ingreso_bicis.nro_ingreso', 'LIKE', '%' . $this->searchIngreso . '%');
            })
            
            ->when($this->searchCliente != '', function ($query) {
                return $query->where(function ($subquery) {
                    $subquery->where('clientes.nombre', 'LIKE', '%' . $this->searchCliente . '%')
                        ->orWhere('clientes.apellido', 'LIKE', '%' . $this->searchCliente . '%')
                        ->orWhere('clientes.dni', 'LIKE', '%' . $this->searchCliente . '%')
                        ->orWhere('clientes.telefono', 'LIKE', '%' . $this->searchCliente . '%');
                });
            })
            
            ->select(
                'ingreso_bicis.nro_ingreso',
                'clientes.nombre',
                'clientes.apellido',
                'clientes.dni',
                'clientes.telefono',
                'bicis.color',
                'marcas.marca',
                'tipo_bikes.tipo',
                'nro_ingresos.estado',
                'nro_ingresos.created_at as fecha_ingreso'
            )
            ->distinct()
            ->get();

        // Precio (monto del egreso) + fecha en que quedó listo (created_at del egreso) por nro de ingreso.
        $precios = DB::table('egreso_bicis as e')
            ->join('ingreso_bicis as i', 'i.id', '=', 'e.ingreso_bici_id')
            ->join('nro_egresos as ne', 'ne.id', '=', 'e.nro_egreso')
            ->select('i.nro_ingreso', 'ne.monto', 'ne.created_at as fecha_listo')
            ->distinct()
            ->get()
            ->keyBy('nro_ingreso');

        // Lo que se va a cobrar, con el aumento por permanencia.
        $montos = Permanencia::montos($clientes->pluck('nro_ingreso'));

        // Estado del WhatsApp por nro de ingreso — SOLO para mostrar (enviado/en cola/falló).
        // Se busca el último mensaje del cliente que menciona ese N° de ingreso (#0000).
        $telefonos = $clientes->pluck('telefono')->filter()->unique()->values()->all();
        $colaRows = empty($telefonos)
            ? collect()
            : \App\Models\WhatsAppQueue::whereIn('telefono', $telefonos)
                ->orderBy('id')
                ->get(['id', 'telefono', 'mensaje', 'enviado', 'error']);
        // Estado por nro de ingreso mirando TODAS las filas del cliente que mencionan ese #.
        // Si ALGUNA se envió => 'enviado' (aunque haya un reintento posterior con error).
        // Si ninguna se envió pero hay error => 'error'. Si solo está pendiente => 'cola'.
        $whatsapp = [];
        foreach ($clientes as $c) {
            $nroFmt = str_pad($c->nro_ingreso, 4, '0', STR_PAD_LEFT);
            $matches = $colaRows->filter(function ($r) use ($c, $nroFmt) {
                return $r->telefono == $c->telefono && str_contains((string) $r->mensaje, '#' . $nroFmt);
            });
            if ($matches->isEmpty()) {
                continue;
            }
            if ($matches->contains(fn ($r) => (bool) $r->enviado)) {
                $whatsapp[$c->nro_ingreso] = 'enviado';
            } elseif ($matches->contains(fn ($r) => !empty($r->error))) {
                $whatsapp[$c->nro_ingreso] = 'error';
            } else {
                $whatsapp[$c->nro_ingreso] = 'cola';
            }
        }

        // Historial de WhatsApp del ingreso abierto: TODOS los mensajes de esa bici (#nro),
        // sin importar el teléfono (así también se ven los que salieron al número viejo).
        $historialWa = collect();
        if ($this->ver) {
            $nroFmtVer = str_pad($this->ver, 4, '0', STR_PAD_LEFT);
            $historialWa = \App\Models\WhatsAppQueue::where('mensaje', 'like', '%#' . $nroFmtVer . '%')
                ->orderBy('id')
                ->get(['id', 'telefono', 'mensaje', 'enviado', 'enviado_en', 'error', 'created_at']);
        }

        $aumentoInfo = $this->ver
            ? DB::table('nro_ingresos as n')->leftJoin('users as u', 'u.id', '=', 'n.aumento_usuario_id')
                ->where('n.id', $this->ver)->where('n.aumento_porcentaje', '>', 0)
                ->first(['n.aumento_porcentaje', 'n.aumento_at', 'u.name'])
            : null;

        return view('livewire.service.egreso', compact('aumentoInfo', 'clientes', 'precios', 'montos', 'whatsapp', 'historialWa'));
    }

    /** Aumento por permanencia de la bici abierta. */
    public $aumento = '';

    public function aplicarAumento($nro_ingreso): void
    {
        $this->validate(['aumento' => 'required|numeric|min:0|max:500'], [
            'aumento.required' => 'Ingresá el porcentaje de aumento.',
            'aumento.max'      => 'El aumento no puede pasar el 500%.',
        ]);
        Permanencia::aplicar((int) $nro_ingreso, round((float) $this->aumento, 2));

        // No se le avisa nada al cliente: el monto nuevo sale cuando se reenvía el mensaje.
        $this->dispatch('notify', 'Aumento guardado ✓ El monto nuevo sale al reenviar el mensaje.', 'success');
    }

    /**
     * El cliente retiró la bici: se marca como Entregado y sale de la lista.
     * No borra nada, solo cambia el estado (queda oculto de esta vista).
     * SOLO se permite si sigue Pendiente: si ya está Terminada (reparada),
     * no puede retirarse sin proceso, así que no se hace nada.
     */
    public function marcarRetirado($nro_ingreso)
    {
        NroIngreso::where('id', $nro_ingreso)
            ->where('estado', 'Pendiente')
            ->update(['estado' => 'Entregado']);
    }

    /**
     * Reintentar el WhatsApp de un ingreso: vuelve a ponerlo en la cola (limpia el error).
     * Solo actúa sobre un mensaje ya encolado; no crea uno nuevo.
     */
    public function reenviarWhatsApp($nro_ingreso)
    {
        // Bici lista: se arma de nuevo, para que salga con el monto actual (con el aumento, si se le puso).
        if (NroIngreso::whereKey($nro_ingreso)->value('estado') === 'Terminado') {
            $this->recordarRetiro($nro_ingreso);
            return;
        }

        $tel = DB::table('bicis')
            ->join('clientes', 'clientes.id', '=', 'bicis.cliente_id')
            ->join('ingreso_bicis', 'ingreso_bicis.bici_id', '=', 'bicis.id')
            ->where('ingreso_bicis.nro_ingreso', $nro_ingreso)
            ->value('clientes.telefono');

        if (!$tel) {
            return;
        }

        $nroFmt = str_pad($nro_ingreso, 4, '0', STR_PAD_LEFT);
        $m = \App\Models\WhatsAppQueue::where('telefono', $tel)
            ->where('mensaje', 'like', '%#' . $nroFmt . '%')
            ->latest('id')
            ->first();

        if ($m) {
            $m->update(['error' => null, 'enviado' => false]);
            $this->dispatch('notify', 'WhatsApp puesto en cola de nuevo ✓', 'success');
        } else {
            $this->dispatch('notify', 'No hay un WhatsApp encolado para este ingreso', 'warning');
        }
    }

    /**
     * Enviar el aviso de INGRESO por WhatsApp al número ACTUAL del cliente.
     * Sirve cuando se corrigió el teléfono y nunca se había enviado / no quedó encolado.
     */
    public function enviarIngreso($nro_ingreso)
    {
        $datos = DB::table('bicis')
            ->join('clientes', 'clientes.id', '=', 'bicis.cliente_id')
            ->join('marcas', 'marcas.id', '=', 'bicis.marca_id')
            ->join('ingreso_bicis', 'ingreso_bicis.bici_id', '=', 'bicis.id')
            ->where('ingreso_bicis.nro_ingreso', $nro_ingreso)
            ->select('clientes.nombre', 'clientes.telefono', 'marcas.marca', 'bicis.color')
            ->first();

        if (!$datos || !$datos->telefono) {
            $this->dispatch('notify', 'El cliente no tiene teléfono registrado', 'warning');
            return;
        }

        $nroFmt = str_pad($nro_ingreso, 4, '0', STR_PAD_LEFT);
        $nombre = $datos->nombre;
        $marca  = $datos->marca ?? '';
        $color  = $datos->color ?? '';

        $mensaje = "🔧 *BICICLETERÍA BALSAMO* 🔧\n----------------------------\nHola {$nombre} 👋\nTu bicicleta ingresó al taller.\n\nN° de ingreso: *#{$nroFmt}*\n🚲 Marca: {$marca}\n🎨 Color: {$color}\n----------------------------\nEn cuanto esté lista te avisamos.\n¡Gracias por elegirnos! 🙏";

        \App\Support\WhatsApp::encolarTexto($datos->telefono, $mensaje);
        $this->dispatch('notify', 'Aviso de ingreso en cola ✓', 'success');
    }

    /**
     * Recordatorio de retiro: encola un WhatsApp NUEVO avisando que la bici está lista
     * para retirar (por si el cliente no vino a buscarla). No toca el estado.
     */
    public function recordarRetiro($nro_ingreso)
    {
        $datos = DB::table('bicis')
            ->join('clientes', 'clientes.id', '=', 'bicis.cliente_id')
            ->join('marcas', 'marcas.id', '=', 'bicis.marca_id')
            ->join('ingreso_bicis', 'ingreso_bicis.bici_id', '=', 'bicis.id')
            ->where('ingreso_bicis.nro_ingreso', $nro_ingreso)
            ->select('clientes.nombre', 'clientes.telefono', 'marcas.marca', 'bicis.color')
            ->first();

        if (!$datos || !$datos->telefono) {
            $this->dispatch('notify', 'El cliente no tiene teléfono registrado', 'warning');
            return;
        }

        $nroFmt = str_pad($nro_ingreso, 4, '0', STR_PAD_LEFT);
        $nombre = $datos->nombre;
        $marca  = $datos->marca ?? '';
        $color  = $datos->color ?? '';

        $monto = Permanencia::textoWhatsApp($nro_ingreso);
        $monto = $monto !== '' ? "{$monto}\n----------------------------\n" : '';

        $mensaje = "🔔 *BICICLETERÍA BALSAMO* 🔔\n----------------------------\nHola {$nombre} 👋\nTe recordamos que tu bicicleta *#{$nroFmt}* ya está *lista para retirar*.\n\n🚲 {$marca} | {$color}\n----------------------------\n{$monto}¡Te esperamos! 📍";

        // Si quedó un aviso de "lista" sin salir (en cola o fallado), se actualiza ese: así no llegan dos, uno con el monto viejo.
        $sinSalir = \App\Models\WhatsAppQueue::where('mensaje', 'like', '%#' . $nroFmt . '%')
            ->where('mensaje', 'like', '%lista%para retirar%')
            ->where('enviado', false)
            ->latest('id')
            ->first();
        if ($sinSalir) {
            $sinSalir->update(['telefono' => $datos->telefono, 'mensaje' => $mensaje, 'error' => null]);
        } else {
            \App\Support\WhatsApp::encolarTexto($datos->telefono, $mensaje);
        }
        $this->dispatch('notify', 'Mensaje en cola con el monto actual ✓', 'success');
    }



    public $ver=false;
    public $modalMsjs = false; // modal con el historial de mensajes

    public function verCliente($nro_ingreso)
    {
        // Aquí puedes agregar la lógica para mostrar el detalle del ingreso
        $this->ver = $nro_ingreso;
        $this->modalMsjs = false;
        $actual = Permanencia::porcentaje($nro_ingreso);
        $this->aumento = $actual > 0 ? $actual : '';
        $this->resetErrorBag();
        $this->ingresoProceso($nro_ingreso);
        $this->operacion($nro_ingreso);
    $this->mostrarProcesosTerminado($nro_ingreso);

        $this->nroDetalles($nro_ingreso);
        session()->flash('message', 'Mostrando detalle para el ingreso: ' . $nro_ingreso);

        // Scroll al detalle (así no queda por debajo del borde de la pantalla).
        $this->dispatch('scroll-ingreso', nro: $nro_ingreso);
    }
    public function cerrarDetalles(){
        $this->ver=false;
        $this->modalMsjs=false;
    }

    public function verMensajes(){ $this->modalMsjs = true; }
    public function cerrarMsjs(){ $this->modalMsjs = false; }
   

    public function ingresoProceso($nro_ingreso)
    {
        $this->procesos = Bici::join('ingreso_bicis', 'ingreso_bicis.bici_id', '=', 'bicis.id')
            ->join('nro_ingresos', 'nro_ingresos.id', '=', 'ingreso_bicis.nro_ingreso')
            ->join('articulos', 'articulos.id', '=', 'ingreso_bicis.articulo_id')
            ->join('stocks', 'stocks.articulo_id', '=', 'articulos.id')
            ->where('ingreso_bicis.nro_ingreso', $nro_ingreso)
            ->select(
                'articulos.id',
                'stocks.codigo_proveedor',
                'articulos.codigo',
                'articulos.articulo'
            )->get();

        

    }
    public $nDetalles;
    public function nroDetalles($nro_ingreso)
    {
        $this->nDetalles=NroIngreso::find($nro_ingreso);
    }
    public function terminarProceso($nro_ingreso)
    {
        // Aquí puedes agregar la lógica para terminar el proceso del ingreso
       return redirect()->route('service.egresoTerminar', ['nro_ingreso' => $nro_ingreso]);
    }
    public $procesosTerminado, $operacionId;
    public function mostrarProcesosTerminado($nro)
    {
        $this->procesosTerminado = EgresoBici::select(
                'articulos.id',  // Importante para distinguir
                'ingreso_bicis.nro_ingreso',
                'stocks.codigo_proveedor',
                'articulos.codigo',
                'articulos.articulo',
                'egreso_bicis.precio_inicial',
                'egreso_bicis.precio_final',
                'egreso_bicis.cantidad',
                'ingreso_bicis.bici_id'
            )
            ->join('articulos', 'articulos.id', '=', 'egreso_bicis.articulo_id')
            ->leftJoin('stocks', 'stocks.articulo_id', '=', 'articulos.id')
            ->join('ingreso_bicis', 'ingreso_bicis.id', '=', 'egreso_bicis.ingreso_bici_id')
            ->where('ingreso_bicis.nro_ingreso', $nro)
            ->distinct('egreso_bicis.id')  // Distinct por ID de egreso
            ->get();
            
    }

   public function terminarProcesoVenta($nro)
   {
        return redirect()->route('service.terminarVentaProceso', ['nro_ingreso' => $nro]);
   }
}