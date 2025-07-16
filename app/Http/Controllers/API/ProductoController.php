<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Producto;

class ProductoController extends Controller
{
    // ✅ Obtener todos los productos
    public function index()
    {
        return response()->json(Producto::all(), 200);
    }

    // ✅ Crear un nuevo producto
    public function store(Request $request)
    {
        try {
            $producto = new Producto();
            $producto->codigo = $request->codigo;
            $producto->nombre = $request->nombre;
            $producto->david = $request->david;
            $producto->categoria = $request->categoria;
            $producto->laboratorio = $request->laboratorio;
            $producto->registro_sanitario = $request->registro_sanitario;
            $producto->fecha_vencimiento = $request->fecha_vencimiento;
            $producto->estado_registro = $request->estado_registro;
            $producto->estado_producto = $request->estado_producto;
            $producto->precio_publico = $request->precio_publico;
            $producto->precio_medico = $request->precio_medico;
            $producto->iva = $request->iva;
            $producto->formula_medica = $request->formula_medica;
            $producto->save();

            return response()->json(['success' => true, 'message' => 'Producto creado correctamente'], 201);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // ✅ Actualizar producto existente
    public function update(Request $request, $id)
    {
        try {
            $producto = Producto::findOrFail($id);
            $producto->codigo = $request->codigo;
            $producto->nombre = $request->nombre;
            $producto->david = $request->david;
            $producto->categoria = $request->categoria;
            $producto->laboratorio = $request->laboratorio;
            $producto->registro_sanitario = $request->registro_sanitario;
            $producto->fecha_vencimiento = $request->fecha_vencimiento;
            $producto->estado_registro = $request->estado_registro;
            $producto->estado_producto = $request->estado_producto;
            $producto->precio_publico = $request->precio_publico;
            $producto->precio_medico = $request->precio_medico;
            $producto->iva = $request->iva;
            $producto->formula_medica = $request->formula_medica;
            $producto->save();

            return response()->json(['success' => true, 'message' => 'Producto actualizado correctamente'], 200);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // ✅ Eliminar un producto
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
