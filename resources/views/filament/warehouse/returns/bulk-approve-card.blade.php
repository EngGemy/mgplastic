@php
    $logo = asset('images/logo-light.png');
    $storeLogo = auth()->user()?->storeBrandImageUrl();
    $storeName = \App\Filament\Warehouse\Resources\WarehouseReturnResource::partyName(auth()->user());
@endphp

@include('filament.warehouse.returns.styles')

<div class="wr-card wr-approve">
    <div class="wr-card-head">
        <div class="wr-logos">
            <img src="{{ $logo }}" alt="MG" class="wr-logo">
            @if ($storeLogo)
                <span class="wr-logo-sep"></span>
                <img src="{{ $storeLogo }}" alt="{{ $storeName }}" class="wr-logo wr-logo-store">
            @endif
        </div>
        <div class="wr-card-title">
            <div class="wr-k">اعتماد جماعي</div>
            <div class="wr-num">مرتجعات مخزن الدعوة</div>
            <div class="wr-sub">تُعتمد الطلبات المعلّقة التي أنت البائع الأصلي فيها فقط</div>
        </div>
    </div>
    <ul class="wr-effects">
        <li>تُعاد الكميات للمخزون ويُحدَّث صافي الفاتورة لكل مرتجع معتمد.</li>
        <li>يصل إشعار واتساب بشعار MG للطرفين بعد كل موافقة.</li>
        <li>أي مرتجع ليس بانتظار قرارك يُتخطى دون تغيير.</li>
    </ul>
</div>
