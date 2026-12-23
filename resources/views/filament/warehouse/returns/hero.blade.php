@php
    use App\Filament\Warehouse\Resources\WarehouseReturnResource as R;
    use App\Support\InvoiceReturnStatus;

    $record = $getRecord();
    $status = InvoiceReturnStatus::normalize($record->status);
    $tone = match ($status) {
        InvoiceReturnStatus::APPROVED => 'is-approved',
        InvoiceReturnStatus::REJECTED => 'is-rejected',
        default => 'is-pending',
    };
@endphp

@include('filament.warehouse.returns.styles')

<div class="wr-hero {{ $tone }}">
    @php
        $storeLogo = auth()->user()?->storeBrandImageUrl();
        $storeName = R::partyName(auth()->user());
    @endphp
    <div class="wr-logos">
        <img src="{{ asset('images/logo-light.png') }}" alt="MG" class="wr-logo">
        @if ($storeLogo)
            <span class="wr-logo-sep"></span>
            <img src="{{ $storeLogo }}" alt="{{ $storeName }}" class="wr-logo wr-logo-store">
        @endif
    </div>

    <div class="wr-hero-main">
        <div class="wr-k">مرتجع بضاعة ونقاط</div>
        <div class="wr-hero-num">{{ $record->return_number ?: '#'.$record->id }}</div>
        <div class="wr-hero-tags">
            <span class="wr-tag wr-tag-status">{{ InvoiceReturnStatus::label($status) }}</span>
            <span class="wr-tag">{{ R::tierLabel($record->tier) }}</span>
            @if ($record->invoice?->number)
                <span class="wr-tag">فاتورة {{ $record->invoice->number }}</span>
            @endif
            <span class="wr-tag">{{ $record->created_at?->format('Y/m/d H:i') }}</span>
        </div>
    </div>

    <div class="wr-stats">
        <div class="wr-stat">
            <div class="wr-k">الأصناف</div>
            <div class="wr-v">{{ number_format($record->items->count()) }}</div>
        </div>
        <div class="wr-stat">
            <div class="wr-k">الكمية</div>
            <div class="wr-v">{{ number_format((int) $record->total_quantity) }}</div>
        </div>
        <div class="wr-stat">
            <div class="wr-k">النقاط</div>
            <div class="wr-v">{{ number_format((int) $record->total_points) }}</div>
        </div>
    </div>
</div>
