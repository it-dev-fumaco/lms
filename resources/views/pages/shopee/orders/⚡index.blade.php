<?php

use Livewire\Component;

use Livewire\Attributes\Computed;
use Facades\App\Shopee\Orders;

new class extends Component
{
    #[Computed]
    public function orders()
    {
        return Orders::all();
    }
};
?>

<div>
    @island(defer: true)
        @placeholder
            <!-- Loading indicator -->
            <div class="animate-pulse">
                <div class="h-32 bg-gray-200 rounded"></div>
            </div>
        @endplaceholder

        @foreach ($this->orders as $order)
            <livewire:shopee.order-row :order="$order" />
        @endforeach
    @endisland

    <livewire:card>
    i am a card
    </livewire:card>p

    this is the main body of the content
    {{-- Nothing worth having comes easy. - Theodore Roosevelt --}}
</div>
