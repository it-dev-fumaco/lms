<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

@php
    $statusColors = [
        'UNPAID' => 'bg-yellow-100 text-yellow-800',
        'READY_TO_SHIP' => 'bg-yellow-100 text-yellow-800',
        'PACKED' => 'bg-yellow-100 text-yellow-800',
        'SHIPPED' => 'bg-blue-100 text-blue-800',
        'COMPLETED' => 'bg-green-100 text-green-800',
        'CANCELLED' => 'bg-red-100 text-red-800',
        'RETURN_REQUESTED' => 'bg-red-100 text-red-800',
        'RETURN_COMPLETED' => 'bg-red-100 text-red-800',
    ];

    $statusDisplayNames = [
        'UNPAID' => 'Unpaid',
        'READY_TO_SHIP' => 'Ready to Ship',
        'PACKED' => 'Packed',
        'SHIPPED' => 'Shipped',
        'COMPLETED' => 'Completed',
        'CANCELLED' => 'Cancelled',
        'RETURN_REQUESTED' => 'Return Requested',
        'RETURN_COMPLETED' => 'Return Completed',
    ];

    $is_production = Session::has('is_production') ? Session::get('is_production') : false;
@endphp

<div class="max-w-6xl mx-auto px-4 py-4">
    @forelse ($orders as $order)
    @php
        $platform = 'shopee';
        $statusColor = $statusColors[$order['order_status']] ?? 'bg-gray-100 text-gray-800';
        $status = $statusDisplayNames[$order['order_status']] ?? str_replace('_', ' ', $order['order_status']);
        $created_at = \Carbon\Carbon::createFromTimestamp($order['create_time'])->format('M d, Y');
        $items_count = count($order['item_list']);
    @endphp
    <div class="bg-white rounded-lg border border-gray-200 mb-4 overflow-hidden hover:shadow-md transition-shadow">
        <!-- Order Header -->
        <div class="border-b border-gray-200 px-4 py-3">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <!-- Left: Checkbox & Logo & Order Number -->
                <div class="flex items-center gap-3 flex-1">
                    @if ($order['order_status'] === 'UNPAID')
                        <input type="checkbox" name="orders_to_confirm" class="orders-array cursor-pointer w-4 h-4" value="{{ $order['order_sn'] }}">
                    @else
                        <div class="w-4"></div>
                    @endif
                    <img src='{{ asset("images/Shopee-logo 2.png") }}' alt="Shopee" class="h-8 w-auto">
                    <div>
                        <p class="text-xs text-gray-500">Order Number</p>
                        <a href="/orders/{{ $platform }}/{{ $order['order_sn'] }}" class="text-base font-semibold text-blue-600 hover:text-blue-700">
                            {{ $order['order_sn'] }}
                        </a>
                    </div>
                </div>

                <!-- Middle: Order Details (hidden on mobile) -->
                <div class="hidden md:flex md:flex-1 md:justify-around md:gap-4 md:px-4 text-sm">
                    <div>
                        <p class="text-gray-500 text-xs">Customer</p>
                        <p class="font-medium text-gray-900">{{ $order['buyer_username'] }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500 text-xs">Items</p>
                        <p class="font-medium text-gray-900">{{ $items_count }} {{ $items_count > 1 ? 'items' : 'item' }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500 text-xs">Date</p>
                        <p class="font-medium text-gray-900">{{ $created_at }}</p>
                    </div>
                </div>

                <!-- Right: Actions -->
                <div class="flex items-center gap-2">
                    <a href="/orders/{{ $platform }}/{{ $order['order_sn'] }}" class="px-3 py-1.5 bg-blue-600 text-white text-sm rounded hover:bg-blue-700 transition-colors">
                        View
                    </a>
                    <div class="relative group">
                        <button class="px-3 py-1.5 bg-blue-600 text-white text-sm rounded hover:bg-blue-700 transition-colors">
                            ⋮
                        </button>
                        <div class="hidden group-hover:block absolute right-0 mt-1 bg-white border border-gray-200 rounded shadow-lg z-10 min-w-max">
                            <button type="button" onclick="document.getElementById('confirm-{{ $order['order_sn'] }}').showModal()" class="block w-full text-left px-4 py-2 text-sm hover:bg-gray-100 border-b">
                                Confirm Order
                            </button>
                            @if (in_array($order['order_status'], ['READY_TO_SHIP', 'PACKED']))
                                <button type="button" onclick="document.getElementById('print-{{ $order['order_sn'] }}').showModal()" class="block w-full text-left px-4 py-2 text-sm hover:bg-gray-100 border-b">
                                    Print All AWB
                                </button>
                            @else
                                <button type="button" disabled class="block w-full text-left px-4 py-2 text-sm text-gray-400 cursor-not-allowed border-b">
                                    Print All AWB
                                </button>
                            @endif
                            @if (!in_array($order['order_status'], ['UNPAID', 'PACKED', 'CANCELLED']))
                                <a href="#" class="track-order block px-4 py-2 text-sm hover:bg-gray-100" data-id="{{ $order['order_sn'] }}" data-platform="{{ $platform }}">
                                    Track Order
                                </a>
                            @else
                                <a href="#" class="block px-4 py-2 text-sm text-gray-400 cursor-not-allowed">
                                    Track Order
                                </a>
                            @endif
                        </div>

                        <!-- Confirm Order Modal -->
                        <dialog id="confirm-{{ $order['order_sn'] }}" class="rounded-lg shadow-xl">
                            <form action="/orders/{{ $platform }}/orders/{{ $order['order_sn'] }}/confirm" method="post" class="p-6 max-w-sm">
                                @csrf
                                <h2 class="text-lg font-semibold mb-4">Confirm Order</h2>
                                <p class="text-gray-600 mb-4">This will confirm the order and sync it to the ERP system. Order <strong>{{ $order['order_sn'] }}</strong></p>
                                <div class="flex gap-3 justify-end">
                                    <button type="button" onclick="document.getElementById('confirm-{{ $order['order_sn'] }}').close()" class="px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300">
                                        Cancel
                                    </button>
                                    <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                                        Confirm
                                    </button>
                                </div>
                            </form>
                        </dialog>
                    </div>
                </div>
            </div>

            <!-- Print Modal -->
            <dialog id="print-{{ $order['order_sn'] }}" class="rounded-lg shadow-xl">
                <form action="/orders/shopee/utils/print" method="post" class="p-6 max-w-sm">
                    @csrf
                    <h2 class="text-lg font-semibold mb-4">Print AWB</h2>
                    <p class="text-gray-600 mb-4">Print AWB for Order <strong>{{ $order['order_sn'] }}</strong> ?</p>
                    <input type="hidden" name="orderId" required value="{{ $order['order_sn'] }}">
                    <div class="flex gap-3 justify-end">
                        <button type="button" onclick="document.getElementById('print-{{ $order['order_sn'] }}').close()" class="px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300">
                            Close
                        </button>
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                            Print
                        </button>
                    </div>
                </form>
            </dialog>
        </div>

        <!-- Order Items -->
        <div class="divide-y divide-gray-200">
            @foreach ($order['item_list'] as $item)
            @php
                $image_url = $item['image_info']['image_url'] ?? '';
            @endphp
            <div class="px-4 py-4 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <!-- Product Info -->
                <div class="flex gap-3 flex-1">
                    @if ($image_url)
                        <img src="{{ $image_url }}" alt="{{ $item['item_name'] }}" class="w-16 h-16 object-cover rounded">
                    @else
                        <div class="w-16 h-16 bg-gray-200 rounded"></div>
                    @endif
                    <div class="flex-1">
                        <p class="font-semibold text-sm">{{ $item['model_sku'] }}</p>
                        <p class="text-xs text-gray-600">{{ $item['model_name'] }}</p>
                        <p class="text-xs text-gray-500 line-clamp-2">{{ $item['item_name'] }}</p>
                    </div>
                </div>

                <!-- Price & Quantity -->
                <div class="hidden md:flex md:gap-6 md:text-right md:flex-1">
                    <div>
                        <p class="text-xs text-gray-500">Price</p>
                        <p class="font-medium">{{ !$is_production ? '₱ '.number_format($item['model_discounted_price'], 2) : '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Qty</p>
                        <p class="font-medium">x {{ $item['model_quantity_purchased'] }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Total</p>
                        <p class="font-medium">{{ !$is_production ? '₱ '.number_format($item['model_discounted_price'] * $item['model_quantity_purchased'], 2) : '-' }}</p>
                    </div>
                </div>

                <!-- Status & Shipping (First item only) -->
                @if ($loop->first)
                <div class="hidden md:flex md:gap-4 md:flex-col md:text-center md:flex-1">
                    <div>
                        <p class="text-xs text-gray-500 mb-1">Carrier</p>
                        <p class="text-sm font-medium">{{ $order['shipping_carrier'] }}</p>
                    </div>
                    <div>
                        <span class="inline-block px-2 py-1 text-xs font-semibold rounded {{ $statusColor }}">
                            {{ strtoupper($status) }}
                        </span>
                    </div>
                    <div class="relative group">
                        <button type="button"
                            class="px-2 py-1 bg-amber-500 text-white text-xs rounded hover:bg-amber-600 transition-colors">
                            🖨 Print
                        </button>
                        <div class="hidden group-hover:block absolute right-0 mt-1 bg-white border border-gray-200 rounded shadow-lg z-10 min-w-max">
                            @if (in_array($order['order_status'], ['READY_TO_SHIP', 'PACKED']))
                                <button type="button" onclick="document.getElementById('print-item-{{ $order['order_sn'] }}').showModal()" class="block w-full text-left px-4 py-2 text-sm hover:bg-gray-100">
                                    AWB
                                </button>
                                <a href="/orders/{{ $platform }}/utils/print/manifest/{{ $order['order_sn'] }}" target="_blank" class="block px-4 py-2 text-sm hover:bg-gray-100">
                                    Receiving Copy
                                </a>
                            @else
                                <button type="button" disabled class="block w-full text-left px-4 py-2 text-sm text-gray-400 cursor-not-allowed">
                                    AWB
                                </button>
                                <button type="button" disabled class="block w-full text-left px-4 py-2 text-sm text-gray-400 cursor-not-allowed">
                                    Receiving Copy
                                </button>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Print Modal for Item -->
                <dialog id="print-item-{{ $order['order_sn'] }}" class="rounded-lg shadow-xl">
                    <form action="/orders/{{ $platform }}/utils/print" method="post" class="p-6 max-w-sm">
                        @csrf
                        <h2 class="text-lg font-semibold mb-4">Print AWB</h2>
                        <p class="text-gray-600 mb-4">Print AWB for Order <strong>{{ $order['order_sn'] }}</strong> ?</p>
                        <input type="hidden" name="orderId" required value="{{ $order['order_sn'] }}">
                        <div class="flex gap-3 justify-end">
                            <button type="button" onclick="document.getElementById('print-item-{{ $order['order_sn'] }}').close()" class="px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300">
                                Close
                            </button>
                            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                                Print
                            </button>
                        </div>
                    </form>
                </dialog>
                @endif
            </div>
            @endforeach
        </div>
    </div>
    @empty
    <div class="bg-white rounded-lg border border-gray-200 p-8 text-center">
        <h5 class="text-lg text-gray-500 font-medium">No order(s) found</h5>
    </div>
    @endforelse
</div>
