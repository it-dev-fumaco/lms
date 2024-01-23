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
                $product_sku = $item['sku_id'];
                $item_code = $item['item_code'];

                $erp_qty = isset($bin_data[$item_code]) ? number_format($bin_data[$item_code]['actual_qty']) : null;
                $warehouse = isset($bin_data[$item_code]) ? $bin_data[$item_code]['warehouse'] : 'No Assigned ERP Item Code';
                $uom = isset($bin_data[$item_code]) ? $bin_data[$item_code]['stock_uom'] : null;
            @endphp
            <tr>
                <td>
                    <img src="{{ $item['image'] }}" class="w-100">
                </td>
                <td>
                    <b>{{ $item['sku_id'] }}
                        @if ($item_code)
                        <span class="badge badge-primary">{{ $item_code }}</span>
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
                    <button class="btn btn-sm btn-secondary open-items-modal" data-sku="{{ $product_sku }}" data-toggle="modal" data-target="#item-{{ $product_sku }}-modal"><i class="far fa-edit"></i> Edit</button>

                    <div class="modal fade" id="item-{{ $product_sku }}-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                        <div class="modal-dialog modal-lg" role="document">
                            <div id="{{ $product_sku }}-container" class="modal-content">
                                <form class="sku-form" action="/save_barcodes" method="post">
                                    <div class="modal-header bg-teal">
                                        <h5 class="modal-title" id="exampleModalLabel"><b>Product Information</b></h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <div class="modal-body">
                                        @csrf
                                        <input type="hidden" name="customer" value="LAZADA E-SERVICES PHILIPPINES, INC.">
                                        <div class="row mb-2">
                                            <div class="col-2">
                                                <img src="{{ $item['image'] }}" class="w-100">
                                            </div>
                                            <div class="col-6 font-size-12pt text-justify">
                                                <b>{{ $product_sku }}</b>
                                                @if ($item_code)
                                                    <span class="badge badge-primary">{{ $item_code }}</span>
                                                @endif
                                                @if ($item['variant'])
                                                    <span class="d-block">{{ $item['variant'] }}</span>
                                                @endif
                                                <small class="text-muted d-block">{{ strip_tags($item['name']) }}</small>
                                            </div>
                                            <div class="col-4" id="{{ $product_sku }}-select-container">
                                                <div class="row">
                                                    <div class="col-12 mb-2 d-flex justify-content-center align-items-center">
                                                        <select id="{{ $product_sku }}-select2" name="item[{{ $product_sku }}]" class="items-selection width-100 h-100 max-width-500px" value="{{ $item_code }}" required></select>
                                                        <input type="hidden" class="form-control font-responsive" name="barcodes[{{ $product_sku }}]" value="{{ $product_sku }}" required>
                                                    </div>
                                                    @php
                                                        $save_column = 'col-12';
                                                        if($warehouse && number_format($item['qty']) != $erp_qty){
                                                            $save_column = 'col-4';
                                                        }
                                                    @endphp
                                                    @if ($warehouse && number_format($item['qty']) != $erp_qty)
                                                        <div class="col-8">
                                                            <button type="button" class="btn btn-sm btn-primary w-100" data-toggle="modal" data-target="#sync-{{ $product_sku }}-modal"><i class="fas fa-sync"></i> Sync Inventory</button>

                                                            <div class="modal fade" id="sync-{{ $product_sku }}-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                                                <div class="modal-dialog" role="document">
                                                                    <div class="modal-content">
                                                                        <div class="modal-header bg-teal">
                                                                            <h5 class="modal-title" id="exampleModalLabel">Sync Items</h5>
                                                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                                                <span aria-hidden="true">&times;</span>
                                                                            </button>
                                                                        </div>
                                                                        <div class="modal-body text-center">
                                                                            <h4>Sync Lazada Product Qty with ERP Stocks?</h4> <br>
                                                                            <small><b>Note: </b> Product Qty will be synced with Inventory Stocks in Warehouse B</small>
                                                                        </div>
                                                                        <div class="modal-footer">
                                                                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                                                            <button type="button" class="btn btn-primary sync-items" data-sku="{{ $product_sku }}">Sync <i class="fa fa-sync fa-spin loading-icon d-none"></i></button>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endif
                                                    <div class="{{ $save_column }}">
                                                        <button type="submit" class="btn btn-sm btn-primary w-100"><i class="fa fa-check"></i> Save</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <hr>
                                        <div class="row">
                                            <div class="col-4 text-center p-1">
                                                <b>Lazada Price</b>
                                            </div>
                                            <div class="col-4 text-center p-1">
                                                <b>Lazada Qty</b>
                                            </div>
                                            <div class="col-4 text-center p-1">
                                                <b>ERP Qty</b>
                                            </div>

                                            <div class="col-4 text-center p-1">
                                                ₱ {{ number_format($item['price'], 2) }}
                                            </div>
                                            <div class="col-4 text-center p-1">
                                                <b>{{ number_format($item['qty']) }}</b>
                                                <small class="d-block">{{ $uom }}</small>
                                            </div>
                                            <div class="col-4 text-center p-1">
                                                @if ($erp_qty)
                                                    <b>{{ $erp_qty }}</b>
                                                    <small class="d-block">{{ $uom }}</small>
                                                @endif
                                                <span class="font-size-8pt text-muted d-block">{{ $warehouse }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>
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

<script nonce="{{ csp_nonce() }}">
    $(document).ready(function (){
        $(document).on('click', '.open-items-modal', function (e){
            e.preventDefault()

            const sku = $(this).data('sku')
            const dropdownParent = `#${sku}-select-container`

            $(`#${sku}-select2`).select2({
                allowClear: true,
                placeholder: 'Select an Item',
                dropdownParent,
                dropdownCssClass: "font-responsive p-0",
                containerCssClass: 'form-control height-100 p-0',
                width: 'resolve',
                ajax: {
                    url: '/get_items',
                    method: 'GET',
                    dataType: 'json',
                    data: (data) => {
                        return {
                            q: data.term // search term
                        };
                    },
                    processResults: (response) => {
                        return {
                            results: response.items
                        };
                    },
                    cache: true
                }
            });
        })
        
    });
</script>