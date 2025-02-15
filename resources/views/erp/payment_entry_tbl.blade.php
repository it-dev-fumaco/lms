<div class="my-2">
    <span>Transaction Date: {{ Carbon\Carbon::parse($settlement_date)->format('F d, Y') }}</span>
</div>

<table class="table table-bordered table-striped">
    <colgroup>
        <col class="width-10">
        <col class="width-40">
        <col class="width-20">
        <col class="width-10">
        <col class="width-10">
        <col class="width-10">
    </colgroup>
    <tr>
        <th>Customer PO No.</th>
        <th>Item</th>
        <th>Fee Name</th>
        <th>Amount</th>
        <th>VAT Amount</th>
        <th>Status</th>
    </tr>
    @foreach ($settlement as $order_no => $references)
        @php
            $totalDataCount = $references->map(function ($data) {
                return $data->count();
            })->sum();
        @endphp
        <tr>
            <td rowspan="{{ $totalDataCount }}">{{ $order_no }}</td>

        @foreach ($references as $item_reference => $data)
            @php
                $referenceCount = $data->count();

                $item_data = $data[0];
            @endphp
            <td rowspan="{{ $referenceCount }}">
                {{ $item_reference }} <br>
                <span class="font-size-10pt">
                    <b>{{ $item_data->seller_sku }}</b> - {{ $item_data->details }}
                </span>
            </td>

            @foreach ($data as $key => $value)
                @if ($key > 0)
                    <tr>
                @endif
                    <td>{{ $value->fee_name }}</td>
                    <td>{{ $value->amount }}</td>
                    <td>{{ $value->VAT_in_amount }}</td>
                    <td>{{ $value->paid_status }}</td>
                </tr>
            @endforeach
        @endforeach
    @endforeach
</table>