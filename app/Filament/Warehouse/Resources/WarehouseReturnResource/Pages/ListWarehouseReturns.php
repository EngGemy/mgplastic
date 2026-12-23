<?php

namespace App\Filament\Warehouse\Resources\WarehouseReturnResource\Pages;

use App\Filament\Warehouse\Resources\WarehouseReturnResource;
use App\Filament\Warehouse\Widgets\WarehouseReturnsHeaderWidget;
use App\Support\InvoiceReturnRouting;
use App\Support\InvoiceReturnStatus;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListWarehouseReturns extends ListRecords
{
    protected static string $resource = WarehouseReturnResource::class;

    protected ?int $needsActionCount = null;

    public function getTitle(): string
    {
        return 'المرتجعات';
    }

    public function getSubheading(): ?string
    {
        $count = $this->needsActionCount();

        return $count > 0
            ? "لديك {$count} مرتجع بانتظار موافقتك — افتح «تحتاج قرارك» ثم اضغط موافقة."
            : 'مرتجعات المخزن والشبكة — لا توجد طلبات بانتظار قرارك حالياً.';
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return $this->needsActionCount() > 0 ? 'needs_action' : 'all';
    }

    protected function getHeaderWidgets(): array
    {
        return [
            WarehouseReturnsHeaderWidget::class,
        ];
    }

    protected function needsActionCount(): int
    {
        return $this->needsActionCount ??= InvoiceReturnRouting::constrainWarehouseNeedsAction(
            WarehouseReturnResource::getEloquentQuery(),
            (int) auth()->id()
        )->count();
    }

    public function getTabs(): array
    {
        $userId = auth()->id();

        return [
            'all' => Tab::make('الكل')
                ->icon('heroicon-m-queue-list'),
            'needs_action' => Tab::make('تحتاج قرارك')
                ->icon('heroicon-m-bell-alert')
                ->modifyQueryUsing(fn (Builder $query) => InvoiceReturnRouting::constrainWarehouseNeedsAction($query, (int) $userId))
                ->badge(fn () => $this->needsActionCount() ?: null)
                ->badgeColor('warning'),
            'network_pending' => Tab::make('معلّقة في الشبكة')
                ->icon('heroicon-m-clock')
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->where('status', InvoiceReturnStatus::PENDING)
                    ->where('tier', '!=', 1)
                    ->where('to_user_id', '!=', $userId)),
            'mine_incoming' => Tab::make('واردة للمخزن')
                ->icon('heroicon-m-arrow-down-tray')
                ->modifyQueryUsing(fn (Builder $query) => InvoiceReturnRouting::constrainWarehouseInbox($query, (int) $userId)),
            'approved' => Tab::make('مقبولة')
                ->icon('heroicon-m-check-badge')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', InvoiceReturnStatus::settled())),
            'rejected' => Tab::make('مرفوضة')
                ->icon('heroicon-m-x-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', InvoiceReturnStatus::REJECTED)),
        ];
    }
}
