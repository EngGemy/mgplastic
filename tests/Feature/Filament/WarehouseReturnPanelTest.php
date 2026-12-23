<?php

namespace Tests\Feature\Filament;

use App\Filament\Warehouse\Resources\WarehouseReturnResource;
use App\Filament\Warehouse\Resources\WarehouseReturnResource\Pages\ListWarehouseReturns;
use App\Filament\Warehouse\Resources\WarehouseReturnResource\Pages\ViewWarehouseReturn;
use App\Models\Invoice;
use App\Models\InvoiceDistribution;
use App\Models\InvoiceDistributionItem;
use App\Models\InvoiceItem;
use App\Models\InvoiceReturn;
use App\Models\Product;
use App\Models\User;
use App\Services\InvoiceReturnService;
use App\Support\InvoiceReturnStatus;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WarehouseReturnPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_warehouse_returns_list_shows_branded_header_and_approve_button(): void
    {
        [$warehouse, $return] = $this->seedPendingWarehouseReturn();

        $this->actingAsWarehouse($warehouse);

        Livewire::test(ListWarehouseReturns::class)
            ->assertSuccessful()
            ->assertSee('مكتب مرتجعات مخزن الدعوة')
            ->assertSee('تحتاج موافقتك')
            ->assertSee($return->return_number)
            ->assertSee('موافقة')
            ->assertTableActionVisible('approve', $return)
            ->assertTableActionVisible('reject', $return);
    }

    public function test_warehouse_can_approve_incoming_return_from_table(): void
    {
        [$warehouse, $return] = $this->seedPendingWarehouseReturn();

        $this->actingAsWarehouse($warehouse);

        Livewire::test(ListWarehouseReturns::class)
            ->callTableAction('approve', $return, data: [
                'note' => 'تم فحص البضاعة',
            ])
            ->assertHasNoTableActionErrors();

        $return->refresh();

        $this->assertSame(InvoiceReturnStatus::APPROVED, InvoiceReturnStatus::normalize($return->status));
        $this->assertSame($warehouse->id, (int) $return->decided_by);
        $this->assertNotNull($return->decided_at);
    }

    public function test_warehouse_view_page_shows_logo_hero_and_decision_actions(): void
    {
        [$warehouse, $return] = $this->seedPendingWarehouseReturn();

        $this->actingAsWarehouse($warehouse);

        Livewire::test(ViewWarehouseReturn::class, ['record' => $return->getRouteKey()])
            ->assertSuccessful()
            ->assertSee($return->return_number)
            ->assertSee('مرتجع بضاعة ونقاط')
            ->assertActionVisible('approve')
            ->assertActionVisible('reject');
    }

    public function test_factory_purchase_return_is_received_by_invitation_warehouse(): void
    {
        $warehouse = $this->makeWarehouse();
        $admin = User::factory()->create([
            'role' => 'super_admin',
            'is_active' => true,
            'is_approved' => true,
            'name' => 'مدير المصنع',
        ]);
        $wholesale = User::factory()->create([
            'role' => 'wholesale_distributor',
            'is_approved' => true,
            'is_active' => true,
            'brand_name' => 'محل مفتاح جملة',
        ]);
        $product = Product::factory()->create(['points_per_unit' => 0]);

        $invoice = Invoice::factory()->create([
            'status' => 'approved',
            'invoice_type' => 'wholesale_pos',
            'invoice_flow' => 'incoming',
            'wholesale_distributor_id' => $wholesale->id,
        ]);
        $invoiceItem = InvoiceItem::factory()->create([
            'invoice_id' => $invoice->id,
            'product_id' => $product->id,
            'quantity' => 10,
            'points_per_unit' => 0,
            'total_points' => 0,
        ]);
        $distribution = InvoiceDistribution::query()->create([
            'invoice_id' => $invoice->id,
            'from_user_id' => $admin->id,
            'to_user_id' => $wholesale->id,
            'tier' => 1,
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);
        InvoiceDistributionItem::query()->create([
            'distribution_id' => $distribution->id,
            'invoice_item_id' => $invoiceItem->id,
            'quantity' => 6,
            'points_value' => 0,
            'returned_quantity' => 0,
        ]);

        $return = app(InvoiceReturnService::class)->returnDistribution(
            $distribution->fresh(['items.invoiceItem.product', 'invoice', 'fromUser', 'toUser']),
            [['invoice_item_id' => $invoiceItem->id, 'quantity' => 2]],
            $wholesale,
        );

        $this->assertSame($warehouse->id, (int) $return->to_user_id);
        $this->assertNotSame($admin->id, (int) $return->to_user_id);

        $this->actingAsWarehouse($warehouse);

        $this->assertTrue(WarehouseReturnResource::canDecide($return->fresh(['toUser'])));

        Livewire::test(ListWarehouseReturns::class)
            ->assertSuccessful()
            ->assertSee($return->return_number)
            ->assertSee('مخزن الدعوة')
            ->assertDontSee('مدير المصنع')
            ->assertTableActionVisible('approve', $return);
    }

    public function test_warehouse_cannot_approve_network_return_it_does_not_own(): void
    {
        $warehouse = $this->makeWarehouse();
        [$wholesale, $retail, $invoice, $invoiceItem] = $this->seedTier2();

        $return = app(InvoiceReturnService::class)->returnOutgoingInvoice($invoice, [
            ['invoice_item_id' => $invoiceItem->id, 'quantity' => 1],
        ], $retail);

        $this->actingAsWarehouse($warehouse);

        $this->assertFalse(WarehouseReturnResource::canDecide($return));

        Livewire::test(ListWarehouseReturns::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$return])
            ->assertTableActionHidden('approve', $return)
            ->assertTableActionHidden('reject', $return);
    }

    protected function actingAsWarehouse(User $warehouse): void
    {
        $this->actingAs($warehouse);
        Filament::setCurrentPanel(Filament::getPanel('warehouse'));
    }

    protected function makeWarehouse(): User
    {
        return User::factory()->create([
            'role' => 'wholesale_distributor',
            'is_central_warehouse' => true,
            'is_approved' => true,
            'is_active' => true,
            'brand_name' => 'مخزن الدعوة',
        ]);
    }

    /** @return array{0:User,1:InvoiceReturn} */
    protected function seedPendingWarehouseReturn(): array
    {
        $warehouse = $this->makeWarehouse();
        $wholesale = User::factory()->create([
            'role' => 'wholesale_distributor',
            'is_approved' => true,
            'is_active' => true,
            'brand_name' => 'جملة طرابلس',
        ]);
        $product = Product::factory()->create(['points_per_unit' => 0]);

        $invoice = Invoice::factory()->create([
            'status' => 'approved',
            'invoice_type' => 'wholesale_pos',
            'invoice_flow' => 'incoming',
            'wholesale_distributor_id' => $warehouse->id,
        ]);
        $invoiceItem = InvoiceItem::factory()->create([
            'invoice_id' => $invoice->id,
            'product_id' => $product->id,
            'quantity' => 10,
            'points_per_unit' => 0,
            'total_points' => 0,
        ]);

        $distribution = InvoiceDistribution::query()->create([
            'invoice_id' => $invoice->id,
            'from_user_id' => $warehouse->id,
            'to_user_id' => $wholesale->id,
            'tier' => 1,
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);
        InvoiceDistributionItem::query()->create([
            'distribution_id' => $distribution->id,
            'invoice_item_id' => $invoiceItem->id,
            'quantity' => 6,
            'points_value' => 0,
            'returned_quantity' => 0,
        ]);

        $return = app(InvoiceReturnService::class)->returnDistribution(
            $distribution->fresh(['items.invoiceItem.product', 'invoice', 'fromUser', 'toUser']),
            [['invoice_item_id' => $invoiceItem->id, 'quantity' => 2]],
            $wholesale,
            'مرتجع تجريبي',
        );

        return [$warehouse, $return->fresh(['fromUser', 'toUser', 'invoice', 'items'])];
    }

    /** @return array{0:User,1:User,2:Invoice,3:InvoiceItem} */
    protected function seedTier2(): array
    {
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
        $product = Product::factory()->create(['points_per_unit' => 2]);

        $sourceInvoice = Invoice::factory()->create([
            'status' => 'approved',
            'invoice_type' => 'wholesale_pos',
            'invoice_flow' => 'incoming',
            'wholesale_distributor_id' => $wholesale->id,
        ]);
        $sourceItem = InvoiceItem::factory()->create([
            'invoice_id' => $sourceInvoice->id,
            'product_id' => $product->id,
            'quantity' => 20,
            'points_per_unit' => 2,
            'total_points' => 40,
        ]);

        $distribution = InvoiceDistribution::query()->create([
            'invoice_id' => $sourceInvoice->id,
            'from_user_id' => $wholesale->id,
            'to_user_id' => $retail->id,
            'tier' => 2,
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);
        InvoiceDistributionItem::query()->create([
            'distribution_id' => $distribution->id,
            'invoice_item_id' => $sourceItem->id,
            'quantity' => 5,
            'points_value' => 10,
            'returned_quantity' => 0,
        ]);

        $outgoing = Invoice::factory()->create([
            'status' => 'approved',
            'invoice_type' => 'wholesale_pos',
            'invoice_flow' => 'outgoing',
            'wholesale_distributor_id' => $wholesale->id,
            'source_distribution_id' => $distribution->id,
            'points_awarded' => 10,
        ]);

        return [$wholesale, $retail, $outgoing->fresh('sourceDistribution.items'), $sourceItem];
    }
}
