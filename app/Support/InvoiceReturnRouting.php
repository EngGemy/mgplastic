<?php

namespace App\Support;

use App\Models\InvoiceReturn;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class InvoiceReturnRouting
{
    public static function centralWarehouse(): ?User
    {
        return User::query()
            ->where('role', 'wholesale_distributor')
            ->where('is_central_warehouse', true)
            ->orderBy('id')
            ->first();
    }

    public static function isFactoryUser(?User $user): bool
    {
        return $user !== null && in_array($user->role, ['super_admin', 'admin'], true);
    }

    /**
     * Wholesale purchase returns belong to مخزن الدعوة, even when the
     * original factory invoice was stamped with the factory admin as seller.
     */
    public static function recipientForSeller(?User $seller): ?User
    {
        if (static::isFactoryUser($seller)) {
            return static::centralWarehouse() ?? $seller;
        }

        return $seller;
    }

    public static function displayRecipient(?InvoiceReturn $return): ?User
    {
        if (! $return) {
            return null;
        }

        $return->loadMissing('toUser');

        return static::recipientForSeller($return->toUser) ?? $return->toUser;
    }

    public static function isWarehouseSupplyReturn(InvoiceReturn $return): bool
    {
        if ((int) $return->tier === 1) {
            return true;
        }

        $return->loadMissing('toUser');
        $to = $return->toUser;

        return (bool) $to?->isCentralWarehouse() || static::isFactoryUser($to);
    }

    public static function constrainWarehouseInbox(Builder $query, int $warehouseId): Builder
    {
        return $query->where(function (Builder $q) use ($warehouseId) {
            $q->where('to_user_id', $warehouseId)
                ->orWhere(function (Builder $legacy) {
                    $legacy->where('tier', 1)
                        ->whereHas('toUser', fn (Builder $u) => $u->whereIn('role', ['super_admin', 'admin']));
                });
        });
    }

    public static function constrainWarehouseNeedsAction(Builder $query, int $warehouseId): Builder
    {
        return static::constrainWarehouseInbox($query, $warehouseId)
            ->where('status', InvoiceReturnStatus::PENDING);
    }

    public static function reassignFactoryRecipientsToWarehouse(): int
    {
        $warehouse = static::centralWarehouse();
        if (! $warehouse) {
            return 0;
        }

        $adminIds = User::query()
            ->whereIn('role', ['super_admin', 'admin'])
            ->pluck('id');

        if ($adminIds->isEmpty()) {
            return 0;
        }

        return InvoiceReturn::query()
            ->whereIn('to_user_id', $adminIds)
            ->update(['to_user_id' => $warehouse->id]);
    }
}
