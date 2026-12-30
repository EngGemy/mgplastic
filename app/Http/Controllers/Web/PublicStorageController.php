<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\PathTraversalDetected;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serve public-disk files at /storage/… when the web server cannot find them
 * under public/storage (stale copy, late symlink, or split cPanel layout).
 *
 * Read-only: uploads stay on Livewire / Filament, never on this URL.
 */
class PublicStorageController extends Controller
{
    public function __invoke(Request $request, string $path): StreamedResponse
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');

        abort_if($path === '' || str_contains($path, '..'), 404);

        try {
            abort_unless(Storage::disk('public')->exists($path), 404);

            return Storage::disk('public')->serve($request, $path, headers: [
                'Cache-Control' => 'public, max-age=86400, must-revalidate',
            ]);
        } catch (PathTraversalDetected) {
            abort(404);
        }
    }
}
