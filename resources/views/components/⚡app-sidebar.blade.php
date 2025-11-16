<?php

use Livewire\Component;
use Livewire\Attributes\Computed;
use App\Contexts\Facades\CurrentUser;
use App\Data\CurrentUserData;

new class extends Component
{
    #[Computed]
    public function user(): CurrentUserData
    {
        return CurrentUser::get();
    }

    #[Computed]
    public function erpNextUrl(): string
    {
        return config('erpnext.api_url');
    }
};
?>

<flux:sidebar sticky collapsible="mobile" class="bg-zinc-50 dark:bg-zinc-900 border-r border-zinc-200 dark:border-zinc-700">
    <flux:sidebar.header>
        <flux:sidebar.brand
            href="#"
            logo="https://fluxui.dev/img/demo/logo.png"
            logo:dark="https://fluxui.dev/img/demo/dark-mode-logo.png"
            name="Fumaco"
        />
        <flux:sidebar.collapse class="lg:hidden" />
    </flux:sidebar.header>
    <flux:sidebar.search placeholder="Search..." />
    <flux:sidebar.nav>
        <flux:sidebar.item icon="home" href="#" current>Home</flux:sidebar.item>
        <flux:sidebar.item icon="inbox" badge="12" href="#">Inbox</flux:sidebar.item>
        <flux:sidebar.item icon="document-text" href="#">Documents</flux:sidebar.item>
        <flux:sidebar.item icon="calendar" href="#">Calendar</flux:sidebar.item>

        <flux:sidebar.group expandable heading="Lazada" class="grid" icon="lazada" collapse>
            <flux:sidebar.item href="/lazada/orders/">Orders</flux:sidebar.item>
        </flux:sidebar.group>

        <flux:sidebar.group expandable heading="Tiktok" class="grid" icon="tiktok">
            <flux:sidebar.item href="/tiktok/orders/">Orders</flux:sidebar.item>
        </flux:sidebar.group>

        <flux:sidebar.group expandable heading="Shopee" class="grid" icon="shopee">
            <flux:sidebar.item href="/shopee/orders/">Orders</flux:sidebar.item>
            <flux:sidebar.item href="/shopee/settings">Settings</flux:sidebar.item>
            <flux:sidebar.item href="/shopee/snapshots">Snapshots</flux:sidebar.item>
        </flux:sidebar.group>
    </flux:sidebar.nav>
    <flux:sidebar.spacer />
    <flux:sidebar.nav>
        <flux:sidebar.item icon="square-3-stack-3d" href="/design/">
            Design
        </flux:sidebar.item>
        <flux:sidebar.item icon="arrow-top-right-on-square" :href="$this->erpNextUrl" target="_blank">
            ERP Next
        </flux:sidebar.item>
        {{--<flux:sidebar.item icon="cog-6-tooth" href="#">Settings</flux:sidebar.item>--}}
        {{--<flux:sidebar.item icon="information-circle" href="#">Help</flux:sidebar.item>--}}
    </flux:sidebar.nav>
    <flux:dropdown position="top" align="start" class="max-lg:hidden">
        <flux:sidebar.profile :name="$this->user->name" />
        <flux:menu>
            <flux:menu.item icon="arrow-right-start-on-rectangle">Logout</flux:menu.item>
        </flux:menu>
    </flux:dropdown>
</flux:sidebar>
