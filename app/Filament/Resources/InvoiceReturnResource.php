<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\AdminOnlyResource;
use App\Filament\Concerns\ConfiguresInvoiceReturnDesk;
use App\Filament\Resources\InvoiceReturnResource\Pages;
use App\Models\InvoiceReturn;
use App\Support\InvoiceReturnRouting;
use App\Support\InvoiceReturnStatus;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Builder;

class InvoiceReturnResource extends Resource
{
    use AdminOnlyResource;
    use ConfiguresInvoiceReturnDesk;

    protected static ?string $model = InvoiceReturn::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-uturn-left';

    protected static ?string $navigationLabel = 'المرتجعات';

    protected static ?string $slug = 'returns';

    protected static ?int $navigationSort = 22;

    public static function getNavigationGroup(): ?string
    {
        return 'التشغيل اليومي';
    }

    public static function getModelLabel(): string
    {
        return 'مرتجع';
    }

    public static function getPluralModelLabel(): string
    {
        return 'المرتجعات';
    }

    public static function getNavigationBadge(): ?string
    {
        if (! static::canViewAny()) {
            return null;
        }

        $count = (int) \Illuminate\Support\Facades\Cache::store('array')->remember(
            'nav_badge:admin_returns_pending',
            60,
            fn () => InvoiceReturn::query()->where('status', InvoiceReturnStatus::PENDING)->count()
        );

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'مرتجعات بانتظار قرار مخزن الدعوة';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(static::returnDeskEagerLoads());
    }

    /**
     * @return array{needs_action:int, network_pending:int, approved:int, rejected:int, total:int}
     */
    public static function inboxStats(): array
    {
        $base = static::getEloquentQuery();
        $warehouseId = (int) (InvoiceReturnRouting::centralWarehouse()?->id ?? 0);

        return [
            'needs_action' => $warehouseId > 0
                ? InvoiceReturnRouting::constrainWarehouseNeedsAction(clone $base, $warehouseId)->count()
                : (clone $base)->where('status', InvoiceReturnStatus::PENDING)->count(),
            'network_pending' => (clone $base)
                ->where('status', InvoiceReturnStatus::PENDING)
                ->when($warehouseId > 0, fn (Builder $q) => $q->where('to_user_id', '!=', $warehouseId)->where('tier', '!=', 1))
                ->count(),
            'approved' => (clone $base)->whereIn('status', InvoiceReturnStatus::settled())->count(),
            'rejected' => (clone $base)->where('status', InvoiceReturnStatus::REJECTED)->count(),
            'total' => (clone $base)->count(),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInvoiceReturns::route('/'),
            'view' => Pages\ViewInvoiceReturn::route('/{record}'),
        ];
    }
}
