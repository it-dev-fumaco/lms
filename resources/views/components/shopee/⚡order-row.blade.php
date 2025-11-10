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

<livewire:card>
    <x-slot:header>
        This is the header
    </x-slot:header>


    <header class="flex">
        <div>
            <div>
                <div class="text-muted-foreground">Order Number</div>
                <a href="#">{{ $order['order_sn'] }}</a>
            </div>
        </div>

        <div>
            <div>
                <p>Customer</p>
                <p>{{ $order['buyer_username'] }}</p>
            </div>
            <div>
                <p>Date</p>
                <p>{{ $this->created_at }}</p>
            </div>
        </div>

        <div>
            <flux:button href="#" size="sm">
            View
            </flux:button>

            <flux:dropdown>
            <flux:button icon="ellipsis-vertical" size="sm" />

            <flux:menu>
            <flux:menu.item icon="plus">Confirm Order</flux:menu.item>

            <flux:menu.separator />

            <flux:menu.submenu heading="Sort by">
            <flux:menu.radio.group>
            <flux:menu.radio checked>Name</flux:menu.radio>
            <flux:menu.radio>Date</flux:menu.radio>
            <flux:menu.radio>Popularity</flux:menu.radio>
            </flux:menu.radio.group>
            </flux:menu.submenu>

            <flux:menu.submenu heading="Filter">
            <flux:menu.checkbox checked>Draft</flux:menu.checkbox>
            <flux:menu.checkbox checked>Published</flux:menu.checkbox>
            <flux:menu.checkbox>Archived</flux:menu.checkbox>
            </flux:menu.submenu>

            <flux:menu.separator />

            <flux:menu.item variant="danger" icon="trash">Delete</flux:menu.item>
            </flux:menu>
            </flux:dropdown>
        </div>
    </header>
</livewire:card>
