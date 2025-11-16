    <footer
            {{ $attributes->merge([
                'class' => 'px-(--padding-x) py-(--padding-y) text-sm border-t border-border'
            ]) }}
        >
        {{ $slot }}
    </footer>

