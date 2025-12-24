<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Laboratorio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LaboratorioController extends Controller
{
    /**
     * GET /laboratorios (público)
     * Devuelve id, nombre e imagen_url lista para usar en el front.
     */
    public function index(Request $request)
    {
        $labs = Laboratorio::query()
            ->select(['id', 'nombre', 'imagen_path', 'created_at', 'updated_at'])
            ->orderBy('nombre')
            ->get();

        // devolvemos tal cual; el accessor agrega imagen_url/ image_url
        return response()->json($labs);
    }

    /**
     * POST /laboratorios (crear)
     * Campos:
     * - nombre (string, requerido, único)
     * - imagen (file opcional)
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:150|unique:laboratorios,nombre',
            'imagen' => 'nullable|image|max:2048', // 2MB
        ]);

        $imagenPath = null;
        if ($request->hasFile('imagen')) {
            // guarda en storage/app/public/laboratorios
            $imagenPath = $request->file('imagen')->store('laboratorios', 'public');
        }

        $lab = Laboratorio::create([
            'nombre'      => $data['nombre'],
            'imagen_path' => $imagenPath,
        ]);

        return response()->json($lab, 201);
    }

    /**
     * PUT/PATCH /laboratorios/{id} (actualizar)
     * Puede cambiar nombre y/o imagen
     */
    public function update(Request $request, $id)
    {
        $lab = Laboratorio::findOrFail($id);

        $data = $request->validate([
            'nombre' => 'sometimes|required|string|max:150|unique:laboratorios,nombre,' . $lab->id,
            'imagen' => 'nullable|image|max:2048',
        ]);

        if (isset($data['nombre'])) {
            $lab->nombre = $data['nombre'];
        }

        if ($request->hasFile('imagen')) {
            // borra la anterior si existe
            if ($lab->imagen_path && Storage::disk('public')->exists($lab->imagen_path)) {
                Storage::disk('public')->delete($lab->imagen_path);
            }
            $lab->imagen_path = $request->file('imagen')->store('laboratorios', 'public');
        }

        $lab->save();

        return response()->json($lab);
    }

    /**
     * DELETE /laboratorios/{id}
     */
    public function destroy($id)
    {
        $lab = Laboratorio::findOrFail($id);

        if ($lab->imagen_path && Storage::disk('public')->exists($lab->imagen_path)) {
            Storage::disk('public')->delete($lab->imagen_path);
        }

        $lab->delete();

        return response()->json(['deleted' => true]);
    }

    /**
     * GET /laboratorios/imagen?path=... (opcional)
     * Sirve como respaldo si algún hosting no expone /storage correctamente.
     */
    public function imageProxy(Request $request)
    {
        $path = (string) $request->query('path', '');
        $path = str_replace('\\', '/', trim($path));

        if ($path === '' || str_contains($path, '..') || str_starts_with($path, '/')) {
            return response()->json(['message' => 'Ruta inválida.'], 400);
        }

        $full = Storage::disk('public')->path($path);
        if (!is_file($full)) {
            return response()->json(['message' => 'Archivo no encontrado.'], 404);
        }

        $ext  = strtolower(pathinfo($full, PATHINFO_EXTENSION));
        $mime = 'image/png';
        if (in_array($ext, ['jpg', 'jpeg'])) $mime = 'image/jpeg';
        elseif ($ext === 'webp') $mime = 'image/webp';
        elseif ($ext === 'svg')  $mime = 'image/svg+xml';

        return response()->file($full, [
            'Content-Type'        => $mime,
            'Cache-Control'       => 'public, max-age=31536000, immutable',
            'Content-Disposition' => 'inline; filename="' . basename($full) . '"',
        ]);
    }
}
