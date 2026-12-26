<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Cliente;
use Livewire\WithPagination;

class Clientelivewire extends Component
{
    use WithPagination;

    public $active=1;
    public $q;

    public $sortBy='id';
    public $sortAsc=true;
    public $f;


    protected $queryString = [
        'q'=>['except'=>''],
        'sortBy'=>['except'=>'id'],
        'sortAsc'=>['except'=>true],
    ];

    public function render()
    {
        $clientes=Cliente::where('activo',$this->active)
            ->when($this->q, function ($query){
                               return $query->where( function($query){
                                            $query->where('apellido','like','%'.$this->q.'%')
                                                    ->orwhere('nombre','like','%'. $this->q .'%')
                                                    ->orwhere('telefono','like','%'.$this->q.'%');
                                        });
                                    })
            ->orderBy($this->sortBy, $this->sortAsc ? 'ASC' : 'DESC');
       // $query=$clientes->toSql();
        $clientes=$clientes->paginate(10);
        return view('livewire.clientelivewire', compact('clientes'));
    }


    public function sortby($field)
    {
        if($field==$this->sortBy)
        {
            $this->sortAsc=!$this->sortAsc;
        }

        $this->sortBy=$field;
    }

    public function updatingActive()
    {
        $this->resetPage();
    }
    public function updatingO()
    {
        $this->resetPage();
    }
    /* ----------------------Eliminar Cliente--------------------------- */
    public $confirmingClienteDeletion=false;

    public function confirmarClienteDeletion($id)
    {
        $this->confirmingClienteDeletion=$id;
    }

    /**
     * "Eliminar" desactiva: borrar al cliente hacía desaparecer sus ventas, deudas y bicis
     * de los listados. Desactivado no aparece para vender, pero conserva su historial.
     */
    public function deleteCliente(Cliente $cliente)
    {
        $cliente->update(['activo' => 0]);
        $this->confirmingClienteDeletion=false;
    }

    public function reactivarCliente(Cliente $cliente)
    {
        $cliente->update(['activo' => 1]);
    }
    /* ----------------------Fin Eliminar Cliente----------------------- */

    /* ----------------------Agregar Cliente--------------------------- */
    public $apellido;
    public $nombre;
    public $dni;

    public $telefono;
    public $activo=1;
    /** Tope de deuda en cuenta corriente; vacío = sin límite. */
    public $limite_credito = '';

    public $confirmingClienteAdd=false;
    //reglas de validacion de Cliente

    protected $rules = [
        'dni' => 'nullable|regex:/^\d{7,9}$/|unique:clientes,dni',
        'apellido' => 'required|string|max:255',
        'nombre' => 'required|string|max:255',
        'telefono' => 'nullable|string|max:20',
        'activo' => 'boolean',
    ];
    
    public function confirmarClienteAdd()
    {
        //$this->reset(['cliente']);
        $this->confirmingClienteAdd=true;
    }
    public function saveCliente(){
    

    // Limpiar el formato del DNI
    $this->dni = str_replace('.', '', $this->dni);
    $this->validate([
        'dni' => 'nullable|regex:/^\d{7,9}$/|unique:clientes,dni',
        'apellido' => 'required|string|max:255',
        'nombre' => 'required|string|max:255',
        'telefono' => 'nullable|string|max:20',
        'activo' => 'boolean',
    ]);
    $this->validate(['limite_credito' => 'nullable|numeric|min:0'], [], ['limite_credito' => 'el límite de crédito']);
    Cliente::create([
        'limite_credito' => $this->limite_credito === '' ? null : $this->limite_credito,
        'dni' => $this->dni ?: null,
        'apellido' => $this->apellido,
        'nombre' => $this->nombre,
        'telefono' => $this->telefono,
        'activo' => $this->activo,
    ]);

    session()->flash('message', 'Cliente agregado exitosamente.');
    
        $this->apellido='';
        $this->nombre='';
        $this->telefono='';

        $this->dni='';
        $this->limite_credito='';

        $this->confirmingClienteAdd=false;
    }

    /* ----------------------Fin Agregar Cliente--------------------------- */

     /* ----------------------Editar Cliente--------------------------- */

     public $confirmingClienteEdit=false;
     public $idC='';
     public function confirmarClienteEdit( $id)
     {
        $client=Cliente::find($id);
        $this->idC=$id;
        $this->apellido=$client->apellido;
        $this->nombre=$client->nombre;

        $this->dni=$client->dni;
        $this->telefono=$client->telefono;
        $this->limite_credito = $client->limite_credito === null ? '' : (int) $client->limite_credito;

        $this->confirmingClienteEdit=true;
     }

     public $msj='';
     public function editCliente(){

        // Validación de datos generales, sin incluir el DNI si no ha cambiado
        $this->validate([
            'apellido' => 'required|string|max:255',
            'nombre' => 'required|string|max:255',
            'telefono' => 'nullable|string|max:20',
            'activo' => 'boolean',
        ]);
    
        $client = Cliente::find($this->idC);
    
        // Verificar si el DNI ha cambiado
        if ($client->dni !== $this->dni) {
            // Validar el DNI solo si ha cambiado
            $this->validate([
                'dni' => 'nullable|regex:/^\d{7,9}$/|unique:clientes,dni',
            ]);
            // Actualizar el DNI si ha cambiado
            $client->dni = $this->dni;
        }
    
        // Actualizar otros campos
        $this->validate(['limite_credito' => 'nullable|numeric|min:0'], [], ['limite_credito' => 'el límite de crédito']);
        $client->update([
            'limite_credito' => $this->limite_credito === '' || $this->limite_credito === null ? null : $this->limite_credito,
            'apellido' => $this->apellido,
            'nombre' => $this->nombre,
            'telefono' => $this->telefono,
            'activo' => 1, // Manteniendo el cliente activo por defecto
        ]);
    
        // Limpiar los campos del formulario
        $this->apellido = '';
        $this->nombre = '';
        $this->dni = '';
        $this->telefono = '';
        $this->confirmingClienteEdit = false;
    
        // Mensaje de éxito
        $this->msj = 'Se editó correctamente el cliente con ID ' . $this->idC;
    }
    
    

 }

