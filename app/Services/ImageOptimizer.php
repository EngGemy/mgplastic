<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * In-place recompression of public-disk images (same path, same format → no DB changes).
 *
 * Re-encoding is skipped unless it saves a meaningful amount, so repeated runs never
 * degrade JPEG quality. A manifest of already-checked files keeps scheduled scans cheap.
 */
class ImageOptimizer
{
    public const MANIFEST = 'media-optimize-manifest.json';

    /** Accept a re-encode only when the result is at most this fraction of the original. */
    protected const MIN_GAIN_RATIO = 0.9;

    protected string $disk = 'public';

    /** @var array<string, string>|null */
    protected ?array $manifest = null;

    protected bool $manifestDirty = false;

    /**
     * @return array{status: 'optimized'|'skipped'|'failed', before: int, after: int, reason?: string}
     */
    public function optimize(
        string $relativePath,
        int $maxEdge = 2000,
        int $quality = 80,
        int $minBytes = 200_000,
        bool $dryRun = false,
        ?string $backupDir = null,
    ): array {
        $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
        $absolute = Storage::disk($this->disk)->path($relativePath);

        if (! is_file($absolute) || ! is_readable($absolute)) {
            return ['status' => 'failed', 'before' => 0, 'after' => 0, 'reason' => 'missing'];
        }

        $before = (int) filesize($absolute);

        if ($this->isUnchangedSinceLastCheck($relativePath, $absolute)) {
            return ['status' => 'skipped', 'before' => $before, 'after' => $before, 'reason' => 'already-checked'];
        }

        $info = @getimagesize($absolute);
        if ($info === false) {
            return ['status' => 'failed', 'before' => $before, 'after' => $before, 'reason' => 'not-an-image'];
        }

        [$width, $height] = $info;
        $mime = (string) ($info['mime'] ?? '');

        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            $this->remember($relativePath, $absolute);

            return ['status' => 'skipped', 'before' => $before, 'after' => $before, 'reason' => 'unsupported-format'];
        }

        $oversized = max($width, $height) > $maxEdge;
        if (! $oversized && $before <= $minBytes) {
            $this->remember($relativePath, $absolute);

            return ['status' => 'skipped', 'before' => $before, 'after' => $before, 'reason' => 'small-enough'];
        }

        // Decoding a huge bitmap needs ~5 bytes/pixel; give GD room for phone-camera originals.
        $this->raiseMemoryLimit($width * $height * 5 + 64 * 1024 * 1024);

        $tmp = $absolute.'.opt-'.bin2hex(random_bytes(4));

