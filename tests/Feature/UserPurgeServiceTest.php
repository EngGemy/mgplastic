<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\User;
use App\Models\WalletAccount;
use App\Services\DistributionService;
use App\Services\UserPurgeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserPurgeServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_purge_deletes_user_with_wallet_points_purchases_and_sales(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $wholesaler = User::factory()->create(['role' => 'wholesale_distributor']);
        $retailer = User::factory()->create(['role' => 'retail_trader']);
        $plumber = User::factory()->create(['role' => 'plumber']);

        $this->actingAs($admin);

        $product = Product::factory()->create(['points_per_unit' => 5.0, 'user_id' => $wholesaler->id]);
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
        $dist1 = $service->createDistribution($invoice, $admin, $wholesaler, 1, [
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

        $plumber->wallet('LYD')->forceFill([
            'balance_points' => 100,
            'balance_cents' => 5_000,
        ])->save();

        $this->assertGreaterThan(0, (int) $plumber->wallet()->fresh()->balance_points);

        $result = app(UserPurgeService::class)->purge([$plumber, $retailer], $admin);

        $this->assertSame(2, $result['deleted']);
        $this->assertDatabaseMissing('users', ['id' => $plumber->id]);
        $this->assertDatabaseMissing('users', ['id' => $retailer->id]);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
        $this->assertDatabaseHas('users', ['id' => $wholesaler->id]);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
        $this->assertSame(0, WalletAccount::query()->where('owner_id', $plumber->id)->count());
        $this->assertSame(0, DB::table('invoice_distributions')->where('to_user_id', $plumber->id)->count());
        $this->assertSame(0, DB::table('invoice_distributions')->where('from_user_id', $retailer->id)->count());
        $this->assertSame(0, DB::table('invoice_distributions')->where('to_user_id', $retailer->id)->count());
        $this->assertSame(0, DB::table('points_ledger')->where('plumber_id', $plumber->id)->count());
        $this->assertDatabaseHas('invoice_distributions', ['id' => $dist1->id]);
    }

    public function test_purge_skips_super_admin_and_current_actor(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $otherAdmin = User::factory()->create(['role' => 'super_admin']);
        $plumber = User::factory()->create(['role' => 'plumber']);

        $this->actingAs($admin);

        $result = app(UserPurgeService::class)->purge([$admin, $otherAdmin, $plumber], $admin);

        $this->assertSame(1, $result['deleted']);
        $this->assertSame(2, $result['skipped']);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
        $this->assertDatabaseHas('users', ['id' => $otherAdmin->id]);
        $this->assertDatabaseMissing('users', ['id' => $plumber->id]);
    }

    public function test_non_super_admin_cannot_purge(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $plumber = User::factory()->create(['role' => 'plumber']);

        $this->actingAs($admin);

        $result = app(UserPurgeService::class)->purge([$plumber], $admin);

        $this->assertSame(0, $result['deleted']);
        $this->assertDatabaseHas('users', ['id' => $plumber->id]);
    }
}
