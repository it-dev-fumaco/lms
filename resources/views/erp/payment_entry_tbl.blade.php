@php
    $erp_url = env('ERP_API_URL');
    $filename = Carbon\Carbon::now()->format('Y-m-d'). ' - Payment Entries.xls' ;

    if ($export){
        header("Content-Disposition: attachment; filename=$filename");
        header("Content-Type: application/vnd.ms-excel; charset=utf-8");
    }
@endphp
@if ($export)
    <style>
        table, tr, td{
            border: 1px solid #000;
        }
    </style>
@endif
<table class="table table-bordered table-striped">
    <colgroup>
        <col class="width-10">
        <col class="width-10">
        <col class="width-30">
        <col class="width-10">
        <col class="width-15">
        <col class="width-10">
        <col class="width-15">
    </colgroup>
    <tr>
        <th>ID</th>
        <th>Status</th>
        <th>Customer</th>
        <th>Posting Date</th>
        <th>Payment Type</th>
        <th>Paid Amount</th>
        <th>Mode of Payment</th>
    </tr>
    @forelse ($payment_entries as $payment_entry)
        <tr>
            <td class="p-2">
                @php
                    $payment_entry_id = $payment_entry->name;
                @endphp
                <a href="{{ $erp_url.'/app/payment-entry/'.$payment_entry_id }}" target="_blank">{{ $payment_entry_id }}</a>

            </td>
            <td class="p-2">
                <span class="badge badge-{{ $payment_entry->docstatus ? 'success' : 'secondary' }}">
                    {{ $payment_entry->docstatus ? 'Submitted' : 'Draft' }}
                </span>
            </td>
            <td class="p-2">{{ $payment_entry->party }}</td>
            <td class="p-2">{{ Carbon\Carbon::parse($payment_entry->posting_date)->format('F d, Y') }}</td>
            <td class="p-2">{{ $payment_entry->payment_type }}</td>
            <td class="p-2">₱ {{ number_format($payment_entry->paid_amount, 2) }}</td>
            <td class="p-2">{{ $payment_entry->mode_of_payment }}</td>
        </tr>
    @empty
        <tr>
            <td colspan=7 class="text-center">No item(s) found</td>
        </tr>
    @endforelse
</table>

@if(!$export)
    <div class="d-flex justify-content-end align-items-center">
        <div class="box-footer clearfix" id="pe-pagination">
            {{ $payment_entries->links('pagination::bootstrap-4') }}
        </div>
    </div>
@endif