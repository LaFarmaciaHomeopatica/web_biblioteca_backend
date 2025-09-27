<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Producto;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Support\Facades\DB; 
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductoController extends Controller
{
    // ✅ Listar productos con paginación y búsqueda
public function index(Request $request)
{
    // Validación de parámetros (actualizada)
    $validated = $request->validate([
        'search' => 'nullable|string',
        'filter_by' => 'nullable|in:nombre,codigo,categoria,laboratorio,precio_publico,precio_medico', // Añadido laboratorio
        'per_page' => 'nullable|integer|min:1|max:100',
        'page' => 'nullable|integer|min:1'
    ]);

    $perPage = $request->input('per_page', 12);
    $search = $request->input('search', '');
    $filterBy = $request->input('filter_by', 'nombre');

    $query = Producto::query();

    if (!empty($search)) {
        switch ($filterBy) {
            case 'nombre':
            case 'codigo':
            case 'categoria':
            case 'laboratorio': // Nuevo caso añadido
                $query->where($filterBy, 'LIKE', "%{$search}%");
                break;
                
            case 'precio_publico':
            case 'precio_medico':
                // Para precios, busca coincidencias exactas o convierte a número
                if (is_numeric($search)) {
                    $query->where($filterBy, '=', $search);
                }
                break;
                
            default:
                $query->where('nombre', 'LIKE', "%{$search}%");
        }
    }

    $query->orderBy('nombre', 'asc');

    return $query->paginate($perPage);
}


public function expiraciones(Request $request)
{
    $status = $request->query('status', 'proximos'); // 'proximos' | 'vencidos'
    $dias   = (int) $request->query('dias', 30);

    // Ajusta nombres de columnas si difieren en tu BD:
    // asumo: productos(id, codigo, nombre, laboratorio, categoria, fecha_vencimiento, iva, precio_publico, precio_medico, formula_medica, estado_producto, estado_registro, registro_sanitario, david)
    $q = Producto::query()
        ->select([
            'id',
            'codigo',
            'nombre',
            'laboratorio',
            'categoria',
            'fecha_vencimiento',
            'iva',
            'precio_publico',
            'precio_medico',
            'formula_medica',
            'estado_producto',
            'estado_registro',
            'registro_sanitario',
            'david',
        ])
        ->whereNotNull('fecha_vencimiento');

    $today = Carbon::today();

    if ($status === 'vencidos') {
        $q->whereDate('fecha_vencimiento', '<', $today);
    } else {
        $limit = $today->copy()->addDays(max(1, $dias));
        $q->whereBetween('fecha_vencimiento', [$today, $limit]);
    }

    $rows = $q->orderBy('fecha_vencimiento', 'asc')
              ->limit(2000) // evita respuestas gigantes
              ->get();

    $items = $rows->map(function ($p) use ($today) {
        $fv = $p->fecha_vencimiento ? Carbon::parse($p->fecha_vencimiento) : null;
        $diasRest = $fv ? $today->diffInDays($fv, false) : null; // negativo si ya venció

        return [
            'id'                 => $p->id,
            'codigo'             => $p->codigo,
            'nombre'             => $p->nombre,
            'laboratorio'        => $p->laboratorio,
            'categoria'          => $p->categoria,
            'fecha_vencimiento'  => $fv ? $fv->toDateString() : null,
            'estado'             => ($diasRest !== null && $diasRest < 0) ? 'vencidos' : 'proximos',
            'dias_restantes'     => $diasRest,
            // campos adicionales que tu front muestra en el modal
            'precio_publico'     => $p->precio_publico,
            'precio_medico'      => $p->precio_medico,
            'iva'                => $p->iva,
            'formula_medica'     => $p->formula_medica,
            'estado_producto'    => $p->estado_producto,
            'estado_registro'    => $p->estado_registro,
            'registro_sanitario' => $p->registro_sanitario,
            'david'              => $p->david,
        ];
    });

    return response()->json($items);
}

/**
 * Versión "admin". Por ahora delega al mismo cálculo.
 * Si más adelante quieres incluir inactivos o más campos, aquí es el lugar.
 */
public function expiracionesAdmin(Request $request)
{
    return $this->expiraciones($request);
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

    $nombre = strtolower(trim($nombre));

    $query = Producto::whereRaw('LOWER(TRIM(laboratorio)) LIKE ?', ["%{$nombre}%"]);

    if (!empty($search)) {
        $search = strtolower(trim($search));
        $query->whereRaw('LOWER(nombre) LIKE ?', ["%{$search}%"]);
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

    // ✅ Importar productos desde Excel y sincronizar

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
            if ($index === 1) continue;

            $codigo = isset($row['A']) ? trim($row['A']) : '';

            if ($codigo === '') {
                $sinCodigo[] = $index;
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

        foreach ($rows as $index => $row) {
            if ($index === 1) continue;

            $codigo = isset($row['A']) ? trim($row['A']) : '';
            if ($codigo === '') continue;

            // 👇 Procesamiento seguro de fecha
            $fechaRaw = trim($row['K'] ?? '');
            $fecha_vencimiento = null;

            if (!empty($fechaRaw)) {
                try {
                    if (is_numeric($fechaRaw)) {
                        // Fecha en formato Excel (número serial)
                        $fecha_vencimiento = Date::excelToDateTimeObject($fechaRaw)->format('Y-m-d');
                    } else {
                        // Intentamos convertir texto a fecha
                        $fecha = \DateTime::createFromFormat('Y-m-d', $fechaRaw);
                        if ($fecha) {
                            $fecha_vencimiento = $fecha->format('Y-m-d');
                        }
                    }
                } catch (\Exception $e) {
                    $fecha_vencimiento = null;
                }
            }

            $data = [
                'codigo' => $codigo,
                'nombre' => trim($row['B'] ?? ''),
                'precio_publico' => $row['C'] ?? null,
                'precio_medico' => $row['D'] ?? null,
                'laboratorio' => trim($row['E'] ?? ''),
                'categoria' => trim($row['F'] ?? ''),
                'estado_producto' => trim($row['G'] ?? ''),
                'iva' => $row['H'] ?? null,
                'formula_medica' => trim($row['I'] ?? ''),
                'registro_sanitario' => trim($row['J'] ?? ''),
                'fecha_vencimiento' => $fecha_vencimiento,
                'estado_registro' => trim($row['L'] ?? ''),
                'david' => trim($row['M'] ?? ''),
            ];

            Producto::updateOrCreate(['codigo' => $codigo], $data);
        }

        Producto::whereNotIn('codigo', $excelCodigos)->delete();

        return response()->json(['message' => 'Productos sincronizados correctamente'], 200);

    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Error al procesar el archivo: ' . $e->getMessage(),
            'linea' => $e->getLine(),
        ], 500);
    }
}



    // ✅ Vista previa de importación
 public function previewImport(Request $request)
{
    $request->validate([
        'file' => 'required|mimes:xlsx,xls|max:5120'
    ]);

    try {
        $file = $request->file('file');
        $spreadsheet = IOFactory::load($file->getPathname());
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, true);

        $excelCodigos = [];
        $productosNuevos = [];
        $productosActualizar = [];
        $errores = [];
        $sinCodigo = [];

        // Obtener productos existentes (solo los campos necesarios)
        $productosExistentes = Producto::select([
            'codigo', 'nombre', 'precio_publico', 'precio_medico', 
            'laboratorio', 'categoria', 'estado_producto', 'iva',
            'formula_medica', 'registro_sanitario', 'fecha_vencimiento',
            'estado_registro', 'david'
        ])->get()->keyBy('codigo');

        foreach ($rows as $index => $row) {
            if ($index === 1) continue; // Saltar encabezados

            $codigo = trim($row['A'] ?? '');

            if (empty($codigo)) {
                $sinCodigo[] = $index;
                continue;
            }

            $excelCodigos[] = $codigo;

            $nuevoProducto = [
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

            if (isset($productosExistentes[$codigo])) {
                $productoActual = $productosExistentes[$codigo]->toArray();
                
                // Eliminar campos nulos para comparación
                $productoActual = array_filter($productoActual, function($value) {
                    return !is_null($value);
                });
                
                $nuevoProductoFiltrado = array_filter($nuevoProducto, function($value) {
                    return !is_null($value);
                });

                // Comparación profunda de arrays
                $diferencias = array_diff_assoc($nuevoProductoFiltrado, $productoActual);
                
                if (!empty($diferencias)) {
                    $productosActualizar[] = [
                        'codigo' => $codigo,
                        'actual' => $productoActual,
                        'nuevo' => $nuevoProducto,
                        'campos_modificados' => array_keys($diferencias),
                        'fila_excel' => $index
                    ];
                }
            } else {
                $productosNuevos[] = [
                    'codigo' => $codigo,
                    'datos' => $nuevoProducto,
                    'fila_excel' => $index
                ];
            }
        }

        // Productos a eliminar (están en BD pero no en Excel)
        $productosEliminar = Producto::select(['codigo', 'nombre', 'laboratorio'])
                                   ->whereNotIn('codigo', $excelCodigos)
                                   ->get()
                                   ->map(function ($producto) {
                                       return [
                                           'codigo' => $producto->codigo,
                                           'nombre' => $producto->nombre,
                                           'laboratorio' => $producto->laboratorio,
                                           'motivo' => 'No está en el archivo Excel'
                                       ];
                                   })
                                   ->toArray();

        if (!empty($sinCodigo)) {
            $errores[] = [
                'tipo' => 'sin_codigo',
                'filas' => $sinCodigo,
                'mensaje' => 'Filas sin código en el Excel: ' . implode(', ', $sinCodigo)
            ];
        }

        return response()->json([
            'crear' => $productosNuevos,
            'actualizar' => $productosActualizar,
            'eliminar' => $productosEliminar,
            'errores' => $errores,
            'metadata' => [
                'total_nuevos' => count($productosNuevos),
                'total_actualizar' => count($productosActualizar),
                'total_eliminar' => count($productosEliminar),
                'total_filas_excel' => count($rows) - 1,
                'filas_procesadas' => count($excelCodigos),
                'filas_con_errores' => count($sinCodigo)
            ]
        ]);

    } catch (\Exception $e) {
        \Log::error('Error en previewImport: '.$e->getMessage()."\n".$e->getTraceAsString());
        return response()->json([
            'error' => 'Error al procesar el archivo: '.$e->getMessage()
        ], 500);
    }
}

