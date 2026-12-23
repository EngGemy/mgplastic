<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\InvoiceReturnResource\Pages\ListInvoiceReturns;
use App\Filament\Resources\InvoiceReturnResource\Pages\ViewInvoiceReturn;
use App\Models\Invoice;
use App\Models\InvoiceDistribution;
use App\Models\InvoiceDistributionItem;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\User;
use App\Services\InvoiceReturnService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminReturnPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_factory_panel_lists_returns_with_warehouse_as_recipient(): void
    {
        [$admin, $return] = $this->seedFactoryPurchaseReturn();

        $this->actingAsAdmin($admin);

        $this->get('/admin/returns')->assertOk();

        Livewire::test(ListInvoiceReturns::class)
            ->assertSuccessful()
            ->assertSee('مكتب مرتجعات المصنع')
            ->assertSee($return->return_number)
            ->assertSee('مخزن الدعوة');
    }

    public function test_factory_can_open_return_details(): void
    {
        [$admin, $return] = $this->seedFactoryPurchaseReturn();

        $this->actingAsAdmin($admin);

        Livewire::test(ViewInvoiceReturn::class, ['record' => $return->getRouteKey()])
            ->assertSuccessful()
            ->assertSee($return->return_number)
            ->assertSee('مخزن الدعوة');
    }

    protected function actingAsAdmin(User $admin): void
    {
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    /** @return array{0:User,1:\App\Models\InvoiceReturn} */
    protected function seedFactoryPurchaseReturn(): array
    {
        $admin = User::factory()->create([
            'role' => 'super_admin',
            'is_active' => true,
            'is_approved' => true,
            'name' => 'مدير المصنع',
        ]);
        User::factory()->create([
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
            'quantity' => 8,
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
            'quantity' => 5,
            'points_value' => 0,
            'returned_quantity' => 0,
        ]);

        $return = app(InvoiceReturnService::class)->returnDistribution(
            $distribution->fresh(['items.invoiceItem.product', 'invoice', 'fromUser', 'toUser']),
            [['invoice_item_id' => $invoiceItem->id, 'quantity' => 1]],
            $wholesale,
        );

        return [$admin, $return->fresh(['fromUser', 'toUser', 'invoice', 'items'])];
    }
}
