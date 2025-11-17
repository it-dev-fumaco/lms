<?php

use Livewire\Component;

use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Facades\App\Shopee\Orders;
use App\Shopee\Enums\OrderStatus;
use Illuminate\Support\Facades\Date;

new #[Title('Shopee Orders')] class extends Component
{
    #[Url]
    public string $status = OrderStatus::ReadyToShip->value;

    #[Computed]
    public function orders()
    {
        info("fetching orders {$this->status}");

        return Orders::all(
            OrderStatus::tryFrom($this->status),
            Date::now()->subDays(14),
            Date::now(),
        );
    }
};
?>

<div>
    <div class="mb-6">
    @foreach (OrderStatus::cases() as $status)
        <flux:button type="button"
                     href="?status={{ $status->value }}"
                     size="sm"
                     class="rounded-full!"
                     :variant="$this->status === $status->value ? 'primary' : null"
        >
            {{ Str::headline($status->name) }}
        </flux:button>
    @endforeach
    </div>

    @island(defer: true)
        @placeholder
            <div class="animate-pulse">
                <div class="h-32 bg-gray-200 rounded"></div>
            </div>
        @endplaceholder

        <section class="space-y-4">
        @foreach ($this->orders as $order)
            <livewire:shopee.order-row :$order />
        @endforeach
        </section>
    @endisland

    <livewire:shopee.order-confirmation-dialog />

    <livewire:shopee.order-ship-dialog />
</div>
