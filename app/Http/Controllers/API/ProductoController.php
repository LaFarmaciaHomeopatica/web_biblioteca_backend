<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Producto;

class ProductoController extends Controller
{
    // Obtener todos los productos
    public function index()
    {
        return response()->json(Producto::all(), 200);
    
    }

    // Crear un nuevo producto
    public function store(Request $request)
    {
        try {
            $producto = new Producto();
            $producto->codigo = $request->codigo;
            $producto->nombre = $request->nombre;
            $producto->descripcion = $request->descripcion;
            $producto->categoria = $request->categoria;
            $producto->dosificacion = $request->dosificacion;
            $producto->vencimiento = $request->vencimiento;
            $producto->registro = $request->registro;
            $producto->indicaciones_contraindicaciones = $request->indicaciones_contraidicaciones;
            $producto->marca = $request->marca;
            $producto->estado_registro = $request->estado_registro;
            $producto->estado_producto = $request->estado_producto;
            $producto->save();

            return response()->json(['success' => true, 'message' => 'Producto creado correctamente']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // Actualizar producto existente
    public function update(Request $request, $id)
    {
        try {
            $producto = Producto::findOrFail($id);
            $producto->codigo = $request->codigo;
            $producto->nombre = $request->nombre;
            $producto->descripcion = $request->descripcion;
            $producto->categoria = $request->categoria;
            $producto->dosificacion = $request->dosificacion;
            $producto->vencimiento = $request->vencimiento;
            $producto->registro = $request->registro;
            $producto->indicaciones_contraindicaciones = $request->indicaciones_contraidicaciones;
            $producto->marca = $request->marca;
            $producto->estado_registro = $request->estado_registro;
            $producto->estado_producto = $request->estado_producto;
            $producto->save();

            return response()->json(['success' => true, 'message' => 'Producto actualizado correctamente']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // Eliminar un producto
    public function destroy($id)
    {
        try {
            $producto = Producto::findOrFail($id);
            $producto->delete();

            return response()->json(['success' => true, 'message' => 'Producto eliminado correctamente']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
