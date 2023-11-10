@extends('layout', [
    'namePage' => 'Order Details',
    'activePage' => 'dashboard',
    'user' => isset($user) ? $user : ''
])

@section('page-header')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Order Details</h1>
            </div><!-- /.col -->
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="#">Home</a></li>
                    <li class="breadcrumb-item"><a href="/">Order List</a></li>
                    <li class="breadcrumb-item active">{{ $data->order_number }}</li>
                </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
    </div><!-- /.container-fluid -->
</div>
@endsection

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-9 pl-3 pr-3">
            <div class="row p-3 rounded shadow bg-white">
                @php
                    $shipping_address = $data->address_shipping;
                @endphp
                <div class="col-4">
                    <h4><b>Buyer Information</b></h4>
                    <small class="text-muted">Customer Name</small> <br>
                    <span>{{ $data->customer_first_name }} {{ $data->customer_last_name }}</span>
                    <br>
                    <small class="text-muted">Payment Method</small> <br>
                    <span>{{ $data->payment_method }}</span>
                    <br>
                    <small class="text-muted">Customer Phone</small> <br>
                    <span>+{{ $shipping_address->phone }}</span>
                </div>

                <div class="col-8">
                    <h4><b>Shipping Information</b></h4>
                    <small class="text-muted">Detailed Address</small> <br>
                    <span>{{ $shipping_address->address1 }}, {{ $shipping_address->address2 }}, {{ $shipping_address->address3 }}, {{ $shipping_address->address4 }}, {{ $shipping_address->address5 }}, {{ $shipping_address->city }}, {{ $shipping_address->country }}</span>
                    <br>
                    <small class="text-muted">Receiver Name</small> <br>
                    <span>{{ $shipping_address->first_name }} {{ $shipping_address->last_name }}</span>
                    <br>
                    <small class="text-muted">Receiver Phone</small> <br>
                    <span>+{{ $shipping_address->phone }}</span>
                </div>
            </div>

            <div class="row p-3 mt-3 rounded shadow bg-white">
                <div class="col-12">
                    <div class="row">
                        @php
                            $max_status = count($data->statuses) > 0 ? count($data->statuses) - 1 : 0;
                            $status = $data->statuses[$max_status];
                            $status = str_replace('_', ' ', $status);

                            switch ($data->statuses[$max_status]) {
                                case 'confirmed':
                                    $badge = 'primary';
                                    break;
                                case 'ready_to_ship':
                                case 'packed':
                                    $badge = 'warning';
                                    break;
                                case 'shipped_back_success':
                                case 'delivered':
                                    $badge = 'success';
                                    break;
                                case 'shipped':
                                    $badge = 'info';
                                    break;
                                default:
                                    $badge = 'secondary';
                                    break;
                            }
                        @endphp
                        <div class="col-6">
                            <h4><b>Order Number: {{ $data->order_number }}</b> <span class="badge badge-{{ $badge }}" style="text-transform: capitalize; font-size: 9pt;">{{ $status }}</span></h4>
                        </div>
                        <div class="col-6 text-right">
                            <button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#confirm-modal">Confirm Order</button>
                            <button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#arrange-modal" disabled>Arrange Shipment</button>
                            <button class="btn btn-sm btn-secondary" data-toggle="modal" data-target="#cancel-modal">Cancel Order</button>

                            <div class="modal fade" id="confirm-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="exampleModalLabel">Confirm Order</h5>
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <div class="modal-body">
                                            ...
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                            <button type="button" class="btn btn-primary">Save changes</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="modal fade" id="arrange-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="exampleModalLabel">Arrange Shipment</h5>
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <div class="modal-body">
                                            ...
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                            <button type="button" class="btn btn-primary">Save changes</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="modal fade" id="cancel-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="exampleModalLabel">Cancel Order</h5>
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <div class="modal-body">
                                            ...
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                            <button type="button" class="btn btn-primary">Save changes</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <h6 class="d-block text-muted">Created At: {{ Carbon\Carbon::parse($data->created_at)->format('M. d, Y - h:i A') }}</h6>
                    <table id="items" class="table table-bordered w-100"></table>
                </div>
            </div>
        </div>

        <div class="col-3 pl-3 pr-3">
            <div class="row p-3 rounded shadow bg-white">
                <div class="col-12">
                    <h4><b>ERP Information</b></h4>
                    @if ($sales_order)
                        @php
                            switch ($sales_order['status']) {
                                case 'Completed':
                                    $so_badge = 'success';
                                    break;
                                case 'To Bill':
                                case 'To Deliver':
                                case 'To Deliver and Bill':
                                    $so_badge = 'warning';
                                    break;
                                case 'Draft':
                                    $so_badge = 'primary';
                                    break;
                                default:
                                    $so_badge = 'secondary';
                                    break;
                            }

                            $owner = explode('@', $sales_order['owner']);
                            $owner = str_replace('.', ' ', $owner[0]);
                        @endphp
                        <small class="text-muted">Sales Order</small><br>
                        <span class="font-weight-bold">
                            <span id="sales-order">{{ $sales_order['name'] }}</span>
                            <span class="badge badge-{{ $so_badge }}">{{ $sales_order['status'] }}</span>
                        </span>
                        <br>
                        <small class="text-muted">Created by</small> <br>
                        <span style="text-transform: capitalize;">{{ $owner }}</span>
                        <br>
                        <small class="text-muted">Created at</small> <br>
                        <span>{{ Carbon\Carbon::parse($sales_order['creation'])->format('M. d, Y - h:i A') }}</span>
                    @else
                        <small class="text-muted text-center">No Sales Order found.</small>
                    @endif
                    <hr>
                    @if ($delivery_note)
                        @php
                            switch ($delivery_note['status']) {
                                case 'Approved':
                                    $dr_badge = 'success';
                                    break;
                                case 'Draft':
                                    $dr_badge = 'primary';
                                    break;
                                default:
                                    $dr_badge = 'secondary';
                                    break;
                            }

                            $owner = explode('@', $delivery_note['owner']);
                            $owner = str_replace('.', ' ', $owner[0]);
                        @endphp
                        <small class="text-muted">Sales Order</small><br>
                        <span class="font-weight-bold">
                            <span id="sales-order">{{ $delivery_note['name'] }}</span>
                            <span class="badge badge-{{ $dr_badge }}">{{ $delivery_note['status'] }}</span>
                        </span>
                        <br>
                        <small class="text-muted">Created by</small> <br>
                        <span style="text-transform: capitalize;">{{ $owner }}</span>
                        <br>
                        <small class="text-muted">Created at</small> <br>
                        <span>{{ Carbon\Carbon::parse($delivery_note['creation'])->format('M. d, Y - h:i A') }}</span>
                    @else
                        <small class="text-muted text-center">No Delivery Note found.</small>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3 pl-2 pr-2">
        <div class="col-4 p-3 rounded shadow bg-white">
            <h4><b>Payment Information</b></h4>

            <div class="row pt-3">
                <div class="col-6 offset-3">Payment Method </div>
                <div class="col-3 text-right mb-3">{{ $data->payment_method }}</div>

                <div class="col-6 offset-3">Subtotal </div>
                <div class="col-3 text-right mb-3">₱ {{ $data->price }}</div>

                <div class="col-6 offset-3">Discount Total </div>
                <div class="col-3 text-right mb-3">- ₱ {{ $data->voucher }}</div>

                <div class="col-6 offset-3">Shipping Fee </div>
                <div class="col-3 text-right mb-3">₱ {{ $data->shipping_fee }}</div>

                <div class="col-6 offset-3" style="font-size: 14pt;"><b>Grand Total </b></div>
                <div class="col-3 text-right mb-3" style="font-size: 14pt;"><b>₱ {{ ($data->price - $data->voucher) + $data->shipping_fee }}</b>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('style')
    <style>
        #items td, #items thead th{
            text-align: center;
        }
    </style>
