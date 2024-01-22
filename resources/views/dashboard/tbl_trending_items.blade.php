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
            <tr>
                <td class="text-justify font-size-11pt"><b>{{ $item->item_code }}</b> - {{ strip_tags($item->description) }}</td>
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