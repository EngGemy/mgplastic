<?php

namespace App\Services;

use App\Support\PublicStorageUrl;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Small WebP copies of public-disk uploads for mobile lists and cards.
 *
 * The thumbnail path is derived from the original path, so any API that returns an
 * image_url can expose a thumb_url without extra DB columns. Admin uploads get random
 * file names, so a replaced image always gets a new thumbnail URL (safe with immutable caching).
 */
class MediaThumbnails
{
    public const ROOT = 'thumbs';

    /** Longest edge per upload folder, sized for where the apps show that folder's images. */
    public const WIDTHS = [
        'sliders' => 1200,
        'events' => 1200,
        'promo-banners' => 1200,
        'home-popups' => 1200,
        'product-promotions' => 1200,
        'blogs' => 1200,
        'home' => 1200,
        'categories' => 400,
        'product-collections' => 400,
        'home-mobile' => 400,
        'product-types' => 400,
        'products' => 320,
        'profile_photos' => 200,
        'brand_logos' => 200,
        'brand-logos' => 200,
        'store_media' => 200,
        'tags' => 150,
    ];

    /** Folders whose thumbnails live in "{folder}/thumbs/{name}_{width}.webp" (image_thumb columns). */
    protected const SIBLING_THUMB_FOLDERS = ['products', 'categories'];

    protected const EXCLUDED_SEGMENTS = ['thumbs', 'thumbnails'];

    protected const QUALITY = 80;

    protected string $disk = 'public';

    public function widthFor(string $relativePath): ?int
    {
        $relativePath = $this->normalize($relativePath);
        $segments = explode('/', strtolower($relativePath));

        if (count($segments) < 2 || array_intersect($segments, self::EXCLUDED_SEGMENTS) !== []) {
            return null;
        }

        if (! preg_match('/\.(jpe?g|png|webp|gif)$/i', $relativePath)) {
            return null;
        }

        return self::WIDTHS[$segments[0]] ?? null;
    }

    public function thumbPath(string $relativePath): ?string
    {
        $relativePath = $this->normalize($relativePath);
        $width = $this->widthFor($relativePath);
        if ($width === null) {
            return null;
        }

        $folder = strtok($relativePath, '/');
        $name = pathinfo($relativePath, PATHINFO_FILENAME);

        if (in_array($folder, self::SIBLING_THUMB_FOLDERS, true)) {
            return "{$folder}/thumbs/{$name}_{$width}.webp";
        }

        $dir = trim(dirname($relativePath), '/.');

        return self::ROOT."/{$width}/{$dir}/{$name}.webp";
    }

    /**
     * Thumbnail URL for a public-disk path or one of our /storage URLs, or null when none exists yet.
     */
    public function url(?string $pathOrUrl): ?string
    {
        $relative = $this->relativeFrom($pathOrUrl);
        $thumb = $relative !== null ? $this->thumbPath($relative) : null;

        return $thumb !== null ? PublicStorageUrl::try($thumb) : null;
    }

    /**
     * Create (or refresh) the thumbnail for one upload. Returns the thumbnail path, or null.
     */
    public function generate(string $relativePath, bool $force = false): ?string
    {
        $relativePath = $this->normalize($relativePath);
        $thumb = $this->thumbPath($relativePath);
        if ($thumb === null) {
            return null;
        }

        $disk = Storage::disk($this->disk);
        $source = $disk->path($relativePath);
        if (! is_file($source)) {
            return null;
        }

        $target = $disk->path($thumb);
        if (! $force && is_file($target) && filemtime($target) >= filemtime($source)) {
            return $thumb;
        }

        try {
            $ok = app(ImageThumbnailService::class)
                ->writeWebpThumb($source, $target, (int) $this->widthFor($relativePath), self::QUALITY);
        } catch (\Throwable $e) {
            Log::warning('[MediaThumbnails] Failed', ['path' => $relativePath, 'error' => $e->getMessage()]);
            $ok = false;
        }

        return $ok ? $thumb : null;
    }

    /** Best-effort processing right after an admin upload: cap the original, then build its thumbnail. */
    public function prepareUpload(?string $relativePath): void
    {
        if (! filled($relativePath) || str_starts_with((string) $relativePath, 'http')) {
            return;
        }

        app(ImageOptimizer::class)->optimizeQuietly($relativePath);

        try {
            $this->generate((string) $relativePath);
        } catch (\Throwable) {
            // The original keeps serving; the scheduled media:thumbs run retries.
        }
    }

    /**
     * Add thumb_url next to every image_url (and comparison_thumb_url next to comparison_image_url)
     * that does not already have one. Works on decoded JSON (arrays and objects).
     */
    public function decorate(mixed $data): mixed
    {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = $this->decorate($value);
            }

            foreach ($this->pairs() as $source => $target) {
                if (array_key_exists($source, $data) && ! array_key_exists($target, $data)) {
                    $data[$target] = is_string($data[$source]) ? $this->url($data[$source]) : null;
                }
            }

            return $data;
        }

        if ($data instanceof \stdClass) {
            foreach (get_object_vars($data) as $key => $value) {
                $data->{$key} = $this->decorate($value);
            }

            foreach ($this->pairs() as $source => $target) {
                if (property_exists($data, $source) && ! property_exists($data, $target)) {
                    $data->{$target} = is_string($data->{$source}) ? $this->url($data->{$source}) : null;
                }
            }
        }

        return $data;
    }

    /** @return array<string, string> */
    protected function pairs(): array
    {
        return [
            'image_url' => 'thumb_url',
            'comparison_image_url' => 'comparison_thumb_url',
        ];
    }

    protected function relativeFrom(?string $pathOrUrl): ?string
    {
        if (! filled($pathOrUrl)) {
            return null;
        }

        $value = trim((string) $pathOrUrl);
        if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://') || str_starts_with($value, '//')) {
            return PublicStorageUrl::relativeFromPublicUrl($value);
        }

        return $this->normalize($value);
    }

    protected function normalize(string $path): string
    {
        $path = ltrim(str_replace('\\', '/', trim($path)), '/');

        return str_starts_with($path, 'storage/') ? substr($path, strlen('storage/')) : $path;
    }
}
