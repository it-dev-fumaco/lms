<table id="orders" class="table table-bordered table-striped w-100">
    <thead>
        <tr class="text-center">
            <th>Platform</th>
            <th>Order Number</th>
            <th>Order Date</th>
            <th>Status</th>
            <th>Price</th>
            <th>Shipping Fee</th>
            <th>Total Amount</th>
            <th>Payment Method</th>
            <th>Action</th>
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
                    default:
                        $badge = 'secondary';
                        break;
                }
            @endphp
            <tr>
                <td><b>Lazada</b></td>
                <td>{{ $order->order_number }}</td>
                <td>{{ Carbon\Carbon::parse($order->created_at)->format('M. d, Y - h:i A') }}</td>
                <td>
                    <span class="badge badge-{{ $badge }}" style="text-transform: capitalize;">{{ $order->status }}</span>
                </td>
                <td>₱ {{ $order->price }}</td>
                <td>{{ $order->shipping_fee ? "₱ {$order->shipping_fee}" : 'Free' }}</td>
                <td class="font-weight-bold">{{ "₱ {$order->total_amount}" }}</td>
                <td>{{ $order->payment_method }}</td>
                <td class="text-center p-1">
                    <div class="btn-group" role="group">
                        <a href="/orders/lazada/{{ $order->order_number }}" class="btn btn-sm btn-info" data-id="{{ $order->order_number }}">View Order&nbsp;<i class="fa fa-external-link"></i></a>
                    </div>
                </td>
            </tr>
        @empty
        <tr>
            <td colspan="9" class="text-center">No Orders found</td>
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