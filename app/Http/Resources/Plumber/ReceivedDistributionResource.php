<?php

namespace App\Http\Resources\Plumber;

use App\Services\Points\PointsRateHintBuilder;
use App\Support\PointsVisibility;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReceivedDistributionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $trader = $this->fromUser;
        $traderName = $trader?->brand_name ?: $trader?->name;
        $hintBuilder = app(PointsRateHintBuilder::class);
        $hideRates = PointsVisibility::hidePerUnit($request->user());

        $itemsLoaded = $this->relationLoaded('items');
        $netPoints = $itemsLoaded ? (int) $this->items->sum(fn ($item) => $item->netPoints()) : 0;
        $awardedPoints = $itemsLoaded ? (int) $this->items->sum('points_value') : 0;
        $returnedQty = $itemsLoaded ? (int) $this->items->sum(fn ($item) => (int) ($item->returned_quantity ?? 0)) : 0;
        $soldQty = $itemsLoaded ? (int) $this->items->sum('quantity') : 0;
        $fullyReturned = $soldQty > 0 && $returnedQty >= $soldQty;

        $items = $this->whenLoaded('items', function () use ($hintBuilder, $hideRates) {
            return $this->items->map(function ($item) use ($hintBuilder, $hideRates) {
                $product = $item->invoiceItem?->product;
                $hint = $item->invoiceItem
                    ? $hintBuilder->forMobile($hintBuilder->forInvoiceItem($item->invoiceItem, includeRates: true), $hideRates)
                    : null;

                return [
                    'id' => $item->id,
                    'quantity' => (int) $item->quantity,
                    'returned_quantity' => (int) ($item->returned_quantity ?? 0),
                    'net_quantity' => $item->netQuantity(),
                    'awarded_points' => (int) $item->points_value,
                    'points_value' => $item->netPoints(),
                    'product' => $product ? [
                        'id' => $product->id,
                        'name' => localized_name($product, 'name', 'منتج'),
                        'sku' => $product->sku ?? null,
                    ] : null,
                    'invoice_item' => $item->invoiceItem ? [
                        'id' => $item->invoiceItem->id,
                        'points_per_unit' => null,
                    ] : null,
                    'points_rate_changed' => $hint !== null,
                    'points_rate_hint' => $hint,
                ];
            })->values();
        });

        return [
            'id' => $this->id,
            'invoice_id' => $this->invoice_id,
            'tier' => (int) $this->tier,
            'status' => $this->status,
            'status_label' => $fullyReturned
                ? 'تم إرجاع النقاط من المحفظة'
                : match ($this->status) {
                    'confirmed' => 'مؤكد — جارٍ معالجة النقاط',
                    'points_awarded' => 'تم إضافة النقاط للمحفظة',
                    default => $this->status,
                },
            'confirmed_at' => $this->confirmed_at,
            'points_awarded_at' => $this->points_awarded_at,
            'total_points' => $netPoints,
            'awarded_points' => $awardedPoints,
            'returned_points' => max(0, (int) $awardedPoints - (int) $netPoints),
            'total_quantity' => $soldQty,
            'returned_quantity' => $returnedQty,
            'net_quantity' => max(0, $soldQty - $returnedQty),

            // التاجر القطاعي (من وزّع للسباك)
            'trader_id' => $this->from_user_id,
            'trader_name' => $traderName,
            'trader' => $trader ? [
                'id' => $trader->id,
                'name' => $trader->name,
                'brand_name' => $trader->brand_name,
                'display_name' => $traderName,
                'phone' => $trader->phone,
                'network_code' => $trader->network_code,
                'profile_photo_url' => $trader->profile_photo_url,
            ] : null,

            // توافق خلفي
            'from_user' => $trader ? [
                'id' => $trader->id,
                'name' => $trader->name,
                'brand_name' => $trader->brand_name,
            ] : null,

            'invoice' => $this->whenLoaded('invoice', fn () => $this->invoice ? [
                'id' => $this->invoice->id,
                'number' => $this->invoice->number,
                'status' => $this->invoice->status,
                'approved_at' => $this->invoice->approved_at,
                'attachment_path' => $this->invoice->attachment_path,
            ] : null),

            'items' => $items,
        ];
    }
}
