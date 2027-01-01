<?php

use App\Services\ProductionLaunchResetService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

/**
 * One-shot production launch: zero every wallet/points balance and clear
 * buy/sell history. Runs automatically via `php artisan migrate --force`
 * in deploy/scripts/post-deploy.sh (GitHub Actions YAML / cPanel).
 *
 * Skipped outside production so local/dev databases are not wiped.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! app()->environment('production')) {
            Log::info('Production launch reset skipped (APP_ENV is not production).');

            return;
        }

        app(ProductionLaunchResetService::class)->reset();
    }

    public function down(): void
    {
        // Financial and sales history cannot be restored.
    }
};
