<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    // Listar usuarios
    public function index()
    {
        return User::all();
    }

    // Crear nuevo usuario
    public function store(Request $request)
    {
        $user = User::create([
            'nombre' => $request->nombre,
            'correo' => $request->correo,
            'rol' => $request->rol,
            'password' => bcrypt('password123')  // Contraseña predeterminada
        ]);

        return $user;
    }

    // Actualizar usuario
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $user->update($request->only(['nombre', 'correo', 'rol']));
        return $user;
    }

    // Eliminar usuario
    public function destroy($id)
    {
        $user = User::findOrFail($id);
        $user->delete();
        return response()->json(['mensaje' => 'Usuario eliminado']);
    }
}
