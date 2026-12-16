<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OperacionPago extends Model
{
    protected $table = 'operacion_pagos';
    protected $guarded = [];

    public function tipoVenta()
    {
        return $this->belongsTo(TipoVenta::class, 'tipoVenta_id');
    }
}
