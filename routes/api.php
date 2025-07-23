<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\API\ProductoController;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\Api\DocumentoController;
use App\Models\User;

// Ruta de login
Route::post('/login', [AuthController::class, 'login']);

// Ruta de logout (restringida a usuarios autenticados)
Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);

// Ruta para obtener información del usuario autenticado
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Rutas para usuarios
Route::apiResource('usuarios', UserController::class);

// Ruta adicional para obtener todos los usuarios
Route::get('/usuarios', function () {
    return User::all();
});

Route::middleware('auth:sanctum')->group(function () {
    // Rutas protegidas para documentos
    Route::get('/documentos', [DocumentoController::class, 'index']);
    Route::post('/documentos/upload', [DocumentoController::class, 'upload']);
    Route::delete('/documentos/{id}', [DocumentoController::class, 'destroy']);
    Route::put('/documentos/{id}', [DocumentoController::class, 'update']);
});

// Rutas para productos
Route::get('/productos', [ProductoController::class, 'index']);           // Obtener todos
Route::post('/productos', [ProductoController::class, 'store']);          // Crear nuevo
Route::put('/productos/{id}', [ProductoController::class, 'update']);     // Actualizar
Route::delete('/productos/{id}', [ProductoController::class, 'destroy']); // Eliminar
