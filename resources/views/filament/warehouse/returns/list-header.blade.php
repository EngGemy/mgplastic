@include('filament.warehouse.returns.styles')

<x-filament-widgets::widget>
    <div class="wr-list-hero">
        <div class="wr-list-hero-brand">
            <div class="wr-logos">
                <img src="{{ $logo }}" alt="MG" class="wr-logo">
                @if ($storeLogo)
                    <span class="wr-logo-sep"></span>
                    <img src="{{ $storeLogo }}" alt="{{ $storeName }}" class="wr-logo wr-logo-store">
                @endif
            </div>
            <div>
                <div class="wr-k">{{ $deskKicker ?? 'مكتب مرتجعات مخزن الدعوة' }}</div>
                <div class="wr-list-hero-title">{{ $deskTitle ?? 'المرتجعات الواردة' }}</div>
                <div class="wr-list-hero-sub">{{ $deskSub ?? 'راجع البنود ثم وافق أو ارفض. الموافقة تُعيد الكمية وتُرسل إشعار واتساب بشعار MG.' }}</div>
            </div>
        </div>

        <div class="wr-list-stats">
            <a href="{{ $needsActionUrl }}" class="wr-list-stat is-warn">
                <div class="wr-k">{{ $needsActionLabel ?? 'تحتاج موافقتك' }}</div>
                <div class="wr-v">{{ number_format($stats['needs_action']) }}</div>
            </a>
            <div class="wr-list-stat">
                <div class="wr-k">{{ $networkPendingLabel ?? 'معلّقة في الشبكة' }}</div>
                <div class="wr-v">{{ number_format($stats['network_pending']) }}</div>
            </div>
            <div class="wr-list-stat is-ok">
                <div class="wr-k">مقبولة</div>
                <div class="wr-v">{{ number_format($stats['approved']) }}</div>
            </div>
            <div class="wr-list-stat is-bad">
                <div class="wr-k">مرفوضة</div>
                <div class="wr-v">{{ number_format($stats['rejected']) }}</div>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
