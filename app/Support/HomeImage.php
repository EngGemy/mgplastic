<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Resolve an image path stored in the home content to a public URL.
 *
 * Works for both layouts:
 *  - normal (public/ inside the app, `storage:link` in place)
 *  - cPanel split deploy (public_html separate from the app; public_path() is
 *    NOT the web root, so file checks against it are meaningless and the
 *    `public_html/storage` symlink is created by post-deploy.sh).
 *
 * Order: file on the public disk (bundled design images are copied there on
 * demand) → bundled copy served from `images/…` → null.
 */
final class HomeImage
{
    private static bool $synced = false;

    public static function url(?string $path): ?string
    {
        if (! filled($path)) {
            return null;
        }

        $path = trim($path);

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        $path = ltrim(str_replace('\\', '/', $path), '/');
        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        $disk = Storage::disk('public');

        try {
            $isBundled = str_starts_with($path, HomeContentDefaults::ASSET_DIR.'/');

            if ($isBundled && ! self::$synced && ! $disk->exists($path)) {
                self::$synced = true;
                HomeContentDefaults::syncAssets();
            }

            if ($disk->exists($path) && self::servable($path)) {
                return $disk->url($path);
            }
        } catch (\Throwable) {
            // Disk unavailable — fall through to the bundled copy.
        }

        // Bundled design image shipped in public/ (public_html on split deploys).
        if (HomeContentDefaults::hasBundledAsset($path)) {
            return asset('images/'.$path);
        }

        return null;
    }

    /** Is the stored file actually reachable through the web server? */
    private static function servable(string $path): bool
    {
        // Split deploy: app/public does not exist, the symlink lives in public_html.
        if (! is_dir(public_path())) {
            return true;
        }

        return is_file(public_path('storage/'.$path));
    }
}
