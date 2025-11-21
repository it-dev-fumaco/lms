<?php

use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\Attributes\Computed;
use App\Shopee\Services\OrderConfirmation;

new class extends Component
{
    public bool $isOpen = false;

    public ?array $order = null;

    public array $form = [
        'type' => null,
        'address_id' => null,
        'pickup_time_id' => null,
    ];

    #[On('ship-order')]
    public function toggleShipOrderDialog($order)
    {
        $this->order = $order;
        $this->isOpen = true;

        info('opening the order ship dialog');
    }

    public function handleClose()
    {
        $this->isOpen = false;
        $this->order = null;
    }

    public function handleShipOrder()
    {
        $accessToken = App\Shopee\Facades\Tokens::accessToken();
        $timestamp = time();

        $partnerId = config('shopee.partner_id');
        $shopId = config('shopee.shop_id');
        $partnerKey = config('shopee.partner_key');

        $endpoint = '/api/v2/logistics/ship_order';
        $base = sprintf('%s%s%s%s%s', $partnerId, $endpoint, $timestamp, $accessToken, $shopId);
        $sign = hash_hmac('sha256', $base, $partnerKey);

        $body = [
            'order_sn' => $this->order['order_sn'],
            'package_number' => '',
            'pickup' => [
                'address_id' => (int) $this->form['address_id'],
                'pickup_time_id' => (string) $this->form['pickup_time_id'],
                'tracking_number' => '',
            ],
        ];

        // dd($body);

        $path = $endpoint.'?'.http_build_query([
            'partner_id' => $partnerId,
            'timestamp' => $timestamp,
            'sign' => $sign,
            'shop_id' => $shopId,
            'access_token' => $accessToken,
        ]);

        $response = Http::throw()
            ->baseUrl(config('shopee.base_url'))
            ->post($path, $body)
            ->json();

        // Send an ERP request here.
        // dd($body, $response);

        $this->isOpen = false;
    }
};
?>

<flux:modal name="edit-profile" class="md:max-w-2xl w-full" wire:model="isOpen" variant="flyout" position="right" wire:close="handleClose">
    @if($order)
    <div class="space-y-6">
        <div>
            <flux:heading size="lg">Ship order {{ $order['order_sn'] }}</flux:heading>
            <flux:text class="mt-2">
                When an order is shipped, it will <strong>update the status in ERPNext</strong>  and in <strong>Shopee</strong>.
            </flux:text>
        </div>

        <div class="my-6">
            <livewire:shopee.shipping-confirmation-form
                :$order
                wire:model="form"
            />
        </div>


        <div class="flex justify-end gap-3">
            <flux:button type="button" variant="filled" wire:click="handleClose">Cancel</flux:button>

            <flux:button type="submit"
                         variant="primary"
                         wire:click="handleShipOrder"
                         wire:target="handleShipOrder"
                         wire:loading.attr="disabled">
                Ship it
            </flux:button>
        </div>
    </div>
    @endif
</flux:modal>
