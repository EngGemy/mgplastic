@php
    use App\Filament\Warehouse\Resources\WarehouseReturnResource as R;

    $record->loadMissing(['items.product.translations', 'fromUser', 'toUser', 'invoice']);
    $approve = ($mode ?? 'approve') === 'approve';
    $logo = asset('images/logo-light.png');
    $storeLogo = auth()->user()?->storeBrandImageUrl();
    $hasPoints = (int) $record->tier === 3 && (int) $record->total_points > 0;
@endphp

@include('filament.warehouse.returns.styles')

<div class="wr-card {{ $approve ? 'wr-approve' : 'wr-reject' }}">
    <div class="wr-card-head">
        <div class="wr-logos">
            <img src="{{ $logo }}" alt="MG" class="wr-logo">
            @if ($storeLogo)
                <span class="wr-logo-sep"></span>
                <img src="{{ $storeLogo }}" alt="{{ R::partyName(auth()->user()) }}" class="wr-logo wr-logo-store">
            @endif
        </div>
        <div class="wr-card-title">
            <div class="wr-k">{{ $approve ? 'اعتماد مرتجع' : 'رفض مرتجع' }}</div>
            <div class="wr-num">{{ $record->return_number ?: '#'.$record->id }}</div>
            <div class="wr-sub">{{ R::tierLabel($record->tier) }}@if ($record->invoice?->number) · فاتورة {{ $record->invoice->number }}@endif</div>
        </div>
    </div>

    <div class="wr-parties">
        <div class="wr-party">
            <div class="wr-k">من (الطالب)</div>
            <div class="wr-v">{{ R::partyName($record->fromUser) }}</div>
            <div class="wr-role">{{ R::partyRoleLabel($record->fromUser) }}</div>
        </div>
        <div class="wr-arrow">←</div>
        <div class="wr-party">
            <div class="wr-k">إلى (المستلم)</div>
            <div class="wr-v">{{ R::partyName(R::recipientUser($record)) }}</div>
            <div class="wr-role">{{ R::partyRoleLabel(R::recipientUser($record)) }}</div>
        </div>
    </div>

    <table class="wr-items">
        <thead>
            <tr>
                <th>الصنف</th>
                <th>الكمية</th>
                <th>النقاط</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($record->items as $item)
                <tr>
                    <td>{{ localized_name($item->product, 'name', 'منتج #'.$item->product_id) }}</td>
                    <td>{{ number_format((int) $item->quantity) }}</td>
                    <td>{{ number_format((int) $item->points_value) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td>الإجمالي</td>
                <td>{{ number_format((int) $record->total_quantity) }}</td>
                <td>{{ number_format((int) $record->total_points) }}</td>
            </tr>
        </tfoot>
    </table>

    @if (filled($record->note))
        <div class="wr-note"><span>ملاحظة الطالب:</span> {{ $record->note }}</div>
    @endif

    <ul class="wr-effects">
        @if ($approve)
            <li>تُضاف <b>{{ number_format((int) $record->total_quantity) }} وحدة</b> لرصيد المستلم ويُحدَّث صافي الفاتورة.</li>
            @if ($hasPoints)
                <li>تُخصم <b>{{ number_format((int) $record->total_points) }} نقطة</b> من محفظة الطالب وتُضاف للمستلم.</li>
            @endif
            <li>يصل إشعار واتساب بشعار MG للطرفين، ويُسجَّل القرار في سجل التدقيق.</li>
        @else
            <li>لا تتغيّر الكميات أو النقاط، وتعود الكمية متاحة للإرجاع لاحقاً.</li>
            <li>يصل إشعار واتساب بالرفض مع السبب للطرفين، ويُسجَّل القرار في سجل التدقيق.</li>
        @endif
    </ul>
</div>
