<?php

namespace App\Http\Controllers\Api\Static;

use App\Http\Controllers\Controller;
use App\Models\TermsCondition;
use App\Support\LegalContentDefaults;
use Illuminate\Http\Request;

class TermsController extends Controller
{
    public function show(Request $request)
    {
        $lang = $this->lang($request);
        $page = LegalContentDefaults::resolve(
            TermsCondition::with('translations')->first(),
            'terms',
            $lang,
        );

        return response()
            ->json([
                'status' => true,
                'message' => 'Terms retrieved successfully',
                'data' => [
                    'accepted_language' => $lang,
                    'title' => $page['title'],
                    'content' => api_plain_text($page['content']),
                    'updated_at' => optional(TermsCondition::query()->value('updated_at'))?->toISOString(),
                ],
            ])
            ->header('Content-Language', $lang);
    }

    protected function lang(Request $request): string
    {
        $raw = (string) $request->header('Accept-Language', 'ar');
        $lang = substr(str_replace('_', '-', strtolower($raw)), 0, 2);

        return in_array($lang, ['ar', 'en'], true) ? $lang : 'ar';
    }
}
