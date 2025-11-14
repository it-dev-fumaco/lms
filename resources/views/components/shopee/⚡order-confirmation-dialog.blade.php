<?php

use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\Attributes\Computed;
use App\Shopee\Services\OrderConfirmation;
use App\Shopee\Data\OrderData;;

new class extends Component
{
    public bool $isOpen = false;

    public ?array $order = null;

    public array $form = [
        'type' => null,
        'address_id' => null,
        'pickup_time_id' => null,
    ];

    #[On('confirm-order')]
    public function toggleOrderConfirmationDialog($order)
    {
        $this->order = $order;
        $this->isOpen = true;

        info('opening the order confirmation dialog');
    }

    public function handleClose()
    {
        $this->isOpen = false;
        $this->order = null;
    }

    public function handleConfirmOrder()
    {
        info('confirming order');

        App::make(OrderConfirmation::class)($this->order['order_sn']);

        info('order confirmed');
    }
};
?>

<flux:modal name="edit-profile" class="md:max-w-2xl w-full" wire:model="isOpen" variant="flyout" position="right" wire:close="handleClose">
    @if($order)
    <div class="space-y-6">
        <div>
            <flux:heading size="lg">Confirm order {{ $order['order_sn'] }}</flux:heading>
            <flux:text class="mt-2">
                When an order is confirmed, it will <strong>generate a Sales Order</strong>  and a <strong>Draft Delivery Receipt</strong> in ERPNext.
            </flux:text>
        </div>

        <div>
            We can show aditional order details here just so they can verify a second time before they actually hit the confirm button.
            {{--<livewire:shopee.shipping-confirmation-form :$order />--}}
        </div>


        <div class="flex justify-end gap-3">
            <flux:button type="button" variant="filled" wire:click="handleClose">Cancel</flux:button>


            <flux:button type="submit"
                         variant="primary"
                         wire:click="handleConfirmOrder"
                         wire:target="handleConfirmOrder"
                         wire:loading.attr="disabled">
                Confirm
            </flux:button>
        </div>
    </div>
    @endif
</flux:modal>
