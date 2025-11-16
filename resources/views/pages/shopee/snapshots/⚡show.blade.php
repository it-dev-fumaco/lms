<?php

use Livewire\Component;
use Livewire\Attributes\Computed;

new #[Title('Shopee Snapshots')] class extends Component
{
    #[Computed]
    public function order(): array
    {
        return json_decode(
            file_get_contents(app_path('Shopee/Data/__snapshots__/order.json')),
            associative: true,
        );
    }

    #[Computed]
    public function serializedOrders(): string
    {
        return json_encode(Arr::except($this->order, ['item_list']), JSON_PRETTY_PRINT);
    }

    #[Computed]
    public function items()
    {
        return $this->order['item_list'];
    }

    #[Computed]
    public function serializedItem()
    {
        return json_encode($this->items[0], JSON_PRETTY_PRINT);
    }
};
?>

<div class="grid md:grid-cols-2">
    <div>
        <pre class="text-xs font-mono leading-relaxed">{{ $this->serializedOrders }}</pre>
    </div>

    <div>
        <pre class="text-xs font-mono leading-relaxed">{{ $this->serializedItem }}</pre>
    </div>
</div>
