<table class="table table-striped">
    <colgroup>
        <col class="width-6">
        <col class="width-74">
        <col class="width-20">
    </colgroup>
    <thead>
        <tr>
            <th colspan=2 class="text-center">Item Details</th>
            <th class="text-center">Action</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($items as $item)
            <tr>
                <td>
                    <img src="https://athena.fumaco.org/storage/{{ $item['item_image_path'] }}" alt="" class="w-100">
                </td>
                <td>
                    <b>{{ $item['item_code'] }}</b> - {{ strip_tags($item['description']) }}
                </td>
                <td class="text-center">
                    <button class="btn btn-sm btn-primary open-items-modal" data-target="#item-{{ $item['item_code'] }}-modal" data-item-code="{{ $item['item_code'] }}"><i class="fa fa-edit"></i></button>

                    <div class="modal fade" id="item-{{ $item['item_code'] }}-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                        <div class="modal-dialog modal-xl" role="document">
                            <div id="{{ $item['item_code'] }}-container" class="modal-content"></div>
                        </div>
                    </div>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>