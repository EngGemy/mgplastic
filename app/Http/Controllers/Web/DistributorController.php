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
            return view('website.distributors', $this->home->viewData())->render();
        } catch (\Throwable $e) {
            report($e);
        }

        return view('website.distributors', $this->home->useDefaultsOnly()->viewData())->render();
    }
}
