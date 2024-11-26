@php
    $group = null;
    if(Session::has('logged_user')){
        $user_data = Session::get("logged_user");
        $group = $user_data['user_group'];
    }

    $is_production = Session::has('is_production') ? Session::get('is_production') : false;

    $statusMapping = [
        'confirmed' => 'primary',
        'shipped_back_success' => 'primary',
        'shipped' => 'primary',
        'ready_to_ship' => 'warning',
        'packed' => 'warning',
        'delivered' => 'info',
        'Completed' => 'success',
        'canceled' => 'danger',
        100 => 'warning',
        101 => 'warning',
        111 => 'warning',
        112 => 'primary',
        114 => 'primary',
        121 => 'primary',
        122 => 'primary',
        130 => 'success',
        140 => 'danger',
        201 => 'warning'
    ];

    $intStatusMapping = [
        100 => 'Unpaid',
        101 => 'Packed',
        111 => 'Awaiting Shipment',
        112 => 'Awaiting Collection',
        114 => 'Partially Shipping',
        121 => 'In Transit',
        122 => 'Delivered',
        130 => 'Completed',
        140 => 'Canceled',
        // Custom Tiktok Statuses
        201 => 'Refund - Pending',
        202 => 'Refund - Approved',
        203 => 'Refund - Completed'
    ];
@endphp

@foreach ($errors as $error)
    <div class="alert alert-danger alert-dismissible text-center font-size-10pt p-2 fade show" role="alert">
        <span>{{ $error }}</span>
        <button type="button" class="close font-size-10pt" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endforeach
@forelse ($orderList as $order)
@php
    switch ($order['platform']) {
        case 'Lazada':
            $icon = 'Lazada-Logo 2.png';
            break;
        case 'Tiktok':
            $icon = 'tiktok-logo-3.png';
            break;
        default:
            $icon = 'Shopee-logo 2.png';
            break;
    }

    $platform = strtolower($order['platform']);

    $awb_conditions = $platform == 'tiktok' ? ['awaiting_collection'] : ['packed', 'ready_to_ship'];
