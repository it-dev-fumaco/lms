
<hr class="border">
<input type="hidden" name="payment_entry_id" class="form-control" value="{{ $data['name'] }}" readonly>

<form id='payment-entry-form' action="/submit_payment_entry/{{ $data['name'] }}" method="post">
    @csrf
    <input type="hidden" name="_token" class="form-control" value="{{ csrf_token() }}" readonly>
    <div class="row">
        <div class="col-12 my-2">
            <h5 class="font-weight-bold">Type of Payment</h5>
        </div>
        <div class="col-6">
            <label>Payment Type</label>
            <input class="form-control" value="{{ $data['payment_type'] }}" readonly>
        </div>
        <div class="col-6">
            <label>Posting Date</label>
            <input type="date" name="posting_date" class="form-control" value="{{ $data['posting_date'] }}">

            <label>Company</label>
            <input class="form-control" value="{{ $data['company'] }}" readonly>

            <label>Mode of Payment</label>
            <input class="form-control" value="{{ $data['mode_of_payment'] }}" readonly>
        </div>
    </div>
    <hr class="border">
    <div class="row">
        <div class="col-12 my-2">
            <h5 class="font-weight-bold">Payment From / To</h5>
        </div>
        <div class="col-6">
            <label>Party</label>
            <input class="form-control" value="{{ $data['party'] }}" readonly>
            
            <label>Party Name</label>
            <input class="form-control" value="{{ $data['party_name'] }}" readonly>
        </div>
        <div class="col-6">
            <label>Sales Type</label>
            <input class="form-control" value="{{ $data['sales_type'] }}" readonly>

            <label>Order Type</label>
            <input class="form-control" value="{{ $data['order_type'] }}" readonly>
        </div>
    </div>
    <hr class="border">

    <div class="row">
        <div class="col-12 my-2">
            <h5 class="font-weight-bold">Accounts</h5>
        </div>
        <div class="col-6">
            <label>Party Balance</label>
            <input class="form-control" value="{{ $data['party'] }}" readonly>
            
            <label>Account Paid From</label>
            <input class="form-control" value="{{ $data['paid_from'] }}" readonly>
            
            <label>Account Currency (From)</label>
            <input class="form-control" value="{{ $data['paid_from_account_currency'] }}" readonly>
            
            <label>Account Balance (From)</label>
            <input class="form-control" value="{{ $data['paid_from_account_balance'] }}" readonly>
        </div>
        <div class="col-6">
            <label>Account Paid To</label>
            <input class="form-control" value="{{ $data['paid_to'] }}" readonly>

            <label>Account Currency (To)</label>
            <input class="form-control" value="{{ $data['paid_to_account_currency'] }}" readonly>

            <label>Account Balance (To)</label>
            <input class="form-control" value="{{ $data['paid_to_account_balance'] }}" readonly>
        </div>
    </div>
    <hr class="border">

    <div class="row">
        <div class="col-12 my-2">
            <h5 class="font-weight-bold">Amount</h5>
        </div>
        <div class="col-6">
            <label>Paid Amount (PHP)</label>
            <input class="form-control" value="{{ $data['paid_amount'] }}" readonly>
        </div>
    </div>
    <hr class="border">

    <div class="row">
        <div class="col-12 my-2">
            <h5 class="font-weight-bold">Reference</h5>
        </div>
        <div class="col-12 my-2 payment-reference-table">
            <table class="table table-bordered">
                <tr>
                    <th>ID</th>
                    <th>Grand Total</th>
                    <th>Outstanding</th>
                    <th>Allocated</th>
                </tr>
                @foreach ($data['references'] as $reference)
                    <tr>
                        <td>{{ $reference['reference_name'] }}</td>
                        <td>{{ number_format($reference['total_amount'], 2) }}</td>
                        <td>{{ number_format($reference['outstanding_amount'], 2) }}</td>
                        <td>{{ number_format($reference['allocated_amount'], 2) }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    </div>
    <hr class="border">

    <div class="row">
        <div class="col-12 my-2">
            <h5 class="font-weight-bold">Writeoff</h5>
        </div>
        <div class="col-6">
            <label>Total Allocated Amount</label>
            <input class="form-control" value="{{ number_format($data['total_allocated_amount'], 2) }}" readonly>
        </div>
        <div class="col-6">
            <label>Unallocated Amount</label>
            <input class="form-control" value="{{ number_format($data['unallocated_amount'], 2) }}" readonly>

            <label>Difference Amount</label>
            <input class="form-control" value="{{ number_format($data['difference_amount'], 2) }}" readonly>

            <label>Total Taxes and Charges</label>
            <input class="form-control" value="{{ number_format($data['total_taxes_and_charges'], 2) }}" readonly>
        </div>
    </div>
    <hr class="border">

    <div class="row">
        <div class="col-12 my-2">
            <h5 class="font-weight-bold">Deductions or Loss</h5>
        </div>
        <div class="col-12 my-2">
            <table class="table table-bordered">
                <tr>
                    <th>Account</th>
                    <th>Cost Center</th>
                    <th>Amount</th>
                </tr>
                @foreach ($data['deductions'] as $deduction)
                    <tr>
                        <td>{{ $deduction['account'] }}</td>
                        <td>{{ $deduction['cost_center'] }}</td>
                        <td>{{ number_format($deduction['amount'], 2) }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    </div>
    <hr class="border">

    <div class="row">
        <div class="col-12 my-2">
            <h5 class="font-weight-bold">Transaction ID</h5>
        </div>
        <div class="col-6">
            <label>Cheque / Reference No</label>
            <input class="form-control" name="reference_no" value="{{ $data['reference_no'] }}">
        </div>
        <div class="col-6">
            <label>Cheque / Reference Date</label>
            <input type="date" name="reference_date" class="form-control" value="{{ $data['reference_date'] }}">
        </div>
    </div>
    <hr class="border">

    <div class="row">
        <div class="col-12 my-2">
            <h5 class="font-weight-bold">More Information</h5>
        </div>
        <div class="col-12 my-2">
            <label>Remarks</label>

            <textarea cols="30" rows="10" class="form-control" readonly>
                {{ $data['remarks'] }}
            </textarea>
        </div>
    </div>

</form>