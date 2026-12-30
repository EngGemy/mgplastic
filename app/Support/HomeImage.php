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
 *
 * Disk files are always given a URL: `/storage/…` is served from the public
 * disk even when `public/storage` is a stale directory or the symlink is late.
 * The URL carries `?v=mtime` so a replaced file is not held by browser cache.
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

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, '/storage/')) {
            $path = substr($path, strlen('/storage/'));
        } elseif (str_starts_with($path, '/')) {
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

            if ($disk->exists($path)) {
                return self::versioned($disk->url($path), $disk->path($path));
            }
        } catch (\Throwable) {
            // Disk unavailable — fall through to the bundled copy.
        }

        // Bundled design image shipped in public/ (public_html on split deploys).
        if (HomeContentDefaults::hasBundledAsset($path)) {
            $bundled = public_path('images/'.$path);
            $source = HomeContentDefaults::assetSource();
            $file = is_file($bundled)
                ? $bundled
                : ($source !== null ? $source.'/'.substr($path, strlen(HomeContentDefaults::ASSET_DIR) + 1) : null);

            return self::versioned(asset('images/'.$path), $file);
        }

        return null;
    }

    /** Append the file mtime so a replaced image is not stuck behind a long-lived cache. */
    private static function versioned(string $url, ?string $absolutePath): string
    {
        $version = ($absolutePath !== null && is_file($absolutePath)) ? (string) filemtime($absolutePath) : null;

        if ($version === null || $version === '' || $version === '0') {
            return $url;
        }

        return $url.(str_contains($url, '?') ? '&' : '?').'v='.$version;
    }
}