@endphp
<div class="card mt-1 mb-2">
    <div class="row border rounded mr-0 ml-0">
        <div class="col-12 border-bottom pt-2 pb-2 pl-0 pr-0">
            <div class="d-flex flex-row justify-content-between align-items-center">
                <div class="col-9 col-md-{{ $order['order_status'] == 'pending' ? 4 : 3 }}">
                    <div class="row">
                        @if ($order['order_status'] == 'pending')
                            <div class="col-1 d-flex justify-content-center align-items-center">
                                <input type="checkbox" name="orders_to_confirm" class="form-control orders-array" value="{{ $order['order_id'] }}">
                            </div>
                        @endif
                        <div class="col-2 d-flex justify-content-center align-items-center">
                            <img src='{{ asset("images/$icon") }}' alt="" class="w-75">
                        </div>
                        <div class="col-{{ $order['order_status'] == 'pending' ? 9 : 10 }} d-flex justify-content-start align-items-center">
                            <h6 class="m-0">
                                <span class="text-muted">Order Number:</span>
                                <a href="/orders/{{ $platform }}/{{ $order['order_id'] }}" data-id="{{ $order['order_id'] }}" class="font-weight-bold m-0 p-0">
                                    {{ $order['order_id'] }}
                                </a>
                            </h6>
                        </div>
                    </div>
                </div>
                <div class="col-2 d-none d-md-inline">
                    <small class="m-0 text-muted"><span class="text-muted">Customer Name: </span><b>{{ $order['customer_name'] }}</b></small>
                </div>
                <div class="col-2 d-none d-md-inline">
                    <small class="m-0 text-muted">No. of Item(s): <b>{{ $order['items_count'] }} {{ $order['items_count'] > 1 ? 'items' : 'item' }}</b></small>
                </div>
                <div class="col-3 d-none d-md-inline text-center">
                    <small class="m-0 text-muted">Created At: {{ $order['created_at'] }}</small>
                </div>
                <div class="col-4 col-md-1">
                    <div class="text-center">
                        <div class="btn-group">
                            <a href="/orders/{{ $platform }}/{{ $order['order_id'] }}" class="btn btn-xs pl-2 pr-2 pb-1 pt-1 btn-info" data-id="{{ $order['order_id'] }}">View Order</a>
                            <button type="button" class="btn btn-xs pl-2 pr-2 pb-1 pt-1 btn-info dropdown-toggle dropdown-toggle-split" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="sr-only">Toggle Dropdown</span>
                            </button>
                            <div class="dropdown-menu dropdown-menu-right">
                                @if (in_array($order['order_status'], $awb_conditions))
                                    <a class="dropdown-item" href="#" data-toggle="modal" data-target="#print-{{ $order['order_id'] }}">Print All AWB</a>
                                @endif
                                @if (!in_array($order['order_status'], ['pending', 'packed', 'canceled']))
                                    <a class="dropdown-item track-order" href="#" data-id="{{ $order['order_id'] }}" data-platform="{{ $platform }}">Track Order</a>
                                @else
                                    <a class="dropdown-item disabled" href="#">Track Order</a>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="modal fade" id="print-{{ $order['order_id'] }}" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                        <div class="modal-dialog" role="document">
                            <div class="modal-content">
                                <form action="/orders/lazada/utils/print" class="print-form" method="post">
                                    @csrf
                                    <div class="modal-header bg-warning">
                                        <h5 class="modal-title font-weight-bold">Print All AWB</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <div class="modal-body">
                                        <p class="text-center">Print all AWB for Order <b>{{ $order['order_id'] }}</b> ?</p>
                                        <input type="hidden" name="orderId" required value="{{ $order['order_id'] }}">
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
            </div>
        </div>
        <div class="col-12 p-0">
            @foreach ($order['order_items'] as $tracking_code => $items)
                @foreach ($items as $item_code => $item)
                    @php
                        $badge = isset($statusMapping[$item['status']]) ? $statusMapping[$item['status']] : 'secondary';
                        $status = isset($intStatusMapping[$item['status']]) ? $intStatusMapping[$item['status']] : str_replace('_', ' ', $item['status'])
                    @endphp
                    {{-- Desktop View Start --}}
                    <div class="d-none d-md-flex flex-row mt-2 mb-3">
                        <div class="col-4">
                            <div class="flex-row d-flex">
                                <div class="col-2">
                                    <img src="{{ $item['image'] }}" alt="" class="w-100 rounded">
                                </div>
                                <div class="col-10">
                                    <span class="d-block font-weight-bold">{{ $item['sku'] }}</span>
                                    <small class="d-block">{{ $item['variation'] }}</small>
                                    <small class="text-muted font-size-8pt">{{ substr($item['name'], 0, 40) }}...</small>
                                </div>
                            </div> 
                        </div>
                        <div class="col-2 text-center">
                            <span class="d-block text-muted">{{ !$is_production ? '₱ '.number_format($item['item_price'], 2) : '-' }}</span>
                            <h5 class="d-block font-weight-bold">x {{ number_format($item['qty']) }}</h5>
                        </div>
                        <div class="col-1 text-center">
                            <span class="d-block font-weight-bold">{{ !$is_production ? '₱ '.number_format($item['amount'], 2) : '-' }}</span>
                        </div>
                        <div class="col-2 text-center">
                            @if ($loop->first)
                            <span class="d-block text-capitalize mb-1">{{ $items[$item_code]['shipping_provider_type'] }}</span>
                            <small class="text-muted d-block">{{ $items[$item_code]['shipment_provider'] }}</small>
                            @if ($item['tracking_code'])
                            <small class="d-block text-muted mt-1">TN: {{ $item['tracking_code'] }}</small>
                            @endif
                            @endif
                        </div>
                        <div class="col-2 text-center">
                            @if ($loop->first)
                                <span class="badge badge-{{ $badge }} text-uppercase">{{ $status }}</span> <br>
                                @if (!in_array($item['status'], ['confirmed', 'delivered', 'completed', 'canceled', 'returns', 'returrned', 122, 130, 140]))
                                    @if ($item['sla_diff'])
                                        <span class="d-inline-block mt-2 custom-badge-success pl-1 pr-1 rounded font-size-9pt"><b>{{ $item['sla_diff'] }}</b> hours</span>
                                    @else
                                        <span class="d-inline-block mt-2 custom-badge-danger pl-1 pr-1 rounded font-size-9pt"><b>Expired</b></span>
                                    @endif
                                @endif
                                
                                <span class="d-block mt-2 font-weight-bold">{{ $item['sla_time_stamp'] }}</span>
                                <small class="text-muted m-0">SLA Expiry Date</small>
                            @endif
                        </div>
                        <div class="col-1 d-flex justify-content-center align-items-center text-center">
                            @if ($loop->first)
                                <div class="btn-group">
                                    <button type="button" class="btn btn-sm btn-warning dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        <i class="fas fa-print"></i> Print
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        @if (in_array($order['order_status'], $awb_conditions))
                                            @php
                                                $order_id = $order['order_id'];
                                                $tracking_code = $item['tracking_code'];
                                                $receiving_copy_url = "/orders/$platform/utils/print/manifest/$order_id";
                                                if($platform == 'lazada'){
                                                    $receiving_copy_url .= "/$tracking_code";
                                                }
                                            @endphp
                                            <button class="dropdown-item" type="button" data-toggle="modal" data-target="#print-{{ $order['order_id'] . $item['tracking_code'] }}">AWB</button>
                                            <a class="dropdown-item" href="{{ $receiving_copy_url }}" target="_blank">Receiving Copy</a>
                                        @else
                                            <button class="dropdown-item" type="button" disabled>AWB</button>
                                            <button class="dropdown-item" type="button" disabled>Receiving Copy</button>
                                        @endif
                                    </div>
                                </div>

                                <div class="modal fade" id="print-{{ $order['order_id'] . $item['tracking_code'] }}" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                    <div class="modal-dialog" role="document">
                                        <div class="modal-content">
                                            <form action="/orders/{{ $platform }}/utils/print" class="print-form" method="post">
                                                @csrf
                                                <div class="modal-header bg-warning">
                                                    <h5 class="modal-title font-weight-bold">Print AWB</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                        <span aria-hidden="true">&times;</span>
                                                    </button>
                                                </div>
                                                <div class="modal-body">
                                                    <p class="text-center">Print AWB for Order <b>{{ $order['order_id'] }}</b> ?</p>
                                                    <input type="hidden" name="orderId" required value="{{ $order['order_id'] }}">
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
                            @endif
                        </div>
                    </div>
                    {{-- Desktop View End --}}
                    @endforeach
                @if (!$loop->last)
                <hr class="mr-1 ml-1">
                @endif
            @endforeach
        </div>
    </div>
