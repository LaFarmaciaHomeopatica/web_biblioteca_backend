<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Api\ProductoController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\DocumentoController;

/*
|--------------------------------------------------------------------------
| API Routes (en producción: /backend/api/...)
|--------------------------------------------------------------------------
*/

// ===== Autenticación (público)
Route::post('/login', [AuthController::class, 'login']);

/*
|--------------------------------------------------------------------------
| STREAM DE DOCUMENTOS (PÚBLICO)
| Sirve archivos desde storage/app/public/documentos/*
| Se usa en el front como /backend/api/documentos/stream?path=documentos/archivo.pdf
|--------------------------------------------------------------------------
*/
Route::get('/documentos/stream', function (Request $request) {
    $raw = (string) $request->query('path', '');
    $raw = str_replace('\\', '/', trim($raw));

    // Bloquear traversal o rutas absolutas
    if ($raw === '' || Str::contains($raw, ['..']) || Str::startsWith($raw, ['/'])) {
        return response()->json(['message' => 'Ruta inválida.'], 400);
    }

    // Si nos pasan algo tipo ".../documentos/lo-que-sea.pdf" nos quedamos desde "documentos/"
    if (preg_match('~(documentos|Documentos)(/.*)$~', $raw, $m)) {
        $rel = 'documentos' . $m[2]; // forzar minúscula
    } else {
        // quitar prefijos comunes y forzar primer segmento
        $rel = preg_replace('~^(public/|storage/)~i', '', ltrim($raw, '/'));
        $parts = explode('/', $rel);
        $parts[0] = 'documentos'; // primer segmento en minúscula
        $rel = implode('/', $parts);
    }

    // Seguridad extra: solo permitir bajo "documentos/"
    if (!Str::startsWith($rel, 'documentos/')) {
        return response()->json(['message' => 'Ruta fuera de documentos.'], 400);
    }

    // Ruta física en disk('public')
    $fullPath = Storage::disk('public')->path($rel);

    if (!is_file($fullPath)) {
        return response()->json(['message' => 'Archivo no encontrado.'], 404);
    }

    // Nombre de archivo para cabecera
    $filename = basename($fullPath);

    // Responder inline como PDF
    return response()->file($fullPath, [
        'Content-Type' => 'application/pdf',
        'Content-Disposition' => 'inline; filename="' . $filename . '"',
        'Cache-Control' => 'private, max-age=0, must-revalidate',
        'Pragma' => 'public',
    ]);
});

// ===== Productos (público)
Route::get('/productos', [ProductoController::class, 'index']);
Route::get('/productos/laboratorio/{nombre}', [ProductoController::class, 'getByLaboratorio']);
Route::get('/productos/exportar', [ProductoController::class, 'exportarTodos']);
Route::get('/productos-all', [ProductoController::class, 'getAll']);

// ===== Vencimientos (público) — PROXY FORZADO AL CONTROLLER
Route::get('/productos-exp', function (Request $request) {
    return app(ProductoController::class)->expiraciones($request);
});

// ===== Grupo protegido (auth:sanctum)
Route::middleware('auth:sanctum')->group(function () {
    // Sesiones
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/logout-all', [AuthController::class, 'logoutAll']);
    Route::get('/user', [AuthController::class, 'me']);

    // Usuarios
    Route::apiResource('usuarios', UserController::class)->except(['index']);
    Route::get('/usuarios', [UserController::class, 'index']);

    // Documentos (CRUD + listado)
    Route::apiResource('documentos', DocumentoController::class)->except(['index', 'show']);
    Route::get('/documentos', [DocumentoController::class, 'index']);
    Route::post('/documentos/upload', [DocumentoController::class, 'upload']);

    // Productos CRUD + import
    Route::post('/productos', [ProductoController::class, 'store']);
    Route::put('/productos/{id}', [ProductoController::class, 'update']);
    Route::delete('/productos/{id}', [ProductoController::class, 'destroy']);
    Route::post('/productos/import-excel', [ProductoController::class, 'importExcel']);
    Route::post('/productos/import-preview', [ProductoController::class, 'previewImport']);
    Route::put('/productos/import-confirm', [ProductoController::class, 'importConfirm']);

    // Vencimientos admin — PROXY FORZADO AL CONTROLLER
    Route::get('/productos-exp/admin', function (Request $request) {
        return app(ProductoController::class)->expiracionesAdmin($request);
    });
});

// ======== HERRAMIENTAS TEMPORALES (ELIMINAR AL FINAL) ========

// Limpia caches (rutas/config/app) sin SSH
Route::get('/__flush_venc', function () {
    Artisan::call('route:clear');
    Artisan::call('config:clear');
    Artisan::call('cache:clear');
    Artisan::call('optimize:clear');
    return response()->json(['flushed' => true, 'at' => now()->toDateTimeString()]);
});

// Ping simple
Route::get('/__ping_venc', fn () => response()->json(['ok' => true, 'at' => now()->toDateTimeString()]));

// Volcado de rutas para ver qué hay registrado
Route::get('/__routes_dump', function () {
    $out = [];
    foreach (Route::getRoutes() as $r) {
        $out[] = ['methods' => $r->methods(), 'uri' => $r->uri()];
    }
    return response()->json($out);
});

// Ruta “zz” mínima para comprobar que este archivo SÍ se está cargando
Route::get('/zz', fn () => response()->json(['zz' => 'ok']));
