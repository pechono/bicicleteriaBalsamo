<?php

namespace App\Livewire\Proveedor;

use App\Models\Proveedor as ModelsProveedor;
use Livewire\Component;

use function PHPUnit\Framework\throwException;

class Proveedor extends Component
{
    public $proveedors=[];
    public $active=1;

    public function Mount()
    {
        $this->proveedors=ModelsProveedor::where('activo',$this->active)->get();
    }
    public function render()
    {
        $this->proveedors=ModelsProveedor::where('activo',$this->active)->get();
        return view('livewire.proveedor.proveedor');
    }
    public $AddModal=false;
    public function addModalProveedor()
    {
        $this->AddModal=true;
    }
    protected $rules=[
        'nombre'=>'required|string|min:4',
        'abreviatura'=>'required|string|min:2',
        'telefono'=>'required|string|min:4',
        'rubro'=>'required|string|min:4',
        'direccion'=>'required|string|min:4',
        'localidad'=>'required|string|min:4',
        'mail'=>'required|string|min:4',
    ];

    public $nombre, $abreviatura, $telefono, $rubro, $direccion, $localidad, $mail, $idPro;
    public $iva_incluido = false;
    /** Las mismas reglas al crear y al editar; la abreviatura no se puede repetir (antes daba error 500). */
    private function validarProveedor(?int $id = null): void
    {
        $this->validate(array_merge($this->rules, [
            'abreviatura' => ['required', 'string', 'min:2', 'max:10',
                \Illuminate\Validation\Rule::unique('proveedors', 'abreviatura')->ignore($id)],
        ]), ['abreviatura.unique' => 'Ya hay un proveedor con esa abreviatura.']);
    }

    public function saveProveedor()
    {
        $this->validarProveedor();
        ModelsProveedor::create([
            'nombre'       => $this->nombre,
            'telefono'     => $this->telefono,
            'abreviatura'  => $this->abreviatura,
            'rubro'        => $this->rubro,
            'direccion'    => $this->direccion,
            'localidad'    => $this->localidad,
            'mail'         => $this->mail,
            'iva_incluido' => $this->iva_incluido ? 1 : 0,
            'activo'       => 1,
        ]);
        $this->Mount();
        $this->vaciar();
        $this->AddModal=false;

    }
    public $aditModalProveedor=false;
    public  function editProveedor($id){
        $this->aditModalProveedor=true;
        $proveedorModal=ModelsProveedor::find($id);
            $this->nombre        = $proveedorModal->nombre;
            $this->abreviatura   = $proveedorModal->abreviatura;
            $this->telefono      = $proveedorModal->telefono;
            $this->rubro         = $proveedorModal->rubro;
            $this->direccion     = $proveedorModal->direccion;
            $this->localidad     = $proveedorModal->localidad;
            $this->mail          = $proveedorModal->mail;
            $this->iva_incluido  = $proveedorModal->iva_incluido;
            $this->idPro         = $id;

    }

    public function editSave(){
        $this->validarProveedor((int) $this->idPro);
        $proveedorModal=ModelsProveedor::findOrFail($this->idPro);
        $proveedorModal->update([
            'nombre'       => $this->nombre,
            'abreviatura'  => $this->abreviatura,
            'telefono'     => $this->telefono,
            'rubro'        => $this->rubro,
            'direccion'    => $this->direccion,
            'localidad'    => $this->localidad,
            'mail'         => $this->mail,
            'iva_incluido' => $this->iva_incluido ? 1 : 0,
        ]);
        $this->Mount();
        $this->vaciar();
        $this->aditModalProveedor=false;
    }
    public $DeleteModal=false;
    public function confirmarProveedorDeletion($id)
    {
        $this->idPro=$id;
        $this->DeleteModal=true;
    }
    public function delete()
    {
        $proveedorModal=ModelsProveedor::find($this->idPro);
        $proveedorModal->update([
            'activo'=>0
        ]);
        $this->Mount();
        $this->vaciar();
        $this->DeleteModal=false;
    }
    public $activaModal=false;
    public function ModalActivarProveedor($id){
       $this->activaModal=true;
       $this->idPro=$id;
    }
    public function activar(){
        $proveedorModal=ModelsProveedor::find($this->idPro);
        $proveedorModal->update([
            'activo'=>1
        ]);
        $this->Mount();
        $this->vaciar();
        $this->active=1;
        $this->activaModal=false;

    }
    public function vaciar(){
        $this->nombre       = '';
        $this->abreviatura  = '';
        $this->telefono     = '';
        $this->rubro        = '';
        $this->direccion    = '';
        $this->localidad    = '';
        $this->mail         = '';
        $this->idPro        = '';
        $this->iva_incluido = false;
    }
}
