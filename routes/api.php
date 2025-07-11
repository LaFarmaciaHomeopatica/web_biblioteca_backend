<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\API\ProductoController;
use App\Http\Controllers\API\UserController;
use App\Models\User;

// Ruta para el login
Route::post('/login', [AuthController::class, 'login']);

// Ruta para vista usuarios
Route::apiResource('usuarios', UserController::class);

Route::get('/usuarios', function () {
    return User::all();
});

// Ruta para productos
Route::get('/productos', [ProductoController::class, 'index']);

//Ruta para actualizar Productos
Route::prefix('productos')->group(function () {
    // ... otras rutas ...
    Route::put('/{id}', [ProductoController::class, 'update'])->name('productos.update');
});

// Si tienes una ruta para cerrar sesión (protegida)
Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});