<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProductoController extends Controller
{
    /**
     * Obtener todos los productos
     */
    public function index()
    {
        try {
            $productos = Producto::all();
            return response()->json([
                'success' => true,
                'data' => $productos
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error al obtener productos: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener los productos',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Crear un nuevo producto
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'codigo' => 'required|string|unique:productos',
            'nombre' => 'required|string|max:255',
            'descripcion' => 'nullable|string',
            'categoria' => 'nullable|string|max:100',
            'dosificacion' => 'nullable|string',
            'vencimiento' => 'nullable|date',
            'registro' => 'nullable|string|max:50',
            'indicaciones_contraidicaciones' => 'nullable|string',
            'marca' => 'nullable|string|max:100',
            'estado_registro' => 'nullable|string|max:50',
            'estado_producto' => 'nullable|string|max:50'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();
        try {
            $producto = Producto::create($request->all());
            DB::commit();
            
            Log::info('Producto creado: ', $producto->toArray());
            
            return response()->json([
                'success' => true,
                'data' => $producto,
                'message' => 'Producto creado exitosamente'
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al crear producto: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error al crear el producto',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mostrar un producto específico
     */
    public function show($id)
    {
        try {
            $producto = Producto::findOrFail($id);
            return response()->json([
                'success' => true,
                'data' => $producto
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error al buscar producto ID ' . $id . ': ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Producto no encontrado',
                'error' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Actualizar un producto existente (Versión Mejorada)
     */
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'codigo' => 'sometimes|string|unique:productos,codigo,'.$id,
            'nombre' => 'sometimes|string|max:255',
            'descripcion' => 'nullable|string',
            'categoria' => 'nullable|string|max:100',
            'dosificacion' => 'nullable|string',
            'vencimiento' => 'nullable|date',
            'registro' => 'nullable|string|max:50',
            'indicaciones_contraidicaciones' => 'nullable|string',
            'marca' => 'nullable|string|max:100',
            'estado_registro' => 'nullable|string|max:50',
            'estado_producto' => 'nullable|string|max:50'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();
        try {
            $producto = Producto::findOrFail($id);
            
            Log::info('Datos recibidos para actualización:', $request->all());
            Log::info('Producto antes de actualizar:', $producto->toArray());
            
            $producto->fill($request->all());
            
            if (!$producto->save()) {
                throw new \Exception('No se pudo guardar el producto');
            }
            
            DB::commit();
            
            // Recargar el modelo desde la base de datos
            $producto->refresh();
            
            Log::info('Producto después de actualizar:', $producto->toArray());
            
            return response()->json([
                'success' => true,
                'data' => $producto,
                'message' => 'Producto actualizado exitosamente',
                'changes' => $producto->getChanges() // Mostrar qué campos cambiaron
            ], 200);
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al actualizar producto ID ' . $id . ': ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar el producto',
                'error' => $e->getMessage(),
                'request_data' => $request->all() // Para depuración
            ], 500);
        }
    }

    /**
     * Eliminar un producto
     */
    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $producto = Producto::findOrFail($id);
            $productoData = $producto->toArray(); // Guardar datos para log
            $producto->delete();
            
            DB::commit();
            
            Log::info('Producto eliminado: ', $productoData);
            
            return response()->json([
                'success' => true,
                'message' => 'Producto eliminado exitosamente',
                'deleted_data' => $productoData // Para referencia
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al eliminar producto ID ' . $id . ': ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar el producto',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}