@endsection

@section('script')
<script>
    $(document).ready(function () {
        const packing_slip_number = '{{ $packing_slip_number }}'
        $('#items').DataTable({
            ajax: {
                url: `/orders/lazada/{{ $data->order_number }}/items`,
                data: (d) => {
                    d.packing_slip_number = packing_slip_number
                    return d
                },
                dataSrc: ''
            },
            columns: [
                {
                    "title": "Item",
                    "render": function (data, type, row) {
                        return '<img src="' + data + '" width="75" height="75">';
                    },
                    "data": "image"
                },
                {
                    "title": "",
                    "render": function (data, type, row) {
                        return `<a href="${row.product_detail_url}" target="_blank">` +
                            `<b>${row.item_code}</b>&nbsp;${row.name}</a><br/>` +
                            `<small class="text-muted">${row.variation}</small>`
                    },
                    "data": null,
                    className: 'text-justify'
                },
                { "title": "Qty", "data": "qty" },
                {
                    "title": "Rate",
                    "render": function (data, type, row) {
                        return `<span style="white-space: nowrap">₱ ${parseFloat(data).toFixed(2)}</span>`
                    },
                    "data": "rate"
                },
                {
                    "title": "Paid Price",
                    "render": function (data, type, row) {
                        return `<span style="white-space: nowrap">₱ ${parseFloat(data).toFixed(2)}</span>`
                    },
                    "data": "paid_price"
                },
                {
                    "title": "Delivery Date",
                    "render": function (data, type, row) {
                        if (type === 'display' || type === 'filter') {
                            var date = moment(data);
                            return date.format("MMM. D, YYYY - h:mm a");
                        }
                        return data;
                    },
                    "data": "delivery_date"
                },
                {
                    "title": "SLA Expiry",
                    "render": function (data, type, row) {
                        if (type === 'display' || type === 'filter') {
                            var date = moment(data);
                            return date.format("MMM. D, YYYY - h:mm a");
                        }
                        return data;
                    },
                    "data": "sla_time_stamp"
                },
                {
                    "title": "Warehouse Type",
                    "data": "warehouse_code"
                },
                {
                    "title": "Status",
                    "data": "status",
                    "render": function (data, type, row){
                        const badges = {
                            pending: 'secondary', 
                            confirmed: 'primary', 
                            canceled: 'secondary', 
                            ready_to_ship: 'warning', 
                            packed: 'warning', 
                            delivered: 'success', 
                            shipped: 'info', 
                            shipped_back_success: 'success', 
                            lost_by_3pl: 'secondary'
                        }

                        const status = data.replace(/_/g, ' ')

                        if (badges[data]) {
                            return `<span class="badge badge-${badges[data]}" style="text-transform: capitalize">${status}</span>`
                        }else{
                            return data
                        }
                    }
                },
                {
                    "title": "Picking Status",
                    "data": "erp_status",
                    "render": function (data, type, row){
                        const badges = {
                            'For Checking': 'warning', 
                            'Issued': 'primary',
                            'Pending': 'secondary'
                        }

                        if (badges[data]) {
                            return `<span class="badge badge-${badges[data]}" style="text-transform: capitalize">${data}</span>`
                        }else{
                            return data
                        }
                    }
                }
            ],
            paging: false,
            lengthChange: false,
            searching: false,
            info: false
        });
    });
</script>
@endsection