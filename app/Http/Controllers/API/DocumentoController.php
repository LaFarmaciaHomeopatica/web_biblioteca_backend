<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Documento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentoController extends Controller
{
    // Listar todos los documentos
    public function index()
    {
        $documentos = Documento::orderBy('fecha_subida', 'desc')->get();
        return response()->json(['data' => $documentos]);
    }

    // Subir documentos
    public function upload(Request $request)
    {
        $request->validate([
            'documentos' => 'required|array',
            'documentos.*' => 'required|file|mimes:pdf|max:20480', // Máximo 20MB por archivo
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

    // Eliminar documento
    public function destroy($id)
    {
        $documento = Documento::findOrFail($id);

        // Eliminar el archivo físico
        Storage::disk('public')->delete($documento->ruta);

        // Eliminar el registro de la base de datos
        $documento->delete();

        return response()->json(['message' => 'Documento eliminado correctamente']);
    }
}