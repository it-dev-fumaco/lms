<table class="table table-striped table-bordered">
    <colgroup>
        <col class="width-6">
        <col class="width-54">
        <col class="width-10">
        <col class="width-10">
        <col class="width-10">
        <col class="width-10">
    </colgroup>
    <thead>
        <tr>
            <th colspan=2 class="text-center p-1">Item Details</th>
            <th class="text-center p-1">Lazada Price</th>
            <th class="text-center p-1">Lazada Qty</th>
            <th class="text-center p-1">ERP Qty</th>
            <th class="text-center p-1">Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($items as $item)
            @php
                $erp_qty = isset($bin_data[$item['item_code']]) ? number_format($bin_data[$item['item_code']][0]['actual_qty']) : '-';
                $warehouse = isset($bin_data[$item['item_code']]) ? $bin_data[$item['item_code']][0]['warehouse'] : '-';
                $uom = isset($bin_data[$item['item_code']]) ? $bin_data[$item['item_code']][0]['stock_uom'] : null;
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
                    <br>
                    <small class="text-muted">{{ $item['variant'] }}</small> <br>
                    <small class="text-muted">{{ substr(strip_tags($item['name']), 0, 80) }}...</small>
                </td>
                <td class="text-center">
                    ₱ {{ number_format($item['price'], 2) }}
                </td>
                <td class="text-center">
                    <b>{{ number_format($item['qty']) }}</b> <br>
                    <small>{{ $uom }}</small>
                </td>
                <td class="text-center">
                    <b>{{ $erp_qty }}</b> <br>
                    <small>{{ $uom }}</small> <br>
                    <span class="font-size-8pt text-muted">{{ $warehouse }}</span>
                </td>
                <td class="text-center">
                    <button class="btn btn-sm btn-primary open-items-modal" data-sku="{{ $item['sku_id'] }}"><i class="fa fa-edit"></i></button>

                    <div class="modal fade" id="item-{{ $item['sku_id'] }}-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                        <div class="modal-dialog modal-lg" role="document">
                            <div id="{{ $item['sku_id'] }}-container" class="modal-content"></div>
                        </div>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan=5 class="text-center">
                    <span>No result(s) found</span>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

<div id="tbl-pagination" class="float-right mt-4">
    {{ $item_list->withQueryString()->links('pagination::bootstrap-4') }}
</div>