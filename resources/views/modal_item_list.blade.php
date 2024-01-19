<form class="sku-form" action="/save_barcodes" method="post">
    <div class="modal-header bg-teal">
        <h5 class="modal-title" id="exampleModalLabel"><b>{{ $product_details['sku_id'] }}</b></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    <div class="modal-body">
        @csrf
        <input type="hidden" name="customer" value="LAZADA E-SERVICES PHILIPPINES, INC.">
        <div class="row mb-2">
            <div class="col-2">
                <img src="{{ $item_image }}" alt="" class="w-100">
            </div>
            <div class="col-10 font-size-11pt text-justify">
                <b>{{ $product_details['sku_id'] }}</b>
                @if ($item_code)
                    <span class="badge badge-primary">{{ $item_code }}</span>
                @endif
                <br>
                <span>{{ $product_details['variant'] }}</span> <br>
                <small class="text-muted">{{ $product_details['name'] }}</small>
            </div>
        </div>
        <table class="table table-bordered w-100">
            <colgroup>
                <col class="width-60">
                <col class="width-40">
            </colgroup>
            <thead>
                <tr>
                    <th class="text-center">Assigned ERP Item Code</th>
                    <th class="text-center">
                        <div class="row">
                            <div class="col-8">
                                Lazada SKU
                            </div>
                            <div class="col-4">
                                <button class="btn btn-xs btn-primary w-100 add-barcode-row">
                                    <i class="fa fa-plus"></i> Add
                                </button>
                            </div>
                        </div>
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="barcode-container text-justify max-width-500px">
                        <select name="item[{{ $product_details['sku_id'] }}]" class="items-selection width-100 max-width-500px" value="{{ $item_code }}" required></select>
                    </td>
                    <td class="barcode-input text-center">
                        @forelse ($barcodes as $barcode)
                            @if ($loop->first)
                                <input type="text" class="form-control mb-1" name="barcodes[{{ $barcode['barcode'] }}]" value="{{ $barcode['barcode'] }}">
                            @else
                                <div class="row p-0">
                                    <div class="col-11">
                                        <input type="text" class="form-control mb-1" name="barcodes[{{ $barcode['barcode'] }}]" value="{{ $barcode['barcode'] }}">
                                    </div>
                                    <div class="col-1 d-flex justify-content-center align-items-center">
                                        <i class="fa fa-remove text-danger remove-row cursor-pointer"></i>
                                    </div>
                                </div>
                            @endif
                        @empty
                            <input type="text" class="form-control mb-1" name="barcodes[{{ $product_details['sku_id'] }}]" value="{{ $product_details['sku_id'] }}">
                        @endforelse
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary">Save changes</button>
    </div>
</form>

<style nonce="{{ csp_nonce() }}">
    .max-width-500px{
        max-width: 500px;
    }
</style>

<script nonce="{{ csp_nonce() }}">
    $(document).ready(function (){
        $('.items-selection').select2({
            allowClear: true,
            placeholder: 'Select an Item',
            dropdownParent: '.barcode-container',
            dropdownCssClass: "font-responsive",
            containerCssClass: 'form-control h-100',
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
    });
</script>