<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Documento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentoController extends Controller
{
    // ✅ Listar documentos con búsqueda y paginación
    public function index(Request $request)
    {
        $perPage = 15; // Número de documentos por página
        $query = Documento::orderBy('fecha_subida', 'desc');

        // ✅ Si existe un parámetro de búsqueda, aplicar filtro
        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%$search%")
                  ->orWhereDate('fecha_subida', $this->convertDate($search));
            });
        }

        // ✅ Retornar solo resultados filtrados con paginación correcta
        return response()->json($query->paginate($perPage));
    }

    // ✅ Subir documentos
    public function upload(Request $request)
    {
        $request->validate([
            'documentos' => 'required|array',
            'documentos.*' => 'required|file|mimes:pdf|max:20480',
        ]);

        $uploadedDocs = [];

        foreach ($request->file('documentos') as $file) {
            $originalName = $file->getClientOriginalName();
            $fileName = Str::random(20) . '_' . $originalName;
            $path = $file->storeAs('documentos', $fileName, 'public');

            $documento = Documento::create([
                'nombre' => $originalName,
                'ruta' => $path,
                'mime_type' => $file->getMimeType(),
                'tamanio' => $file->getSize(),
            ]);

            $uploadedDocs[] = $documento;
        }

        return response()->json([
            'message' => 'Documentos subidos correctamente',
            'documentos' => $uploadedDocs,
        ]);
    }

    // ✅ Eliminar documento
    public function destroy($id)
    {
        $documento = Documento::findOrFail($id);
        Storage::disk('public')->delete($documento->ruta);
        $documento->delete();
        return response()->json(['message' => 'Documento eliminado correctamente']);
    }

    // ✅ Actualizar nombre
    public function update(Request $request, $id)
    {
        $documento = Documento::findOrFail($id);
        $validated = $request->validate([
            'nombre' => 'required|string|max:255'
        ]);
        $documento->update($validated);
        return response()->json($documento);
    }

    // ✅ Convertir fecha en formato dd/mm/yyyy a yyyy-mm-dd para búsqueda
    private function convertDate($date)
    {
        $parts = explode('/', $date);
        if (count($parts) === 3) {
            return "{$parts[2]}-{$parts[1]}-{$parts[0]}";
        }
        return $date;
    }
}
