<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    use HasFactory;

    /**
     * ✅ Campos que se pueden asignar masivamente
     */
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

    /**
     * ✅ Conversión automática de tipos
     */
    protected $casts = [
        'fecha_vencimiento' => 'date:Y-m-d',
        'precio_publico' => 'decimal:2',
        'precio_medico' => 'decimal:2',
        'iva' => 'decimal:2'
    ];

    /**
     * ✅ Formateo opcional para devolver fecha en formato legible
     */
    public function getFechaVencimientoAttribute($value)
    {
        return $value ? \Carbon\Carbon::parse($value)->format('Y-m-d') : null;
    }
}
