<header
        {{ $attributes->merge([
            'class' => 'px-(--padding-x) py-(--padding-y) text-sm border-b border-border'
        ]) }}
    >
    {{ $slot }}
</header>
