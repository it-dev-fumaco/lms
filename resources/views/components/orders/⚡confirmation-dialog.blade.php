<?php

use Livewire\Component;
use Livewire\Attributes\Reactive;
use Livewire\Attributes\Computed;

new class extends Component
{
    public $order;

    public bool $hasLoadedShipmentParameters = false;

    public array $shipmentParameters = [];

    public array $form = [
        'type' => null,
        'address_id' => null,
        'pickup_time_id' => null,
    ];

    public function mount($order)
    {
        $this->order = $order;
        $this->fetchShippingParameters();
    }

    #[Computed]
    public function selectedAddress()
    {
        return collect($this->shipmentParameters['pickup']['address_list'])->firstWhere('address_id', $this->form['address_id']);
    }

    private function fetchShippingParameters()
    {
        $accessToken = App\Shopee\Facades\Tokens::accessToken();
        $timestamp = time();

        $partnerId = config('shopee.partner_id');
        $shopId = config('shopee.shop_id');
        $partnerKey = config('shopee.partner_key');

        $endpoint = '/api/v2/logistics/get_shipping_parameter';
        $base = sprintf('%s%s%s%s%s', $partnerId, $endpoint, $timestamp, $accessToken, $shopId);
        $sign = hash_hmac('sha256', $base, $partnerKey);

        $response = Http::throw()->baseUrl(
            config('shopee.base_url')
        )->get($endpoint, [
            'order_sn' => $this->order['order_sn'],
            'partner_id' => $partnerId,
            'timestamp' => $timestamp,
            'sign' => $sign,
            'shop_id' => $shopId,
            'access_token' => $accessToken,
        ]);

        $this->hasLoadedShipmentParameters = true;
        $this->shipmentParameters = $response->json('response');
        $this->form['address_id'] = $this->shipmentParameters['pickup']['address_list'][0]['address_id'];
        $this->form['pickup_time_id'] = $this->shipmentParameters['pickup']['address_list'][0]['time_slot_list'][0]['pickup_time_id'];
    }

    public function confirm()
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
                'address_id' => $this->form['address_id'],
                'pickup_time_id' => $this->form['pickup_time_id'],
                'tracking_number' => '',
            ],
        ];

        $path = $endpoint.'?'.http_build_query([
            'partner_id' => $partnerId,
            'timestamp' => $timestamp,
            'sign' => $sign,
            'shop_id' => $shopId,
            'access_token' => $accessToken,
        ]);

        $response = Http::throw()->baseUrl(config('shopee.base_url'))->post($path, $body);

        dd($response->json());
    }
};
?>

<div>
    <flux:modal name="order-{{ $order['order_sn'] }}-confirmation" variant="flyout" position="right">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Confirm order {{ $order['order_sn'] }}</flux:heading>
                <flux:text class="mt-2">Confirming this order will automatically generate an approved Sales Order and a Draft Delivery Receipt</flux:text>
            </div>


            <div>
                <label>
                    <input type="radio" name="type" value="pickup" wire:model.live="form.type" />
                    Pickup
                </label>

                <label>
                    <input type="radio" name="type" value="dropoff" wire:model.live="form.type" />
                    Drop-off
                </label>

                @unless($hasLoadedShipmentParameters)
                    <flux:icon.loading />
                @else
                    @if ($form['type'] === 'pickup')
                    <flux:select wire:model.live="form.address_id" placeholder="Select address" >
                            <flux:select.option value="">Select address</flux:select.option>
                        @foreach ($shipmentParameters['pickup']['address_list'] as $address)
                            <flux:select.option value="{{ $address['address_id'] }}" wire:key="{{ $address['address_id'] }}">
                                {{  $address['address_id'] }}
                                {{  $address['address'] }}
                                {{  $address['town'] }}
                                {{  $address['city'] }}
                            </flux:select.option>
                        @endforeach
                    </flux:select>

                        @if($this->selectedAddress)
                            <flux:select wire:model.live="form.pickup_time_id" placeholder="Select pickup time" >

                            <flux:select.option value="">Select pick up time</flux:select.option>
                                @foreach ($this->selectedAddress['time_slot_list'] as $timeslot)
                                    <flux:select.option value="{{ $timeslot['pickup_time_id'] }}">
                                        {{ date('F d, Y', $timeslot['date']) }}
                                    </flux:select.option>
                                @endforeach
                            </flux:select>
                        @endif
                    @endif
                @endunless

                @dump($form)
            </div>

            <div class="flex">
                <flux:button type="button" variant="filled">Cancel</flux:button>

                <flux:button wire:click="confirm" type="submit" variant="primary">Confirm</flux:button>
            </div>
        </div>
</flux:modal>
</div>
