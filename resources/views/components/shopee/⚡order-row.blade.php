<?php

use Livewire\Attributes\Computed;
use Livewire\Component;
use Carbon\Carbon;
use App\Shopee\Data\OrderData;

new class extends Component
{
    public OrderData $order;

    public function mount(OrderData $order)
    {
        $this->order = $order;
    }

    public function handleConfirmOrderClick()
    {
        $this->dispatch('confirm-order', $this->order);
    }
};
?>

<x-card>
    <x-slot:header>
    <div class="flex justify-between items-center">
        <div class="flex gap-4">
            <div>
                <div class="text-muted-foreground text-sm font-medium">Order Number</div>
                <a href="#">{{ $order->orderSn }}</a>
            </div>
            <div>
                <div class="text-muted-foreground text-sm font-medium">Customer</div>
                <div>{{ $order->buyerUsername }}</div>
            </div>
            <div>
                <div class="text-muted-foreground text-sm font-medium">Date</div>
                <div>{{ $order->createTime->format('F d, Y') }}</div>
            </div>
            <div>
                <div class="text-muted-foreground text-sm font-medium">Total</div>
                <div>₱{{ $order->totalAmount }}</div>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <flux:button href="#" size="sm">View</flux:button>

            <flux:dropdown>
                <flux:button icon="ellipsis-vertical" size="sm" />

                <flux:menu>
                    <flux:menu.item icon="check-circle" wire:click="handleConfirmOrderClick">Confirm Order</flux:menu.item>
                </flux:menu>
            </flux:dropdown>
        </div>
    </div>
    </x-slot:header>

    <div class="space-y-4 py-2">
        @foreach ($order->items as $item)
           <livewire:shopee.order-item :orderItem="$item" />
        @endforeach
    </div>
</x-card>
