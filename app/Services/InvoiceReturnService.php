<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceDistribution;
use App\Models\InvoiceDistributionItem;
use App\Models\InvoiceReturn;
use App\Models\InvoiceReturnItem;
use App\Models\User;
use App\Support\InvoiceReturnRouting;
use App\Support\InvoiceReturnStatus;
use Illuminate\Support\Facades\DB;

class InvoiceReturnService
{
    /**
     * Request a return (pending). Stock/points apply only after approve.
     *
     * @param  array<int, array{invoice_item_id:int, quantity:int}>  $lines
     */
    public function returnDistribution(
        InvoiceDistribution $distribution,
        array $lines,
        User $actor,
        ?string $note = null,
        ?Invoice $documentInvoice = null,
    ): InvoiceReturn {
        $distribution->loadMissing(['items.invoiceItem.product', 'invoice', 'fromUser', 'toUser']);

        if (! in_array($distribution->status, ['confirmed', 'points_awarded'], true)) {
            throw new \DomainException('لا يمكن عمل مرتجع إلا على توزيع مؤكّد أو تم صرف نقاطه');
        }

        if (! in_array((int) $distribution->tier, [1, 2, 3], true)) {
            throw new \DomainException('المرتجعات متاحة لتوزيعات المصنع→جملة أو الجملة→قطاعي أو القطاعي→سباك');
        }

        // Warehouse→wholesale: buyer (wholesale) may request return; upper party cannot invent one.
        $this->assertNotWarehouseToWholesaleSupply($distribution, $actor);
        $this->assertActorCanReturn($distribution, $actor);

        $prepared = $this->prepareLines($distribution, $lines);

        if ($prepared === []) {
            throw new \DomainException('أضف كمية مرتجعة واحدة على الأقل لصنف صحيح');
        }

        $totalPoints = (int) collect($prepared)->sum('points_value');
        $this->assertPointsCanBeReturned($distribution, $totalPoints);

        $documentInvoice ??= $this->resolveDocumentInvoice($distribution);

        return DB::transaction(function () use ($distribution, $prepared, $actor, $note, $documentInvoice, $totalPoints) {
            $totalQty = 0;

            foreach ($prepared as $row) {
                $distItem = InvoiceDistributionItem::query()
                    ->whereKey($row['distribution_item_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $returnable = $this->returnableQtyForItem($distribution, $distItem);

                if ($row['quantity'] > $returnable) {
                    $name = localized_name($distItem->invoiceItem?->product, 'name', 'منتج');
                    throw new \DomainException(
                        "كمية المرتجع ({$row['quantity']}) للمنتج «{$name}» تتجاوز المتاح للإرجاع ({$returnable})"
                    );
                }

                $totalQty += $row['quantity'];
            }

            $recipient = InvoiceReturnRouting::recipientForSeller($distribution->fromUser)
                ?? $distribution->fromUser;

            $return = InvoiceReturn::create([
                'return_number' => sprintf('RET-%s-%s', now()->format('YmdHis'), strtoupper(substr(uniqid(), -5))),
                'invoice_id' => $documentInvoice->id,
                'distribution_id' => $distribution->id,
                'from_user_id' => $distribution->to_user_id,
                'to_user_id' => $recipient?->id ?? $distribution->from_user_id,
                'tier' => $distribution->tier,
                'status' => InvoiceReturnStatus::PENDING,
                'total_quantity' => $totalQty,
                'total_points' => $totalPoints,
                'note' => $note,
                'created_by' => $actor->id,
                'confirmed_at' => null,
            ]);

            $return->update([
                'return_number' => sprintf('RET-%s-%06d', now()->format('Y'), $return->id),
            ]);

            foreach ($prepared as $row) {
                InvoiceReturnItem::create([
                    'invoice_return_id' => $return->id,
                    'invoice_item_id' => $row['invoice_item_id'],
                    'distribution_item_id' => $row['distribution_item_id'],
                    'product_id' => $row['product_id'],
                    'quantity' => $row['quantity'],
                    'points_value' => $row['points_value'],
                ]);
            }

            return $return->load(['items.product.translations', 'fromUser', 'toUser']);
        });
    }

    /** Approve pending return — applies stock + wallet side-effects. */
    public function approve(InvoiceReturn $return, User $actor, ?string $note = null): InvoiceReturn
    {
        $return->loadMissing(['items', 'distribution.items.invoiceItem.product', 'invoice']);

        if (! InvoiceReturnStatus::isPending($return->status)) {
            throw new \DomainException('لا يمكن قبول مرتجع إلا وهو بانتظار الموافقة');
        }

        $this->assertActorCanDecide($return, $actor);

        $distribution = $return->distribution;
        if (! $distribution) {
            throw new \DomainException('تعذّر العثور على توزيع المرتجع');
        }

        $distribution->loadMissing(['items.invoiceItem.product', 'fromUser', 'toUser']);
        $this->assertNotWarehouseToWholesaleSupply($distribution, $actor);

        $fresh = DB::transaction(function () use ($return, $actor, $note, $distribution) {
            $lockedReturn = InvoiceReturn::query()
                ->whereKey($return->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! InvoiceReturnStatus::isPending($lockedReturn->status)) {
                throw new \DomainException('لا يمكن قبول مرتجع إلا وهو بانتظار الموافقة');
            }

            $lockedReturn->loadMissing(['items', 'invoice']);

            $confirmedPoints = 0;

            foreach ($lockedReturn->items as $item) {
                $distItem = InvoiceDistributionItem::query()
                    ->whereKey($item->distribution_item_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $returnable = $this->returnableQtyForItem($distribution, $distItem, ignoreReturnId: (int) $lockedReturn->id);

                if ((int) $item->quantity > $returnable) {
                    $name = localized_name($distItem->invoiceItem?->product, 'name', 'منتج');
                    throw new \DomainException(
                        "كمية المرتجع ({$item->quantity}) للمنتج «{$name}» تتجاوز المتاح للإرجاع ({$returnable})"
                    );
                }

                $confirmedPoints += (int) $item->points_value;
            }

            // Settle wallets while the sale lots still include this qty.
            // Then mark stock returned so inventory points follow the goods up.
            $walletMoved = $this->settleApprovedReturnPoints($lockedReturn, $distribution, $confirmedPoints, $actor);

            foreach ($lockedReturn->items as $item) {
                $distItem = InvoiceDistributionItem::query()
                    ->whereKey($item->distribution_item_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $distItem->returned_quantity = (int) $distItem->returned_quantity + (int) $item->quantity;
                $distItem->save();
            }

            $this->recordDecision(
                $lockedReturn,
                $actor,
                InvoiceReturnStatus::APPROVED,
                $note,
                extraAudit: ['wallet_points_moved' => $walletMoved],
            );

            if ($lockedReturn->invoice) {
                $this->syncOutgoingInvoiceTotals($lockedReturn->invoice->fresh(['sourceDistribution.items', 'returns']));
            }

            $approved = $lockedReturn->fresh(['items.product.translations', 'fromUser', 'toUser', 'decidedBy']);
            if ((int) $approved->tier === 3 && $approved->from_user_id) {
                try {
                    \App\Jobs\Reputation\RecomputeScoreJob::dispatch((int) $approved->from_user_id, 'return_approved', (int) $approved->id);
                } catch (\Throwable) {
                }
            }

            return $approved;
        });

        // Stock math changed via returned_quantity — bust POS/catalog caches after commit.
        app(NetworkInventoryService::class)->bustCachesForDistribution($distribution);

        return $fresh;
    }

    /** Reject pending return — no stock/points changes. */
    public function reject(InvoiceReturn $return, User $actor, ?string $reason = null): InvoiceReturn
    {
        if (! InvoiceReturnStatus::isPending($return->status)) {
            throw new \DomainException('لا يمكن رفض مرتجع إلا وهو بانتظار الموافقة');
        }

        $this->assertActorCanDecide($return, $actor);

        $this->recordDecision($return, $actor, InvoiceReturnStatus::REJECTED, $reason);

        $fresh = $return->fresh(['items.product.translations', 'fromUser', 'toUser', 'decidedBy']);
        if ((int) $fresh->tier === 3 && $fresh->from_user_id) {
            try {
                \App\Jobs\Reputation\RecomputeScoreJob::dispatch((int) $fresh->from_user_id, 'return_rejected', (int) $fresh->id);
            } catch (\Throwable) {
            }
        }

        return $fresh;
    }

    /**
     * Approver must be the original seller (to_user) and must NOT be the requester.
     * Blocks: from_user (buyer), created_by (whoever submitted the request).
     * This closes the loophole where an upper party creates a return "on behalf"
     * of the buyer (becoming to_user) then rubber-stamps approve.
     */
    public function assertActorCanDecide(InvoiceReturn $return, User $actor): void
    {
        $actorId = (int) $actor->id;

        if ((int) $return->from_user_id === $actorId) {
            throw new \DomainException(
                'لا يمكن لمن طلب المرتجع أن يقبله أو يرفضه — الموافقة للبائع الأصلي فقط (مع تسجيل تدقيق)'
            );
        }

        if ((int) ($return->created_by ?? 0) === $actorId) {
            throw new \DomainException(
                'لا يمكن لمن أنشأ طلب المرتجع أن يقبله أو يرفضه — يلزم موافقة طرف مستقل (البائع الأصلي)'
            );
        }

        if ((int) $return->to_user_id === $actorId) {
            return;
        }

        if ($actor->isCentralWarehouse() && InvoiceReturnRouting::isWarehouseSupplyReturn($return)) {
            return;
        }

        if (in_array($actor->role, ['super_admin', 'admin'], true)) {
            // Admin override only if they did not create the request themselves.
            return;
        }

        throw new \DomainException(
            'قبول/رفض المرتجع متاح للبائع الأصلي فقط (محل القطاعي للسباك، أو محل الجملة للقطاعي) أو المشرف'
        );
    }

    public function actorCanDecide(InvoiceReturn $return, User $actor): bool
    {
        try {
            $this->assertActorCanDecide($return, $actor);

            return true;
        } catch (\DomainException) {
            return false;
        }
    }

    protected function recordDecision(InvoiceReturn $return, User $actor, string $status, ?string $note = null, array $extraAudit = []): void
    {
        $isAdminOverride = in_array($actor->role, ['super_admin', 'admin'], true)
            && (int) $return->to_user_id !== (int) $actor->id;

        $audit = [
            'decision' => $status,
            'actor_id' => $actor->id,
            'actor_role' => $actor->role,
            'actor_name' => $actor->brand_name ?: $actor->name,
            'is_admin_override' => $isAdminOverride,
            'to_user_id' => (int) $return->to_user_id,
            'from_user_id' => (int) $return->from_user_id,
            'created_by' => $return->created_by ? (int) $return->created_by : null,
            'note' => $note,
            'at' => now()->toIso8601String(),
            ...$extraAudit,
        ];

        $update = [
            'status' => $status,
            'decided_by' => $actor->id,
            'decided_at' => now(),
            'decision_audit' => $audit,
            'confirmed_at' => $status === InvoiceReturnStatus::APPROVED ? now() : $return->confirmed_at,
        ];

        if ($status === InvoiceReturnStatus::APPROVED && $note) {
            $update['note'] = $note;
        } elseif ($status === InvoiceReturnStatus::REJECTED && $note) {
            $update['note'] = trim(($return->note ? $return->note."\n" : '').'رفض: '.$note);
        }

        $return->update($update);

        app(SecurityAuditService::class)->record(
            action: 'invoice_return.'.$status,
            actor: $actor,
            subject: $return,
            meta: $audit,
        );
    }

    /**
     * @param  array<int, array{invoice_item_id:int, quantity:int}>  $lines
     */
    public function returnOutgoingInvoice(Invoice $invoice, array $lines, User $actor, ?string $note = null): InvoiceReturn
    {
        if (! $invoice->isWholesalePos() || $invoice->invoice_flow !== 'outgoing') {
            throw new \DomainException('مرتجع الجملة→قطاعي متاح على فواتير الصادر لنقاط البيع فقط');
        }

        $distribution = $invoice->sourceDistribution
            ?? InvoiceDistribution::query()->whereKey($invoice->source_distribution_id)->first();

        if (! $distribution) {
            throw new \DomainException('تعذّر العثور على توزيع الفاتورة المرتبط — تأكد أن الفاتورة صادرة ومؤكّدة');
        }

        if ((int) $distribution->tier !== 2) {
            throw new \DomainException('هذه الفاتورة ليست توزيع جملة→قطاعي');
        }

        return $this->returnDistribution($distribution, $lines, $actor, $note, $invoice);
    }

    /**
     * @param  array<int, array{invoice_item_id:int, quantity:int}>  $lines
     */
    public function returnPlumberDistribution(
        InvoiceDistribution $distribution,
        array $lines,
        User $actor,
        ?string $note = null,
    ): InvoiceReturn {
        if ((int) $distribution->tier !== 3) {
            throw new \DomainException('هذا المسار لمرتجع القطاعي→سباك فقط (tier 3)');
        }

        return $this->returnDistribution($distribution, $lines, $actor, $note);
    }

    /**
     * @return array<int, array{
     *   invoice_item_id:int,
     *   product_name:string,
     *   returnable:int,
     *   returnable_points:int,
     *   awarded_points:int,
     *   points_per_unit:null,
     *   sold:int,
     *   returned:int,
     *   has_points:bool
     * }>
     */
    public function returnableLines(InvoiceDistribution $distribution): array
    {
        $distribution->loadMissing(['items.invoiceItem.product.translations']);
        $policy = app(\App\Services\Points\CatalogPointsPolicy::class);

        $lines = [];

        foreach ($distribution->items as $distItem) {
            $returnable = $this->returnableQtyForItem($distribution, $distItem);

            if ($returnable <= 0) {
                continue;
            }

            $returnablePoints = $policy->clawbackForReturn($distItem, $returnable);
            $awarded = (int) $distItem->points_value;

            $lines[] = [
                'invoice_item_id' => (int) $distItem->invoice_item_id,
                'product_id' => $distItem->invoiceItem?->product_id ? (int) $distItem->invoiceItem->product_id : null,
                'product_name' => localized_name($distItem->invoiceItem?->product, 'name', 'منتج'),
                'sold' => (int) $distItem->quantity,
                'returned' => (int) ($distItem->returned_quantity ?? 0),
                'returnable' => $returnable,
                // Totals only for mobile — clawback is from awarded points_value, not catalog/invoice rate.
                'points_per_unit' => null,
                'returnable_points' => $returnablePoints,
                'awarded_points' => $awarded,
                'has_points' => $awarded > 0,
            ];
        }

        return $lines;
    }

    /**
     * @return array{
     *   sold_qty:int, returned_qty:int, net_qty:int,
     *   sold_points:int, returned_points:int, net_points:int,
     *   returns_count:int,
     *   can_return:bool,
     *   block_reason:?string
     * }
     */
    public function invoiceReturnSummary(Invoice $invoice): array
    {
        $invoice->loadMissing(['returns', 'sourceDistribution.items']);

        $settled = $invoice->returns->filter(
            fn (InvoiceReturn $r) => InvoiceReturnStatus::isSettled($r->status)
        );

        $returnedQty = (int) $settled->sum('total_quantity');
        $returnedPoints = (int) $settled->sum('total_points');
        $returnsCount = $settled->count();

        if ($invoice->isOutgoing() && $invoice->sourceDistribution) {
            $soldQty = (int) $invoice->sourceDistribution->items->sum('quantity');
            $soldPoints = (int) $invoice->sourceDistribution->items->sum('points_value');
        } else {
            $soldQty = (int) $invoice->items->sum('quantity');
            $soldPoints = (int) ($invoice->points_awarded ?: $invoice->items->sum('total_points'));
        }

        $netPoints = max(0, $soldPoints - $returnedPoints);
        $canReturn = true;
        $blockReason = null;
        $dist = $invoice->sourceDistribution;

        if ($dist && (int) $dist->tier === 3 && $netPoints > 0) {
            try {
                $this->assertPointsCanBeReturned($dist, $netPoints);
            } catch (\DomainException $e) {
                $canReturn = false;
                $blockReason = $e->getMessage();
            }
        }

        return [
            'sold_qty' => $soldQty,
            'returned_qty' => $returnedQty,
            'net_qty' => max(0, $soldQty - $returnedQty),
            'sold_points' => $soldPoints,
            'returned_points' => $returnedPoints,
            'net_points' => $netPoints,
            'returns_count' => $returnsCount,
            'can_return' => $canReturn,
            'block_reason' => $blockReason,
        ];
    }

    public function maxReturnablePoints(InvoiceDistribution $distribution): int
    {
        $distribution->loadMissing(['items']);
        $policy = app(\App\Services\Points\CatalogPointsPolicy::class);

        $sum = 0;
        foreach ($distribution->items as $distItem) {
            $returnable = $this->returnableQtyForItem($distribution, $distItem);
            // Reverse awarded sale points — never re-price at invoice/catalog rate.
            $sum += $policy->clawbackForReturn($distItem, $returnable);
        }

        return $sum;
    }

    /**
     * @return array{can_return:bool, block_reason:?string}
     */
    public function previewReturnGate(InvoiceDistribution $distribution, ?User $actor = null): array
    {
        try {
            if (! in_array($distribution->status, ['confirmed', 'points_awarded'], true)) {
                return [
                    'can_return' => false,
                    'block_reason' => 'لا يمكن عمل مرتجع إلا على توزيع مؤكّد أو تم صرف نقاطه',
                ];
            }

            $this->assertNotWarehouseToWholesaleSupply($distribution, $actor);

            if ($this->returnableLines($distribution) === []) {
                return [
                    'can_return' => false,
                    'block_reason' => 'لا توجد كميات متاحة للإرجاع على هذا التوزيع',
                ];
            }

            $this->assertPointsCanBeReturned($distribution, $this->maxReturnablePoints($distribution));

            if ($actor && ! $this->actorCanRequestReturn($distribution, $actor)) {
                return [
                    'can_return' => false,
                    'block_reason' => match ((int) $distribution->tier) {
                        3 => 'طلب المرتجع متاح للسباك فقط — الطرف الأعلى ينتظر الطلب ثم يقبله',
                        2 => 'طلب المرتجع متاح لتاجر القطاعي فقط — الطرف الأعلى ينتظر الطلب ثم يقبله',
                        default => 'طلب المرتجع متاح للمستلم (الطرف الأدنى) فقط',
                    },
                ];
            }

            return ['can_return' => true, 'block_reason' => null];
        } catch (\DomainException $e) {
            return ['can_return' => false, 'block_reason' => $e->getMessage()];
        }
    }

    /**
     * Warehouse→wholesale: only the buyer (wholesale / lower party) may open a return.
     * Upper party inventing a return is still blocked by assertActorCanReturn.
     * Factory and central warehouse are treated as one supply pool for the mobile apps.
     */
    protected function assertNotWarehouseToWholesaleSupply(InvoiceDistribution $distribution, ?User $actor = null): void
    {
        $distribution->loadMissing(['fromUser', 'toUser']);

        $from = $distribution->fromUser;
        $to = $distribution->toUser;

        if (! ($from?->isCentralWarehouse() && $to?->isWholesaleDistributor())) {
            return;
        }

        // Buyer-initiated returns are allowed (فواتيري → مرتجع للمخزن/المصنع).
        if ($actor && (int) $distribution->to_user_id === (int) $actor->id) {
            return;
        }

        if ($actor && (in_array($actor->role, ['super_admin', 'admin'], true) || $actor->isCentralWarehouse())) {
            return;
        }

        if ($actor === null) {
            // Gate without actor: keep preview open so buyer UIs can show can_return after actor check.
            return;
        }

        throw new \DomainException(
            'مرتجع توريد المخزن→الجملة يطلبه تاجر الجملة (المشتري) فقط من فواتيري'
        );
    }

    protected function resolveDocumentInvoice(InvoiceDistribution $distribution): Invoice
    {
        if (in_array((int) $distribution->tier, [2, 3], true)) {
            $outgoing = Invoice::query()
                ->where('source_distribution_id', $distribution->id)
                ->first();

            if ($outgoing) {
                return $outgoing;
            }
        }

        return $distribution->invoice ?? Invoice::query()->findOrFail($distribution->invoice_id);
    }

    protected function syncOutgoingInvoiceTotals(Invoice $invoice): void
    {
        if (! $invoice->isOutgoing()) {
            return;
        }

        $summary = $this->invoiceReturnSummary($invoice);

        $invoice->forceFill([
            'points_awarded' => $summary['net_points'],
        ])->save();
    }

    protected function returnableQtyForItem(
        InvoiceDistribution $distribution,
        InvoiceDistributionItem $distItem,
        ?int $ignoreReturnId = null,
    ): int {
        $returnable = (int) $distItem->quantity - (int) ($distItem->returned_quantity ?? 0);

        // Reserve quantities on pending returns for this distribution item.
        $pendingQty = (int) InvoiceReturnItem::query()
            ->where('distribution_item_id', $distItem->id)
            ->whereHas('invoiceReturn', function ($q) use ($distribution, $ignoreReturnId) {
                $q->where('distribution_id', $distribution->id)
                    ->where('status', InvoiceReturnStatus::PENDING);
                if ($ignoreReturnId) {
                    $q->whereKeyNot($ignoreReturnId);
                }
            })
            ->sum('quantity');

        $returnable -= $pendingQty;

        if ((int) $distribution->tier === 2) {
            $pushedDown = (int) InvoiceDistributionItem::query()
                ->where('invoice_item_id', $distItem->invoice_item_id)
                ->whereHas('distribution', fn ($q) => $q
                    ->where('tier', 3)
                    ->where('parent_distribution_id', $distribution->id)
                    ->whereIn('status', ['confirmed', 'points_awarded'])
                )
                ->sum(DB::raw('quantity - COALESCE(returned_quantity, 0)'));

            $returnable = max(0, $returnable - $pushedDown);
        }

        return max(0, $returnable);
    }

    /**
     * @return array<int, array{distribution_item_id:int, invoice_item_id:int, product_id:?int, quantity:int, points_value:int}>
     */
    protected function prepareLines(InvoiceDistribution $distribution, array $lines): array
    {
        $prepared = [];

        foreach ($lines as $line) {
            $invoiceItemId = (int) ($line['invoice_item_id'] ?? 0);
            $qty = (int) ($line['quantity'] ?? 0);

            if ($invoiceItemId <= 0 || $qty <= 0) {
                continue;
            }

            $distItem = $distribution->items->firstWhere('invoice_item_id', $invoiceItemId);

            if (! $distItem) {
                throw new \DomainException('أحد البنود غير موجود في هذا التوزيع — راجع invoice_item_id');
            }

            // Claw back proportional awarded points_value (anti-abuse after catalog rate changes).
            $points = app(\App\Services\Points\CatalogPointsPolicy::class)
                ->clawbackForReturn($distItem, $qty);

            $prepared[] = [
                'distribution_item_id' => (int) $distItem->id,
                'invoice_item_id' => $invoiceItemId,
                'product_id' => $distItem->invoiceItem?->product_id,
                'quantity' => $qty,
                'points_value' => $points,
            ];
        }

        return $prepared;
    }

    /**
     * Only the lower party (goods recipient) may request a return:
     * - plumber requests retail→plumber return (tier 3)
     * - retail trader requests wholesale→retail return (tier 2)
     * Upper parties (retail / wholesale) must not open a return on behalf of the buyer.
     * Exception: factory (admin) and central warehouse may initiate.
     */
    protected function assertActorCanReturn(InvoiceDistribution $distribution, User $actor): void
    {
        if (in_array($actor->role, ['super_admin', 'admin'], true)) {
            return;
        }

        if ($actor->isCentralWarehouse()) {
            return;
        }

        if ((int) $distribution->to_user_id === (int) $actor->id) {
            return;
        }

        throw new \DomainException(
            match ((int) $distribution->tier) {
                1 => 'طلب مرتجع التوريد من المصنع/المخزن متاح لتاجر الجملة (المشتري) فقط',
                3 => 'طلب مرتجع البيع للسباك متاح للسباك فقط — لا يمكن لتاجر القطاعي إنشاء مرتجع دون طلب من السباك',
                2 => 'طلب مرتجع الشراء من الجملة متاح لتاجر القطاعي فقط — لا يمكن لتاجر الجملة إنشاء مرتجع دون طلب من القطاعي',
                default => 'طلب المرتجع متاح للمستلم (الطرف الأدنى) فقط — الطرف الأعلى ينتظر الطلب ثم يقبله أو يرفضه',
            }
        );
    }

    public function actorCanRequestReturn(InvoiceDistribution $distribution, User $actor): bool
    {
        try {
            $this->assertActorCanReturn($distribution, $actor);

            return true;
        } catch (\DomainException) {
            return false;
        }
    }

    protected function assertPointsCanBeReturned(InvoiceDistribution $distribution, int $points): void
    {
        if ($points <= 0 || (int) $distribution->tier !== 3) {
            return;
        }

        $buyer = User::query()->find($distribution->to_user_id);
        if (! $buyer) {
            throw new \DomainException('تعذّر تحديد مشتري التوزيع لاسترجاع النقاط');
        }

        $wallet = $buyer->wallet()->fresh() ?? $buyer->wallet();
        $balance = (int) $wallet->balance_points;

        if ($balance < $points) {
            throw new \DomainException(
                "لا يمكن عمل مرتجع بعد صرف النقاط — المطلوب استرجاع {$points} نقطة ورصيد السباك الحالي {$balance} نقطة فقط"
            );
        }

        $remainingOnDist = app(PointsConversionService::class)
            ->remainingPointsForDistribution($buyer, $distribution);

        if ($remainingOnDist < $points) {
            throw new \DomainException(
                "لا يمكن عمل مرتجع بعد صرف نقاط هذه الفاتورة — المتبقي من نقاط التوزيع {$remainingOnDist} والمطلوب {$points}"
            );
        }
    }

    /**
     * On approve: take the return's points off the buyer and credit the seller
     * (قطاعي / جملة / مصنع / مخزن الدعوة).
     *
     * Tier 3 always claws the full plumber wallet amount. Upper hops only move
     * points the buyer actually holds (previous plumber clawbacks bubbling up)
     * so unsold stock is not minted into wallets.
     */
    protected function settleApprovedReturnPoints(
        InvoiceReturn $return,
        InvoiceDistribution $distribution,
        int $points,
        User $actor,
    ): int {
        if ($points <= 0) {
            return 0;
        }

        $from = User::query()->find($return->from_user_id);
        $to = User::query()->find($return->to_user_id);

        if (! $from || ! $to) {
            throw new \DomainException('تعذّر تحديد طرفي المرتجع لتسوية النقاط');
        }

        if ((int) $return->tier === 3) {
            // لو السباك حوّل النقاط بعد طلب المرتجع والكاش لسه في المحفظة، رجّع التحويل قبل الخصم.
            app(PointsConversionService::class)->restorePointsForPendingReturn($from, $points, 'LYD', $distribution);
            $this->assertPointsCanBeReturned($distribution, $points);
            $this->transferPoints($from, $to, $points, $return, $actor);

            return $points;
        }

        $held = (int) $from->wallet()->balance_points;
        $move = min($points, max(0, $held));

        if ($move > 0) {
            $this->transferPoints($from, $to, $move, $return, $actor);
        }

        return $move;
    }

    /**
     * Wallet points this return will (or did) move to the upper party.
     * Unsold stock on hops 1/2 has inventory points but no wallet mint.
     */
    public function walletPointsForReturn(InvoiceReturn $return): int
    {
        $product = (int) $return->total_points;
        if ($product <= 0) {
            return 0;
        }

        if (InvoiceReturnStatus::isSettled($return->status)) {
            $moved = $return->decision_audit['wallet_points_moved'] ?? null;
            if (is_numeric($moved)) {
                return max(0, (int) $moved);
            }

            return (int) $return->tier === 3 ? $product : 0;
        }

        if ((int) $return->tier === 3) {
            return $product;
        }

        $return->loadMissing('fromUser');
        $held = (int) ($return->fromUser?->wallet()->balance_points ?? 0);

        return min($product, max(0, $held));
    }

    public function walletPointsPreview(InvoiceDistribution $distribution, int $productPoints): int
    {
        if ($productPoints <= 0) {
            return 0;
        }

        if ((int) $distribution->tier === 3) {
            return $productPoints;
        }

        $distribution->loadMissing('toUser');
        $held = (int) ($distribution->toUser?->wallet()->balance_points ?? 0);

        return min($productPoints, max(0, $held));
    }

    protected function transferPoints(User $from, User $to, int $points, InvoiceReturn $return, User $actor): void
    {
        if ($points <= 0) {
            return;
        }

        $fromWallet = $from->wallet();
        $balance = (int) $fromWallet->balance_points;

        if ($balance < $points) {
            throw new \DomainException(
                "رصيد النقاط غير كافٍ لاستكمال المرتجع (المطلوب {$points} / المتاح {$balance})"
            );
        }

        $fromWallet->debitPoints($points, [
            'reason' => 'invoice_return_out',
            'return_id' => $return->id,
            'invoice_id' => $return->invoice_id,
            'distribution_id' => $return->distribution_id,
            'tier' => $return->tier,
        ], $actor, "مرتجع فاتورة {$return->return_number}");

        $to->wallet()->creditPoints($points, [
            'reason' => 'invoice_return_in',
            'return_id' => $return->id,
            'invoice_id' => $return->invoice_id,
            'distribution_id' => $return->distribution_id,
            'tier' => $return->tier,
            'debited_from_balance' => $points,
            'requested_points' => $points,
        ], $actor, "استلام مرتجع {$return->return_number}");
    }
}
