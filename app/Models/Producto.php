<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    use HasFactory;

    protected $fillable = [
        'codigo',
        'nombre',
        'david',
        'categoria',
        'laboratorio',
        'registro_sanitario',
        'fecha_vencimiento',
        'estado_registro',
        'estado_producto',
        'precio_publico',
        'precio_medico',
        'iva',
        'formula_medica'
    ];
}
