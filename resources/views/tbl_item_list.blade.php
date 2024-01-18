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
                    <img src="{{ $item['image'] }}" class="w-100">
                </td>
                <td>
                    <b>{{ $item['sku_id'] }}</b>
                    <br>
                    <small class="text-muted">{{ $item['variant'] }}</small> <br>
                    <small class="text-muted">{{ substr(strip_tags($item['name']), 0, 120) }}...</small>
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
        @endforeach
    </tbody>
</table>