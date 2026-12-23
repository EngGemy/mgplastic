<?php

namespace App\Console\Commands;

use App\Services\ImageOptimizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class OptimizeMediaCommand extends Command
{
    /** Public-disk folders holding catalog / marketing images shown in the apps. */
    public const DEFAULT_DIRECTORIES = [
        'products',
        'categories',
        'sizes',
        'tags',
        'product-types',
        'product-collections',
        'product-promotions',
        'promo-banners',
        'sliders',
        'home',
        'home-mobile',
        'home-popups',
        'blogs',
        'events',
        'website',
        'brand_logos',
        'profile_photos',
        'work_photos',
        'store_media',
    ];

    /** Generated thumbnails are already small; OCR scans need full resolution. */
    protected const EXCLUDED_SEGMENTS = ['thumbs', 'thumbnails', 'ocr-uploads', 'whatsapp-cards', 'imports'];

    protected $signature = 'media:optimize
                            {--dir=* : Public-disk directories to scan (default: catalog + marketing folders)}
                            {--max=2000 : Longest edge in pixels for originals}
                            {--quality=80 : JPEG/WebP quality (PNG stays lossless)}
                            {--min-kb=200 : Files at or below this size (and within --max) are left alone}
                            {--dry-run : Report savings without touching files}
                            {--backup : Copy originals to storage/app/media-backup/{timestamp} before replacing}
                            {--fresh : Ignore the manifest and re-check every file}
                            {--thumbs : Also generate missing product/category thumbnails}';

    protected $description = 'Recompress oversized product/category/banner images in place (same path & format)';

    public function handle(ImageOptimizer $optimizer): int
    {
        $max = max(320, (int) $this->option('max'));
        $quality = min(95, max(40, (int) $this->option('quality')));
        $minBytes = max(0, (int) $this->option('min-kb')) * 1024;
        $dryRun = (bool) $this->option('dry-run');
        $backupDir = $this->option('backup') && ! $dryRun
            ? storage_path('app/media-backup/'.now()->format('Ymd_His'))
            : null;

        if ($this->option('fresh')) {
            $optimizer->forgetManifest();
        }

        $directories = $this->option('dir') ?: self::DEFAULT_DIRECTORIES;
        $disk = Storage::disk('public');

        $stats = ['optimized' => 0, 'skipped' => 0, 'failed' => 0, 'before' => 0, 'after' => 0];

        foreach ($directories as $directory) {
            $directory = trim((string) $directory, '/');
            if ($directory === '' || ! $disk->exists($directory)) {
                continue;
            }

            foreach ($disk->allFiles($directory) as $path) {
                if (! $this->isCandidate($path)) {
                    continue;
                }

                $result = $optimizer->optimize($path, $max, $quality, $minBytes, $dryRun, $backupDir);
                $stats[$result['status']]++;

                if ($result['status'] === 'optimized') {
                    $stats['before'] += $result['before'];
                    $stats['after'] += $result['after'];
                    $this->line(sprintf(
                        '  %s  %s → %s',
                        $path,
                        $this->human($result['before']),
                        $this->human($result['after']),
                    ));
                } elseif ($result['status'] === 'failed') {
                    $this->warn("  failed ({$result['reason']}): {$path}");
                }

                if (($stats['optimized'] + $stats['skipped']) % 100 === 0) {
                    $optimizer->saveManifest();
                }
            }
        }

        $optimizer->saveManifest();

        $saved = $stats['before'] - $stats['after'];
        $this->info(sprintf(
            '%s %d image(s): %s → %s (saved %s). skipped=%d failed=%d',
            $dryRun ? '[dry-run] Would optimize' : 'Optimized',
            $stats['optimized'],
            $this->human($stats['before']),
            $this->human($stats['after']),
            $this->human($saved),
            $stats['skipped'],
            $stats['failed'],
        ));

        if ($backupDir !== null && $stats['optimized'] > 0) {
            $this->comment("Originals backed up to: {$backupDir}");
        }

        if ($this->option('thumbs') && ! $dryRun) {
            $this->call('products:thumbs');
            $this->call('categories:thumbs');
            $this->call('media:thumbs');
        }

        return self::SUCCESS;
    }

    protected function isCandidate(string $path): bool
    {
        if (! preg_match('/\.(jpe?g|png|webp)$/i', $path)) {
            return false;
        }

        $segments = explode('/', strtolower($path));

        return array_intersect($segments, self::EXCLUDED_SEGMENTS) === [];
    }

    protected function human(int $bytes): string
    {
        return $bytes >= 1048576
            ? number_format($bytes / 1048576, 2).' MB'
            : number_format($bytes / 1024, 0).' KB';
    }
}
