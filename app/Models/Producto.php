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
    'descripcion',
    'categoria',
    'dosificacion',
    'vencimiento',
    'registro',
    'indicaciones_contraindicaciones', // 👈 este es el que debes revisar
    'marca',
    'estado_registro',
    'estado_producto'
];

}