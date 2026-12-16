<?php

namespace App\Livewire\Service;

use Illuminate\Support\Facades\DB;
use App\Models\Bici;
use App\Models\Articulo;
use Livewire\Component;
use App\Models\Cliente;
use App\Models\Color;
use App\Models\Marca;
use App\Models\NroIngreso;
use App\Models\TipoBike;
use App\Models\IngresoBici;
use App\Models\Proceso;
use App\Livewire\Traits\WithWhatsApp;

class IngresarBike extends Component
{
    use WithWhatsApp;
    /* ================== CLIENTE ================== */
    public $dni;
    public $cliente;

    public function buscarCliente()
    {
        $this->cliente = Cliente::where('dni', $this->dni)->first();
        if (!$this->cliente) {
            $this->dni2 = $this->dni; // Prellenar el campo DNI del nuevo cliente
            $this->confirmingClienteAdd = true;
        } else {
            $this->confirmingClienteAdd = false;
        }
    }

    /* Búsqueda en vivo de clientes (nombre/apellido/DNI) con lista para elegir */
    public $buscarCli = '';

    public function getClientesEncontradosProperty()
    {
        if (mb_strlen(trim($this->buscarCli)) < 2) {
            return collect();
        }
        return Cliente::where('activo', 1)
            ->where(fn($q) => \App\Support\Busqueda::palabras($q, $this->buscarCli, ['nombre', 'apellido', 'dni']))
            ->orderBy('apellido')->limit(15)->get();
    }

    public function seleccionarCliente($id)
    {
        $this->cliente = Cliente::find($id);
        $this->confirmingClienteAdd = false;
        $this->buscarCli = '';
    }

    /**
     * Cliente ya registrado que coincide por teléfono o DNI (mientras se carga uno nuevo).
     * Sirve para avisar y evitar duplicados.
     */
    public function getClienteExistenteProperty()
    {
        $tel = trim((string) $this->telefono);
        $dni = trim((string) $this->dni2);
        if ($tel === '' && $dni === '') {
            return null;
        }
        return Cliente::where('activo', 1)
            ->where(function ($q) use ($tel, $dni) {
                if ($tel !== '') $q->orWhere('telefono', $tel);
                if ($dni !== '') $q->orWhere('dni', $dni);
            })
            ->first();
    }

    /* ================== DATOS BICI ================== */
    public $colors;
    public $brands;
    public $types;

    public $selectedColors = [];
    public $selectedBrands = null;
    public $selectedTypes = '';

    public $newColor = '';
    public $newBrand = '';
    public $newType = '';

    /* ================== PROCESOS ================== */
    public $procesos = [];
    public $procesosSeleccionados = [];
    public $buscarProceso = '';
    public $filtroActivos = true;

    /* ================== INIT ================== */
    public function mount()
    {
        $this->colors = Color::orderBy('color')->get();
        $this->brands = Marca::orderBy('marca')->get();
        $this->types  = TipoBike::orderBy('tipo')->get();
        $this->cargarProcesos();

        // Otra bici del mismo dueño: si viene ?cliente=ID, lo dejamos ya seleccionado
        // así no hay que volver a buscar/cargar al cliente para la 2da bici.
        if ($id = request()->query('cliente')) {
            $this->cliente = Cliente::find($id);
        }
    }

    /* ================== PROCESOS ================== */
    

    public $mostrarProcesos = 0;

        public function cargarProcesos()
    {   
        if($this->mostrarProcesos == 0) {
        $this->procesos = Articulo::where('categoria_id', 1) // Procesos (categoría 1)
            ->when($this->filtroActivos, fn ($q) => $q->where('activo', true))
            ->when($this->buscarProceso, fn ($q) =>
                \App\Support\Busqueda::palabras($q, $this->buscarProceso, ['articulo']))
            ->orderBy('articulo')
            ->get();
    } else {
        $this->procesos = Articulo::where('categoria_id', '<>', 1) // Artículos (otras categorías)
            ->when($this->filtroActivos, fn ($q) => $q->where('activo', true))
            ->when($this->buscarProceso, fn ($q) =>
                \App\Support\Busqueda::palabras($q, $this->buscarProceso, ['articulo']))
            ->orderBy('articulo')
            ->get();
    }
}

