<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Documento extends Model
{
    use HasFactory;

    protected $fillable = [
        'nombre',
        'ruta',
        'mime_type',
        'tamanio',
    ];

    protected $dates = [
        'fecha_subida',
        'created_at',
        'updated_at',
    ];
}