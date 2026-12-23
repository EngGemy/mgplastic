@php
    $record = $getRecord();
@endphp

@include('filament.warehouse.returns.styles')

<div class="wr-items-wrap">
    <table class="wr-items">
        <thead>
            <tr>
                <th>الصنف</th>
                <th>الكمية</th>
                <th>النقاط</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($record->items as $item)
                <tr>
                    <td>{{ localized_name($item->product, 'name', 'منتج #'.$item->product_id) }}</td>
                    <td>{{ number_format((int) $item->quantity) }}</td>
                    <td>{{ number_format((int) $item->points_value) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3">لا توجد بنود</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td>الإجمالي</td>
                <td>{{ number_format((int) $record->total_quantity) }}</td>
                <td>{{ number_format((int) $record->total_points) }}</td>
            </tr>
        </tfoot>
    </table>
</div>
