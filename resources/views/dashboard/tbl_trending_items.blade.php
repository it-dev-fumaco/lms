<table class="table table-striped">
    <colgroup>
        <col class="width-80">
        <col class="width-20">
    </colgroup>
    <thead>
        <tr>
            <th class="text-center">Item Details</th>
            <th class="text-center">Sold Qty</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($items as $item)
            @php
                $image = $item->item_image_path ? 'img/'.$item->item_image_path : 'icon/no_img.png';
            @endphp
            <tr>
                <td class="text-justify font-size-11pt">
                    <div class="row">
                        <div class="col-1 align-middle">
                            <img src="http://athenaerp.fumaco.local/storage/{{ $image }}" class="w-100">
                        </div>
                        <div class="col-11">
                            <b>{{ $item->item_code }}</b> - {{ strip_tags($item->description) }}
                        </div>
                    </div>
                </td>
                <td class="text-center font-size-11pt">
                    <b>{{ number_format($item->qty) }}</b> <br>
                    <small>{{ $item->uom }}</small>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan=2 class="text-center font-size-11pt">
                    <span>No result(s) found.</span>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>