<table class="table table-bordered table-striped">
    <colgroup>
        <col class="width-10">
        <col class="width-30">
        <col class="width-20">
        <col class="width-10">
        <col class="width-10">
        <col class="width-20">
    </colgroup>
    <tr>
        <th>ID</th>
        <th>Customer</th>
        <th>Posting Date</th>
        <th>Payment Type</th>
        <th>Paid Amount</th>
        <th>Mode of Payment</th>
    </tr>
    @foreach ($payment_entries as $payment_entry)
        <tr>
            <td>{{ $payment_entry->name }}</td>
            <td>{{ $payment_entry->party }}</td>
            <td>{{ Carbon\Carbon::parse($payment_entry->posting_date)->format('F d, Y') }}</td>
            <td>{{ $payment_entry->payment_type }}</td>
            <td>₱ {{ number_format($payment_entry->paid_amount, 2) }}</td>
            <td>{{ $payment_entry->mode_of_payment }}</td>
        </tr>
    @endforeach
</table>

<div class="d-flex justify-content-end align-items-center">
    <div class="box-footer clearfix" id="pe-pagination">
        {{ $payment_entries->links('pagination::bootstrap-4') }}
    </div>
</div>