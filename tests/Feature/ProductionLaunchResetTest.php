<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\User;
use App\Models\WalletAccount;
use App\Services\DistributionService;
use App\Services\ProductionLaunchResetService;
use App\Services\WholesalerNetworkService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductionLaunchResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_zeros_wallets_points_and_buy_sell_while_keeping_accounts_and_catalog(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $wholesaler = User::factory()->create(['role' => 'wholesale_distributor']);
        $retailer = User::factory()->create(['role' => 'retail_trader']);
        $plumber = User::factory()->create(['role' => 'plumber']);

        $this->actingAs($superAdmin);

        $product = Product::factory()->create(['points_per_unit' => 5.0]);
        $invoice = Invoice::factory()->create([
            'status' => 'approved',
            'invoice_type' => 'wholesale_pos',
            'invoice_flow' => 'incoming',
            'wholesale_distributor_id' => $wholesaler->id,
            'points_awarded' => 500,
        ]);
        $invoiceItem = InvoiceItem::factory()->create([
            'invoice_id' => $invoice->id,
            'product_id' => $product->id,
            'quantity' => 100,
            'points_per_unit' => 5.0,
            'total_points' => 500,
        ]);

        $service = app(DistributionService::class);
        $dist1 = $service->createDistribution($invoice, $superAdmin, $wholesaler, 1, [
            ['invoice_item_id' => $invoiceItem->id, 'quantity' => 100],
        ]);
        $service->confirmDistribution($dist1);

        $dist2 = $service->createDistribution($invoice, $wholesaler, $retailer, 2, [
            ['invoice_item_id' => $invoiceItem->id, 'quantity' => 60],
        ], $dist1->id);
        $service->confirmDistribution($dist2);

        $dist3 = $service->createDistribution($invoice, $retailer, $plumber, 3, [
            ['invoice_item_id' => $invoiceItem->id, 'quantity' => 20],
        ], $dist2->id);
        $service->confirmDistribution($dist3);

        foreach ([$wholesaler, $retailer, $plumber] as $user) {
            $wallet = $user->wallet('LYD');
            $wallet->balance_cents = 12_500;
            $wallet->balance_points = max(40, (int) $wallet->balance_points);
            $wallet->save();
        }

        $this->assertGreaterThan(0, (int) $plumber->wallet()->fresh()->balance_points);
        $this->assertGreaterThan(0, Invoice::query()->count());
        $this->assertGreaterThan(0, DB::table('invoice_distributions')->count());

        $userCount = User::query()->count();
        $productCount = Product::query()->count();

        app(ProductionLaunchResetService::class)->reset();

        $this->assertSame($userCount, User::query()->count());
        $this->assertSame($productCount, Product::query()->count());
        $this->assertTrue(User::query()->whereKey($plumber->id)->exists());
        $this->assertTrue(User::query()->whereKey($wholesaler->id)->exists());
        $this->assertTrue(User::query()->whereKey($retailer->id)->exists());

        foreach ([$superAdmin, $wholesaler, $retailer, $plumber] as $user) {
            $wallet = WalletAccount::query()
                ->where('owner_id', $user->id)
                ->where('currency', 'LYD')
                ->first();

            $this->assertNotNull($wallet);
            $this->assertSame(0, (int) $wallet->balance_cents);
            $this->assertSame(0, (int) $wallet->balance_points);
        }

        $this->assertSame(0, Invoice::query()->count());
        $this->assertSame(0, DB::table('invoice_items')->count());
        $this->assertSame(0, DB::table('invoice_distributions')->count());
        $this->assertSame(0, DB::table('invoice_distribution_items')->count());
        $this->assertSame(0, DB::table('wallet_transactions')->count());
        $this->assertSame(0, DB::table('points_ledger')->count());
        $this->assertSame(0, DB::table('orders')->count());
        $this->assertSame(0, (int) WalletAccount::query()->sum('balance_cents'));
        $this->assertSame(0, (int) WalletAccount::query()->sum('balance_points'));

        $summary = app(WholesalerNetworkService::class)->getSummary($wholesaler->fresh());
        $this->assertSame(0, (int) ($summary['factory_points'] ?? 0));
        $this->assertSame(0, (int) ($summary['distributed_points'] ?? 0));
        $this->assertSame(0, (int) ($summary['remaining_points'] ?? 0));
    }

    public function test_migration_does_not_wipe_when_not_production(): void
    {
        $plumber = User::factory()->create(['role' => 'plumber']);
        $wallet = $plumber->wallet('LYD');
        $wallet->balance_points = 90;
        $wallet->balance_cents = 4_000;
        $wallet->save();

        $migration = require database_path('migrations/2027_01_01_220000_production_launch_reset_wallets_and_sales.php');
        $migration->up();

        $wallet->refresh();
        $this->assertSame(90, (int) $wallet->balance_points);
        $this->assertSame(4_000, (int) $wallet->balance_cents);
    }
}
