<?php

use Livewire\Component;

use Livewire\Attributes\Computed;

new class extends Component
{
    public array $orderItem;

    public function mount(array $orderItem)
    {
        $this->orderItem = $orderItem;
    }

    #[Computed]
    public function imageUrl()
    {
        return $this->orderItem['image_info']['image_url'] ?? '';
    }
};
?>

<div class="px-4 py-4 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div class="flex gap-3 flex-1">
        @if ($this->imageUrl)
            <img src="{{ $this->imageUrl  }}" alt="{{ $orderItem['item_name'] }}" class="w-16 h-16 object-cover rounded">
        @else
            <div class="w-16 h-16 bg-gray-200 rounded"></div>
        @endif
        <div class="flex-1">
            <p class="font-semibold text-sm">{{ $orderItem['model_sku'] }}</p>
            <p class="text-xs text-gray-600">{{ $orderItem['model_name'] }}</p>
            <p class="text-xs text-gray-500 line-clamp-2">{{ $orderItem['item_name'] }}</p>
        </div>
    </div>

    <!-- Price & Quantity -->
    {{--<div class="hidden md:flex md:gap-6 md:text-right md:flex-1">--}}
    {{--    <div>--}}
    {{--        <p class="text-xs text-gray-500">Price</p>--}}
    {{--        <p class="font-medium">{{ !$is_production ? '₱ '.number_format($orderItem['model_discounted_price'], 2) : '-' }}</p>--}}
    {{--    </div>--}}
    {{--    <div>--}}
    {{--        <p class="text-xs text-gray-500">Qty</p>--}}
    {{--        <p class="font-medium">x {{ $orderItem['model_quantity_purchased'] }}</p>--}}
    {{--    </div>--}}
    {{--    <div>--}}
    {{--        <p class="text-xs text-gray-500">Total</p>--}}
    {{--        <p class="font-medium">{{ !$is_production ? '₱ '.number_format($orderItem['model_discounted_price'] * $orderItem['model_quantity_purchased'], 2) : '-' }}</p>--}}
    {{--    </div>--}}
    {{--</div>--}}
</div>
