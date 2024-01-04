@extends('layout', [
    'namePage' => 'Unpaid Orders',
    'activePage' => 'pending_sales_invoice'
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

    $erp_url = config('erp.base_url');
@endphp
@section('page-header')
<div class="content-header pb-2">
    <div class="container-fluid pl-2 pr-2">
        <div class="row">
            <div class="col-sm-6">
                <h3 class="m-0 text-uppercase">Unpaid Orders</h3>
            </div><!-- /.col -->
            <div class="col-sm-6 font-responsive">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="#">Home</a></li>
                    <li class="breadcrumb-item active"><a href="/">Unpaid Orders</a></li>
                </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
    </div><!-- /.container-fluid -->
</div>
@endsection
@section('content')
<div class="tab-content p-3">
    <div class="tab-pane active show" id="custom-all" role="tabpanel" aria-labelledby="all-tab">
        <div class="card pt-2 pb-2 mt-1 mb-2 card-info card-outline">
            <div class="d-flex flex-row text-uppercase font-weight-bold">
                <div class="col-5 text-center">Product Description</div>
                <div class="col-1 text-center">Qty & Rate</div>
                <div class="col-1 text-center">Total Amount</div>
                <div class="col-2 text-center">Sales Order</div>
                <div class="col-2 text-center">Delivery Receipt</div>
                <div class="col-1 text-center">Actions</div>
            </div>
        </div>
        <div id="orders">
            @foreach ($sales_order_data as $order)
            @php
                $sales_order_id = $order['name'];
                switch ($order['status']) {
                    case 'To Bill':
                    case 'To Deliver':
                    case 'To Deliver and Bill':
                        $order_badge = 'warning';
                        break;
                    case 'Completed':
                        $order_badge = 'success';
                        break;
                    default:
                        $order_badge = 'secondary';
                        break;
                }
            @endphp
            <div class="card mt-1 mb-2">
                <div class="row border rounded mr-0 ml-0">
                    <div class="col-12 border-bottom pt-2 pb-2 pl-0 pr-0">
                        <div class="d-flex flex-row justify-content-between align-items-center">
                            <div class="col-8 col-md-3">
                                <h6 class="m-0">
                                    <span class="text-muted">Order Number:</span>
                                    <a href="/orders/lazada/{{ $order['po_no'] }}" data-id="{{ $order['po_no'] }}" class="font-weight-bold m-0 p-0">
                                        {{ $order['po_no'] }}
                                    </a>
                                </h6>
                            </div>
                            <div class="col-2 d-none d-md-inline">
                                <small class="m-0 text-muted">No. of Item(s): <b>{{ count($order['items']) }} {{ count($order['items']) > 1 ? 'items' : 'item' }}</b></small>
                            </div>
                            <div class="col-3 d-none d-md-inline text-center">
                                <small class="m-0 text-muted">Created At: {{ $order['creation'] }}</small>
                            </div>
                            <div class="col-4 col-md-1">
                                <div class="text-center">
                                    <div class="btn-group">
                                        <a href="/orders/lazada/{{ $order['po_no'] }}" class="btn btn-xs pl-2 pr-2 pb-1 pt-1 btn-info" data-id="{{ $order['po_no'] }}">View Order</a>
                                        <button type="button" class="btn btn-xs pl-2 pr-2 pb-1 pt-1 btn-info dropdown-toggle dropdown-toggle-split" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                            <span class="sr-only">Toggle Dropdown</span>
                                        </button>
                                        <div class="dropdown-menu dropdown-menu-right">
                                            <a class="dropdown-item track-order" href="#" data-id="{{ $order['po_no'] }}">Track Order</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @foreach ($order['items'] as $item)
                        <div class="col-12">
                            <div class="d-flex flex-row mt-2 mb-3">
                                <div class="col-5">
                                    <div class="flex-row d-flex">
                                        <div class="col-12">
                                            <span class="d-block font-weight-bold">{{ $item['item_code'] }}</span>
                                            <small class="text-muted font-size-8pt">{{ substr(strip_tags($item['description']), 0, 80) }}...</small>
                                        </div>
                                    </div> 
                                </div>
                                <div class="col-1 text-center">
                                    <span class="d-block text-muted">{{ !$is_production ? '₱ '.number_format($item['rate'], 2) : '-' }}</span>
                                    <h5 class="d-block font-weight-bold">x {{ number_format($item['qty']) }}</h5>
                                </div>
                                <div class="col-1 text-center">
                                    <span class="d-block font-weight-bold">{{ !$is_production ? '₱ '.number_format($item['amount'], 2) : '-' }}</span>
                                </div>
                                <div class="col-2 text-center">
                                    @if ($loop->first)
                                        <small class="d-block font-size-11pt"><a href='{{ "$erp_url/app/sales-order/$sales_order_id" }}' target="_blank"><b>{{ $sales_order_id }}</b>&nbsp;<i class="fa fa-external-link font-size-9pt"></i></a></small>
                                        <span class="badge badge-{{ $order_badge }}">{{ $order['status'] }}</span>
                                    @endif
                                </div>
                                <div class="col-2 text-center">
                                    @if ($loop->first && $order['delivery_note'])
                                        @php
                                            $delivery_note_details = $order['delivery_note'];
                                            $delivery_note_id = $delivery_note_details['name'];
                                            switch ($delivery_note_details['status']) {
                                                case 'To Bill':
                                                    $delivery_badge = 'warning';
                                                    break;
                                                case 'Completed':
                                                    $delivery_badge = 'success';
                                                    break;
                                                default:
                                                    $delivery_badge = 'secondary';
                                                    break;
                                            }
                                        @endphp
                                        <small class="d-block font-size-11pt"><a href='{{ "$erp_url/app/delivery-note/$delivery_note_id" }}' target="_blank"><b>{{ $delivery_note_id }}</b>&nbsp;<i class="fa fa-external-link font-size-9pt"></i></a></small>
                                        <span class="badge badge-{{ $delivery_badge }}">{{ $delivery_note_details['status'] }}</span>
                                    @else
                                    -
                                    @endif
                                </div>
                                <div class="col-1 d-flex justify-content-center align-items-center text-center">
                                    @if ($loop->first)
                                        <button class="btn btn-xs btn-success font-responsive pt-1 pb-1 pl-2 pr-2" data-toggle="modal" data-target="#submit-{{ $sales_order_id }}-si-modal">
                                            <i class="fas fa-pencil-alt"></i> Sales Invoice
                                        </button>

                                        <div class="modal fade" id="submit-{{ $sales_order_id }}-si-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                            <div class="modal-dialog" role="document">
                                                <div class="modal-content text-left">
                                                    <form action="/create/sales_invoice" method="post">
                                                        @csrf
                                                        <div class="modal-header bg-success">
                                                            <h5 class="modal-title" id="exampleModalLabel">Complete Order</h5>
                                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                                <span aria-hidden="true">&times;</span>
                                                            </button>
                                                        </div>
                                                        <div class="modal-body text-center">
                                                            <p>Create Sales Invoice for <b>Order {{ $order['po_no'] }}</b>?</p>
                                                            <input type="hidden" name="salesOrderId" value="{{ $sales_order_id }}">
                                                            <div class="callout callout-info pl-5 pr-5">
                                                                <small><b>* Note: This order will automatically generate a submitted Sales Invoice in ERP.</b></small>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times"></i> Close</button>
                                                            <button type="submit" class="btn btn-success"><i class="fas fa-check"></i> Confirm</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection