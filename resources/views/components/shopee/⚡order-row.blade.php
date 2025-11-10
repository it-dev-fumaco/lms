<?php

use Livewire\Attributes\Computed;
use Livewire\Component;
use Carbon\Carbon;

new class extends Component
{
    public array $order;

    public function mount(array $order)
    {
        $this->order = $order;
    }

    #[Computed]
    public function createdAt()
    {
        return Carbon::createFromTimestamp($this->order['create_time'])->format('M d, Y');
    }
};
?>

<x-card>
    <x-slot:header>
    <div class="flex justify-between items-center">
        <div class="flex gap-4">
            <div>
                <div class="text-muted-foreground text-sm font-medium">Order Number</div>
                <a href="#">{{ $order['order_sn'] }}</a>
            </div>
            <div>
                <div class="text-muted-foreground text-sm font-medium">Customer</div>
                <div>{{ $order['buyer_username'] }}</div>
            </div>
            <div>
                <div class="text-muted-foreground text-sm font-medium">Date</div>
                <div>{{ $this->created_at }}</div>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <flux:button href="#" size="sm">View</flux:button>

            <flux:dropdown>
                <flux:button icon="ellipsis-vertical" size="sm" />

                <flux:menu>
                    <flux:menu.item icon="plus">Confirm Order</flux:menu.item>
                </flux:menu>
            </flux:dropdown>
        </div>
    </div>
    </x-slot:header>

    <div>
        @foreach ($order['item_list'] as $item)
           <livewire:shopee.order-item :orderItem="$item" />
        @endforeach
    </div>
</x-card>
