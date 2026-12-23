<?php

namespace App\Filament\Warehouse\Resources;

use App\Filament\Concerns\ConfiguresInvoiceReturnDesk;
use App\Filament\Warehouse\Resources\WarehouseReturnResource\Pages;
use App\Models\InvoiceReturn;
use App\Support\InvoiceReturnRouting;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Builder;

class WarehouseReturnResource extends Resource
{
    use ConfiguresInvoiceReturnDesk;

    protected static ?string $model = InvoiceReturn::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-uturn-left';

    protected static ?string $navigationLabel = 'المرتجعات';

    protected static ?string $slug = 'returns';

    protected static ?int $navigationSort = 25;

    public static function getNavigationGroup(): ?string
    {
        return 'المخزون والنقاط';
    }

    public static function getModelLabel(): string
    {
        return 'مرتجع';
    }

    public static function getPluralModelLabel(): string
    {
        return 'المرتجعات';
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isCentralWarehouse();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();
        if (! $user?->isCentralWarehouse()) {
            return null;
        }

        $count = (int) \Illuminate\Support\Facades\Cache::store('array')->remember(
            'nav_badge:returns_pending:'.$user->id,
            60,
            fn () => InvoiceReturnRouting::constrainWarehouseNeedsAction(
                InvoiceReturn::query(),
                (int) $user->id
            )->count()
        );

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'مرتجعات واردة للمخزن بانتظار قرارك';
    }

    public static function getEloquentQuery(): Builder
    {
        $userId = auth()->id();

        // Own returns + returns on the wider wholesale network (for oversight).
        return parent::getEloquentQuery()
            ->where(function (Builder $q) use ($userId) {
                $q->where('from_user_id', $userId)
                    ->orWhere('to_user_id', $userId)
                    ->orWhere(function (Builder $legacy) {
                        $legacy->where('tier', 1)
                            ->whereHas('toUser', fn (Builder $u) => $u->whereIn('role', ['super_admin', 'admin']));
                    })
                    ->orWhereHas('toUser', fn (Builder $u) => $u->where('role', 'wholesale_distributor'))
                    ->orWhereHas('fromUser', fn (Builder $u) => $u->where('role', 'wholesale_distributor'));
            })
            ->with(static::returnDeskEagerLoads());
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

    public static function canViewAny(): bool
    {
        return static::canAccess();
    }

    public static function canView($record): bool
    {
        return static::canAccess();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWarehouseReturns::route('/'),
            'view' => Pages\ViewWarehouseReturn::route('/{record}'),
        ];
    }
}
