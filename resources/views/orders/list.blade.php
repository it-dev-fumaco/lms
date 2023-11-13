<table id="orders" class="table table-bordered table-striped w-100">
    <thead>
        <tr class="text-center">
            <th class="align-middle">Platform</th>
            <th class="align-middle">Order Number</th>
            <th class="align-middle">Order Date</th>
            <th class="align-middle">Status</th>
            <th class="align-middle">Amount</th>
            <th class="align-middle">Shipping Fee</th>
            <th class="align-middle">Grand Total</th>
            <th class="align-middle">Payment Method</th>
            <th class="align-middle">Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($orders as $order)
            @php
                switch ($order->status) {
                    case 'confirmed':
                        $badge = 'primary';
                        break;
                    case 'ready to ship':
                    case 'packed':
                        $badge = 'warning';
                        break;
                    case 'shipped back success':
                    case 'delivered':
                        $badge = 'success';
                        break;
                    case 'shipped':
                        $badge = 'info';
                        break;
                    case 'canceled':
                        $badge = 'danger';
                        break;
                    default:
                        $badge = 'secondary';
                        break;
                }
            @endphp
            <tr>
                <td class="align-middle text-center"><b>Lazada</b></td>
                <td class="align-middle text-center">{{ $order->order_number }}</td>
                <td class="align-middle text-center">{{ Carbon\Carbon::parse($order->created_at)->format('M. d, Y - h:i A') }}</td>
                <td class="align-middle text-center">
                    <span class="badge badge-{{ $badge }}" style="text-transform: capitalize;">{{ $order->status }}</span>
                </td>
                <td class="align-middle text-center">₱ {{ number_format($order->price, 2) }}</td>
                <td class="align-middle text-center">{{ $order->shipping_fee ? '₱ '. number_format($order->shipping_fee, 2) : 'Free' }}</td>
                <td class="font-weight-bold align-middle text-center">₱ {{ number_format($order->total_amount, 2) }}</td>
                <td class="align-middle text-center">{{ $order->payment_method }}</td>
                <td class="text-center p-1">
                    <div class="btn-group" role="group">
                        <a href="/orders/lazada/{{ $order->order_number }}" class="btn btn-sm btn-info" data-id="{{ $order->order_number }}">View Order&nbsp;<i class="fa fa-external-link"></i></a>
                    </div>
                </td>
            </tr>
        @empty
        <tr>
            <td colspan="9" class="text-center text-muted text-uppercase">No Orders found</td>
        </tr>
        @endforelse
    </tbody>
</table>
<div class="row">
    <div class="col-6">
        <p>Showing Page {{ $order_data['current_page'] }} of {{ $order_data['last_page'] }}</p>
    </div>
    <div class="col-6">
        @php
            $on_first_page = $order_data['current_page'] == 1 ? true : false;
            $on_last_page = $order_data['current_page'] == $order_data['last_page'] ? true : false;
        @endphp
        <nav aria-label="Page navigation">
            <ul id="orders-pagination" class="pagination justify-content-end" data-last-page="{{ $order_data['last_page'] }}" data-current-page="{{ $order_data['current_page'] }}">
                <li class="page-item {{ $on_first_page ? 'disabled' : null }}"><a class="page-link" href="#" data-action="first" data-disabled="{{ $on_first_page ? 'disabled' : null }}">First</a></li>
                <li class="page-item {{ $on_first_page ? 'disabled' : null }}"><a class="page-link" href="#" data-action="prev" data-disabled="{{ $on_first_page ? 'disabled' : null }}">Previous</a></li>
                <li class="page-item {{ $on_last_page ? 'disabled' : null }}"><a class="page-link" href="#" data-action="next" data-disabled="{{ $on_last_page ? 'disabled' : null }}">Next</a></li>
                <li class="page-item {{ $on_last_page ? 'disabled' : null }}"><a class="page-link" href="#" data-action="last" data-disabled="{{ $on_last_page ? 'disabled' : null }}">Last</a></li>
            </ul>
        </nav>
    </div>
</div>