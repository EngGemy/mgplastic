<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\HomePageService;

class DistributorController extends Controller
{
    public function __construct(protected HomePageService $home) {}

    /** Full distributor-network page (same safety tiers as the homepage). */
    public function index()
    {
        try {
            return $this->page($this->home->viewData());
        } catch (\Throwable $e) {
            report($e);
        }

        return $this->page($this->home->useDefaultsOnly()->viewData());
    }

    /** @param  array<string, mixed>  $data */
    protected function page(array $data)
    {
        return response()
            ->view('website.distributors', $data)
            ->withHeaders(\App\Support\PublicPageCache::htmlHeaders());
    }
}
