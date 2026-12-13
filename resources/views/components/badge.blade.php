@props(['variant' => 'neutral'])

<span {{ $attributes->class(['bs-badge', "bs-badge--{$variant}"]) }}>
    {{ $slot }}
</span>
