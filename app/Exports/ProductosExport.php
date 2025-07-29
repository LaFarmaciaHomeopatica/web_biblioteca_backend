<?php

namespace App\Exports;

use App\Models\Producto;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ProductosExport implements FromCollection, WithHeadings
{
    public function collection()
    {
        return Producto::all(); // ⬅️ Aquí traemos todos sin paginar
    }

    public function headings(): array
    {
        return [
            'ID',
            'Código',
            'Nombre',
            'DAVID',
            'Categoría',
            'Laboratorio',
            'Registro Sanitario',
            'Fecha Vencimiento',
            'Estado Registro',
            'Estado Producto',
            'Precio Público',
            'Precio Médico',
            'IVA',
            'Fórmula Médica',
            'Creado',
            'Actualizado',
        ];
    }
}
