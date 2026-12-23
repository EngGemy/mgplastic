<?php

namespace App\Filament\Resources\InvoiceReturnResource\Pages;

use App\Filament\Resources\InvoiceReturnResource;
use App\Filament\Widgets\AdminReturnsHeaderWidget;
use App\Support\InvoiceReturnRouting;
use App\Support\InvoiceReturnStatus;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListInvoiceReturns extends ListRecords
{
    protected static string $resource = InvoiceReturnResource::class;

    protected ?int $needsActionCount = null;

    public function getTitle(): string
    {
        return 'المرتجعات';
    }

    public function getSubheading(): ?string
    {
        $count = $this->needsActionCount();

        return $count > 0
            ? "هناك {$count} مرتجع توريد بانتظار قرار مخزن الدعوة."
            : 'متابعة مرتجعات الشبكة — المستلم التشغيلي هو مخزن الدعوة.';
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return $this->needsActionCount() > 0 ? 'needs_action' : 'all';
    }

    protected function getHeaderWidgets(): array
    {
        return [
            AdminReturnsHeaderWidget::class,
        ];
    }

    protected function needsActionCount(): int
    {
        $warehouseId = (int) (InvoiceReturnRouting::centralWarehouse()?->id ?? 0);

        return $this->needsActionCount ??= $warehouseId > 0
            ? InvoiceReturnRouting::constrainWarehouseNeedsAction(
                InvoiceReturnResource::getEloquentQuery(),
                $warehouseId
            )->count()
            : InvoiceReturnResource::getEloquentQuery()
                ->where('status', InvoiceReturnStatus::PENDING)
                ->count();
    }

    public function getTabs(): array
    {
        $warehouseId = (int) (InvoiceReturnRouting::centralWarehouse()?->id ?? 0);

        return [
            'all' => Tab::make('الكل')
                ->icon('heroicon-m-queue-list'),
            'needs_action' => Tab::make('بانتظار مخزن الدعوة')
                ->icon('heroicon-m-bell-alert')
                ->modifyQueryUsing(function (Builder $query) use ($warehouseId) {
                    if ($warehouseId > 0) {
                        InvoiceReturnRouting::constrainWarehouseNeedsAction($query, $warehouseId);

                        return;
                    }

                    $query->where('status', InvoiceReturnStatus::PENDING);
                })
                ->badge(fn () => $this->needsActionCount() ?: null)
                ->badgeColor('warning'),
            'network_pending' => Tab::make('معلّقة في الشبكة')
                ->icon('heroicon-m-clock')
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->where('status', InvoiceReturnStatus::PENDING)
                    ->where('tier', '!=', 1)),
            'approved' => Tab::make('مقبولة')
                ->icon('heroicon-m-check-badge')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', InvoiceReturnStatus::settled())),
            'rejected' => Tab::make('مرفوضة')
                ->icon('heroicon-m-x-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', InvoiceReturnStatus::REJECTED)),
        ];
    }
}
