<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Laboratorio extends Model
{
    protected $table = 'laboratorios';

    protected $fillable = [
        'nombre',
        'imagen_path',
    ];

    protected $casts = [
        'id' => 'integer',
    ];

    // Para que el JSON devuelva siempre ambas (compatibilidad con el front)
    protected $appends = ['image_url', 'imagen_url'];

    public function getImageUrlAttribute(): ?string
    {
        $path = $this->imagen_path ?? null;
        if (!$path) return null;

        $path = str_replace('\\', '/', trim($path));

        // Si ya es URL completa
        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $this->withVersion($path);
        }

        // Si viene de storage público
        if (Str::startsWith($path, ['storage/', 'public/'])) {
            $rel = preg_replace('~^(public/|storage/)~i', '', $path);
            $base = rtrim(config('app.url'), '/');
            return $this->withVersion("{$base}/storage/{$rel}");
        }

        // Por defecto, servir desde /storage/...
        $base = rtrim(config('app.url'), '/');
        return $this->withVersion("{$base}/storage/{$path}");
    }

    public function getImagenUrlAttribute(): ?string
    {
        return $this->image_url;
    }

    protected function withVersion(string $url): string
    {
        $ts    = $this->updated_at ? $this->updated_at->getTimestamp() : time();
        $parts = parse_url($url);
        $q = [];
        if (!empty($parts['query'])) parse_str($parts['query'], $q);
        unset($q['v']);
        $q['v'] = $ts;
        $newQuery = http_build_query($q);

        $scheme = $parts['scheme'] ?? 'http';
        $host   = $parts['host'] ?? '';
        $port   = isset($parts['port']) ? ':' . $parts['port'] : '';
        $path   = $parts['path'] ?? '';
        $frag   = isset($parts['fragment']) ? '#' . $parts['fragment'] : '';

        return "{$scheme}://{$host}{$port}{$path}" . ($newQuery ? "?{$newQuery}" : '') . $frag;
    }
}
