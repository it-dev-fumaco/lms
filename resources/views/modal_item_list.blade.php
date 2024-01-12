<form class="sku-form" action="/items/barcodes/save" method="post">
    <div class="modal-header bg-teal">
        <h5 class="modal-title" id="exampleModalLabel"><b>{{ $item_data['item_code'] }}</b> - {{ strip_tags($item_data['description']) }}</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    <div class="modal-body">
        @csrf
        <input type="hidden" name="customer" value="LAZADA E-SERVICES PHILIPPINES, INC.">
        <input type="hidden" name="item_code" value="{{ $item_data['item_code'] }}">
        <table class="table table-bordered w-100">
            <colgroup>
                <col class="width-60">
                <col class="width-40">
            </colgroup>
            <thead>
                <tr>
                    <th class="text-center">Item Details</th>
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
                    <td>
                        <div class="row">
                            <div class="col-2">
                                <img src="https://athena.fumaco.org/storage/{{ $item_data['item_image_path'] }}" alt="" class="w-100">
                            </div>
                            <div class="col-10 font-size-11pt text-justify">
                                <b>{{ $item_data['item_code'] }}</b> - <span>{{ strip_tags($item_data['description']) }}</span>
                            </div>
                        </div>
                    </td>
                    <td class="barcode-input text-center">
                        @forelse ($barcodes as $barcode)
                            <div class="row p-0">
                                <div class="col-11">
                                    <input type="text" class="form-control mb-1" name="barcode[]" value="{{ $barcode['barcode'] }}">
                                </div>
                                <div class="col-1 d-flex justify-content-center align-items-center">
                                    <i class="fa fa-remove text-danger remove-row cursor-pointer"></i>
                                </div>
                            </div>
                        @empty
                            <input type="text" class="form-control mb-1" name="barcode[]" value="">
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