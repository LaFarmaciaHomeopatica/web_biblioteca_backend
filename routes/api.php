<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\API\ProductoController;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\Api\DocumentoController;
use App\Models\User;

// ✅ Ruta de login
Route::post('/login', [AuthController::class, 'login']);

// ✅ Ruta de logout (solo para usuarios autenticados)
Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);

// ✅ Info del usuario autenticado
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// ✅ Rutas para usuarios
Route::apiResource('usuarios', UserController::class);

// ✅ Obtener todos los usuarios
Route::get('/usuarios', function () {
    return User::all();
});

// ✅ Documentos protegidos
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/documentos', [DocumentoController::class, 'index']);
    Route::post('/documentos/upload', [DocumentoController::class, 'upload']);
    Route::delete('/documentos/{id}', [DocumentoController::class, 'destroy']);
    Route::put('/documentos/{id}', [DocumentoController::class, 'update']);
});

// ✅ Rutas para productos generales
Route::get('/productos', [ProductoController::class, 'index']);              // Listar todos
Route::post('/productos', [ProductoController::class, 'store']);            // Crear
Route::put('/productos/{id}', [ProductoController::class, 'update']);       // Actualizar
Route::delete('/productos/{id}', [ProductoController::class, 'destroy']);   // Eliminar

// ✅ NUEVA RUTA: productos por laboratorio con paginación y búsqueda
Route::get('/productos/laboratorio/{nombre}', [ProductoController::class, 'getByLaboratorio']);

//RUTAS PARA EXPORTAR E IMPORTAR PRODUCTOS 

Route::post('/productos/import-excel', [ProductoController::class, 'importExcel']);
Route::get('/productos/exportar', [ProductoController::class, 'exportarTodos']);
Route::get('/productos-all', [ProductoController::class, 'getAll']);