    public function updatedBuscarProceso()
    {
        $this->cargarProcesos();
    }

    public function updatedFiltroActivos()
    {
        $this->cargarProcesos();
    }

    public function agregarProceso($id)
    {
        if (!in_array($id, $this->procesosSeleccionados)) {
            $this->procesosSeleccionados[] = $id;
        }
    }

    public function quitarProceso($id)
    {
        $this->procesosSeleccionados = array_values(
            array_diff($this->procesosSeleccionados, [$id])
        );
    }

    /* ================== GUARDAR ================== */
    public function guardarSeleccion()
    {
        $this->validate([
            'cliente.id' => 'required',
            'selectedTypes' => 'required',
            'selectedBrands' => 'required',
            'procesosSeleccionados' => 'required|array|min:1',
        ]);

        // Acá después se guarda el servicio completo
        session()->flash('message', 'Ingreso guardado correctamente');
    }

    public function render()
    {
        return view('livewire.service.ingresar-bike');
    }
    




    /* ================== MOSTRAR brands ================== */

public function mostrarBrands()
{
    // método fantasma para detectar de dónde se llama
}

    /* ================== MOSTRAR types ================== */
    public function mostrarTypes()
    
    {
        $this->selectedTypes = $this->selectedTypes;
    }
    /* ================== MOSTRAR colors ================== */
    public function mostraColor()
    {
        $this->selectedColors = $this->selectedColors;
    }
    // Estado del panel
    public bool $mostrarNotaProceso = false;

    // Texto de la nota
    public string $notaProceso = '';
    // ===== MODALES =====
public bool $modalMarca = false;
public bool $modalTipo = false;
public bool $modalColor = false;
public bool $modalProceso = false;

// ===== CAMPOS =====
public string $nuevaMarca = '';
public string $nuevoTipo = '';
public string $nuevoColor = '';
public string $nuevoProceso = '';

public function guardarTipo()
{
    $this->validate([
        'nuevoTipo' => 'required|string|max:100',
    ]);

    TipoBike::create([
        'tipo' => $this->nuevoTipo,
    ]);

    $this->nuevoTipo = '';
    $this->modalTipo = false;

    $this->types = TipoBike::orderBy('tipo')->get();
}

public function guardarMarca()
{
    $this->validate([
        'nuevaMarca' => 'required|string|max:100',
    ]);

    Marca::create([
        'marca' => $this->nuevaMarca,
    ]);

    $this->nuevaMarca = '';
    $this->modalMarca = false;

    $this->brands = Marca::orderBy('marca')->get();
}

public function guardarColor()
{
    $this->validate([
        'nuevoColor' => 'required|string|max:100',
    ]);

    Color::create([
        'color' => $this->nuevoColor,
    ]);

    $this->nuevoColor = '';
    $this->modalColor = false;

    $this->colors = Color::orderBy('color')->get();
}


public function guardarIngreso()
{
    $this->validate([
        'cliente.id' => 'required',
        'selectedTypes' => 'required',
        'selectedBrands' => 'required',
        'procesosSeleccionados' => 'required|array|min:1',
    ]);
    $c='';
    $a=0;
    foreach($this->selectedColors as $colorItem){ 
        if ($a==0){
            $c=Color::find($colorItem)->color;
        }else{
            $c=$c. ' - '.Color::find($colorItem)->color;
        }
        $a++;
    }

    // Se usan la bici y el ingreso recién creados (no "el último"): dos ingresos a la vez no se mezclan.
    $nroIng = DB::transaction(function () use ($c) {
        $bici = Bici::create([
            'cliente_id' => $this->cliente->id,
            'tipo_id' => $this->selectedTypes,
            'marca_id' => $this->selectedBrands,
            'color' => $c,
            'detalles' => '',]);

        $nro = NroIngreso::create([
            'detalles' =>'-' .$this->notaProceso,
            'estado'=>'Pendiente'
        ]);

        foreach ($this->procesosSeleccionados as $procesoId) {
            IngresoBici::create([
                'bici_id' => $bici->id,
                'nro_ingreso' => $nro->id,
                'articulo_id' => $procesoId,
            ]);
        }

        return $nro->id;
    });
    session()->flash('message', 'Ingreso guardado correctamente');
    return redirect()->route('service.ingresoImp', ['nro_ingreso' => $nroIng]);
    }
 public function actualizarMostrarProcesos()
    {
        $this->mostrarProcesos = $this->mostrarProcesos;
        $this->cargarProcesos();
    }   
 public $apellido;
     public $nombre;
     public $telefono;
     public $activo=1;
     public $dni2;
    public $confirmingClienteAdd=false;
     public function confirmarClienteAdd()
     {
           

         $this->confirmingClienteAdd=true; 
         $this->dni2=$this->dni;
     }

