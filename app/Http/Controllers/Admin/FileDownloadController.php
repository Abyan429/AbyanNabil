<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileDownloadController extends Controller
{
    public function __invoke(string $path): StreamedResponse
    {
        $normalized = str_replace('\\', '/', urldecode($path));

        abort_unless(Str::startsWith($normalized, 'private/') && ! Str::contains($normalized, '..'), 404);
        abort_unless(Storage::disk('local')->exists($normalized), 404);

        return Storage::disk('local')->download($normalized, basename($normalized));
    }
}
