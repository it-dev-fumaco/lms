@extends('layout', [
    'namePage' => 'Order Details',
    'activePage' => 'dashboard',
    'user' => isset($user) ? $user : ''
])

@section('page-header')
<div class="content-header pb-2">
    <div class="container-fluid pl-2 pr-2">
        <div class="row">
            <div class="col-sm-6">
                <h3 class="m-0 text-uppercase">Order Details</h3>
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
<div class="container-fluid pl-3 pr-3">
    <div class="row">
        <div class="col-9">
            <div class="card">
                <div class="row p-3">
                    @php
                        $shipping_address = $data->address_shipping;
                    @endphp
                    <div class="col-4">
                        <h5 class="font-weight-bold border-bottom pb-1">Buyer Information</h5>
                        <small class="text-muted d-block mt-1">Customer Name</small>
                        <span class="d-block">{{ $data->customer_first_name }} {{ $data->customer_last_name }}</span>
                        <small class="text-muted d-block mt-1">Payment Method</small>
                        <span class="d-block">{{ $data->payment_method }}</span>
                        <small class="text-muted d-block mt-1">Customer Phone</small>
                        <span class="d-block">+{{ $shipping_address->phone }}</span>
                    </div>
                    <div class="col-8">
                        <h5 class="font-weight-bold border-bottom pb-1">Shipping Information</b></h5>
                        <small class="text-muted d-block mt-1">Detailed Address</small>
                        <span class="d-block">{{ $shipping_address->address1 }}, {{ $shipping_address->address2 }}, {{ $shipping_address->address3 }}, {{ $shipping_address->address4 }}, {{ $shipping_address->address5 }}, {{ $shipping_address->city }}, {{ $shipping_address->country }}</span>
                        <small class="text-muted d-block mt-1">Receiver Name</small>
                        <span class="d-block">{{ $shipping_address->first_name }} {{ $shipping_address->last_name }}</span>
                        <small class="text-muted d-block mt-1">Receiver Phone</small>
                        <span class="d-block">+{{ $shipping_address->phone }}</span>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="row p-3">
                    <div class="col-12">
                        <div class="row">
                            @php
                                $max_status = count($data->statuses) > 0 ? count($data->statuses) - 1 : 0;
                                $status = $data->statuses[$max_status];
                                $status = str_replace('_', ' ', $status);

                                $all_items_exists_in_erp = collect($items)->min('exists_in_erp');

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

                                $order_number = $data->order_number;
                                $laz_url = "https://sellercenter.lazada.com.ph/apps/order/detail?tradeOrderId=${order_number}"
                            @endphp
                            <div class="col-6">
                                <h5>
                                    <b>Order #: <a href="{{ $laz_url }}" target="_blank">{{ $data->order_number }}&nbsp;<i class="fa fa-external-link" style="font-size: 11pt;"></i></a></b> <span class="badge badge-{{ $badge }}" style="text-transform: capitalize;">{{ $status }}</span>
                                </h5>
                            </div>
                            <div class="col-6 text-right">
                                @if ($status == 'pending')
                                <button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#confirm-modal" {{ !$all_items_exists_in_erp ? 'disabled' : null }}>
                                    <i class="fas fa-check-circle"></i> Confirm Order
                                </button>
                                @endif
                                @if ($sales_order && in_array($sales_order['status'], ['To Deliver', 'To Deliver and Bill']) && $status == 'packed' && !$delivery_note)
                                <button class="btn btn-sm btn-info" data-toggle="modal" data-target="#arrange-modal"><i class="fas fa-dolly-flatbed"></i> Ready to Ship</button>
                                @endif
                                @if (in_array($status, ['packed', 'ready to ship']))
                                <button class="btn btn-sm btn-warning" data-toggle="modal" data-target="#print-modal"><i class="fas fa-print"></i> Print AWB</button>
                                @endif
                                @if (!in_array($status, ['pending', 'confirmed', 'packed', 'canceled']))
                                    <button class="btn btn-sm btn-secondary" data-toggle="modal" data-target="#track-order"><i class="fa fa-map-marker"></i> Track Order</button>
                                @endif
                            
                                <div class="modal fade" id="confirm-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                    <form action="/confirm_order" method="POST">
                                        @csrf
                                        <div class="modal-dialog" role="document">
                                            <div class="modal-content">
                                                <div class="modal-header bg-primary">
                                                    <h5 class="modal-title" id="exampleModalLabel">Confirm Order</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                        <span aria-hidden="true">&times;</span>
                                                    </button>
                                                </div>
                                                <div class="modal-body">
                                                    <p class="text-center">Confirm Order <b>{{ $data->order_id }}</b> ?</p>
                                                    <input type="hidden" name="orderId" required value="{{ $data->order_id }}">
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times"></i> Close</button>
                                                    <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Confirm</button>
                                                </div>
                                            
                                            </div>
                                        </div>
                                    </form>
                                </div>
                                <div class="modal fade" id="arrange-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                    <div class="modal-dialog" role="document">
                                        <form action="/ready_to_ship" method="POST">
                                            @csrf
                                            <div class="modal-content">
                                                <div class="modal-header bg-info">
                                                    <h5 class="modal-title">Ready to Ship</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                    <span aria-hidden="true">&times;</span>
                                                    </button>
                                                </div>
                                                <div class="modal-body">
                                                    <p class="text-center">Set Order <b>{{ $data->order_id }}</b>  as "<b>Ready to Ship</b>"?</p>
                                                    <input type="hidden" name="salesOrderId" required value="{{ $sales_order ? $sales_order['name'] : '' }}">
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times"></i> Close</button>
                                                    <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Submit</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                <div class="modal fade text-left" id="register-barcodes-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                    <div class="modal-dialog modal-xl" role="document">
                                        <div class="modal-content">
                                            <form action="/save_barcodes" method="post">
                                                @csrf
                                                <div class="modal-header bg-warning">
                                                    <h5 class="modal-title font-weight-bold">Register Barcodes in ERP</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                        <span aria-hidden="true">&times;</span>
                                                    </button>
                                                </div>
                                                <div class="modal-body">
                                                    <table class="table table-bordered" id="barcodes-table">
                                                        <colgroup>
                                                            <col style="max-width: 33% !important; width: 33% !important;">
                                                            <col style="max-width: 33% !important; width: 33% !important;">
                                                            <col style="max-width: 33% !important; width: 33% !important;">
                                                        </colgroup>
                                                        <tr>
                                                            <th>Item</th>
                                                            <th>Barcode</th>
                                                            <th>ERP Item Code</th>
                                                        </tr>
                                                        @foreach ($items as $item)
                                                            <tr>
                                                                <td>
                                                                    <div class="row">
                                                                        <div class="col-2">
                                                                            <img src="{{ $item['image'] }}" alt="" class="w-100 rounded">
                                                                        </div>
                                                                        <div class="col-10">
                                                                            <span class="d-block font-weight-bold text-left">
                                                                                {{ $item['item_code'] }}
                                                                            </span>
                                                                            <small class="text-justify d-block">{{ $item['name'] }}</small>
                                                                        </div>
                                                                    </div>
                                                                </td>
                                                                <td>
                                                                    <input type="text" class="form-control" name="barcodes[{{ $item['item_code'] }}]" value="{{ $item['item_code'] }}" required>
                                                                </td>
                                                                <td>
                                                                    <select name="item[{{ $item['item_code'] }}]" class="form-control items-selection" style="width: 100%;" required></select>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </table>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times"></i> Close</button>
                                                    <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Save</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <div class="modal fade" id="print-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                    <div class="modal-dialog" role="document">
                                        <div class="modal-content">
                                            <form action="/orders/lazada/utils/print" id="print-form" method="post">
                                                @csrf
                                                <div class="modal-header bg-warning">
                                                    <h5 class="modal-title font-weight-bold">Print AWB</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                        <span aria-hidden="true">&times;</span>
                                                    </button>
                                                </div>
                                                <div class="modal-body">
                                                    <p class="text-center">Print AWB for Order <b>{{ $data->order_id }}</b> ?</p>
                                                    <input type="hidden" name="orderId" required value="{{ $data->order_id }}">
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times"></i> Close</button>
                                                    <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Print</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <div class="modal fade" id="track-order" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                    <div class="modal-dialog" role="document">
                                        <div class="modal-content text-left">
                                            <div class="modal-header bg-secondary">
                                                <h5 class="modal-title font-weight-bold">Track Order</h5>
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <ol class="activity-feed">
                                                    @foreach ($logistics_logs as $log)
                                                        <li class="feed-item">
                                                            <time class="date">{{ $log->event_time }}</time>
                                                            <span class="font-weight-bold">{{ $log->title }}</span> <br>
                                                            <small>{!! $log->description !!}</small>
                                                        </li>
                                                    @endforeach
                                                </ol>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12">
                                <h6 class="d-block text-muted">Created At: {{ Carbon\Carbon::parse($data->created_at)->format('M. d, Y - h:i A') }}</h6>
                                @if (!$all_items_exists_in_erp)
                                    <div class="alert alert-warning p-2 text-center">
                                        <span class="font-weight-bold" style="font-size: 11pt;">
                                            There are Item SKU's not assigned to any Item in ERP. <a href="#" data-toggle="modal" data-target="#register-barcodes-modal">Click here</a> to assign Item SKU's
                                        </span>
                                    </div>
                                @endif
                                <table id="items" class="table table-bordered w-100">
                                    <colgroup>
                                        <col style="width: 35%"><!-- Item -->
                                        <col style="width: 6%"><!-- Qty -->
                                        <col style="width: 10%"><!-- Rate -->
                                        <col style="width: 10%"><!-- Paid Price -->
                                        <col style="width: 15%"><!-- SLA Expiry -->
                                        <col style="width: 12%"><!-- Warehouse Type -->
                                        <col style="width: 10%"><!-- Status -->
                                        <col style="width: 12%"><!-- Picking Status -->
                                    </colgroup>
                                    <thead class="text-dark">
                                        <th class="text-center align-middle">Item Description</th>
                                        <th class="text-center align-middle">Qty</th>
                                        <th class="text-center align-middle">Rate</th>
                                        <th class="text-center align-middle">Paid Price</th>
                                        <th class="text-center align-middle">SLA Expiry</th>
                                        <th class="text-center align-middle">Warehouse Type</th>
                                        <th class="text-center align-middle">Status</th>
                                        <th class="text-center align-middle">Picking Status</th>
                                    </thead>
                                    <tbody>
                                        @foreach ($items as $item)
                                        @php
                                        switch ($item['status']) {
                                            case 'confirmed':
                                                $status = 'primary';
                                                break;
                                            case 'ready_to_ship':
                                            case 'packed':
                                                $status = 'warning';
                                                break;
                                            case 'delivered':
                                            case 'shipped_back_success':
                                                $status = 'success';
                                                break;
                                            case 'shipped':
                                                $status = 'success';
                                                break;
                                            default:
                                                $status = 'secondary';
                                                break;
                                        }

                                        switch ($item['erp_status']) {
                                            case 'For Checking':
                                                $erp_status = 'warning';
                                                break;
                                            case 'Issued':
                                                $erp_status = 'primary';
                                                break;
                                            case 'Pending':
                                                $erp_status = 'secondary';
                                                break;
                                            default:
                                                $erp_status = 'secondary';
                                                break;
                                        }
                                    @endphp
                                        <tr>
                                            <td class="align-middle">
                                                <div class="row">
                                                    <div class="col-2">
                                                        <img src="{{ $item['image'] }}" alt="" class="w-100 rounded">
                                                    </div>
                                                    <div class="col-10">
                                                        <span class="d-block font-weight-bold text-left">
                                                            @if (!$item['exists_in_erp'])
                                                                <small class="font-italic text-danger">Item SKU not assigned in ERP</small> <br>
                                                            @endif
                                                            {{ $item['sku'] }}
                                                            @if ($item['item_code'] != $item['sku'])
                                                                &nbsp;<span class="badge badge-primary">{{ $item['item_code'] }}</span>
                                                            @endif
                                                        </span>
                                                        <small class="text-justify d-block">{{ $item['name'] }}</small>
                                                        <small class="text-muted text-left d-block">{{ $item['variation'] }}</small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-center align-middle">{{ $item['qty'] }}</td>
                                            <td class="text-center align-middle">₱ {{ number_format($item['rate'], 2) }}</td>
                                            <td class="text-center align-middle">₱ {{ number_format($item['paid_price'], 2) }}</td>
                                            <td class="text-center align-middle">{{ Carbon\Carbon::parse($item['sla_time_stamp'])->format('M. d, Y - h:i A') }}</td>
                                            <td class="text-center align-middle">{{ $item['warehouse_code'] }}</td>
                                            <td class="text-center align-middle">
                                                <span class="badge badge-{{ $status }}" style="text-transform: capitalize">{{ $item['status'] }}</span>
                                            </td>
                                            <td class="text-center align-middle">
                                                <span class="badge badge-{{ $erp_status }}" style="text-transform: capitalize">{{ $item['erp_status'] }}</span>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-3">
            <div class="card">
                <div class="row p-3">
                    <div class="col-12">
                        <h5 class="font-weight-bold border-bottom pb-1">ERP Information</h4>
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
                                        $so_badge = 'danger';
                                        break;
                                    default:
                                        $so_badge = 'secondary';
                                        break;
                                }
    
                                $owner = explode('@', $sales_order['owner']);
                                $owner = str_replace('.', ' ', $owner[0]);

                                $so_url = config('erp.base_url').'/app/sales-order/'.$sales_order['name'];
                            @endphp
                            <small class="text-muted d-block">Sales Order</small>
                            <span class="font-weight-bold d-block mb-1">
                                <span id="sales-order"><a href="{{ $so_url }}" target="_blank">{{ $sales_order['name'] }}&nbsp;<i class="fa fa-external-link" style="font-size: 9pt;"></i></a></span>
                                <span class="badge badge-{{ $so_badge }}">{{ str_replace('_', ' ', $sales_order['status']) }}</span>
                            </span>
                            <small class="text-muted d-block">Created By</small>
                            <span class="text-capitalize d-block mb-1">{{ $owner }}</span>
                            <small class="text-muted d-block">Created At</small>
                            <span>{{ Carbon\Carbon::parse($sales_order['creation'])->format('M. d, Y - h:i A') }}</span>
                        @else
                            <small class="text-muted text-center text-uppercase d-block">No Sales Order found</small>
                        @endif
                        @if ($delivery_note)
                        <hr>
                            @php
                                switch ($delivery_note['status']) {
                                    case 'Approved':
                                        $dr_badge = 'success';
                                        break;
                                    case 'Draft':
                                        $dr_badge = 'danger';
                                        break;
                                    default:
                                        $dr_badge = 'secondary';
                                        break;
                                }
    
                                $owner = explode('@', $delivery_note['owner']);
                                $owner = str_replace('.', ' ', $owner[0]);

                                $dr_url = config('erp.base_url').'/app/delivery-note/'.$delivery_note['name'];
                            @endphp
                            <small class="text-muted d-block">Delivery Receipt</small>
                            <span class="font-weight-bold d-block mb-1">
                                <span id="delivery-note"><a href="{{ $dr_url }}" target="_blank">{{ $delivery_note['name'] }}&nbsp;<i class="fa fa-external-link" style="font-size: 9pt;"></i></a></span>
                                <span class="badge badge-{{ $dr_badge }}">{{ $delivery_note['status'] }}</span>
                            </span>
                            <small class="text-muted d-block">Created By</small>
                            <span class="text-capitalize d-block mb-1">{{ $owner }}</span>
                            <small class="text-muted d-block">Created At</small>
                            <span>{{ Carbon\Carbon::parse($delivery_note['creation'])->format('M. d, Y - h:i A') }}</span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="row p-3">
                    <div class="col-12">
                        <h5 class="font-weight-bold border-bottom pb-1">Payment Information</h5>
                        <div class="row pt-3">
                            <div class="col-6 text-muted">Payment Method </div>
                            <div class="col-6 text-right mb-2">{{ $data->payment_method }}</div>
                            <div class="col-6 text-muted">Subtotal </div>
                            <div class="col-6 text-right mb-2">₱ {{ number_format($data->price, 2) }}</div>
                            <div class="col-6 text-muted">Discount Total </div>
                            <div class="col-6 text-right mb-2">- ₱ {{ number_format($data->voucher, 2) }}</div>
                            <div class="col-6 text-muted">Shipping Fee </div>
                            <div class="col-6 text-right mb-2">₱ {{ number_format($data->shipping_fee, 2) }}</div>
                            <div class="col-6" style="font-size: 14pt;"><b>Grand Total </b></div>
                            <div class="col-6 text-right mb-2" style="font-size: 14pt;"><b>₱ {{ number_format(($data->price - $data->voucher) + $data->shipping_fee, 2) }}</b>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
    <script>
        $(document).ready(function (){
            const showNotification = (color, message, icon) => {
                $.notify({
                    icon: icon,
                    message: message
                },{
                    type: color,
                    timer: 500,
                    z_index: 1060,
                    placement: {
                        from: 'top',
                        align: 'center'
                    }
                })
            }
            $(document).on('submit', '#print-form', function (e){
                e.preventDefault()
                const form = $(this)
                $.ajax({
                    type: 'POST',
                    url: form.attr('action'),
                    data: form.serialize(),
                    success: (response) => {
                        window.open(response.url, "_blank")
                        $('#print-modal').modal('hide')
                    },
                    error: (error, xhr, e) => {
                        showNotification("danger", 'An error occured while loading lazada orders.', "fa fa-info")
                    }
                })
            })

            $('.items-selection').select2({
				placeholder: 'Select an Item Code',
                dropdownParent: $('#register-barcodes-modal'),
				ajax: {
					url: '/get_items',
					method: 'GET',
					dataType: 'json',
					data: (data) => {
						return {
							q: data.term // search term
						};
					},
					processResults: (response) => {
						return {
							results: response.items
						};
					},
					cache: true
				}
			});
        })
    </script>
@endsection

@section('style')
    <style>
        #items td, #items thead th{
            text-align: center;
        }

        :root {
            --brand-primary: #50bced;   /* Blue */
            --brand-secondary: #007BFF; /* Orange */
        }

        .activity-feed {
            padding: 15px;
            list-style: none;
        }

        .activity-feed .feed-item {
            position: relative;
            padding-bottom: 20px;
            padding-left: 30px;
            border-left: 2px solid #e4e8eb;
        }

        .activity-feed .feed-item:last-child {
            border-color: transparent;
        }

        .activity-feed .feed-item::after {
            content: "";
            display: block;
            position: absolute;
            top: 0;
            left: -6px;
            width: 10px;
            height: 10px;
            border-radius: 6px;
            background: #fff;
            border: 1px solid var(--brand-secondary);
        }

        .activity-feed .feed-item .date {
            display: block;
            position: relative;
            top: -5px;
            color: #8c96a3;
            text-transform: uppercase;
            font-size: 13px;
        }

        .activity-feed .feed-item .text {
            position: relative;
            top: -3px;
        }

        .select2-container .select2-selection--single .select2-selection__rendered{
            max-width: 350px !important
        }
    </style>
@endsection
