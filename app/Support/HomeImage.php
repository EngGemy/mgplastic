<?php

namespace App\Support;

/**
 * Resolve an image path stored in the home content to a public URL.
 * Order: uploaded file on the public disk, then bundled design image.
 */
final class HomeImage
{
    public static function url(?string $path): ?string
    {
        if (! filled($path)) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        $url = PublicStorageUrl::try($path);
        if ($url) {
            return $url;
        }

        $bundled = 'images/'.ltrim($path, '/');

        return is_file(public_path($bundled)) ? asset($bundled) : null;
    }
}
