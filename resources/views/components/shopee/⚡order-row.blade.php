<?php

use Livewire\Attributes\Computed;
use Livewire\Component;
use Carbon\Carbon;
use App\Shopee\Data\OrderData;

new class extends Component
{
    public stdClass $order;

    public function mount(stdClass $order)
    {
        $this->order = $order;
    }

    public function handleConfirmOrderClick()
    {
        $this->dispatch('confirm-order', $this->order);
    }

    #[Computed]
    public function createTime()
    {
        return Carbon::createFromTimestamp($this->order->create_time);
    }
};
?>

<x-card>
    <x-slot:header>
    <div class="flex justify-between items-center">
        <div class="flex gap-4">
            <div>
                <div class="text-muted-foreground text-sm font-medium">Order Number</div>
                <a href="#">{{ $order->order_sn }}</a>
            </div>
            <div>
                <div class="text-muted-foreground text-sm font-medium">Customer</div>
                <div>{{ $order->buyer_username }}</div>
            </div>
            <div>
                <div class="text-muted-foreground text-sm font-medium">Date</div>
                <div>{{ $this->createTime->format('F d, Y') }}</div>
            </div>
            <div>
                <div class="text-muted-foreground text-sm font-medium">Total</div>
                <div>₱{{ $order->total_amount }}</div>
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
        @foreach ($order->item_list as $item)
           <livewire:shopee.order-item :orderItem="$item" />
        @endforeach
    </div>
</x-card>
