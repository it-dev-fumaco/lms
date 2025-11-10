<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="border border-foreground/40 rounded-xl [--padding-x:0.5rem]">
    @isset($header)
    <header class="[ padding-x-(--padding-x) ]">
        {{ $header }}
    </header>
    @endif

    <div>
        {{ $slot }}
    </div>

    @isset($footer)
    <footer>
        {{ $footer }}
    </footer>
    @endif
</div>
