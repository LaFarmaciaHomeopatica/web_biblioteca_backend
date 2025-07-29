<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Producto;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductoController extends Controller
{
    // ✅ Listar productos con paginación y búsqueda
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 15);
        $search = $request->input('search');
        $filterBy = $request->input('filterBy', 'nombre');

        $query = Producto::query();

        if (!empty($search)) {
            $query->where(function ($q) use ($search, $filterBy) {
                $allowedFilters = ['nombre', 'codigo', 'categoria', 'precio_publico', 'precio_medico'];
                if (in_array($filterBy, $allowedFilters)) {
                    $q->where($filterBy, 'LIKE', "%{$search}%");
                } else {
                    $q->where('nombre', 'LIKE', "%{$search}%");
                }
            });
        }

        $productos = $query->orderBy('id', 'desc')->paginate($perPage);
        return response()->json($productos);
    }

    // ✅ Crear producto
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'codigo' => 'required|string|max:255',
            'nombre' => 'required|string|max:255',
            'david' => 'nullable|string',
            'categoria' => 'nullable|string|max:255',
            'laboratorio' => 'nullable|string|max:255',
            'registro_sanitario' => 'nullable|string|max:255',
            'fecha_vencimiento' => 'nullable|date',
            'estado_registro' => 'nullable|string|max:255',
            'estado_producto' => 'nullable|string|max:255',
            'precio_publico' => 'nullable|numeric',
            'precio_medico' => 'nullable|numeric',
            'iva' => 'nullable|numeric',
            'formula_medica' => 'nullable|string',
        ]);

        Producto::create($validatedData);

        return response()->json(['success' => true, 'message' => 'Producto creado correctamente'], 201);
    }

    // ✅ Buscar por laboratorio
    public function getByLaboratorio(Request $request, $nombre)
    {
        $perPage = $request->input('per_page', 12);
        $search = $request->input('search');

        $query = Producto::where('laboratorio', 'LIKE', "%{$nombre}%");

        if (!empty($search)) {
            $query->where('nombre', 'LIKE', "%{$search}%");
        }

        $productos = $query->orderBy('id', 'desc')->paginate($perPage);

        return response()->json($productos);
    }

    // ✅ Actualizar producto
    public function update(Request $request, $id)
    {
        $producto = Producto::findOrFail($id);

        $validatedData = $request->validate([
            'codigo' => 'required|string|max:255',
            'nombre' => 'required|string|max:255',
            'david' => 'nullable|string',
            'categoria' => 'nullable|string|max:255',
            'laboratorio' => 'nullable|string|max:255',
            'registro_sanitario' => 'nullable|string|max:255',
            'fecha_vencimiento' => 'nullable|date',
            'estado_registro' => 'nullable|string|max:255',
            'estado_producto' => 'nullable|string|max:255',
            'precio_publico' => 'nullable|numeric',
            'precio_medico' => 'nullable|numeric',
            'iva' => 'nullable|numeric',
            'formula_medica' => 'nullable|string',
        ]);

        $producto->update($validatedData);

        return response()->json(['success' => true, 'message' => 'Producto actualizado correctamente']);
    }

    // ✅ Eliminar producto
    public function destroy($id)
    {
        $producto = Producto::findOrFail($id);
        $producto->delete();

        return response()->json(['success' => true, 'message' => 'Producto eliminado correctamente']);
    }

    // ✅ Importar productos desde Excel
 public function importExcel(Request $request)
{
    if (!$request->hasFile('file')) {
        return response()->json(['error' => 'No se ha subido ningún archivo'], 400);
    }

    try {
        $file = $request->file('file');
        $spreadsheet = IOFactory::load($file->getPathname());
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, true);

        $excelCodigos = [];
        $sinCodigo = [];
        $codigosRepetidos = [];

        foreach ($rows as $index => $row) {
            if ($index === 1) continue; // Saltar encabezado

            $codigo = trim($row['A'] ?? '');

            if (empty($codigo)) {
                $sinCodigo[] = $index + 1; // Guardar número de fila sin código
                continue;
            }

            if (in_array($codigo, $excelCodigos)) {
                $codigosRepetidos[] = $codigo;
            }

            $excelCodigos[] = $codigo;
        }

        if (!empty($sinCodigo)) {
            return response()->json([
                'error' => "Se encontraron productos sin código en las filas: " . implode(', ', $sinCodigo)
            ], 400);
        }

        if (!empty($codigosRepetidos)) {
            return response()->json([
                'error' => "Se encontraron códigos duplicados en el archivo Excel: " . implode(', ', array_unique($codigosRepetidos))
            ], 400);
        }

        // Si todo está bien, volvemos a recorrer para importar
        foreach ($rows as $index => $row) {
            if ($index === 1) continue; // Saltar encabezado

            $codigo = trim($row['A'] ?? '');

            $data = [
                'codigo' => $codigo,
                'nombre' => $row['B'] ?? null,
                'precio_publico' => $row['C'] ?? null,
                'precio_medico' => $row['D'] ?? null,
                'laboratorio' => $row['E'] ?? null,
                'categoria' => $row['F'] ?? null,
                'estado_producto' => $row['G'] ?? null,
                'iva' => $row['H'] ?? null,
                'formula_medica' => $row['I'] ?? null,
                'registro_sanitario' => $row['J'] ?? null,
                'fecha_vencimiento' => $row['K'] ?? null,
                'estado_registro' => $row['L'] ?? null,
                'david' => $row['M'] ?? null,
            ];

            Producto::updateOrCreate(['codigo' => $codigo], $data);
        }

        // Eliminar productos que no están en el archivo
        Producto::whereNotIn('codigo', $excelCodigos)->delete();

        return response()->json(['message' => 'Productos sincronizados correctamente'], 200);
    } catch (\Exception $e) {
        return response()->json(['error' => 'Error al procesar el archivo: ' . $e->getMessage()], 500);
    }
}



    // ✅ Exportar todos los productos a Excel (sin paginación)
    public function exportarTodos(): StreamedResponse
    {
        $productos = Producto::all();
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Encabezados
        $headers = [
            'Código', 'Nombre', 'Precio Público', 'Precio Médico', 'Laboratorio',
            'Categoría', 'Estado Producto', 'IVA', 'Fórmula Médica',
            'Registro Sanitario', 'Fecha Vencimiento', 'Estado Registro', 'DAVID'
        ];
        $sheet->fromArray($headers, null, 'A1');

        // Datos
        $rowNumber = 2;
        foreach ($productos as $producto) {
            $sheet->fromArray([
                $producto->codigo,
                $producto->nombre,
                $producto->precio_publico,
                $producto->precio_medico,
                $producto->laboratorio,
                $producto->categoria,
                $producto->estado_producto,
                $producto->iva,
                $producto->formula_medica,
                $producto->registro_sanitario,
                $producto->fecha_vencimiento,
                $producto->estado_registro,
                $producto->david,
            ], null, 'A' . $rowNumber);
            $rowNumber++;
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'productos.xlsx');
    }

    public function getAll(Request $request)
{
    $query = Producto::query();

    if ($request->has('search') && $request->has('filterBy')) {
        $search = $request->search;
        $filterBy = $request->filterBy;
        $query->where($filterBy, 'LIKE', "%{$search}%");
    }

    return response()->json($query->get());
}

    
}
