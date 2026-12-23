<?php

namespace App\Http\Middleware;

use App\Services\MediaThumbnails;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds thumb_url next to every image_url in API JSON (null until the thumbnail exists),
 * so mobile lists can load small files while image_url keeps the original.
 */
class AddImageThumbUrls
{
    /** Skip re-encoding very large payloads; they already carry their own thumb fields. */
    protected const MAX_BYTES = 8 * 1024 * 1024;

    public function __construct(protected MediaThumbnails $thumbnails) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $response instanceof JsonResponse || ! $response->isSuccessful()) {
            return $response;
        }

        $content = (string) $response->getContent();
        if (strlen($content) > self::MAX_BYTES || ! str_contains($content, 'image_url"')) {
            return $response;
        }

        $response->setData($this->thumbnails->decorate($response->getData()));

        return $response;
    }
}
