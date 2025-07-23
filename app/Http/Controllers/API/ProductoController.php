<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Producto;

class ProductoController extends Controller
{
    /**
     * ✅ Listar productos con paginación y búsqueda global
     */
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 15);
        $search = $request->input('search');
        $filterBy = $request->input('filter_by', 'nombre');

        $query = Producto::query();

        // ✅ Filtro por búsqueda
        if (!empty($search)) {
            $query->where(function ($q) use ($search, $filterBy) {
                // Campos permitidos
                $allowedFilters = ['nombre', 'codigo', 'categoria', 'precio_publico', 'precio_medico'];

                if (in_array($filterBy, $allowedFilters)) {
                    $q->where($filterBy, 'LIKE', "%{$search}%");
                } else {
                    // Si el campo no es válido, busca por nombre
                    $q->where('nombre', 'LIKE', "%{$search}%");
                }
            });
        }

        $productos = $query->orderBy('id', 'desc')->paginate($perPage);

        return response()->json($productos);
    }

    /**
     * ✅ Crear un nuevo producto
     */
    public function store(Request $request)
    {
        try {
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
                'formula_medica' => 'nullable|string'
            ]);

            $validatedData['formula_medica'] = $request->input('formula_medica', '');

            Producto::create($validatedData);

            return response()->json(['success' => true, 'message' => 'Producto creado correctamente'], 201);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * ✅ Actualizar producto existente
     */
    public function update(Request $request, $id)
    {
        try {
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
                'formula_medica' => 'nullable|string'
            ]);

            if (!$request->has('formula_medica')) {
                $validatedData['formula_medica'] = $producto->formula_medica;
            }

            $producto->update($validatedData);

            return response()->json(['success' => true, 'message' => 'Producto actualizado correctamente'], 200);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * ✅ Eliminar un producto
     */
    public function destroy($id)
    {
        try {
            $producto = Producto::findOrFail($id);
            $producto->delete();

            return response()->json(['success' => true, 'message' => 'Producto eliminado correctamente'], 200);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
