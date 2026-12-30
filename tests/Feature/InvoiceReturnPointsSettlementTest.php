<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\User;
use App\Services\DistributionService;
use App\Services\InvoiceReturnService;
use App\Services\PointsConversionService;
use App\Services\WholesalerNetworkService;
use App\Support\InvoiceReturnStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InvoiceReturnPointsSettlementTest extends TestCase
{
    use RefreshDatabase;

    public function test_approving_a_full_plumber_return_debits_plumber_and_credits_retail(): void
    {
        $chain = $this->seedSoldChain(qty: 4, ppu: 10);

        $this->assertSame(40, (int) $chain['plumber']->wallet()->fresh()->balance_points);
        $this->assertSame(0, (int) $chain['retail']->wallet()->fresh()->balance_points);

        $service = app(InvoiceReturnService::class);
        $return = $service->returnPlumberDistribution(
            $chain['tier3']->fresh(['items.invoiceItem.product', 'fromUser', 'toUser']),
            [['invoice_item_id' => $chain['item']->id, 'quantity' => 4]],
            $chain['plumber'],
        );

        $approved = $service->approve($return, $chain['retail'], 'تم الفحص');

        $this->assertSame(InvoiceReturnStatus::APPROVED, InvoiceReturnStatus::normalize($approved->status));
        $this->assertSame(40, (int) data_get($approved->decision_audit, 'wallet_points_moved'));
        $this->assertSame(0, (int) $chain['plumber']->wallet()->fresh()->balance_points);
        $this->assertSame(40, (int) $chain['retail']->wallet()->fresh()->balance_points);
        $this->assertSame(4, (int) $chain['tier3']->items()->first()->fresh()->returned_quantity);

        $lots = app(PointsConversionService::class)->previewLots($chain['plumber']->fresh());
        $this->assertSame(0, (int) collect($lots)->sum('points_remaining'));

        Sanctum::actingAs($chain['plumber']->fresh());

        $this->getJson('/api/v1/mobile/plumber/wallet')
            ->assertOk()
            ->assertJsonPath('data.balance_points', 0)
            ->assertJsonPath('data.points_summary.current', 0)
            ->assertJsonPath('data.points_summary.held', 0);

        $this->getJson('/api/v1/mobile/plumber/dashboard')
            ->assertOk()
            ->assertJsonPath('data.wallet.balance_points', 0)
            ->assertJsonPath('data.wallet.received_points', 0);

        $this->getJson('/api/v1/mobile/plumber/wallet/conversion-rules')
            ->assertOk()
            ->assertJsonPath('data.estimated_full_balance.points', 0);

        $this->getJson('/api/v1/plumber/invoices/'.$chain['tier3']->id.'/detail')
            ->assertOk()
            ->assertJsonPath('data.points_earned', 0)
            ->assertJsonPath('data.balance_points', 0)
            ->assertJsonPath('data.distribution.total_points', 0)
            ->assertJsonPath('data.distribution.returned_points', 40);

        $this->getJson('/api/v1/mobile/me')
            ->assertOk()
            ->assertJsonPath('data.balance_points', 0);
    }

    public function test_pending_plumber_return_blocks_converting_held_points(): void
    {
        $chain = $this->seedSoldChain(qty: 4, ppu: 10);
        $service = app(InvoiceReturnService::class);

        $service->returnPlumberDistribution(
            $chain['tier3']->fresh(['items.invoiceItem.product', 'fromUser', 'toUser']),
            [['invoice_item_id' => $chain['item']->id, 'quantity' => 4]],
            $chain['plumber'],
        );

        $this->assertSame(40, (int) $chain['plumber']->wallet()->fresh()->balance_points);

        $lots = app(PointsConversionService::class)->previewLots($chain['plumber']->fresh());
        $this->assertSame(0, (int) collect($lots)->sum('points_remaining'));

        try {
            app(PointsConversionService::class)->convert($chain['plumber']->fresh(), 40);
            $this->fail('تحويل نقاط مرتجع معلّق كان يجب أن يُرفض');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('مرتجع قيد المراجعة', $e->getMessage());
        }

        $this->assertSame(40, (int) $chain['plumber']->wallet()->fresh()->balance_points);
        $this->assertSame(0, (int) $chain['plumber']->wallet()->fresh()->balance_cents);
    }

    public function test_approving_return_restores_unpaid_conversion_then_claws_points(): void
    {
        $chain = $this->seedSoldChain(qty: 4, ppu: 10);
        $service = app(InvoiceReturnService::class);

        $return = $service->returnPlumberDistribution(
            $chain['tier3']->fresh(['items.invoiceItem.product', 'fromUser', 'toUser']),
            [['invoice_item_id' => $chain['item']->id, 'quantity' => 4]],
            $chain['plumber'],
        );

        // إنتاج: السباك حوّل النقاط بعد الطلب وقبل قبول القطاعي، والكاش لسه في المحفظة.
        $this->simulateConversionAfterPendingReturn($chain, points: 40, cents: 40);

        $this->assertSame(0, (int) $chain['plumber']->wallet()->fresh()->balance_points);
        $this->assertSame(40, (int) $chain['plumber']->wallet()->fresh()->balance_cents);

        $approved = $service->approve($return, $chain['retail'], 'تم الفحص');

        $this->assertSame(InvoiceReturnStatus::APPROVED, InvoiceReturnStatus::normalize($approved->status));
        $this->assertSame(0, (int) $chain['plumber']->wallet()->fresh()->balance_points);
        $this->assertSame(0, (int) $chain['plumber']->wallet()->fresh()->balance_cents);
        $this->assertSame(40, (int) $chain['retail']->wallet()->fresh()->balance_points);
        $this->assertSame(4, (int) $chain['tier3']->items()->first()->fresh()->returned_quantity);
    }

    public function test_approving_one_pending_return_after_converting_several_invoices_restores_that_lot(): void
    {
        $first = $this->seedSoldChain(qty: 766, ppu: 1); // 766 — أقدم توزيع زي إنتاج الها
        $plumber = $first['plumber'];
        $retail = $first['retail'];
        $admin = $first['admin'];
        $wholesale = $first['wholesale'];

        $second = $this->sellAnotherInvoiceToPlumber($admin, $wholesale, $retail, $plumber, qty: 1, ppu: 45); // 45
        $third = $this->sellAnotherInvoiceToPlumber($admin, $wholesale, $retail, $plumber, qty: 865, ppu: 1); // 865

        $service = app(InvoiceReturnService::class);
        $returns = app(PointsConversionService::class);

        $returnA = $service->returnPlumberDistribution(
            $first['tier3']->fresh(['items.invoiceItem.product', 'fromUser', 'toUser']),
            [['invoice_item_id' => $first['item']->id, 'quantity' => 766]],
            $plumber,
        );
        $returnB = $service->returnPlumberDistribution(
            $second['tier3']->fresh(['items.invoiceItem.product', 'fromUser', 'toUser']),
            [['invoice_item_id' => $second['item']->id, 'quantity' => 1]],
            $plumber,
        );
        $returnC = $service->returnPlumberDistribution(
            $third['tier3']->fresh(['items.invoiceItem.product', 'fromUser', 'toUser']),
            [['invoice_item_id' => $third['item']->id, 'quantity' => 865]],
            $plumber,
        );

        $this->assertSame(1676, (int) $plumber->wallet()->fresh()->balance_points);

        // إنتاج الها: حوّل 676 ثم 1000 بعد طلب المرتجعات، والكاش لسه في المحفظة.
        $this->simulateFifoConversion($plumber, 676, 3380);
        $this->simulateFifoConversion($plumber, 1000, 5000);

        $this->assertSame(0, (int) $plumber->wallet()->fresh()->balance_points);
        $this->assertSame(8380, (int) $plumber->wallet()->fresh()->balance_cents);
        $this->assertSame(0, $returns->remainingPointsForDistribution($plumber->fresh(), $second['tier3']->fresh()));

        $approved = $service->approve($returnB, $retail, 'تم الفحص');

        $this->assertSame(InvoiceReturnStatus::APPROVED, InvoiceReturnStatus::normalize($approved->status));
        $this->assertSame(1, (int) $second['tier3']->items()->first()->fresh()->returned_quantity);
        $this->assertSame(45, (int) $retail->wallet()->fresh()->balance_points);
        $this->assertTrue(InvoiceReturnStatus::isPending($returnA->fresh()->status));
        $this->assertTrue(InvoiceReturnStatus::isPending($returnC->fresh()->status));
    }

    public function test_approving_return_reverses_older_conversion_when_newer_one_does_not_free_that_lot(): void
    {
        $first = $this->seedSoldChain(qty: 1, ppu: 45); // 45 — أقدم توزيع، اتصرف في التحويل الأول
        $plumber = $first['plumber'];
        $retail = $first['retail'];

        $second = $this->sellAnotherInvoiceToPlumber($first['admin'], $first['wholesale'], $retail, $plumber, qty: 766, ppu: 1);
        $third = $this->sellAnotherInvoiceToPlumber($first['admin'], $first['wholesale'], $retail, $plumber, qty: 865, ppu: 1);

        $service = app(InvoiceReturnService::class);

        $returnA = $service->returnPlumberDistribution(
            $first['tier3']->fresh(['items.invoiceItem.product', 'fromUser', 'toUser']),
            [['invoice_item_id' => $first['item']->id, 'quantity' => 1]],
            $plumber,
        );
        $service->returnPlumberDistribution(
            $second['tier3']->fresh(['items.invoiceItem.product', 'fromUser', 'toUser']),
            [['invoice_item_id' => $second['item']->id, 'quantity' => 766]],
            $plumber,
        );
        $service->returnPlumberDistribution(
            $third['tier3']->fresh(['items.invoiceItem.product', 'fromUser', 'toUser']),
            [['invoice_item_id' => $third['item']->id, 'quantity' => 865]],
            $plumber,
        );

        $this->simulateFifoConversion($plumber, 676, 3380);
        $this->simulateFifoConversion($plumber, 1000, 5000);

        $approved = $service->approve($returnA, $retail, 'تم الفحص');

        $this->assertSame(InvoiceReturnStatus::APPROVED, InvoiceReturnStatus::normalize($approved->status));
        $this->assertSame(1, (int) $first['tier3']->items()->first()->fresh()->returned_quantity);
        $this->assertSame(45, (int) $retail->wallet()->fresh()->balance_points);
        $this->assertSame(1631, (int) $plumber->wallet()->fresh()->balance_points);
    }

    public function test_approving_upper_hops_bubbles_clawed_points_to_wholesale_then_warehouse(): void
    {
        $chain = $this->seedSoldChain(qty: 4, ppu: 10);
        $service = app(InvoiceReturnService::class);

        $plumberReturn = $service->returnPlumberDistribution(
            $chain['tier3']->fresh(['items.invoiceItem.product', 'fromUser', 'toUser']),
            [['invoice_item_id' => $chain['item']->id, 'quantity' => 4]],
            $chain['plumber'],
        );
        $service->approve($plumberReturn, $chain['retail']);

        $this->assertSame(40, (int) $chain['retail']->wallet()->fresh()->balance_points);

        $retailReturn = $service->returnOutgoingInvoice(
            $chain['tier2Invoice']->fresh(['sourceDistribution.items']),
            [['invoice_item_id' => $chain['item']->id, 'quantity' => 4]],
            $chain['retail'],
        );
        $service->approve($retailReturn, $chain['wholesale']);

        $this->assertSame(0, (int) $chain['retail']->wallet()->fresh()->balance_points);
        $this->assertSame(40, (int) $chain['wholesale']->wallet()->fresh()->balance_points);

        $warehouseReturn = $service->returnDistribution(
            $chain['tier1']->fresh(['items.invoiceItem.product', 'invoice', 'fromUser', 'toUser']),
            [['invoice_item_id' => $chain['item']->id, 'quantity' => 4]],
            $chain['wholesale'],
        );
        $this->assertSame($chain['warehouse']->id, (int) $warehouseReturn->to_user_id);

        $service->approve($warehouseReturn, $chain['warehouse']);

        $this->assertSame(0, (int) $chain['wholesale']->wallet()->fresh()->balance_points);
        $this->assertSame(40, (int) $chain['warehouse']->wallet()->fresh()->balance_points);
        $this->assertSame(4, (int) $chain['tier1']->items()->first()->fresh()->returned_quantity);
    }

    public function test_unsold_wholesale_return_does_not_mint_wallet_points(): void
    {
        $chain = $this->seedSoldChain(qty: 4, ppu: 10, sellToPlumber: false);
        $service = app(InvoiceReturnService::class);

        $this->assertSame(0, (int) $chain['retail']->wallet()->fresh()->balance_points);
        $this->assertSame(0, (int) $chain['wholesale']->wallet()->fresh()->balance_points);

        $return = $service->returnOutgoingInvoice(
            $chain['tier2Invoice']->fresh(['sourceDistribution.items']),
            [['invoice_item_id' => $chain['item']->id, 'quantity' => 2]],
            $chain['retail'],
        );
        $service->approve($return, $chain['wholesale']);

        $this->assertSame(0, (int) $chain['retail']->wallet()->fresh()->balance_points);
        $this->assertSame(0, (int) $chain['wholesale']->wallet()->fresh()->balance_points);
        $this->assertSame(2, (int) $chain['tier2']->items()->first()->fresh()->returned_quantity);
    }

    public function test_wholesale_remaining_points_drop_when_warehouse_accepts_a_return(): void
    {
        $chain = $this->seedSoldChain(qty: 8, ppu: 10, sellToPlumber: false, toRetail: 4);
        $network = app(WholesalerNetworkService::class);

        $before = $network->getSummary($chain['wholesale']);
        $this->assertSame(40, (int) $before['remaining_points']);

        $service = app(InvoiceReturnService::class);
        $return = $service->returnDistribution(
            $chain['tier1']->fresh(['items.invoiceItem.product', 'invoice', 'fromUser', 'toUser']),
            [['invoice_item_id' => $chain['item']->id, 'quantity' => 4]],
            $chain['wholesale'],
        );
        $service->approve($return, $chain['warehouse']);

        $after = $network->getSummary($chain['wholesale']->fresh());
        $this->assertSame(0, (int) $after['remaining_points']);
        $this->assertSame(0, (int) $chain['wholesale']->wallet()->fresh()->balance_points);
    }

    /**
     * @return array{
     *   admin:User,
     *   warehouse:User,
     *   wholesale:User,
     *   retail:User,
     *   plumber:User,
     *   item:InvoiceItem,
     *   tier1:\App\Models\InvoiceDistribution,
     *   tier2:\App\Models\InvoiceDistribution,
     *   tier3:?\App\Models\InvoiceDistribution,
     *   tier2Invoice:Invoice
     * }
     */
    /**
     * @param  array{plumber:User, retail:User, tier3:?\App\Models\InvoiceDistribution}  $chain
     */
    protected function simulateConversionAfterPendingReturn(array $chain, int $points, int $cents): void
    {
        $plumber = $chain['plumber'];
        $distribution = $chain['tier3'];
        $distItem = $distribution->items()->first();
        $wallet = $plumber->wallet();

        $wallet->decrement('balance_points', $points);
        $wallet->increment('balance_cents', $cents);
        $wallet->transactions()->create([
            'type' => 'conversion',
            'amount_cents' => $cents,
            'points_delta' => -$points,
            'description' => 'تحويل نقاط بعد طلب مرتجع معلّق',
            'meta' => [
                'reason' => 'conversion',
                'lots_consumed' => [[
                    'lot_key' => 'd'.$distribution->id.'-i'.$distItem->id,
                    'points' => $points,
                ]],
            ],
            'related_type' => \App\Models\InvoiceDistribution::class,
            'related_id' => $distribution->id,
            'created_by' => $plumber->id,
        ]);
    }

    protected function simulateFifoConversion(User $plumber, int $points, int $cents): void
    {
        $wallet = $plumber->wallet();
        $conversion = app(PointsConversionService::class);
        $remaining = $points;
        $consumed = [];

        $distributions = \App\Models\InvoiceDistribution::query()
            ->where('to_user_id', $plumber->id)
            ->where('tier', 3)
            ->whereIn('status', ['confirmed', 'points_awarded'])
            ->with('items')
            ->orderBy('points_awarded_at')
            ->orderBy('id')
            ->get();

        foreach ($distributions as $distribution) {
            foreach ($distribution->items as $item) {
                if ($remaining <= 0) {
                    break 2;
                }
                $lotRemaining = $conversion->remainingPointsForDistribution($plumber->fresh(), $distribution);
                $take = min($lotRemaining, $remaining, (int) $item->points_value);
                if ($take <= 0) {
                    continue;
                }
                $consumed[] = [
                    'lot_key' => 'd'.$distribution->id.'-i'.$item->id,
                    'points' => $take,
                ];
                $remaining -= $take;
            }
        }

        $wallet->decrement('balance_points', $points);
        $wallet->increment('balance_cents', $cents);
        $wallet->transactions()->create([
            'type' => 'conversion',
            'amount_cents' => $cents,
            'points_delta' => -$points,
            'description' => 'تحويل نقاط بعد طلب مرتجع معلّق',
            'meta' => [
                'reason' => 'conversion',
                'lots_consumed' => $consumed,
            ],
            'related_type' => \App\Models\ConversionRule::class,
            'related_id' => 1,
            'created_by' => $plumber->id,
        ]);
    }

    /**
     * @return array{item:InvoiceItem, tier3:\App\Models\InvoiceDistribution}
     */
    protected function sellAnotherInvoiceToPlumber(
        User $admin,
        User $wholesale,
        User $retail,
        User $plumber,
        int $qty,
        int $ppu,
    ): array {
        $this->actingAs($admin);

        $product = Product::factory()->create(['points_per_unit' => $ppu]);
        $invoice = Invoice::factory()->create([
            'status' => 'approved',
            'invoice_type' => 'wholesale_pos',
            'invoice_flow' => 'incoming',
            'wholesale_distributor_id' => $wholesale->id,
        ]);
        $item = InvoiceItem::factory()->create([
            'invoice_id' => $invoice->id,
            'product_id' => $product->id,
            'quantity' => $qty,
            'points_per_unit' => $ppu,
            'total_points' => $qty * $ppu,
        ]);

        $distributions = app(\App\Services\DistributionService::class);
        $tier1 = $distributions->createDistribution($invoice, $admin, $wholesale, 1, [
            ['invoice_item_id' => $item->id, 'quantity' => $qty],
        ]);
        $distributions->confirmDistribution($tier1);

        $tier2 = $distributions->createDistribution($invoice, $wholesale, $retail, 2, [
            ['invoice_item_id' => $item->id, 'quantity' => $qty],
        ], $tier1->id);
        $distributions->confirmDistribution($tier2);

        $tier3 = $distributions->createDistribution($invoice, $retail, $plumber, 3, [
            ['invoice_item_id' => $item->id, 'quantity' => $qty],
        ], $tier2->id);
        $distributions->confirmDistribution($tier3);

        return [
            'item' => $item,
            'tier3' => $tier3->fresh('items'),
        ];
    }

    protected function seedSoldChain(int $qty, int $ppu, bool $sellToPlumber = true, ?int $toRetail = null): array
    {
        $admin = User::factory()->create(['role' => 'super_admin', 'is_active' => true, 'is_approved' => true]);
        $warehouse = User::factory()->create([
            'role' => 'wholesale_distributor',
            'is_central_warehouse' => true,
            'is_approved' => true,
            'is_active' => true,
            'brand_name' => 'مخزن الدعوة',
        ]);
        $wholesale = User::factory()->create([
            'role' => 'wholesale_distributor',
            'is_approved' => true,
            'is_active' => true,
        ]);
        $retail = User::factory()->create([
            'role' => 'retail_trader',
            'is_approved' => true,
            'is_active' => true,
        ]);
        $plumber = User::factory()->create([
            'role' => 'plumber',
            'is_active' => true,
            'parent_distributor_id' => $retail->id,
        ]);

        $this->actingAs($admin);

        $product = Product::factory()->create(['points_per_unit' => $ppu]);
        $invoice = Invoice::factory()->create([
            'status' => 'approved',
            'invoice_type' => 'wholesale_pos',
            'invoice_flow' => 'incoming',
            'wholesale_distributor_id' => $wholesale->id,
        ]);
        $item = InvoiceItem::factory()->create([
            'invoice_id' => $invoice->id,
            'product_id' => $product->id,
            'quantity' => $qty,
            'points_per_unit' => $ppu,
            'total_points' => $qty * $ppu,
        ]);

        $distributions = app(DistributionService::class);

        $tier1 = $distributions->createDistribution($invoice, $admin, $wholesale, 1, [
            ['invoice_item_id' => $item->id, 'quantity' => $qty],
        ]);
        $distributions->confirmDistribution($tier1);

        $retailQty = $toRetail ?? $qty;

        $tier2 = $distributions->createDistribution($invoice, $wholesale, $retail, 2, [
            ['invoice_item_id' => $item->id, 'quantity' => $retailQty],
        ], $tier1->id);
        $distributions->confirmDistribution($tier2);

        $tier3 = null;
        if ($sellToPlumber) {
            $tier3 = $distributions->createDistribution($invoice, $retail, $plumber, 3, [
                ['invoice_item_id' => $item->id, 'quantity' => $retailQty],
            ], $tier2->id);
            $distributions->confirmDistribution($tier3);
        }

        $tier2Invoice = Invoice::query()
            ->where('source_distribution_id', $tier2->id)
            ->firstOrFail();

        return [
            'admin' => $admin,
            'warehouse' => $warehouse,
            'wholesale' => $wholesale,
            'retail' => $retail,
            'plumber' => $plumber,
            'item' => $item,
            'tier1' => $tier1->fresh('items'),
            'tier2' => $tier2->fresh('items'),
            'tier3' => $tier3?->fresh('items'),
            'tier2Invoice' => $tier2Invoice->fresh('sourceDistribution.items'),
        ];
    }
}
