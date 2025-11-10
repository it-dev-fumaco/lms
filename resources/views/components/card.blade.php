<div class="border border-border rounded-xl [--padding-x:theme(spacing.4)] [--padding-y:theme(spacing.2)]">
    @isset ($header)
    <header class="px-(--padding-x) py-(--padding-y) text-sm border-b border-border">
        {{ $header }}
    </header>
    @endif

    <div class="px-(--padding-x) py-(--padding-y)">
        {{ $slot }}
    </div>

    @isset ($footer))
    <footer class="px-(--padding-x) py-(--padding-y) text-sm border-t border-border">
        {{ $footer }}
    </footer>
    @endif
</div>
