<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\HomePageService;
use App\Services\LandingPageService;

class LandingController extends Controller
{
    public function __construct(
        protected LandingPageService $landing,
        protected HomePageService $home,
    ) {}

    /**
     * Never let the homepage 500. Each tier that fails is reported to the log
     * (so the real cause is still visible) and the next, safer tier renders:
     *  1. live content from the admin panel,
     *  2. the design defaults only (the new design, without DB overrides),
     *  3. the legacy landing page.
     */
    public function index()
    {
        try {
            return $this->homePage($this->home->viewData());
        } catch (\Throwable $e) {
            report($e);
        }

        try {
            return $this->homePage($this->home->useDefaultsOnly()->viewData());
        } catch (\Throwable $e) {
            report($e);
        }

        return response()
            ->view('website.landing', $this->landing->data())
            ->withHeaders(\App\Support\PublicPageCache::htmlHeaders());
    }

    /** @param  array<string, mixed>  $data */
    protected function homePage(array $data)
    {
        return response()
            ->view('website.home', $data)
            ->withHeaders(\App\Support\PublicPageCache::htmlHeaders());
    }

    public function terms()
    {
        return $this->legalPage('الشروط والأحكام', $this->landing->termsPage('ar'));
    }

    public function privacy()
    {
        return $this->legalPage('سياسة الخصوصية', $this->landing->privacyPage('ar'));
    }

    /** Alias for /policy — same content as terms & conditions. */
    public function policy()
    {
        return $this->legalPage('السياسات والشروط', $this->landing->termsPage('ar'));
    }

    /**
     * @param  array{title: string, content: string, from_defaults: bool}  $page
     */
    protected function legalPage(string $pageTitle, array $page)
    {
        return view('website.legal', [
            'pageTitle' => $pageTitle,
            'contentTitle' => $page['title'],
            'bodyHtml' => $page['content'],
            'settings' => \App\Models\WebsiteSetting::instance(),
            'socialLinks' => \App\Models\SocialMedia::query()->orderBy('id')->get(),
        ]);
    }

    public function contact()
    {
        $settings = \App\Models\WebsiteSetting::instance();

        return view('website.contact', [
            'settings' => $settings,
            'socialLinks' => \App\Models\SocialMedia::query()->orderBy('id')->get(),
            'categories' => $this->landing->categoriesTree(),
            'termsUrl' => route('terms'),
            'privacyUrl' => route('privacy'),
            'policyUrl' => route('policy'),
            'contactUrl' => route('contact'),
        ]);
    }
}
