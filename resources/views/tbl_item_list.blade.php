<table class="table table-striped table-bordered">
    <colgroup>
        <col class="width-6">
        <col class="width-54">
        <col class="width-10">
        <col class="width-10">
        <col class="width-10">
        <col class="width-10">
    </colgroup>
    <thead class="text-uppercase">
        <tr>
            <th colspan="2" class="text-center p-1">Item Details</th>
            <th class="text-center p-1">Lazada Price</th>
            <th class="text-center p-1">Lazada Qty</th>
            <th class="text-center p-1">ERP Qty</th>
            <th class="text-center p-1">Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($items as $item)
            @php
                $erp_qty = isset($bin_data[$item['item_code']]) ? number_format($bin_data[$item['item_code']]['actual_qty']) : null;
                $warehouse = isset($bin_data[$item['item_code']]) ? $bin_data[$item['item_code']]['warehouse'] : 'No Assigned ERP Item Code';
                $uom = isset($bin_data[$item['item_code']]) ? $bin_data[$item['item_code']]['stock_uom'] : null;
            @endphp
            <tr>
                <td>
                    <img src="{{ $item['image'] }}" class="w-100">
                </td>
                <td>
                    <b>{{ $item['sku_id'] }}
                        @if ($item['item_code'])
                        <span class="badge badge-primary">{{ $item['item_code'] }}</span>
                        @endif
                    </b>
                    @if ($item['variant'])
                    <small class="text-muted d-block">{{ $item['variant'] }}</small>
                    @endif
                    <small class="text-muted d-block mt-1">{{ strip_tags($item['name']) }}</small>
                </td>
                <td class="text-center">
                    ₱ {{ number_format($item['price'], 2) }}
                </td>
                <td class="text-center">
                    <b>{{ number_format($item['qty']) }}</b>
                    <small class="d-block">{{ $uom }}</small>
                </td>
                <td class="text-center">
                    @if ($erp_qty)
                    <b>{{ $erp_qty }}</b>
                    <small class="d-block">{{ $uom }}</small>
                    @endif
                    <span class="font-size-8pt text-muted d-block">{{ $warehouse }}</span>
                </td>
                <td class="text-center">
                    <button class="btn btn-sm btn-secondary open-items-modal" data-sku="{{ $item['sku_id'] }}"><i class="far fa-edit"></i> Edit</button>

                    <div class="modal fade" id="item-{{ $item['sku_id'] }}-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                        <div class="modal-dialog modal-lg" role="document">
                            <div id="{{ $item['sku_id'] }}-container" class="modal-content"></div>
                        </div>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="text-center text-muted text-uppercase">
                    <span>No item(s) found</span>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

<div id="tbl-pagination" class="float-right mt-2">
    {{ $item_list->withQueryString()->links('pagination::bootstrap-4') }}
</div>