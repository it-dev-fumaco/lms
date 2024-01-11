<form id="sku-form" action="/items/barcodes/save" method="post">
    @csrf
    <input type="hidden" name="customer" value="LAZADA E-SERVICES PHILIPPINES, INC.">
    <input type="hidden" name="item_code" value="{{ $item_data['item_code'] }}">
    <table class="table table-bordered w-100">
        <colgroup>
            <col class="width-40">
            <col class="width-20">
            <col class="width-20">
            <col class="width-20">
        </colgroup>
        <thead>
            <tr>
                <th class="text-center">Item Details</th>
                <th class="text-center">
                    <div class="row">
                        <div class="col-9">
                            Lazada SKU
                        </div>
                        <div class="col-3">
                            <button class="btn btn-xs btn-primary w-100 add-barcode-row">
                                <i class="fa fa-plus"></i> Add
                            </button>
                        </div>
                    </div>
                </th>
                <th class="text-center">-</th>
                <th class="text-center">-</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <div class="row">
                        <div class="col-2">
                            <img src="https://athena.fumaco.org/storage/{{ $item_image }}" alt="" class="w-100">
                        </div>
                        <div class="col-10 font-size-11pt text-justify">
                            <b>{{ $item_data['item_code'] }}</b> - <span>{{ strip_tags($item_data['description']) }}</span>
                        </div>
                    </div>
                </td>
                <td class="barcode-input text-center">
                    @forelse ($barcodes as $barcode)
                        <input type="text" class="form-control mb-1" name="barcode[]" value="{{ $barcode['barcode'] }}">
                    @empty
                        <input type="text" class="form-control mb-1" name="barcode[]" value="">
                    @endforelse
                </td>
            </tr>
        </tbody>
    </table>
    
    <div class="row">
        <div class="container d-flex justify-content-center align-items-center">
            <button class="btn btn-primary rounded" type="submit"><i class="fa fa-save"></i> Save</button>
        </div>
    </div>
</form>

<script>
    $(document).ready(function (e){
        
    })
</script>