<?php

namespace App\Services;

use App\Models\PlumberWorkPhoto;
use App\Models\StoreMedia;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class UserPurgeService
{
    public function __construct(
        private readonly NetworkInventoryService $inventory,
    ) {}

    /**
     * Permanently delete selected users and every related record:
     * wallets, points, purchases, sales, orders, stores, tokens, media.
     *
     * @param  iterable<int, User|int>  $users
     * @return array{deleted:int, skipped:int}
     */
    public function purge(iterable $users, ?User $actor = null): array
    {
        $actor ??= auth()->user();
        $ids = [];
        $skipped = 0;

        foreach ($users as $user) {
            $model = $user instanceof User
                ? $user
                : User::query()->find((int) $user);

            if (! $model || ! $this->canPurge($model, $actor)) {
                $skipped++;

                continue;
            }

            $ids[] = (int) $model->id;
        }

        $ids = array_values(array_unique($ids));

        if ($ids === []) {
            return ['deleted' => 0, 'skipped' => $skipped];
        }

        Schema::disableForeignKeyConstraints();

        try {
            DB::transaction(function () use ($ids): void {
                $this->purgeRelatedData($ids);

                foreach (User::query()->whereIn('id', $ids)->get() as $user) {
                    $user->delete();
                }
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $this->bustStockCaches();

        return ['deleted' => count($ids), 'skipped' => $skipped];
    }

    public function canPurge(User $user, ?User $actor = null): bool
    {
        $actor ??= auth()->user();

        if (! $actor?->isSuperAdmin()) {
            return false;
        }

        if ((int) $user->id === (int) $actor->id) {
            return false;
        }

        return $user->role !== 'super_admin';
    }

    /**
     * @param  list<int>  $userIds
     */
    private function purgeRelatedData(array $userIds): void
    {
        $invoiceIds = $this->invoiceIdsForUsers($userIds);
        $distributionIds = $this->distributionIdsForUsers($userIds, $invoiceIds);
        $orderIds = $this->orderIdsForUsers($userIds);
        $walletIds = $this->idsWhereIn('wallet_accounts', 'owner_id', $userIds);
        $storeIds = $this->idsWhereIn('plumber_stores', 'vendor_id', $userIds);
        $returnIds = $this->returnIds($userIds, $invoiceIds, $distributionIds);
        $warrantyIds = $this->warrantyIds($userIds, $distributionIds);

        $this->deleteWhereIn('warranty_claims', 'warranty_id', $warrantyIds);
        $this->deleteWhereIn('warranty_items', 'warranty_id', $warrantyIds);
        $this->deleteWhereIn('warranty_items', 'distribution_id', $distributionIds);
        $this->deleteWhereIn('warranties', 'id', $warrantyIds);

        $this->deleteWhereIn('invoice_return_items', 'invoice_return_id', $returnIds);
        $this->deleteWhereIn('invoice_returns', 'id', $returnIds);

        $this->deleteWhereIn('invoice_distribution_items', 'distribution_id', $distributionIds);
        $this->nullColumnWhereIn('invoice_distributions', 'parent_distribution_id', $distributionIds);
        $this->deleteWhereIn('invoice_distributions', 'id', $distributionIds);

        $this->deleteWhereIn('order_items', 'order_id', $orderIds);
        $this->deleteWhereIn('orders', 'id', $orderIds);

        $this->nullColumnWhereIn('invoices', 'parent_invoice_id', $invoiceIds);
        $this->nullColumnWhereIn('invoices', 'source_distribution_id', $distributionIds);
        $this->deleteWhereIn('invoice_items', 'invoice_id', $invoiceIds);
        $this->deleteWhereIn('invoices', 'id', $invoiceIds);

        $this->deleteWhereIn('withdrawal_requests', 'plumber_id', $userIds);
        $this->deleteWhereIn('withdrawal_requests', 'wallet_account_id', $walletIds);
        $this->deleteWhereIn('wallet_transactions', 'wallet_account_id', $walletIds);
        $this->deleteWhereIn('wallet_accounts', 'id', $walletIds);
        $this->deleteWhereIn('points_ledger', 'plumber_id', $userIds);

        $this->deleteWhereIn('plumber_score_events', 'user_id', $userIds);
        $this->deleteWhereIn('plumber_scores', 'user_id', $userIds);
        $this->deleteWhereIn('user_badges', 'user_id', $userIds);
        $this->deleteWhereIn('plumber_streaks', 'user_id', $userIds);
        $this->deleteWhereIn('reminder_logs', 'user_id', $userIds);
        $this->deleteWhereIn('reminder_preferences', 'user_id', $userIds);

        $this->purgeOcr($userIds);
        $this->purgeNotifications($userIds);
        $this->purgeAuth($userIds);
        $this->purgeStorePresence($userIds, $storeIds);
        $this->detachSharedRecords($userIds);
    }

    /**
     * @param  list<int>  $userIds
     * @return list<int>
     */
    private function invoiceIdsForUsers(array $userIds): array
    {
        if (! Schema::hasTable('invoices')) {
            return [];
        }

        $query = DB::table('invoices')->where(function ($inner) use ($userIds): void {
            $inner->whereIn('plumber_id', $userIds);

            if (Schema::hasColumn('invoices', 'wholesale_distributor_id')) {
                $inner->orWhereIn('wholesale_distributor_id', $userIds);
            }
            if (Schema::hasColumn('invoices', 'counterparty_user_id')) {
                $inner->orWhereIn('counterparty_user_id', $userIds);
            }
            if (Schema::hasColumn('invoices', 'issued_by')) {
                $inner->orWhereIn('issued_by', $userIds);
            }
        });

        return $query->pluck('id')->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    /**
     * @param  list<int>  $userIds
     * @param  list<int>  $invoiceIds
     * @return list<int>
     */
    private function distributionIdsForUsers(array $userIds, array $invoiceIds): array
    {
        if (! Schema::hasTable('invoice_distributions')) {
            return [];
        }

        $ids = DB::table('invoice_distributions')
            ->where(function ($inner) use ($userIds, $invoiceIds): void {
                $inner->whereIn('from_user_id', $userIds)
                    ->orWhereIn('to_user_id', $userIds);

                if ($invoiceIds !== []) {
                    $inner->orWhereIn('invoice_id', $invoiceIds);
                }
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return $this->expandDistributionDescendants($ids);
    }

    /**
     * @param  list<int>  $ids
     * @return list<int>
     */
    private function expandDistributionDescendants(array $ids): array
    {
        if ($ids === [] || ! Schema::hasColumn('invoice_distributions', 'parent_distribution_id')) {
            return array_values(array_unique($ids));
        }

        $known = array_values(array_unique($ids));

        while (true) {
            $children = DB::table('invoice_distributions')
                ->whereIn('parent_distribution_id', $known)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $new = array_values(array_diff($children, $known));
            if ($new === []) {
                break;
            }

            $known = array_values(array_unique(array_merge($known, $new)));
        }

        return $known;
    }

    /**
     * @param  list<int>  $userIds
     * @return list<int>
     */
    private function orderIdsForUsers(array $userIds): array
    {
        if (! Schema::hasTable('orders')) {
            return [];
        }

        return DB::table('orders')
            ->where(function ($inner) use ($userIds): void {
                $inner->whereIn('requester_id', $userIds)
                    ->orWhereIn('supplier_id', $userIds);
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @param  list<int>  $userIds
     * @param  list<int>  $invoiceIds
     * @param  list<int>  $distributionIds
     * @return list<int>
     */
    private function returnIds(array $userIds, array $invoiceIds, array $distributionIds): array
    {
        if (! Schema::hasTable('invoice_returns')) {
            return [];
        }

        return DB::table('invoice_returns')
            ->where(function ($inner) use ($userIds, $invoiceIds, $distributionIds): void {
                $inner->whereIn('from_user_id', $userIds)
                    ->orWhereIn('to_user_id', $userIds);

                if ($invoiceIds !== []) {
                    $inner->orWhereIn('invoice_id', $invoiceIds);
                }
                if ($distributionIds !== []) {
                    $inner->orWhereIn('distribution_id', $distributionIds);
                }
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @param  list<int>  $userIds
     * @param  list<int>  $distributionIds
     * @return list<int>
     */
    private function warrantyIds(array $userIds, array $distributionIds): array
    {
        if (! Schema::hasTable('warranties')) {
            return [];
        }

        $ids = DB::table('warranties')
            ->whereIn('plumber_id', $userIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($distributionIds !== [] && Schema::hasTable('warranty_items')) {
            $fromItems = DB::table('warranty_items')
                ->whereIn('distribution_id', $distributionIds)
                ->pluck('warranty_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $ids = array_values(array_unique(array_merge($ids, $fromItems)));
        }

        return $ids;
    }

    /**
     * @param  list<int>  $userIds
     */
    private function purgeOcr(array $userIds): void
    {
        if (! Schema::hasTable('ocr_batches')) {
            return;
        }

        $batchQuery = DB::table('ocr_batches')->whereIn('user_id', $userIds);
        if (Schema::hasColumn('ocr_batches', 'distributor_id')) {
            $batchQuery->orWhereIn('distributor_id', $userIds);
        }
        if (Schema::hasColumn('ocr_batches', 'supplier_user_id')) {
            $batchQuery->orWhereIn('supplier_user_id', $userIds);
        }

        $batchIds = $batchQuery->pluck('id')->map(fn ($id) => (int) $id)->all();
        $imageIds = $this->idsWhereIn('ocr_images', 'batch_id', $batchIds);

        $this->deleteWhereIn('ocr_image_lines', 'image_id', $imageIds);
        $this->deleteWhereIn('ocr_images', 'id', $imageIds);
        $this->deleteWhereIn('ocr_usage', 'batch_id', $batchIds);
        $this->deleteWhereIn('ocr_batches', 'id', $batchIds);
        $this->deleteWhereIn('ocr_usage', 'user_id', $userIds);
    }

    /**
     * @param  list<int>  $userIds
     */
    private function purgeNotifications(array $userIds): void
    {
        $morph = (new User)->getMorphClass();

        if (Schema::hasTable('notifications')) {
            DB::table('notifications')
                ->where('notifiable_type', $morph)
                ->whereIn('notifiable_id', $userIds)
                ->delete();
        }

        $inboxIds = $this->idsWhereIn('notifications_inbox', 'user_id', $userIds);
        $this->deleteWhereIn('notification_logs', 'notification_id', $inboxIds);
        $this->deleteWhereIn('notifications_inbox', 'id', $inboxIds);
        $this->deleteWhereIn('notification_preferences', 'user_id', $userIds);
    }

    /**
     * @param  list<int>  $userIds
     */
    private function purgeAuth(array $userIds): void
    {
        $morph = (new User)->getMorphClass();

        if (Schema::hasTable('personal_access_tokens')) {
            DB::table('personal_access_tokens')
                ->where('tokenable_type', $morph)
                ->whereIn('tokenable_id', $userIds)
                ->delete();
        }

        $this->deleteWhereIn('sessions', 'user_id', $userIds);
        $this->deleteWhereIn('biometric_devices', 'user_id', $userIds);
        $this->deleteWhereIn('push_tokens', 'user_id', $userIds);

        if (Schema::hasTable('password_reset_tokens') && Schema::hasTable('users')) {
            $emails = DB::table('users')
                ->whereIn('id', $userIds)
                ->whereNotNull('email')
                ->pluck('email')
                ->all();

            if ($emails !== []) {
                DB::table('password_reset_tokens')->whereIn('email', $emails)->delete();
            }
        }
    }

    /**
     * @param  list<int>  $userIds
     * @param  list<int>  $storeIds
     */
    private function purgeStorePresence(array $userIds, array $storeIds): void
    {
        $morph = (new User)->getMorphClass();

        if (Schema::hasTable('store_media')) {
            StoreMedia::query()
                ->where('owner_type', $morph)
                ->whereIn('owner_id', $userIds)
                ->get()
                ->each
                ->delete();
        }

        if (Schema::hasTable('social_links')) {
            DB::table('social_links')
                ->where('linkable_type', $morph)
                ->whereIn('linkable_id', $userIds)
                ->delete();
        }

        if (Schema::hasTable('plumber_work_photos')) {
            PlumberWorkPhoto::query()
                ->whereIn('plumber_id', $userIds)
                ->get()
                ->each
                ->delete();
        }

        $this->deleteWhereIn('plumber_store_images', 'plumber_store_id', $storeIds);
        $this->deleteWhereIn('plumber_store_translations', 'plumber_store_id', $storeIds);
        $this->nullColumnWhereIn('conversion_rules', 'vendor_store_id', $storeIds);
        $this->nullColumnWhereIn('point_rules', 'vendor_store_id', $storeIds);
        $this->deleteWhereIn('plumber_stores', 'id', $storeIds);

        $this->deleteWhereIn('user_favorite_stores', 'user_id', $userIds);
        $this->deleteWhereIn('user_favorite_stores', 'store_user_id', $userIds);
        $this->deleteWhereIn('wholesaler_retail_trader', 'wholesaler_id', $userIds);
        $this->deleteWhereIn('wholesaler_retail_trader', 'retail_trader_id', $userIds);
        $this->deleteWhereIn('retail_trader_plumber', 'retail_trader_id', $userIds);
        $this->deleteWhereIn('retail_trader_plumber', 'plumber_id', $userIds);
        $this->deleteWhereIn('wholesaler_join_requests', 'wholesaler_id', $userIds);
        $this->deleteWhereIn('wholesaler_join_requests', 'retail_trader_id', $userIds);

        foreach (User::query()->whereIn('id', $userIds)->get(['id', 'profile_photo', 'brand_logo']) as $user) {
            foreach ([$user->profile_photo, $user->brand_logo] as $path) {
                if (filled($path)) {
                    Storage::disk('public')->delete($path);
                }
            }
        }
    }

    /**
     * @param  list<int>  $userIds
     */
    private function detachSharedRecords(array $userIds): void
    {
        $this->nullColumnWhereIn('products', 'user_id', $userIds);
        $this->nullColumnWhereIn('users', 'parent_distributor_id', $userIds);
        $this->nullColumnWhereIn('invoices', 'reviewed_by', $userIds);
        $this->nullColumnWhereIn('invoices', 'issued_by', $userIds);
        $this->nullColumnWhereIn('wallet_transactions', 'created_by', $userIds);
        $this->nullColumnWhereIn('security_audit_logs', 'actor_id', $userIds);
    }

    /**
     * @param  list<int>  $ids
     * @return list<int>
     */
    private function idsWhereIn(string $table, string $column, array $ids): array
    {
        if ($ids === [] || ! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return [];
        }

        return DB::table($table)
            ->whereIn($column, $ids)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @param  list<int>  $ids
     */
    private function deleteWhereIn(string $table, string $column, array $ids): void
    {
        if ($ids === [] || ! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return;
        }

        DB::table($table)->whereIn($column, $ids)->delete();
    }

    /**
     * @param  list<int>  $ids
     */
    private function nullColumnWhereIn(string $table, string $column, array $ids): void
    {
        if ($ids === [] || ! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return;
        }

        DB::table($table)->whereIn($column, $ids)->update([$column => null]);
    }

    private function bustStockCaches(): void
    {
        User::query()
            ->where('role', 'wholesale_distributor')
            ->pluck('id')
            ->each(fn ($id) => $this->inventory->forgetWholesalerStockCache((int) $id));

        User::query()
            ->where('role', 'retail_trader')
            ->pluck('id')
            ->each(fn ($id) => $this->inventory->forgetRetailStockCache((int) $id));
    }
}
