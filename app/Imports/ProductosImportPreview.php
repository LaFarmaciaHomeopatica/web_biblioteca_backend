<?php

namespace App\Imports;

use App\Models\Producto;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ProductosImportPreview implements ToCollection, WithHeadingRow
{
    public $crear = [];
    public $actualizar = [];
    public $errores = [];

    public function collection(Collection $rows)
    {
        $existentes = Producto::pluck('codigo')->toArray();

        foreach ($rows as $index => $row) {
            $codigo = $this->normalize($row['codigo'] ?? $row['código'] ?? null);

            if (!$codigo) {
                $this->errores[] = [
                    'fila' => $index + 2,
                    'motivo' => 'Código vacío',
                    'datos' => $row,
                ];
                continue;
            }

            if (!is_numeric($codigo)) {
                $this->errores[] = [
                    'fila' => $index + 2,
                    'motivo' => 'Código no numérico',
                    'datos' => $row,
                ];
                continue;
            }

            $producto = [
                'codigo' => $codigo,
                'nombre' => $this->normalize($row['nombre'] ?? null),
                'precio_publico' => $this->normalize($row['precio_publico'] ?? $row['precio publico'] ?? $row['precio público'] ?? null),
                'precio_medico' => $this->normalize($row['precio_medico'] ?? $row['precio medico'] ?? $row['precio médico'] ?? null),
                'laboratorio' => $this->normalize($row['laboratorio'] ?? null),
                'categoria' => $this->normalize($row['categoria'] ?? $row['categoría'] ?? null),
                'registro_sanitario' => $this->normalize($row['registro_sanitario'] ?? $row['registro sanitario'] ?? null),
                'david' => $this->normalize($row['david'] ?? null),
            ];

            if (in_array($codigo, $existentes)) {
                $this->actualizar[] = $producto;
            } else {
                $this->crear[] = $producto;
            }
        }
    }

    private function normalize($value)
    {
        if (is_null($value)) return null;
        if (is_numeric($value)) return $value;
        return Str::upper(trim($value));
    }

    public function getToCreate()
    {
        return $this->crear;
    }

    public function getToUpdate()
    {
        return $this->actualizar;
    }

    public function getErrores()
    {
        return $this->errores;
    }
}
