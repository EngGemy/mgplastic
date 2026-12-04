<?php

namespace App\Http\Controllers\Api\Static;

use App\Http\Controllers\Controller;
use App\Models\Privacy;
use App\Support\LegalContentDefaults;
use Illuminate\Http\Request;

class PrivacyController extends Controller
{
    public function show(Request $request)
    {
        $lang = $this->lang($request);
        $page = LegalContentDefaults::resolve(
            Privacy::with('translations')->first(),
            'privacy',
            $lang,
        );

        return response()->json([
            'status' => true,
            'message' => 'Privacy policy loaded',
            'data' => [
                'accepted_language' => $lang,
                'title' => $page['title'],
                'content' => api_plain_text($page['content']),
                'updated_at' => optional(Privacy::query()->value('updated_at'))?->toISOString(),
            ],
        ]);
    }

    protected function lang(Request $request): string
    {
        $raw = (string) $request->header('Accept-Language', 'ar');
        $lang = substr(str_replace('_', '-', strtolower($raw)), 0, 2);

        return in_array($lang, ['ar', 'en'], true) ? $lang : 'ar';
    }
}
