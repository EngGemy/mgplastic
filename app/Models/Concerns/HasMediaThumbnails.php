<?php

namespace App\Models\Concerns;

use App\Services\MediaThumbnails;

/**
 * Caps the uploaded original and builds its mobile thumbnail whenever an image column changes.
 */
trait HasMediaThumbnails
{
    /** @return list<string> Public-disk image columns on this model. */
    abstract public function mediaThumbnailAttributes(): array;

    protected static function bootHasMediaThumbnails(): void
    {
        static::saved(function (self $model): void {
            foreach ($model->mediaThumbnailAttributes() as $attribute) {
                if (! $model->wasRecentlyCreated && ! $model->wasChanged($attribute)) {
                    continue;
                }

                $path = $model->getAttribute($attribute);
                if (is_string($path) && $path !== '') {
                    app(MediaThumbnails::class)->prepareUpload($path);
                }
            }
        });
    }
}
