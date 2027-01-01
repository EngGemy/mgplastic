<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * One-shot production launch reset:
 * keep users, merchants, catalog, and settings;
 * zero wallets/points and clear buy/sell history so dashboards start at 0.
 */
class ProductionLaunchResetService
{
    /** @var list<string> */
    private const ACTIVITY_TABLES = [
        'warranty_claims',
        'warranty_items',
        'warranties',
        'invoice_return_items',
        'invoice_returns',
        'invoice_distribution_items',
        'invoice_distributions',
        'order_items',
        'orders',
        'invoice_items',
        'invoices',
        'withdrawal_requests',
        'wallet_transactions',
        'points_ledger',
        'plumber_score_events',
        'user_badges',
        'plumber_scores',
        'plumber_streaks',
        'ocr_image_lines',
        'ocr_images',
        'ocr_batches',
        'ocr_usage',
        'notification_logs',
        'notifications_inbox',
        'notifications',
        'reminder_logs',
        'security_audit_logs',
    ];

    public function __construct(
        private readonly NetworkInventoryService $inventory,
    ) {}

    /**
     * @return array<string, int>
     */
    public function reset(): array
    {
        $counts = [];

        Schema::disableForeignKeyConstraints();

        try {
            DB::transaction(function () use (&$counts): void {
                $this->detachInvoiceSelfReferences();

                foreach (self::ACTIVITY_TABLES as $table) {
                    $counts[$table] = $this->deleteAll($table);
                }

                $counts['wallet_accounts_zeroed'] = $this->zeroWallets();
                $counts['wallet_accounts_created'] = $this->ensureWalletsExist();
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $this->bustStockCaches();

        Log::info('Production launch reset completed', $counts);

        return $counts;
    }

    private function detachInvoiceSelfReferences(): void
    {
        if (Schema::hasTable('invoice_distributions') && Schema::hasColumn('invoice_distributions', 'parent_distribution_id')) {
            DB::table('invoice_distributions')->update(['parent_distribution_id' => null]);
        }

        if (Schema::hasTable('invoices')) {
            $updates = [];
            if (Schema::hasColumn('invoices', 'parent_invoice_id')) {
                $updates['parent_invoice_id'] = null;
            }
            if (Schema::hasColumn('invoices', 'source_distribution_id')) {
                $updates['source_distribution_id'] = null;
            }
            if ($updates !== []) {
                DB::table('invoices')->update($updates);
            }
        }

        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'delivered_invoice_id')) {
            DB::table('orders')->update(['delivered_invoice_id' => null]);
        }
    }

    private function deleteAll(string $table): int
    {
        if (! Schema::hasTable($table)) {
            return 0;
        }

        return DB::table($table)->delete();
    }

    private function zeroWallets(): int
    {
        if (! Schema::hasTable('wallet_accounts')) {
            return 0;
        }

        return DB::table('wallet_accounts')->update([
            'balance_cents' => 0,
            'balance_points' => 0,
            'updated_at' => now(),
        ]);
    }

    private function ensureWalletsExist(): int
    {
        if (! Schema::hasTable('wallet_accounts') || ! Schema::hasTable('users')) {
            return 0;
        }

        $existingOwnerIds = DB::table('wallet_accounts')->pluck('owner_id')->all();
        $missingQuery = DB::table('users')->select('id');

        if ($existingOwnerIds !== []) {
            $missingQuery->whereNotIn('id', $existingOwnerIds);
        }

        $now = now();
        $rows = [];

        foreach ($missingQuery->pluck('id') as $ownerId) {
            $rows[] = [
                'owner_id' => $ownerId,
                'currency' => 'LYD',
                'balance_cents' => 0,
                'balance_points' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('wallet_accounts')->insert($chunk);
        }

        return count($rows);
    }

    private function bustStockCaches(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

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
