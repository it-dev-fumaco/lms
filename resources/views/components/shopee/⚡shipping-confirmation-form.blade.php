<?php

use Livewire\Component;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Defer;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Modelable;

new #[Lazy] class extends Component
{
    public array $order;

    public array $shippingParameters = [];

    public bool $isFetchingShippingParameters = true;

    #[Modelable]
    public array $form = [
        'address_id' => null,
        'pickup_time_id' => null,
    ];


    public function mount(array $order)
    {
        info('order confirmation form mounted');
        $this->order = $order;
        $this->fetchShippingParameters();
    }

    public function fetchShippingParameters()
    {
        info('fetching shipping parameters for order '.$this->order['order_sn']);
        $accessToken = App\Shopee\Facades\Tokens::accessToken();
        $timestamp = time();

        $partnerId = config('shopee.partner_id');
        $shopId = config('shopee.shop_id');
        $partnerKey = config('shopee.partner_key');

        $endpoint = '/api/v2/logistics/get_shipping_parameter';
        $base = sprintf('%s%s%s%s%s', $partnerId, $endpoint, $timestamp, $accessToken, $shopId);
        $sign = hash_hmac('sha256', $base, $partnerKey);

        $this->shippingParameters = Http::throw()->baseUrl(
            config('shopee.base_url')
        )->get($endpoint, [
            'order_sn' => $this->order['order_sn'],
            'partner_id' => $partnerId,
            'timestamp' => $timestamp,
            'sign' => $sign,
            'shop_id' => $shopId,
            'access_token' => $accessToken,
        ])->json('response');

        if (! empty($this->shippingParameters['pickup']['address_list'])) {
            $this->form['address_id'] = $this->shippingParameters['pickup']['address_list'][0]['address_id'];
        }

        if (! empty($this->timeSlots)) {
            $this->form['pickup_time_id'] = $this->timeSlots[0]['pickup_time_id'];
        }
    }

    #[Computed]
    public function selectedAddress()
    {
        return collect($this->shippingParameters['pickup']['address_list'])
            ->firstWhere('address_id', $this->form['address_id']);
    }

    #[Computed]
    public function timeSlots()
    {
        if (! $this->selectedAddress) {
            return [];
        }

        return $this->selectedAddress['time_slot_list'];
    }
};
?>

<div>
    @placeholder
    <div class="flex items-center justify-center py-4">
        <flux:icon.loading class="size-4" />
    </div>
    @endplaceholder

    <div class="grid gap-4">
        <div>
            <x-label for="order-confirmation-address">Address</x-label>

            <flux:select wire:model.live="form.address_id" placeholder="Select address" >
                <flux:select.option value="">Select address</flux:select.option>

                @foreach ($shippingParameters['pickup']['address_list'] as $address)
                    <flux:select.option id="order-confirmation-address" value="{{ $address['address_id'] }}" wire:key="{{ $address['address_id'] }}">
                        {{  $address['address_id'] }}
                        {{  $address['address'] }}
                        {{  $address['town'] }}
                        {{  $address['city'] }}
                    </flux:select.option>
                @endforeach
            </flux:select>
        </div>


        <div>
            <x-label for="order-confirmation-pickup">
                Pick up time
            </x-label>

            @unless($this->selectedAddress)
                <x-hint>Select an address to show available timeslots.</x-hint>
            @endunless

            @if (count($this->timeSlots) > 0)
            <flux:select id="order-confirmation-pickup" wire:model.live="form.pickup_time_id" placeholder="Select pickup time">
                <flux:select.option value="">Select pick up time</flux:select.option>

                @foreach ($this->timeSlots as $timeslot)
                    <flux:select.option value="{{ $timeslot['pickup_time_id'] }}">
                        {{ date('F d, Y', $timeslot['date']) }}
                    </flux:select.option>
                @endforeach
            </flux:select>
            @endif
        </div>
    </div>
</div>
