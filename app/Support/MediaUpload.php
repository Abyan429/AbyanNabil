<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class MediaUpload
{
    public static function store(UploadedFile|string|null $file, string $directory): ?string
    {
        if ($file === null || $file === '') {
            return null;
        }

        if ($file instanceof UploadedFile) {
            return $file->store($directory, 'local');
        }

        return self::storeDataUrl($file, $directory);
    }

    public static function storeDataUrl(string $dataUrl, string $directory): string
    {
        if (! Str::startsWith($dataUrl, 'data:image/') || ! str_contains($dataUrl, ';base64,')) {
            throw new InvalidArgumentException('Format gambar tidak valid.');
        }

        $mime = Str::between($dataUrl, 'data:', ';base64,');
        $payload = Str::after($dataUrl, ';base64,');
        $binary = base64_decode($payload, true);

        if ($binary === false || $binary === '') {
            throw new InvalidArgumentException('Data gambar tidak dapat dibaca.');
        }

        $extension = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => throw new InvalidArgumentException('Jenis gambar tidak didukung.'),
        };

        $path = trim($directory, '/').'/'.Str::uuid()->toString().'.'.$extension;
        Storage::disk('local')->put($path, $binary);

        return $path;
    }
}
