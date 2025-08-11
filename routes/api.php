<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\API\ProductoController;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\Api\DocumentoController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Aquí es donde puedes registrar las rutas API para tu aplicación.
*/

// ✅ Rutas de autenticación
Route::post('/login', [AuthController::class, 'login']);
Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);

// ✅ Info del usuario autenticado
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// ✅ Rutas para usuarios
Route::apiResource('usuarios', UserController::class)->except(['index']);
Route::get('/usuarios', [UserController::class, 'index']);

// ✅ Grupo de rutas protegidas
Route::middleware('auth:sanctum')->group(function () {
    // Documentos
    Route::apiResource('documentos', DocumentoController::class)->except(['index', 'show']);
    Route::get('/documentos', [DocumentoController::class, 'index']);
    Route::post('/documentos/upload', [DocumentoController::class, 'upload']);
    

    // Productos - Import/Export
    Route::post('/productos/import-excel', [ProductoController::class, 'importExcel']);
    Route::post('/productos/import-preview', [ProductoController::class, 'previewImport']);
    Route::put('/productos/import-confirm', [ProductoController::class, 'importConfirm']);
});

// ✅ Rutas públicas de productos
Route::get('/productos', [ProductoController::class, 'index']);
Route::get('/productos/laboratorio/{nombre}', [ProductoController::class, 'getByLaboratorio']);
Route::get('/productos/exportar', [ProductoController::class, 'exportarTodos']);
Route::get('/productos-all', [ProductoController::class, 'getAll']);

// ✅ Rutas protegidas de productos (CRUD)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/productos', [ProductoController::class, 'store']);
    Route::put('/productos/{id}', [ProductoController::class, 'update']);
    Route::delete('/productos/{id}', [ProductoController::class, 'destroy']);
});

