<?php

namespace App\Support;

/**
 * Public HTML must not sit in LiteSpeed/browser cache after an admin
 * replaces a homepage image — otherwise the old img src stays live.
 */
final class PublicPageCache
{
    /** @return array<string, string> */
    public static function htmlHeaders(): array
    {
        return [
            'Cache-Control' => 'no-cache, must-revalidate',
            'Pragma' => 'no-cache',
            'X-LiteSpeed-Cache-Control' => 'no-cache',
        ];
    }

    /** Ask LiteSpeed (and similar edges) to drop cached public HTML. */
    public static function purgePublicPages(): void
    {
        if (app()->runningUnitTests() || headers_sent()) {
            return;
        }

        header('X-LiteSpeed-Purge: /');
        header('X-LiteSpeed-Purge: /distributors', false);
    }
}
