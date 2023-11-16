
<div class="card pt-2 pb-2  mt-1 mb-2">
    <div class="d-flex flex-row text-uppercase font-weight-bold">
        <div class="col-4 text-center">Product Description</div>
        <div class="col-2 text-center">Qty & Rate</div>
        <div class="col-1 text-center">Total Amount</div>
        <div class="col-2 text-center">Delivery</div>
        <div class="col-2 text-center">Status</div>
        <div class="col-1 text-center">Actions</div>
    </div>
</div>

@forelse ($orderList as $order)
<div class="card mt-1 mb-2">
    <div class="row border rounded mr-0 ml-0">
        <div class="col-12 border-bottom pt-1 pb-1 pl-0 pr-0 font-weight-bold">
            <div class="d-flex flex-row justify-content-between align-items-center">
                <div class="col-11">
                    <h6 class="m-0"><span class="text-muted">Order Number: </span><b>{{ $order['order_id'] }}</b></h6>
                </div>
                <div class="col-1 text-center">
                    <a href="/orders/lazada/{{ $order['order_id'] }}" class="btn btn-xs btn-info m-0" data-id="{{ $order['order_id'] }}">
                        <i class="fa fa-external-link"></i> View Order
                    </a>
                </div>
            </div>
        </div>
        <div class="col-12 p-0">
            @foreach ($order['order_items'] as $tracking_code => $items)
            @foreach ($items as $item_code => $item)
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
            @endphp
            <div class="d-flex flex-row mt-2 mb-3">
                <div class="col-4">
                    <div class="flex-row d-flex">
                        <div class="col-2">
                            <img src="{{ $item['image'] }}" alt="" class="w-100 rounded">
                        </div>
                        <div class="col-10">
                            <span class="d-block font-weight-bold">{{ $item['sku'] }}</span>
                            <small class="d-block">{{ $item['name'] }}</small>
                            <small class="text-muted">{{ $item['variation'] }}</small>
                        </div>
                    </div> 
                </div>
                <div class="col-2 text-center">
                    <span class="d-block text-muted">₱ {{ number_format($item['item_price'], 2) }}</span>
                    <h5 class="d-block font-weight-bold">x {{ number_format($item['qty']) }}</h5>
                </div>
                @php
                    $total_amount = collect($items)->sum('paid_price');
                @endphp
                <div class="col-1 text-center">
                    @if ($loop->first)
                    ₱ {{ number_format($total_amount, 2) }}
                    @endif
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
                    <span class="badge badge-{{ $status }} text-uppercase">{{ $item['status'] }}</span>
                    <span class="d-block mt-2">{{ $item['sla_time_stamp'] }}</span>
                    <small class="text-muted m-0">SLA Expiry Date</small>
                    @endif
                </div>
                <div class="col-1 text-center">
                    @if ($loop->first)
                    <button class="btn btn-xs btn-warning font-responsive" data-toggle="modal" data-target="#print-modal"><i class="fas fa-print"></i> AWB</button>
                    @endif
                </div>
            </div>
            @endforeach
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
            <p class="m-2">Showing Page <b>{{ $order_data['current_page'] }}</b> of <b>{{ $order_data['last_page'] }}</b></p>
        </div>
        <div class="col-6 m-0">
            @php
                $on_first_page = $order_data['current_page'] == 1 ? true : false;
                $on_last_page = $order_data['current_page'] == $order_data['last_page'] ? true : false;
            @endphp
            <nav aria-label="Page navigation" class="p-0">
                <ul id="orders-pagination" class="pagination justify-content-end p-0 m-0" data-last-page="{{ $order_data['last_page'] }}" data-current-page="{{ $order_data['current_page'] }}">
                    <li class="page-item {{ $on_first_page ? 'disabled' : null }}"><a class="page-link" href="#" data-action="first" data-disabled="{{ $on_first_page ? 'disabled' : null }}">First</a></li>
                    <li class="page-item {{ $on_first_page ? 'disabled' : null }}"><a class="page-link" href="#" data-action="prev" data-disabled="{{ $on_first_page ? 'disabled' : null }}">Previous</a></li>
                    <li class="page-item {{ $on_last_page ? 'disabled' : null }}"><a class="page-link" href="#" data-action="next" data-disabled="{{ $on_last_page ? 'disabled' : null }}">Next</a></li>
                    <li class="page-item {{ $on_last_page ? 'disabled' : null }}"><a class="page-link" href="#" data-action="last" data-disabled="{{ $on_last_page ? 'disabled' : null }}">Last</a></li>
                </ul>
            </nav>
        </div>
    </div>
</div>