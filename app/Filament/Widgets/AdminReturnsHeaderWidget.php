<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\InvoiceReturnResource;
use Filament\Widgets\Widget;

class AdminReturnsHeaderWidget extends Widget
{
    protected static string $view = 'filament.warehouse.returns.list-header';

    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return in_array(auth()->user()?->role, ['super_admin', 'admin'], true);
    }

    /**
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        $user = auth()->user();
        $stats = InvoiceReturnResource::inboxStats();

        return [
            'stats' => $stats,
            'storeName' => InvoiceReturnResource::partyName($user),
            'storeLogo' => $user?->storeBrandImageUrl(),
            'logo' => asset('images/logo-light.png'),
            'needsActionUrl' => InvoiceReturnResource::getUrl('index', ['activeTab' => 'needs_action']),
            'deskKicker' => 'مكتب مرتجعات المصنع',
            'deskTitle' => 'متابعة المرتجعات',
            'deskSub' => 'المستلم التشغيلي هو مخزن الدعوة. المصنع يتابع الشبكة ويقدر يتدخل عند الحاجة.',
            'needsActionLabel' => 'بانتظار المخزن',
            'networkPendingLabel' => 'معلّقة في الشبكة',
        ];
    }
}
