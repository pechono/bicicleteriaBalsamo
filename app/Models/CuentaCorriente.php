<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CuentaCorriente extends Model
{
    use HasFactory;
    protected $guarded=[];

    public function tipoVenta()
    {
        return $this->belongsTo(TipoVenta::class, 'tipoVenta_id');
    }
}
