<?php

use Livewire\Component;
use Livewire\Attributes\Computed;
use App\Shopee\Data\OrderItemData;

new class extends Component
{
    public OrderItemData $orderItem;

    public function mount(OrderItemData $orderItem)
    {
        $this->orderItem = $orderItem;
    }

    #[Computed]
    public function isDiscounted()
    {
            return $this->orderItem->modelDiscountedPrice !== $this->orderItem->modelOriginalPrice;
    }
};
?>

<div class="flex justify-between">
    <div class="flex gap-4">
        <div class="size-16 rounded overflow-hidden shrink-0">
            @if ($orderItem->imageUrl)
                <img src="{{ $orderItem->imageUrl }}" alt="{{ $orderItem->itemName }}" class="h-full w-full object-cover">
            @endif
        </div>

        <div class="text-sm">
            <div class="text-muted-foreground">{{ $orderItem->modelSku }}</div>
            <div class="font-medium">{{ $orderItem->modelName }}</div>
            <div>{{ $orderItem->itemName }}</div>
        </div>
    </div>

    <div class="flex gap-4">
        <div>
            <div class="text-muted-foreground text-sm font-medium">Quantity</div>
            <div>{{ $orderItem->modelQuantityPurchased }}</div>
        </div>


        <div>
            <div class="text-muted-foreground text-sm font-medium">Price</div>
            @if($this->isDiscounted)
                <div>₱{{ $orderItem->modelDiscountedPrice }}</div>
            @else
                <div>₱{{ $orderItem->modelOriginalPrice }}</div>
            @endif
        </div>
    </div>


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
