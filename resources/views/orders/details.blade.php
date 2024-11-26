@extends('layout', [
    'namePage' => 'Order Details',
    'activePage' => $platform."_orders"
])
@php
    $user = $group = null;
    if(Session::has('logged_user')){
        $user_data = Session::get("logged_user");
        $username = isset($user_data['username']) ? ucwords(str_replace('.', ' ', $user_data['username'])) : null;
        $user = isset($user_data['name']) ? $user_data['name'] : $username;
        $group = $user_data['user_group'];
    }

    $is_production = Session::has('is_production') ? Session::get('is_production') : false;
@endphp
@section('page-header')
<div class="content-header pb-2">
    <div class="container-fluid pl-2 pr-2">
        <div class="row">
            <div class="col-sm-6">
                <h3 class="m-0 text-uppercase">Order Details</h3>
            </div><!-- /.col -->
            <div class="col-sm-6 font-responsive">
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
        <div class="col-12 col-md-8">
            <div class="card font-responsive min-height-230px">
                <div class="row p-3">
                    @php
                        $shipping_address = $data->address_shipping;

                        $address_line_1_arr = [$shipping_address->address1, $shipping_address->address2, $shipping_address->address3, $shipping_address->address4];
                        $address_line_1 = collect($address_line_1_arr)->filter()->implode(', ');

                        $address_line_2_arr = [$shipping_address->address5, $shipping_address->city, $shipping_address->country];
                        $address_line_2 = collect($address_line_2_arr)->filter()->implode(', ');
                    @endphp
                    <div class="col-12 col-md-4">
                        <h5 class="font-weight-bold border-bottom pb-1">Buyer Information</h5>
                        <small class="text-muted d-block mt-1">Customer Name</small>
                        <span class="d-block">{{ $data->customer_name }}</span>
                        <small class="text-muted d-block mt-1">Customer Phone</small>
                        <span class="d-block">+{{ $shipping_address->phone }}</span>
                    </div>
                    <div class="col-12 col-md-5 pt-4 pt-md-0">
                        <h5 class="font-weight-bold border-bottom pb-1">Shipping Information</b></h5>
                        <small class="text-muted d-block mt-1">Detailed Address</small>
                        <span class="d-block">{{ $address_line_1 ? "$address_line_1," : '-' }}</span>
                        <span class="d-block">{{ $address_line_2 }}</span>
                        <small class="text-muted d-block mt-1">Receiver Name</small>
                        <span class="d-block">{{ $shipping_address->full_name }} (+{{ $shipping_address->phone }})</span>
                    </div>
                    @if (!$is_production)
                        <div class="col-12 col-md-3 pt-4 pt-md-0 text-center">
                            <h5 class="font-weight-bold pb-1 border-bottom">Grand Total</b></h5>
                            <h3 class="font-weight-bolder">₱ {{ number_format($data->price, 2) }}</h3>
                            <small class="d-block mt-3 text-muted">Payment Method</small>
                            <span class="d-block font-weight-bold">{{ $data->payment_method }}</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @php
            $max_status = count($data->statuses) > 0 ? count($data->statuses) - 1 : 0;
            $status = $data->statuses[$max_status];
            $status = $status == 'delivered' && $sales_invoice ? 'Completed' : $status;
            $status = str_replace('_', ' ', $status);

            if($platform == 'tiktok' && $status == 'pending' && $sales_order){
                $status = 'packed';
            }

            $all_items_exists_in_erp = collect($exists_in_erp)->min();

            switch ($status) {
                case 'confirmed':
                case 'shipped_back_success':
                case 'shipped':
                    $badge = 'primary';
                    break;
                case 'ready_to_ship':
                case 'ready to ship':
                case 'packed':
                    $badge = 'warning';
                    break;
                case 'delivered':
                    $badge = 'info';
                    break;
                case 'Completed':
                    $badge = 'success';
                    break;
                case 'canceled':
                    $badge = 'danger';
                    break;  
                default:
                    $badge = 'secondary';
                    break;
            }

            $order_number = $data->order_number;
            switch ($platform) {
                case 'lazada':
                    $platform_url = "https://sellercenter.lazada.com.ph/apps/order/detail?tradeOrderId=$order_number";
                    $icon = 'Lazada-Logo 2.png';
                    break;
                default:
                    $platform_url = "https://seller-ph.tiktok.com/order/detail?order_no=$order_number&shop_region=PH";
                    $icon = 'tiktok-logo-3.png';
                    break;
            }
            
        @endphp

        <div class="col-12 col-md-4">
            <div class="card font-responsive min-height-230px">
                <div class="row p-3">
                    <div class="col-12">
                        <h5 class="font-weight-bold border-bottom mb-2 pb-1">ERP Information</h4>
                    </div>
                    @if ($sales_order)
                        <div class="col-4">
                            @php
                                $sales_order['status'] = $delivery_return ? 'Return' : $sales_order['status'];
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
                                <span id="sales-order"><a href="{{ $so_url }}" target="_blank">{{ $sales_order['name'] }}&nbsp;<i class="fa fa-external-link font-size-9pt"></i></a></span>
                                <span class="badge badge-{{ $so_badge }}">{{ str_replace('_', ' ', $sales_order['status']) }}</span>
                            </span>
                            <small class="text-muted d-block">Created By</small>
                            <span class="text-capitalize d-block mb-1">{{ $owner }}</span>
                            <small class="text-muted d-block">Created At</small>
                            <small>{{ Carbon\Carbon::parse($sales_order['creation'])->format('M. d, Y - h:i A') }}</small>
                        </div>
                    @else
                        @if (in_array($status, ['packed', 'delivered']) && $all_items_exists_in_erp && !$is_production)
                            <div class="col-12 text-center">
                                <a href="#" class="text-uppercase mb-0" data-toggle="modal" data-target="#sync-order-to-erp-modal">
                                    <small><i class="fa fa-plus font-size-8pt"></i>&nbsp;&nbsp;Create Sales Order</small>
                                </a>
                            </div>
                            <div class="modal fade" id="sync-order-to-erp-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content text-left">
                                        <form action="/create/sales_order" class="trigger-form" method="post">
                                            @csrf
                                            <div class="modal-header bg-success">
                                                <h5 class="modal-title font-weight-bold">Create a Sales Order</h5>
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body text-center">
                                                <p>Create a Sales Order from <b>Order#: {{ $data->order_number }}</b>?</p>
                                                <input type="hidden" name="order_number" value="{{ $data->order_number }}">
                                                <input type="hidden" name="platform" value="{{ $platform }}">
                                                
                                                <div class="action-preloader spinner-border spinner-border-sm d-none" role="status">
                                                    <span class="sr-only">Loading...</span>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times"></i> Close</button>
                                                <button type="submit" class="btn btn-primary">
                                                    <i class="fa fa-plus"></i> Create
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="col-12 text-center">
                                <small class="text-muted text-center text-uppercase d-block">No Sales Order found</small>
                            </div>
                        @endif
                    @endif
                    @if ($delivery_note)
                        <div class="col-4">
                            @php
                                $delivery_note['status'] = $delivery_return ? 'Return' : $delivery_note['status'];
                                switch ($delivery_note['status']) {
                                    case 'Approved':
                                    case 'Completed':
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
                                <span id="delivery-note"><a href="{{ $dr_url }}" target="_blank">{{ $delivery_note['name'] }}&nbsp;<i class="fa fa-external-link font-size-9pt"></i></a></span>
                                <span class="badge badge-{{ $dr_badge }}">{{ $delivery_note['status'] }}</span>
                            </span>
                            <small class="text-muted d-block">Created By</small>
                            <span class="text-capitalize d-block mb-1">{{ $owner }}</span>
                            <small class="text-muted d-block">Created At</small>
                            <small>{{ Carbon\Carbon::parse($delivery_note['creation'])->format('M. d, Y - h:i A') }}</small>
                        </div>
                    @elseif($sales_order)
                        <div class="col-8">
                            <div class="col-12 text-center">
                                <a href="#" class="text-uppercase mb-0" data-toggle="modal" data-target="#create-dr-modal">
                                    <small><i class="fa fa-plus font-size-8pt"></i>&nbsp;&nbsp;Create Delivery Receipt</small>
                                </a>
                            </div>
                            <div class="modal fade" id="create-dr-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content text-left">
                                        <form action="/create/delivery_receipt" class="trigger-form" method="post">
                                            @csrf
                                            <div class="modal-header bg-success">
                                                <h5 class="modal-title font-weight-bold">Create a Delivery Receipt</h5>
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body text-center">
                                                <p>Create a Delivery Receipt for <b>Sales Order#: {{ $sales_order['name'] }}</b>?</p>
                                                <input type="hidden" name="sales_order" value="{{ $sales_order['name'] }}">
                                                
                                                <div class="action-preloader spinner-border spinner-border-sm d-none" role="status">
                                                    <span class="sr-only">Loading...</span>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times"></i> Close</button>
                                                <button type="submit" class="btn btn-primary">
                                                    <i class="fa fa-plus"></i> Create
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                    @if ($delivery_return)
                        <div class="col-4">
                            @php
                                switch ($delivery_return['status']) {
                                    case 'Approved':
                                    case 'Completed':
                                        $dr_badge = 'success';
                                        break;
                                    case 'Draft':
                                        $dr_badge = 'danger';
                                        break;
                                    default:
                                        $dr_badge = 'secondary';
                                        break;
                                }

                                $owner = explode('@', $delivery_return['owner']);
                                $owner = str_replace('.', ' ', $owner[0]);

                                $dr_url = config('erp.base_url').'/app/delivery-note/'.$delivery_return['name'];
                            @endphp
                            <small class="text-muted d-block">Delivery Return</small>
                            <span class="font-weight-bold d-block mb-1">
                                <span id="delivery-note"><a href="{{ $dr_url }}" target="_blank">{{ $delivery_return['name'] }}&nbsp;<i class="fa fa-external-link font-size-9pt"></i></a></span>
                                <span class="badge badge-{{ $dr_badge }}">{{ $delivery_return['status'] }}</span>
                            </span>
                            <small class="text-muted d-block">Created By</small>
                            <span class="text-capitalize d-block mb-1">{{ $owner }}</span>
                            <small class="text-muted d-block">Created At</small>
                            <small>{{ Carbon\Carbon::parse($delivery_return['creation'])->format('M. d, Y - h:i A') }}</small>
                        </div>
                    @elseif(!$delivery_return && $sales_invoice)
                        {{-- Display Sales Invoice information if there are no DR for returns --}}
                        <div class="col-4">
                            @php
                                switch ($sales_invoice['status']) {
                                    case 'Paid':
                                        $si_badge = 'success';
                                        break;
                                    case 'Unpaid':
                                        $si_badge = 'warning';
                                        break;
                                    case 'Draft':
                                    case 'Overdue':
                                    case 'Return':
                                        $si_badge = 'danger';
                                        break;
                                    default:
                                        $si_badge = 'secondary';
                                        break;
                                }
    
                                $owner = explode('@', $sales_invoice['owner']);
                                $owner = str_replace('.', ' ', $owner[0]);

                                $si_url = config('erp.base_url').'/app/sales-invoice/'.$sales_invoice['name'];
                            @endphp
                            <small class="text-muted d-block">Sales Invoice</small>
                            <span class="font-weight-bold d-block mb-1">
                                <span id="delivery-note"><a href="{{ $si_url }}" target="_blank">{{ $sales_invoice['name'] }}&nbsp;<i class="fa fa-external-link font-size-9pt"></i></a></span>
                                <span class="badge badge-{{ $si_badge }}">{{ $sales_invoice['status'] }}</span>
                            </span>
                            <small class="text-muted d-block">Created By</small>
                            <span class="text-capitalize d-block mb-1">{{ $owner }}</span>
                            <small class="text-muted d-block">Created At</small>
                            <small>{{ Carbon\Carbon::parse($sales_invoice['creation'])->format('M. d, Y - h:i A') }}</small>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="row p-3">
                    <div class="col-12">
                        <div class="row">
                            <div class="col-12 col-md-6">
                                <div class="row">
                                    <div class="col-1 d-flex justify-content-center align-items-center">
                                        <img src='{{ asset("images/$icon") }}' alt="" class="w-100">
                                    </div>
                                    <div class="col-11">
                                        <h5>
                                            <b>Order #: <a href="{{ $platform_url }}" target="_blank">{{ $data->order_number }} <i class="fa fa-external-link font-size-11pt"></i></a></b>&nbsp;&nbsp;<span class="text-capitalize badge badge-{{ $badge }}">{{ $status }}</span>
                                        </h5>
                                        <h6 class="d-block text-muted">Created At: {{ Carbon\Carbon::parse($data->created_at)->format('M. d, Y - h:i A') }}</h6>
                                    </div>
                                    <div class="col-12 py-2">
                                        @if(in_array($data->status, ['returned', 'canceled']))
                                            <small class="text-muted d-block mt-1">Reason for Cancellation/Return: {{ isset($data->cancel_reason) ? $data->cancel_reason : '-' }}</small>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-md-6 text-md-right">
                                @if (!$is_production)
                                    @if ($status == 'pending')
                                        <button class="btn btn-sm btn-primary font-responsive" data-toggle="modal" data-target="#confirm-modal" {{ !$all_items_exists_in_erp ? 'disabled' : null }}>
                                            <i class="fas fa-check-circle"></i> Confirm Order
                                        </button>

                                        <div class="modal fade" id="confirm-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                            <form action="/orders/{{ $platform }}/confirm_order" class="trigger-form" method="POST">
                                                @csrf
                                                <div class="modal-dialog" role="document">
                                                    <div class="modal-content">
                                                        <div class="modal-header bg-primary">
                                                            <h5 class="modal-title" id="exampleModalLabel">Confirm Order</h5>
                                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                                <span aria-hidden="true">&times;</span>
                                                            </button>
                                                        </div>
                                                        <div class="modal-body text-center">
                                                            <p>Confirm Order <b>{{ $data->order_id }}</b> ?</p>
                                                            <input type="hidden" name="orderId" required value="{{ $data->order_id }}">
                                                            <input type="hidden" name="platform" required value="{{ $platform }}">
                                                            <div class="callout callout-info">
                                                                <small><b>* Note: Confirming this order will automatically generate<br/>an approved Sales Order and a Draft Delivery Receipt</b></small>
                                                            </div>

                                                            <div class="text-center">
                                                                <div class="action-preloader spinner-border spinner-border-sm d-none" role="status">
                                                                    <span class="sr-only">Loading...</span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times"></i> Close</button>
                                                            <button type="submit" class="btn btn-primary trigger-preloader"><i class="fas fa-check"></i> Confirm</button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>
                                    @endif
                                    @if ($sales_order && in_array($sales_order['status'], ['To Deliver', 'To Deliver and Bill', 'To Bill']) && $status == 'packed' && $isPickingSlipSubmitted)
                                        <button class="btn btn-sm btn-primary font-responsive" data-toggle="modal" data-target="#arrange-modal">
                                            <i class="fas fa-dolly-flatbed"></i> Ready to Ship
                                        </button>

                                        <div class="modal fade" id="arrange-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                            <div class="modal-dialog" role="document">
                                                <form action="/ready_to_ship" class="trigger-form" method="POST">
                                                    @csrf
                                                    <div class="modal-content">
                                                        <div class="modal-header bg-info">
                                                            <h5 class="modal-title">Ready to Ship</h5>
                                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                            <span aria-hidden="true">&times;</span>
                                                            </button>
                                                        </div>
                                                        <div class="modal-body text-center">
                                                            <p>Set Order <b>{{ $data->order_id }}</b>  as "<b>Ready to Ship</b>"?</p>
                                                            <div class="d-none">
                                                                <input type="text" name="drNoteId" required value="{{ $delivery_note ? $delivery_note['name'] : '' }}">
                                                                <input type="text" name="orderId" required value="{{ $data->order_id }}">
                                                                <input type="text" name="platform" required value="{{ $platform }}">
                                                                <input type="text" name="salesOrderId" value="{{ $sales_order['name'] }}">
                                                            </div>
                                                            <div class="callout callout-info">
                                                                <small><b>* Note: Updating this order will automatically submit its Delivery Receipt</b></small>
                                                            </div>

                                                            <div class="text-center">
                                                                <div class="action-preloader spinner-border spinner-border-sm d-none" role="status">
                                                                    <span class="sr-only">Loading...</span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times"></i> Close</button>
                                                            <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Submit</button>
                                                        </div>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    @endif 

                                    @if (in_array($status, ['delivered']) && $sales_order && !$sales_invoice)
                                        <button class="btn btn-sm btn-success font-responsive" data-toggle="modal" data-target="#create-si-modal">
                                            <i class="fas fa-check"></i> Complete Order
                                        </button>

                                        <div class="modal fade" id="create-si-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                            <div class="modal-dialog" role="document">
                                                <div class="modal-content text-left">
                                                    <form action="/create/sales_invoice" class="trigger-form" method="post">
                                                        @csrf

                                                        <div class="modal-header bg-success">
                                                            <h5 class="modal-title" id="exampleModalLabel">Complete Order</h5>
                                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                                <span aria-hidden="true">&times;</span>
                                                            </button>
                                                        </div>
                                                        <div class="modal-body text-center">
                                                            <p>Complete <b>Order {{ $data->order_number }}</b>?</p>
                                                            <input type="hidden" name="salesOrderId" value="{{ $sales_order['name'] }}">
                                                            <div class="callout callout-info">
                                                                <small><b>* Note: Completing this order will automatically generate a submitted Sales Invoice</b></small>
                                                            </div>

                                                            <div class="text-center">
                                                                <div class="action-preloader spinner-border spinner-border-sm d-none" role="status">
                                                                    <span class="sr-only">Loading...</span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times"></i> Close</button>
                                                            <button type="submit" class="btn btn-success"><i class="fas fa-check"></i> Submit</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    @endif

                                    @if (($sales_order && $sales_order->docstatus == 1) || ($delivery_note && $delivery_note->docstatus == 1) || ($sales_invoice && $sales_invoice->docstatus == 1) || !in_array($status, ['canceled', 'shipped']))
                                        <button class="btn btn-sm btn-danger font-responsive" data-toggle="modal" data-target="#cancel-modal">
                                            <i class="fa fa-times"></i> Cancel Order
                                        </button>

                                        <div class="modal fade" id="cancel-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                            <div class="modal-dialog" role="document">
                                                <form action="/cancel_order" class="trigger-forms" method="POST">
                                                    @csrf
                                                    <div class="modal-content">
                                                        <div class="modal-header bg-danger">
                                                            <h5 class="modal-title">Cancel Order</h5>
                                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                            <span aria-hidden="true">&times;</span>
                                                            </button>
                                                        </div>
                                                        <div class="modal-body text-center">
                                                            <p>Cancel Order <b>{{ $data->order_id }}</b>?</p>
                                                            <div class="d-none">
                                                                <input type="text" name="orderId" required value="{{ $data->order_id }}">
                                                                <input type="text" name="platform" required value="{{ $platform }}">
                                                            </div>
                                                            <div class="callout callout-danger">
                                                                <small><b>* Note: This action cannot be undone</b></small>
                                                            </div>

                                                            @if ($status !== 'canceled' && $cancellation_reasons)
                                                                <div class="container-fluid text-left">
                                                                    Reason for Cancellation
                                                                    <select name="reason" class="mt-2 form-control" required>
                                                                        <option value="" selected disabled> - Select a Reason - </option>
                                                                        @foreach ($cancellation_reasons as $reason)
                                                                            <option value="{{ $reason['id'] }}">{{ $reason['name'] }}</option>
                                                                        @endforeach
                                                                    </select>
                                                                </div>
                                                            @endif

                                                            <div class="text-center">
                                                                <div class="action-preloader spinner-border spinner-border-sm d-none" role="status">
                                                                    <span class="sr-only">Loading...</span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times"></i> Close</button>
                                                            <button type="submit" class="btn btn-danger"><i class="fas fa-check"></i> Cancel Order</button>
                                                        </div>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    @endif

                                    @if($delivery_note && $delivery_note->docstatus == 1 && $data->return_id && $status != 'refund completed')
                                        <button class="btn btn-sm btn-secondary font-responsive" data-toggle="modal" data-target="#return-modal">
                                            <i class="fas fa-exchange-alt"></i>&nbsp;&nbsp;Return Order
                                        </button>

                                        <div class="modal fade" id="return-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                            <div class="modal-dialog" role="document">
                                                <form action="/return_order" class="trigger-forms" method="POST">
                                                    @csrf
                                                    <div class="modal-content">
                                                        <div class="modal-header bg-secondary">
                                                            <h5 class="modal-title">Return Order</h5>
                                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                            <span aria-hidden="true">&times;</span>
                                                            </button>
                                                        </div>
                                                        <div class="modal-body text-center">
                                                            <p>Return Order <b>{{ $data->order_id }}</b>?</p>
                                                            <div class="d-none">
                                                                <input type="text" name="orderId" required value="{{ $data->order_id }}"> 
                                                                <input type="text" name="return_id" required value="{{ $data->return_id }}">
                                                                <input type="text" name="platform" required value="{{ $platform }}">
                                                            </div>
                                                            <div class="callout callout-secondary">
                                                                <small><b>* Note: This action cannot be undone</b></small>
                                                            </div>

                                                            <div class="text-center">
                                                                <div class="action-preloader spinner-border spinner-border-sm d-none" role="status">
                                                                    <span class="sr-only">Loading...</span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times"></i> Close</button>
                                                            <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Return Order</button>
                                                        </div>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    @endif
                                @endif

                                <div class="btn-group">
                                    <button type="button" class="btn btn-sm btn-secondary dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        <i class="fas fa-print"></i> Print
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        @if (in_array($status, ['packed', 'ready to ship']))
                                        <button class="dropdown-item" type="button" data-toggle="modal" data-target="#print-all-modal">Print All AWB</button>
                                        @endif
                                        @if ($sales_order && $sales_order->docstatus == 1)
                                            <a href="/orders/lazada/utils/print/sales_order/{{ $sales_order['name'] }}" target="_blank" class="dropdown-item">Print Sales Order</a>
                                        @else
                                            <button class="dropdown-item" type="button" disabled>Print Sales Order</button>
                                        @endif
                                    </div>
                                </div>

                                @if ($sales_order)
                                    <div class="modal fade" id="print-so-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                        <div class="modal-dialog modal-xl" role="document">
                                            <div class="modal-content text-left">
                                                <div class="modal-header bg-primary">
                                                    <h5 class="modal-title" id="exampleModalLabel">Print Sales Order</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                        <span aria-hidden="true">&times;</span>
                                                    </button>
                                                </div>
                                                <div class="modal-body">
                                                    <div id="sales-order-print-container" class="bg-white">
                                                        <div class="row">
                                                            <div class="col-8">
                                                                <h2 class="text-uppercase font-weight-bold">sales order</h2>
                                                            </div>
                                                            <div class="col-4">
                                                                <span>Printed by: {{ $user }}</span> <br>
                                                                <span>Date: {{ Carbon\Carbon::now()->format('M d, Y - h:i A') }}</span>
                                                            </div>
                                                        </div>
                                                        <hr class="border border-bottom border-dark">
                                                        <div class="row">
                                                            <div class="col-8">
                                                                <div class="row">
                                                                    <div class="col-3">Sales Order No.:</div>
                                                                    <div class="col-9 font-weight-bold">{{ $sales_order['name'] }}</div>
                                                                </div>
                                                                <div class="row">
                                                                    <div class="col-3">Customer:</div>
                                                                    <div class="col-9 font-weight-bold">{{ $sales_order['customer'] }}</div>
                                                                </div>
                                                                <div class="row">
                                                                    <div class="col-3">Project:</div>
                                                                    <div class="col-9 font-weight-bold"></div>
                                                                </div>
                                                                <div class="row">
                                                                    <div class="col-3">Sales Type:</div>
                                                                    <div class="col-9 font-weight-bold">{{ $sales_order['sales_type'] }}</div>
                                                                </div>
                                                                <div class="row">
                                                                    <div class="col-3">Shipping Address:</div>
                                                                    <div class="col-9 font-weight-bold">
                                                                        {!! $sales_order['shipping_address'] !!}
                                                                    </div>
                                                                </div>
                                                                <div class="row">
                                                                    <div class="col-3">Order Number:</div>
                                                                    <div class="col-9 font-weight-bold">
                                                                        {{ $data->order_number }}
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-4">
                                                                <div class="row">
                                                                    <div class="col-5">Date:</div>
                                                                    <div class="col-7 font-weight-bold">{{ Carbon\Carbon::parse($sales_order['creation'])->format('d-F-Y') }}</div>
                                                                </div>
                                                                <div class="row">
                                                                    <div class="col-5">Delivery Date:</div>
                                                                    <div class="col-7 font-weight-bold">{{ Carbon\Carbon::parse($sales_order['delivery_date'])->format('d-F-Y') }}</div>
                                                                </div>
                                                                <div class="row">
                                                                    <div class="col-5">Status:</div>
                                                                    <div class="col-7 font-weight-bold">{{ $sales_order['status'] }}</div>
                                                                </div>
                                                            </div>
                                                            <div class="col-12 p-0 mt-3">
                                                                <table class="table table-bordered font-size-10pt">
                                                                    <colgroup>
                                                                        <col class="width-5">{{-- NO --}}
                                                                        <col class="width-60">{{-- PRODUCT DESCRIPTION --}}
                                                                        <col class="width-10">{{-- QTY --}}
                                                                        <col class="width-10">{{-- UNIT --}}
                                                                        <col class="width-15">{{-- DELIVERY DATE --}}
                                                                    </colgroup>
                                                                    <tr>
                                                                        <th class="text-center">NO</th>
                                                                        <th class="text-center">PRODUCT DESCRIPTION</th>
                                                                        <th class="text-center">QTY</th>
                                                                        <th class="text-center">UNIT</th>
                                                                        <th class="text-center">DELIVERY DATE</th>
                                                                    </tr>
                                                                    @foreach ($sales_order['items'] as $key => $item)
                                                                        <tr>
                                                                            <td class="text-center">{{ $key + 1 }}</td>
                                                                            <td>
                                                                                <b>{{ $item['item_code'] }}</b> <br>
                                                                                <span class="text-justify">
                                                                                    {!! $item['description'] !!}
                                                                                </span>
                                                                            </td>
                                                                            <td class="text-center">{{ number_format($item['qty']) }}</td>
                                                                            <td class="text-center">{{ $item['uom'] }}</td>
                                                                            <td class="text-center">{{ Carbon\Carbon::parse($item['delivery_date'])->format('d-F-Y') }}</td>
                                                                        </tr>
                                                                    @endforeach
                                                                </table>
                                                            </div>
                                                            <div class="col-12">
                                                                <div class="container">
                                                                    <p>{!! isset($sales_order['notes']) ? $sales_order['notes'] : null !!}</p>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times"></i> Close</button>
                                                    <button type="button" class="btn btn-primary" id="print-sales-order"><i class="fas fa-check"></i> Print</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                @if (!in_array($status, ['pending', 'packed', 'canceled']))
                                    <button class="btn btn-sm btn-secondary font-responsive track-order" data-id="{{ $data->order_number }}" data-platform="{{ $platform }}"><i class="fa fa-map-marker"></i> Track Order</button>
                                @endif

                                <div class="modal fade" id="print-all-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                    <div class="modal-dialog" role="document">
                                        <div class="modal-content">
                                            <form action="/orders/{{ $platform }}/utils/print" id="print-form" method="post" data-target="_blank">
                                                @csrf
                                                <div class="modal-header bg-warning">
                                                    <h5 class="modal-title font-weight-bold">Print AWB</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                        <span aria-hidden="true">&times;</span>
                                                    </button>
                                                </div>
                                                <div class="modal-body">
                                                    <p class="text-center">Print all AWB for Order <b>{{ $data->order_id }}</b> ?</p>
                                                    <input type="hidden" name="orderId" required value="{{ $data->order_id }}">
                                                    <input type="hidden" name="document" required value="SHIPPING_LABEL">

                                                    <div class="action-preloader spinner-border spinner-border-sm d-none" role="status">
                                                        <span class="sr-only">Loading...</span>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times"></i> Close</button>
                                                    <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Print All</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 p-1">
                                @if (!$all_items_exists_in_erp && !$is_production)
                                    <div class="alert alert-warning p-2 text-center">
                                        <span class="font-weight-bold font-responsive">
                                            There are Item SKU's not assigned to any Item in ERP. <a href="#" data-toggle="modal" data-target="#register-barcodes-modal">Click here</a> to assign Item SKU's
                                        </span>
                                    </div>

                                    <div class="modal fade text-left" id="register-barcodes-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                        <div class="modal-dialog modal-xl" role="document">
                                            <div class="modal-content">
                                                <form action="/save_barcodes" method="post">
                                                    @csrf
                                                    <input type="hidden" name="platform" value="{{ $platform }}">
                                                    <div class="modal-header bg-warning">
                                                        <h5 class="modal-title font-weight-bold">Register SKU's in ERP</h5>
                                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                            <span aria-hidden="true">&times;</span>
                                                        </button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="row pl-2 pr-2">
                                                            <div class="col-md-4 p-2 border d-none d-md-block">
                                                                <b>Item</b>
                                                            </div>
                                                            <div class="col-6 col-md-4 p-2 border">
                                                                <b>Shop SKU</b>
                                                            </div>
                                                            <div class="col-6 col-md-4 p-2 border">
                                                                <b>ERP Item Code</b>
                                                            </div>
                                                        </div>
                                                        @foreach ($tempItems as $sku => $item)
                                                            @if ($item['item_code'])
                                                                @continue
                                                            @endif
                                                            <div class="row pl-2 pr-2">
                                                                <div class=" col-md-4 p-2 border d-none d-md-block">
                                                                    <div class="row">
                                                                        <div class="col-md-2">
                                                                            <img src="{{ $item['image'] }}" alt="" class="w-100 rounded">
                                                                        </div>
                                                                        <div class="col-md-10">
                                                                            <span class="font-weight-bold text-left">
                                                                                {{ $sku }}
                                                                            </span> <br>
                                                                            {{ $item['variation'] }} <br>
                                                                            <small class="text-muted">
                                                                                {{ $item['name'] }}
                                                                            </small>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <div class="col-6 col-md-4 p-2 border font-responsive">
                                                                    <input type="text" class="form-control font-responsive" name="barcodes[{{ $sku }}]" value="{{ $sku }}" required>
                                                                </div>
                                                                <div class="col-6 col-md-4 p-2 border">
                                                                    <select name="item[{{ $sku }}]" class="items-selection width-100" required></select>
                                                                </div>
                                                                <div class="col-12 p-2 border d-md-none font-responsive">
                                                                    <div class="row">
                                                                        <div class="col-2">
                                                                            <img src="{{ $item['image'] }}" alt="" class="w-100 rounded">
                                                                        </div>
                                                                        <div class="col-10">
                                                                            <span class="font-weight-bold text-left d-block">
                                                                                {{ $sku }}
                                                                            </span>
                                                                            {{ $item['name'] }}
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times"></i> Close</button>
                                                        <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Save</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                                <table id="items" class="table table-bordered w-100">
                                    <thead class="text-dark text-uppercase text-dark">
                                        <th class="text-center align-middle width-44">Item Description</th>
                                        <th class="text-center align-middle d-none d-sm-table-cell width-8">Qty</th>
                                        <th class="text-center align-middle d-none d-sm-table-cell width-8">Amount</th>
                                        <th class="text-center align-middle d-none d-sm-table-cell width-13">Delivery</th>
                                        <th class="text-center align-middle d-none d-sm-table-cell width-12">Status</th>
                                        <th class="text-center align-middle d-none d-sm-table-cell width-8">Picking Status</th>
                                        <th class="text-center align-middle d-none d-sm-table-cell width-7">Action</th>
                                    </thead>
                                    <tbody>
                                        @foreach ($items as $tracking_code => $order_items)
                                        @foreach ($order_items as $item_code => $item)
                                        @php
                                            switch ($item['status']) {
                                                case 'confirmed':
                                                    $item_status = 'primary';
                                                    break;
                                                case 'ready_to_ship':
                                                case 'packed':
                                                    $item_status = 'warning';
                                                    break;
                                                case 'delivered':
                                                case 'shipped_back_success':
                                                case 'shipped':
                                                    $item_status = 'success';
                                                    break;
                                                default:
                                                    $item_status = 'secondary';
                                                    break;
                                            }

                                            switch ($item['erp_status']) {
                                                case 'For Checking':
                                                    $erp_status = 'warning';
                                                    break;
                                                case 'Issued':
                                                    $erp_status = 'success';
                                                    break;
                                                default:
                                                    $erp_status = 'secondary';
                                                    break;
                                            }

                                            $erp_item_code = isset($tempItems[$item['sku']]['item_code']) ? $tempItems[$item['sku']]['item_code'] : null;
                                        @endphp
                                        <tr>
                                            <td class="align-middle">
                                                <div class="d-none d-md-block">
                                                    <div class="row">
                                                        <div class="col-2">
                                                            <img src="{{ $item['image'] }}" alt="" class="w-100 rounded">
                                                        </div>
                                                        <div class="col-10">
                                                            <span class="d-block font-weight-bold text-left">
                                                                @if (!$erp_item_code)
                                                                    <small class="font-italic text-danger">Item SKU not assigned in ERP</small> <br>
                                                                @endif
                                                                {{ $item['sku'] }}
                                                                @if ($erp_item_code)
                                                                    &nbsp;<span class="badge badge-primary">{{ $erp_item_code }}</span>
                                                                @endif
                                                            </span>
                                                            <small class="text-justify d-block">{{ $item['variation'] }}</small>
                                                            <small class="text-muted text-left d-block">{{ substr($item['name'], 0, 90) }}...</small>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="d-block d-md-none">
                                                    <div class="row">
                                                        <div class="row">
                                                            <div class="col-3">
                                                                <img src="{{ $item['image'] }}" class="w-100 rounded">
                                                            </div>
                                                            <div class="col-9 text-left">
                                                                <span class="text-left font-responsive"><b>SLA Expiry: </b> {{ $item['sla_time_stamp'] }}</span>
                                                                <table class="table table-bordered text-center font-size-10pt">
                                                                    <tr>
                                                                        <th class="p-1">Qty</th>
                                                                        <th class="p-1">Rate</th>
                                                                        <th class="p-1">Amount</th>
                                                                    </tr>
                                                                    <tr>
                                                                        <td class="p-1">{{ $item['qty'] }}</td>
                                                                        <td class="p-1">₱ {{ number_format($item['item_price'], 2) }}</td>
                                                                        <td class="p-1">₱ {{ number_format($item['amount'], 2) }}</td>
                                                                    </tr>
                                                                </table>
                                                            </div>
                                                        </div>
                                                        <div class="col-12 font-size-10pt">
                                                            <span class="d-block font-weight-bold text-left">
                                                                @if (!$erp_item_code)
                                                                    <small class="font-italic text-danger">Item SKU not assigned in ERP</small> <br>
                                                                @endif
                                                                {{ $item['sku'] }}
                                                                @if ($erp_item_code)
                                                                    &nbsp;<span class="badge badge-primary">{{ $erp_item_code }}</span>
                                                                @endif
                                                            </span>
                                                            <span class="text-justify d-block item-description">{{ $item['name'] }}</span>
                                                            <span class="text-muted text-left d-block">
                                                                {{ $item['variation'] }}
                                                            </span>
                                                            <div class="text-left font-size-12pt">
                                                                <span class="badge badge-{{ $item_status }} text-capitalize">{{ str_replace('_', ' ', $item['status']) }}</span>
                                                                <span class="badge badge-{{ $erp_status }} text-capitalize">{{ $item['erp_status'] }}</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-center align-middle d-none d-sm-table-cell">
                                                @if (!$is_production)
                                                    <span class="d-block text-muted">₱ {{ number_format($item['item_price'], 2) }}</span>
                                                @endif
                                                <h5 class="d-block font-weight-bold">x {{ number_format($item['qty']) }}</h5>
                                            </td>
                                            <td class="text-center align-middle d-none d-sm-table-cell">
                                                <span class="d-block font-weight-bold">{{ !$is_production ? '₱ '.number_format($item['amount'], 2) : '-' }}</span>
                                            </td>
                                            @if ($loop->first)
                                            <td class="text-center align-middle d-none d-sm-table-cell" rowspan="{{ count($order_items) }}">
                                                <span class="d-block text-capitalize mb-1">{{ $order_items[$item_code]['shipping_provider_type'] }}</span>
                                                <small class="text-muted d-block">{{ $order_items[$item_code]['shipment_provider'] }}</small>
                                                @if ($item['tracking_code'])
                                                <small class="d-block text-muted mt-1">TN: {{ $item['tracking_code'] }}</small>
                                                @endif
                                            </td>
                                            @endif
                                            @if ($loop->first)
                                            <td class="text-center align-middle d-none d-sm-table-cell" rowspan="{{ count($order_items) }}">
                                                <span class="badge badge-{{ $item_status }} text-uppercase">{{ str_replace('_', ' ', $item['status']) }}</span> <br>
                                                @if (!in_array($item['status'], ['confirmed', 'delivered', 'completed', 'canceled']))
                                                    @if ($item['sla_diff'])
                                                        <span class="d-inline-block mt-2 custom-badge-success pl-1 pr-1 rounded font-size-9pt"><b>{{ $item['sla_diff'] }}</b> hours</span>
                                                    @else
                                                        <span class="d-inline-block mt-2 custom-badge-danger pl-1 pr-1 rounded font-size-9pt"><b>Expired</b></span>
                                                    @endif
                                                @endif
                                                <span class="d-block mt-2">{{ $item['sla_time_stamp'] }}</span>
                                                <small class="text-muted m-0">SLA Expiry Date</small>
                                            </td>
                                            @endif
                                            <td class="text-center align-middle d-none d-sm-table-cell">
                                                <span class="badge badge-{{ $erp_status }} text-capitalize">{{ $item['erp_status'] }}</span>
                                            </td>
                                            @if ($loop->first)
                                            <td class="text-center align-middle d-none d-sm-table-cell" rowspan="{{ count($order_items) }}">
                                                <div class="btn-group">
                                                    <button type="button" class="btn btn-sm btn-warning dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                        <i class="fas fa-print"></i> Print
                                                    </button>
                                                    <div class="dropdown-menu dropdown-menu-right">
                                                        @if (in_array($status, ['packed', 'ready to ship']))
                                                            @php
                                                                $order_id = $data->order_number;
                                                                $receiving_copy_url = "/orders/$platform/utils/print/manifest/$order_id";
                                                                if($platform == 'lazada'){
                                                                    $receiving_copy_url .= "/$tracking_code";
                                                                }
                                                            @endphp
                                                            <button class="dropdown-item" type="button" data-toggle="modal" data-target="#print-{{ $item['tracking_code'] }}">AWB</button>
                                                            <a class="dropdown-item" href="{{ $receiving_copy_url }}" target="_blank">Receiving Copy</a>
                                                        @else
                                                            <button class="dropdown-item" type="button" disabled>AWB</button>
                                                            <button class="dropdown-item" type="button" disabled>Receiving Copy</button>
                                                        @endif
                                                    </div>
                                                </div>

                                                <div class="modal fade" id="print-{{ $item['tracking_code'] }}" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                                    <div class="modal-dialog" role="document">
                                                        <div class="modal-content">
                                                            <form action="/orders/{{ $platform }}/utils/print" id="print-form" method="post">
                                                                @csrf
                                                                <div class="modal-header bg-warning">
                                                                    <h5 class="modal-title font-weight-bold">Print AWB</h5>
                                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                                        <span aria-hidden="true">&times;</span>
                                                                    </button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <p class="text-center">Print AWB for TN: <b>{{ $item['tracking_code'] }}</b> ?</p>
                                                                    <input type="hidden" name="orderId" required value="{{ $order_number }}">
                                                                    @if ($item['tracking_code'])
                                                                    <input type="hidden" name="trackingNumber" value="{{ $item['tracking_code'] }}">
                                                                    @endif
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times"></i> Close</button>
                                                                    <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Print</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            @endif
                                        </tr>
                                        @endforeach
                                        @endforeach
                                    </tbody>
                                </table>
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
    <script src="{{ asset('/plugins/printThis.js') }}"></script>
    <script nonce="{{ csp_nonce() }}">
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

            $(document).on('click', '#print-sales-order', function (e){
                e.preventDefault()
                $("#sales-order-print-container").printThis({removeInline: false})
            })

            $(document).on('submit', '.trigger-form', function (e){
                e.preventDefault()
                const form = $(this)

                $(this).find('.action-preloader').removeClass('d-none')
                $(this).find(':submit').attr('disabled', true)

                $.ajax({
                    type: 'POST',
                    url: form.attr('action'),
                    data: form.serialize(),
                    success: (response) => {
                        // console.log(response)
                        location.reload()
                        $('.modal').modal('hide')
                        form.find('.action-preloader').addClass('d-none')
                    },
                    error: (error, xhr, e) => {
                        form.find('.action-preloader').addClass('d-none')
                        form.find(':submit').attr('disabled', false)
                        showNotification("danger", 'An error occured while loading order.', "fa fa-info")
                    }
                })
            })

            $(document).on('submit', '#print-form', function (e){
                e.preventDefault()
                const form = $(this)
                $.ajax({
                    type: 'POST',
                    url: form.attr('action'),
                    data: form.serialize(),
                    success: (response) => {
                        window.open(response.url, "_blank")
                        $('.modal').modal('hide')
                    },
                    error: (error, xhr, e) => {
                        showNotification("danger", 'An error occured while loading order.', "fa fa-info")
                    }
                })
            })

            $(document).on('click', '.preview-receiving-copy', function (e){
                e.preventDefault()
                btn = $(this)
                orderId = btn.data('id')
                const platform = '{{ $platform }}'
                $.ajax({
                    type: 'POST',
                    url: `/orders/${platform}/utils/print/manifest/${orderId}`,
                    data: { _token: '{{ csrf_token() }}' },
                    success: (response) => {
                        if(platform == 'lazada'){
                            $('#receiving-copy').html(response.html)
                        }else{
                            window.open(response.url, "_blank")
                        }
                        $('.modal').modal('hide')
                    },
                    error: (error, xhr, e) => {
                        showNotification("danger", 'An error occured while loading {{ $platform }} orders.', "fa fa-info")
                    }
                })
            })

            $(document).on('click', '.print-receiving-copy', function (e){
                e.preventDefault()
                $("#receiving-copy").printThis({removeInline: false})
            })

            $('.items-selection').select2({
                dropdownParent: $('#register-barcodes-modal'),
                dropdownCssClass: "font-responsive",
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

            var showTotalChar = 40, showChar = "Show more", hideChar = "Show less";
            $('.item-description').each(function() {
                var content = $(this).text();
                if (content.length > showTotalChar) {
                    var con = content.substr(0, showTotalChar);
                    var hcon = content.substr(showTotalChar, content.length - showTotalChar);
                    var txt = con + '<span class="dots">...</span><span class="morectnt"><span>' + hcon + '</span>&nbsp;&nbsp;<a href="#" class="showmoretxt">' + showChar + '</a></span>';
                    $(this).html(txt);
                }
            })

            $(".showmoretxt").click(function(e) {
                e.preventDefault();
                if ($(this).hasClass("sample")) {
                    $(this).removeClass("sample");
                    $(this).text(showChar);
                } else {
                    $(this).addClass("sample");
                    $(this).text(hideChar);
                }

                $(this).parent().prev().toggle();
                $(this).prev().toggle();
                return false;
            })
        })
    </script>
@endsection

@section('style')
    <style nonce="{{ csp_nonce() }}">
        .min-height-230px{
            min-height: 230px;
        }

        .select2-selection__rendered {
            line-height: 37px !important;
        }
        .select2-container .select2-selection--single {
            height: 37px !important;
        }
        .select2-selection__arrow {
            height: 36px !important;
        }

        #items td, #items thead th{
            text-align: center;
        }

        .morectnt span {
            display: none;
        }

        .receiving_copy__header_text{
            font-size: 42pt;
        }

        .receiving_copy__merchant{
            font-size: 13pt;
        }

        .border-top-solid-30px-84D195{
            border-top: solid 30px #84D195;
        }

        .border-top-solid-30px-DAA3DB{
            border-top: solid 30px #DAA3DB;
        }

        .border-top-solid-30px-A1B6DB{
            border-top: solid 30px #A1B6DB;
        }

        .border-top-solid-30px-EDA2A4{
            border-top: solid 30px #EDA2A4;
        }

        .receiving_copy__header_date{
            border-top: 8px solid #F2F2F2
        }

        #receiving-copy table{
            margin-top: 5px;
        }

        .height-11in{
            height: 11in;
        }

        .height-121px{
            height: 121px;
        }

        .font-weight-100{
            font-weight: 100;
        }

        @media print{
            #sales-order-print-container{
                font-size: 18pt !important;
            }

            #sales-order-print-container table{
                font-size: 15pt !important
            }

            .receiving_copy__header_text{
                font-size: 52pt !important;
            }

            .receiving_copy__merchant, .receiving_copy__header_date{
                font-size: 15pt !important;
            }

            .receiving_copy__font_size{
                font-size: 14pt !important;
            }
        }
    </style>
@endsection
