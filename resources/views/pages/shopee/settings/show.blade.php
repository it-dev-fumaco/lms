<?php

use Livewire\Component;
use Livewire\Attributes\Computed;
use App\Shopee\Facades\AuthorizationLink;

new #[Title('Shopee Settings')] class extends Component
{
    #[Computed]
    public function authorizationLink()
    {
        return AuthorizationLink::make();
    }
};
?>

<div>
<flux:button href="{{ $this->authorizationLink }}" class="bg-[#EE4D2D]">
    Link Shopee
</flux:button>


<a href="/shopee/orders">
    Orders
</a>
</div>