public function importConfirm(Request $request)
{
    $datos = $request->validate([
        'crear' => 'array',
        'actualizar' => 'array',
        'eliminar' => 'array',
    ]);

    DB::beginTransaction();
    try {
        $creados = 0;
        $actualizados = 0;
        $eliminados = 0;

        // CREAR productos nuevos
        foreach ($datos['crear'] as $productoNuevo) {
            $productoNuevo = array_map(function ($v) {
                if (is_array($v)) return null;
                if (is_string($v)) $v = trim($v);
                return $v === '' ? null : $v;
            }, $productoNuevo);

            $productoNuevo['fecha_vencimiento'] = $this->limpiarFecha($productoNuevo['fecha_vencimiento'] ?? null);

            // Solo crear si no existe ya un producto con ese código
            if (!Producto::where('codigo', $productoNuevo['codigo'])->exists()) {
                Producto::create($productoNuevo);
                $creados++;
            }
        }

        // ACTUALIZAR productos existentes
        foreach ($datos['actualizar'] as $productoActualizado) {
            $codigo = $productoActualizado['codigo'] ?? null;
            if (!$codigo) continue;

            $producto = Producto::where('codigo', $codigo)->first();
            if ($producto) {
                $productoActualizado = array_map(function ($v) {
                    if (is_array($v)) return null;
                    if (is_string($v)) $v = trim($v);
                    return $v === '' ? null : $v;
                }, $productoActualizado);

                $productoActualizado['fecha_vencimiento'] = $this->limpiarFecha($productoActualizado['fecha_vencimiento'] ?? null);

                unset($productoActualizado['id']); // Evita error por campo no permitido

                $producto->update($productoActualizado);
                $actualizados++;
            }
        }

        // ELIMINAR productos por código
        foreach ($datos['eliminar'] as $item) {
            $codigo = is_array($item) ? $item['codigo'] ?? null : $item;
            if ($codigo) {
                $eliminado = Producto::where('codigo', $codigo)->delete();
                $eliminados += $eliminado;
            }
        }

        DB::commit();

        return response()->json([
            'mensaje' => 'Importación confirmada correctamente.',
            'creados' => $creados,
            'actualizados' => $actualizados,
            'eliminados' => $eliminados
        ]);

    } catch (\Exception $e) {
        DB::rollBack();
        \Log::error("Error en importConfirm: " . $e->getMessage());
        return response()->json([
            'mensaje' => 'Error al confirmar la importación.',
            'error' => $e->getMessage()
        ], 500);
    }
}


// ✅ Función auxiliar
private function limpiarFecha($valor)
{
    if (is_array($valor)) return null;

    if ($valor === '0' || $valor === '' || $valor === '0000-00-00' || !strtotime($valor)) {
        return null;
    }

    try {
        return \Carbon\Carbon::parse($valor)->format('Y-m-d');
    } catch (\Exception $e) {
        return null;
    }
}

    // ✅ Exportar productos a Excel
    public function exportarTodos(): StreamedResponse
    {
        $productos = Producto::all();
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $headers = [
            'Código', 'Nombre', 'Precio Público', 'Precio Médico', 'Laboratorio',
            'Categoría', 'Estado Producto', 'IVA', 'Fórmula Médica',
            'Registro Sanitario', 'Fecha Vencimiento', 'Estado Registro', 'DAVID'
        ];
        $sheet->fromArray($headers, null, 'A1');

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

    // ✅ Obtener todos sin paginación (uso interno)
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
