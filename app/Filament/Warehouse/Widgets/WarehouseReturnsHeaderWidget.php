<?php

namespace App\Filament\Warehouse\Widgets;

use App\Filament\Warehouse\Resources\WarehouseReturnResource;
use Filament\Widgets\Widget;

class WarehouseReturnsHeaderWidget extends Widget
{
    protected static string $view = 'filament.warehouse.returns.list-header';

    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isCentralWarehouse();
    }

    /**
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        $user = auth()->user();
        $stats = WarehouseReturnResource::inboxStats();

        return [
            'stats' => $stats,
            'storeName' => WarehouseReturnResource::partyName($user),
            'storeLogo' => $user?->storeBrandImageUrl(),
            'logo' => asset('images/logo-light.png'),
            'needsActionUrl' => WarehouseReturnResource::getUrl('index', ['activeTab' => 'needs_action']),
            'deskKicker' => 'مكتب مرتجعات مخزن الدعوة',
            'deskTitle' => 'المرتجعات الواردة',
            'deskSub' => 'راجع البنود ثم وافق أو ارفض. الموافقة تُعيد الكمية وتُرسل إشعار واتساب بشعار MG.',
            'needsActionLabel' => 'تحتاج موافقتك',
            'networkPendingLabel' => 'معلّقة في الشبكة',
        ];
    }
}
