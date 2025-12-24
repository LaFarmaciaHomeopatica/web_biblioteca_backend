<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Trazabilidad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TrazabilidadController extends Controller
{
    /**
     * GET /trazabilidad
     * Devuelve todos los registros (para tu front actual).
     * Opcional: ?q=texto para filtrar en el backend.
     * Opcional: ?paginate=1 para devolver paginado {data, current_page, ...}
     */
    public function index(Request $request)
    {
        $query = Trazabilidad::query()->orderByDesc('id');

        if ($q = trim((string) $request->query('q', ''))) {
            $query->where(function ($qq) use ($q) {
                $qq->where('nombre_usuario', 'like', "%{$q}%")
                   ->orWhere('user_email', 'like', "%{$q}%")
                   ->orWhere('accion', 'like', "%{$q}%")
                   ->orWhere('modulo', 'like', "%{$q}%");
            });
        }

        // Compatibilidad con tu front: por defecto => lista simple (no paginada)
        if (!$request->boolean('paginate')) {
            $rows = $query->get()->map(function ($r) {
                return [
                    'id'             => $r->id,
                    'nombre_usuario' => $r->nombre_usuario,
                    'user_email'     => $r->user_email,
                    'accion'         => $r->accion,
                    'modulo'         => $r->modulo,
                    'ip'             => $r->ip,
                    'user_agent'     => $r->user_agent,
                    'fecha_hora'     => $r->created_at?->toIso8601String(),
                    'created_at'     => $r->created_at?->toIso8601String(),
                ];
            });

            return response()->json($rows);
        }

        // Si pides ?paginate=1, devolvemos paginado estándar
        $perPage = max(1, (int) $request->query('per_page', 20));
        $page = $query->paginate($perPage);

        // Igualamos nombres que usa tu front (data, current_page, last_page)
        return response()->json([
            'data'         => $page->items(),
            'current_page' => $page->currentPage(),
            'last_page'    => $page->lastPage(),
            'per_page'     => $page->perPage(),
            'total'        => $page->total(),
        ]);
    }

    /**
     * POST /trazabilidad
     * Crea un registro de trazabilidad.
     * Body JSON: { accion: string, modulo?: string, meta?: object }
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'accion' => 'required|string|max:500',
            'modulo' => 'nullable|string|max:100',
            'meta'   => 'nullable|array',
        ]);

        $user = $request->user(); // requiere auth:sanctum o auth en general

        $log = Trazabilidad::create([
            'user_id'        => $user?->id,
            'nombre_usuario' => $user?->name ?? $user?->nombre ?? null,
            'user_email'     => $user?->email ?? null,
            'modulo'         => $data['modulo'] ?? null,
            'accion'         => $data['accion'],
            'meta'           => $data['meta'] ?? null,
            'ip'             => $request->ip(),
            'user_agent'     => substr((string) $request->userAgent(), 0, 500),
        ]);

        return response()->json([
            'ok'  => true,
            'id'  => $log->id,
        ], 201);
    }
}
