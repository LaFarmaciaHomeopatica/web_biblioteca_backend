<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// ===== Controllers
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Api\ProductoController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\DocumentoController;
use App\Http\Controllers\Api\LaboratorioController;
use App\Http\Controllers\Api\TrazabilidadController;

// Autenticación (público)
Route::post('/login', [AuthController::class, 'login']);

// =========================
// STREAM DE DOCUMENTOS (público)
// Front:  /backend/api/documentos/stream?path=documentos/archivo.pdf
// Sirve archivos desde storage/app/public/documentos/*
// =========================
Route::get('/documentos/stream', function (Request $request) {
    $raw = (string) $request->query('path', '');
    $raw = str_replace('\\', '/', trim($raw));

    // Bloquear traversal o rutas absolutas
    if ($raw === '' || Str::contains($raw, ['..']) || Str::startsWith($raw, ['/'])) {
        return response()->json(['message' => 'Ruta inválida.'], 400);
    }

    // Si pasaron ".../documentos/lo-que-sea.pdf" nos quedamos desde "documentos/"
    if (preg_match('~(documentos|Documentos)(/.*)$~', $raw, $m)) {
        $rel = 'documentos' . $m[2]; // forzar minúsculas
    } else {
        $rel = preg_replace('~^(public/|storage/)~i', '', ltrim($raw, '/'));
        $parts = explode('/', $rel);
        $parts[0] = 'documentos'; 
        $rel = implode('/', $parts);
    }

    if (!Str::startsWith($rel, 'documentos/')) {
        return response()->json(['message' => 'Ruta fuera de documentos.'], 400);
    }

    $fullPath = Storage::disk('public')->path($rel);

    if (!is_file($fullPath)) {
        return response()->json(['message' => 'Archivo no encontrado.'], 404);
    }

    $filename = basename($fullPath);

    return response()->file($fullPath, [
        'Content-Type'        => 'application/pdf',
        'Content-Disposition' => 'inline; filename="' . $filename . '"',
        'Cache-Control'       => 'private, max-age=0, must-revalidate',
        'Pragma'              => 'public',
    ]);
});

// =========================
// Productos (público)
// =========================
Route::get('/productos', [ProductoController::class, 'index']);
Route::get('/productos/laboratorio/{nombre}', [ProductoController::class, 'getByLaboratorio']);
Route::get('/productos/exportar', [ProductoController::class, 'exportarTodos']);
Route::get('/productos-all', [ProductoController::class, 'getAll']);

// Vencimientos (público) — proxy al controller
Route::get('/productos-exp', function (Request $request) {
    return app(ProductoController::class)->expiraciones($request);
});

// =========================
// Laboratorios (público + CRUD)
// =========================
Route::get('/laboratorios', [LaboratorioController::class, 'index']);
Route::get('/laboratorios/imagen', [LaboratorioController::class, 'imageProxy'])->name('laboratorios.image');

// Si quieres proteger el CRUD con Sanctum, mueve estas 3 rutas al grupo protegido de abajo.
Route::post('/laboratorios', [LaboratorioController::class, 'store']);
// Fallback de hosting que bloquea PUT: aceptamos PUT, PATCH o POST a la misma acción
Route::match(['put', 'patch', 'post'], '/laboratorios/{id}', [LaboratorioController::class, 'update']);
Route::delete('/laboratorios/{id}', [LaboratorioController::class, 'destroy']);
// Trazabilidad
Route::get('/trazabilidad', [TrazabilidadController::class, 'index']);
Route::middleware('auth:sanctum')->post('/trazabilidad', [TrazabilidadController::class, 'store']);

// =========================
// Grupo protegido (auth:sanctum)
// =========================
Route::middleware('auth:sanctum')->group(function () {
    // Sesiones
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/logout-all', [AuthController::class, 'logoutAll']);
    Route::get('/user', [AuthController::class, 'me']);

    // Usuarios
    Route::apiResource('usuarios', UserController::class)->except(['index']);
    Route::get('/usuarios', [UserController::class, 'index']);

    // Documentos (CRUD + listado + upload)
    Route::apiResource('documentos', DocumentoController::class)->except(['index', 'show']);
    Route::get('/documentos', [DocumentoController::class, 'index']);
    Route::post('/documentos/upload', [DocumentoController::class, 'upload']);

    // Productos CRUD + import
    Route::post('/productos', [ProductoController::class, 'store']);
    Route::put('/productos/{id}', [ProductoController::class, 'update']);
    Route::delete('/productos/{id}', [ProductoController::class, 'destroy']);

    Route::post('/productos/import-excel', [ProductoController::class, 'importExcel']);
    Route::post('/productos/import-preview', [ProductoController::class, 'previewImport']);

    // Tu front primero intenta PUT; si el hosting devuelve 404/405, reintenta POST.
    Route::put('/productos/import-confirm', [ProductoController::class, 'importConfirm']);
    Route::post('/productos/import-confirm', [ProductoController::class, 'importConfirm']);

    // Vencimientos admin — proxy al controller
    Route::get('/productos-exp/admin', function (Request $request) {
        return app(ProductoController::class)->expiracionesAdmin($request);
    });
});

// =========================
// Herramientas sin-SSH (temporal)
// =========================
Route::get('/__flush_venc', function () {
    Artisan::call('route:clear');
    Artisan::call('config:clear');
    Artisan::call('cache:clear');
    Artisan::call('optimize:clear');
    return response()->json(['flushed' => true, 'at' => now()->toDateTimeString()]);
});

Route::get('/__ping_venc', fn () => response()->json(['ok' => true, 'at' => now()->toDateTimeString()]));

Route::get('/__routes_dump', function () {
    $out = [];
    foreach (Route::getRoutes() as $r) {
        $out[] = ['methods' => $r->methods(), 'uri' => $r->uri()];
    }
    return response()->json($out);
});

// Sonda mínima
Route::get('/zz', fn () => response()->json(['zz' => 'ok']));