     public function saveCliente(){
            $this->validate([
                'apellido'=>'required|string|max:255',
                'nombre'=>'required|string|max:255',
                'telefono'=>'required|string|max:20',
                'dni2'=>'nullable|string|max:20|unique:clientes,dni',
            ]);
         // Evitar duplicados: si ya existe por teléfono o DNI, avisar y no crear.
         if ($this->clienteExistente) {
             $c = $this->clienteExistente;
             $this->addError('telefono', "Ya existe un cliente con ese teléfono o DNI: {$c->apellido}, {$c->nombre}. Usalo con «Usar este cliente».");
             return;
         }
         Cliente::create([
             'apellido'=>$this->apellido,
             'nombre'=>$this->nombre,
             'telefono'=>$this->telefono,
             'dni'=>$this->dni2 ?: null,
             'activo'=>1
         ]);
         $this->apellido='';
         $this->nombre='';
         $this->telefono='';
         $this->confirmingClienteAdd=false;
     }
     public $mostraBotonAddCliente=false;

     /* ================== VER / EDITAR CLIENTE SELECCIONADO ================== */
     public $confirmingClienteEdit = false;
     public $eApellido, $eNombre, $eTelefono, $eDni;

     /** Abre el modal con los datos del cliente ya seleccionado para verlos/editarlos. */
     public function abrirEditarCliente()
     {
         if (!$this->cliente) {
             return;
         }
         $this->eApellido = $this->cliente->apellido;
         $this->eNombre   = $this->cliente->nombre;
         $this->eTelefono = $this->cliente->telefono;
         $this->eDni      = $this->cliente->dni;
         $this->confirmingClienteEdit = true;
     }

     /** Guarda los cambios del cliente y refresca el recuadro. */
     public function actualizarCliente()
     {
         if (!$this->cliente) {
             return;
         }
         $this->validate([
             'eApellido' => 'required|string|max:255',
             'eNombre'   => 'required|string|max:255',
             'eTelefono' => 'nullable|string|max:20',
             'eDni'      => 'nullable|string|max:20',
         ]);

         $c = Cliente::find($this->cliente->id);
         if (!$c) {
             return;
         }

         // DNI único solo si cambió.
         if ((string) $c->dni !== (string) $this->eDni) {
             $this->validate(['eDni' => 'nullable|string|max:20|unique:clientes,dni']);
             $c->dni = $this->eDni ?: null;
         }

         $c->apellido = $this->eApellido;
         $c->nombre   = $this->eNombre;
         $c->telefono = $this->eTelefono;
         $c->save();

         $this->cliente = $c->fresh();            // refresca el recuadro con los datos nuevos
         $this->confirmingClienteEdit = false;
         session()->flash('message', 'Datos del cliente actualizados.');
     }
}