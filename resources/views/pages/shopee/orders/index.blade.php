<?php

use Livewire\Component;

use Livewire\Attributes\Computed;
use Facades\App\Shopee\Orders;

new class extends Component
{
    #[Computed]
    public function orders()
    {
        info('fetching orders');
        return Orders::all();
    }
};
?>

<div>
    @island(defer: true)
        @placeholder
            <div class="animate-pulse">
                <div class="h-32 bg-gray-200 rounded"></div>
            </div>
        @endplaceholder

        <section class="space-y-4">
        @foreach ($this->orders as $order)
            <livewire:shopee.order-row :order="$order" />
        @endforeach
        </section>
    @endisland

    <livewire:shopee.order-confirmation-dialog />
</div>
