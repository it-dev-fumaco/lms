<?php

use Livewire\Component;

new class extends Component
{
};
?>

<div class="border border-border rounded-xl [--padding-x:theme(spacing.4)] [--padding-y:theme(spacing.2)]">
    @if ($slot->has('header'))
    <header class="px-(--padding-x) py-(--padding-y) text-sm border-b border-border">
        {{ $slot('header') }}
    </header>
    @endif

    <div class="px-(--padding-x) py-(--padding-y)">
        {{ $slot }}
    </div>

    @if ($slot->has('footer'))
    <footer class="px-(--padding-x) py-(--padding-y) text-sm border-t border-border">
        {{ $slot('footer') }}
    </footer>
    @endif
</div>
