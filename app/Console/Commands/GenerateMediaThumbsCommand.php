<?php

namespace App\Console\Commands;

use App\Services\MediaThumbnails;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class GenerateMediaThumbsCommand extends Command
{
    protected $signature = 'media:thumbs
                            {--dir=* : Public-disk folders to scan (default: every folder in MediaThumbnails::WIDTHS)}
                            {--force : Rebuild thumbnails that already exist}';

    protected $description = 'Build missing WebP thumbnails (thumb_url) for slider, event, banner, tag, logo and catalog images';

    public function handle(MediaThumbnails $thumbnails): int
    {
        $force = (bool) $this->option('force');
        $directories = $this->option('dir') ?: array_keys(MediaThumbnails::WIDTHS);
        $disk = Storage::disk('public');
        $stats = ['ready' => 0, 'failed' => 0];

        foreach ($directories as $directory) {
            $directory = trim((string) $directory, '/');
            if ($directory === '' || ! $disk->exists($directory)) {
                continue;
            }

            foreach ($disk->allFiles($directory) as $path) {
                if ($thumbnails->widthFor($path) === null) {
                    continue;
                }

                if ($thumbnails->generate($path, $force) !== null) {
                    $stats['ready']++;
                } else {
                    $stats['failed']++;
                    $this->warn("  failed: {$path}");
                }
            }
        }

        $this->info("Thumbnails ready: {$stats['ready']}, failed: {$stats['failed']}");

        return self::SUCCESS;
    }
}