</div>
@empty
<div class="card p-3">
    <h5 class="m-2 text-muted text-center text-uppercase">No order(s) found</h5>
</div>
@endforelse
<div class="card p-2">
    <div class="row">
        <div class="col-6 m-0">
            <p class="m-2">Showing Page <b>{{ $order_paginate['current_page'] }}</b> of <b>{{ $order_paginate['last_page'] > 0 ? $order_paginate['last_page'] : 1}}</b></p>
        </div>
        <div class="col-6 m-0">
            @php
                $on_first_page = $order_paginate['current_page'] == 1 ? true : false;
                $on_last_page = $order_paginate['current_page'] == $order_paginate['last_page'] ? true : false;
            @endphp
            <nav aria-label="Page navigation font-responsive" class="p-0">
                <ul class="orders-pagination pagination justify-content-end p-0 m-0" data-last-page="{{ $order_paginate['last_page'] }}" data-current-page="{{ $order_paginate['current_page'] }}" data-status="{{ request()->get('status') }}">
                    {{-- <ul class="orders-pagination pagination justify-content-end p-0 m-0" data-last-page="{{ $order_paginate['last_page'] }}" data-current-page="{{ $order_paginate['current_page'] }}" data-status="{{ request()->get('status') }}" data-tk-next="{{ $tiktok_next_page }}"> --}}
                    <li class="page-item {{ $on_first_page ? 'disabled' : null }}"><a class="page-link" href="#" data-action="first" data-disabled="{{ $on_first_page ? 'disabled' : null }}" >First</a></li>
                    <li class="page-item {{ $on_first_page ? 'disabled' : null }}"><a class="page-link" href="#" data-action="prev" data-disabled="{{ $on_first_page ? 'disabled' : null }}" >Previous</a></li>
                    <li class="page-item {{ $on_last_page ? 'disabled' : null }}"><a class="page-link" href="#" data-action="next" data-disabled="{{ $on_last_page ? 'disabled' : null }}" >Next</a></li>
                    <li class="page-item {{ $on_last_page ? 'disabled' : null }}"><a class="page-link" href="#" data-action="last" data-disabled="{{ $on_last_page ? 'disabled' : null }}" >Last</a></li>
                </ul>
            </nav>
        </div>
    </div>
</div>