        try {
            if (! $this->encode($absolute, $tmp, $mime, $maxEdge, $quality)) {
                return ['status' => 'failed', 'before' => $before, 'after' => $before, 'reason' => 'encode-failed'];
            }

            clearstatcache(true, $tmp);
            $after = (int) filesize($tmp);

            if ($after <= 0 || $after > $before * self::MIN_GAIN_RATIO) {
                @unlink($tmp);
                $this->remember($relativePath, $absolute);

                return ['status' => 'skipped', 'before' => $before, 'after' => $before, 'reason' => 'no-gain'];
            }

            if ($dryRun) {
                @unlink($tmp);

                return ['status' => 'optimized', 'before' => $before, 'after' => $after];
            }

            if ($backupDir !== null) {
                $backup = rtrim($backupDir, '/\\').DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
                if (! is_dir(dirname($backup))) {
                    mkdir(dirname($backup), 0755, true);
                }
                if (! is_file($backup)) {
                    copy($absolute, $backup);
                }
            }

            if (! @rename($tmp, $absolute)) {
                // Windows cannot rename over an existing file.
                if (! @copy($tmp, $absolute)) {
                    @unlink($tmp);

                    return ['status' => 'failed', 'before' => $before, 'after' => $before, 'reason' => 'replace-failed'];
                }
                @unlink($tmp);
            }

            @chmod($absolute, 0644);
            clearstatcache(true, $absolute);
            $this->remember($relativePath, $absolute);

            return ['status' => 'optimized', 'before' => $before, 'after' => $after];
        } catch (\Throwable $e) {
            @unlink($tmp);
            Log::warning('[ImageOptimizer] Failed', ['path' => $relativePath, 'error' => $e->getMessage()]);

            return ['status' => 'failed', 'before' => $before, 'after' => $before, 'reason' => 'exception'];
        }
    }

    /** Best-effort single-file optimize used right after an admin upload. */
    public function optimizeQuietly(?string $relativePath): void
    {
        if (! filled($relativePath) || str_starts_with((string) $relativePath, 'http')) {
            return;
        }

        try {
            $this->optimize((string) $relativePath);
            $this->saveManifest();
        } catch (\Throwable) {
            // Optimization is best-effort; the original keeps serving.
        }
    }

    public function saveManifest(): void
    {
        if (! $this->manifestDirty || $this->manifest === null) {
            return;
        }

        $path = $this->manifestPath();
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        $handle = fopen($path, 'c+');
        if ($handle === false) {
            return;
        }

        try {
            flock($handle, LOCK_EX);
            $current = json_decode((string) stream_get_contents($handle), true);
            $merged = array_merge(is_array($current) ? $current : [], $this->manifest);
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, (string) json_encode($merged, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            fflush($handle);
            flock($handle, LOCK_UN);
        } finally {
            fclose($handle);
        }

        $this->manifest = $merged;
        $this->manifestDirty = false;
    }

    public function forgetManifest(): void
    {
        @unlink($this->manifestPath());
        $this->manifest = [];
        $this->manifestDirty = false;
    }

    protected function encode(string $source, string $dest, string $mime, int $maxEdge, int $quality): bool
    {
        if (! function_exists('imagecreatetruecolor')) {
            return false;
        }

        $src = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($source),
            'image/png' => @imagecreatefrompng($source),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($source) : false,
            default => false,
        };

        if ($src === false) {
            return false;
        }

        if ($mime === 'image/jpeg') {
            $src = $this->applyExifOrientation($src, $source);
        }

        $width = imagesx($src);
        $height = imagesy($src);
        $scale = min(1, $maxEdge / max($width, $height, 1));
        $nw = max(1, (int) round($width * $scale));
        $nh = max(1, (int) round($height * $scale));

        $dst = imagecreatetruecolor($nw, $nh);

        if ($mime === 'image/jpeg') {
            imagefilledrectangle($dst, 0, 0, $nw, $nh, imagecolorallocate($dst, 255, 255, 255));
        } else {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagefilledrectangle($dst, 0, 0, $nw, $nh, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        }

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $width, $height);

        if ($mime === 'image/jpeg') {
            imageinterlace($dst, true);
        }

        $ok = match ($mime) {
            'image/jpeg' => imagejpeg($dst, $dest, $quality),
            'image/png' => imagepng($dst, $dest, 9),
            'image/webp' => function_exists('imagewebp') && imagewebp($dst, $dest, $quality),
        };

        imagedestroy($src);
        imagedestroy($dst);

        return $ok && is_file($dest);
    }

    /** @param  \GdImage  $image */
    protected function applyExifOrientation($image, string $path)
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        try {
            $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);
            $rotated = match ($orientation) {
                3 => imagerotate($image, 180, 0),
                6 => imagerotate($image, -90, 0),
                8 => imagerotate($image, 90, 0),
                default => null,
            };

            if ($rotated) {
                imagedestroy($image);

                return $rotated;
            }
        } catch (\Throwable) {
        }

        return $image;
    }

    protected function isUnchangedSinceLastCheck(string $relativePath, string $absolute): bool
    {
        $known = $this->manifest()[$relativePath] ?? null;

        return $known !== null && $known === $this->signature($absolute);
    }

    protected function remember(string $relativePath, string $absolute): void
    {
        clearstatcache(true, $absolute);
        $this->manifest();
        $this->manifest[$relativePath] = $this->signature($absolute);
        $this->manifestDirty = true;
    }

    protected function signature(string $absolute): string
    {
        return filesize($absolute).':'.filemtime($absolute);
    }

    /** @return array<string, string> */
    protected function manifest(): array
    {
        if ($this->manifest === null) {
            $raw = @file_get_contents($this->manifestPath());
            $decoded = $raw ? json_decode($raw, true) : null;
            $this->manifest = is_array($decoded) ? $decoded : [];
        }

        return $this->manifest;
    }

    protected function manifestPath(): string
    {
        return Storage::disk('local')->path(self::MANIFEST);
    }

    protected function raiseMemoryLimit(int $bytes): void
    {
        $current = $this->toBytes((string) ini_get('memory_limit'));
        if ($current !== -1 && $current < $bytes) {
            @ini_set('memory_limit', (string) min($bytes, 1024 * 1024 * 1024));
        }
    }

    protected function toBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return -1;
        }

        $unit = strtolower(substr($value, -1));
        $number = (int) $value;

        return match ($unit) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
