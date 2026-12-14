@props([
    'href' => null,
    'variant' => 'primary',
    'type' => 'button',
    'disabled' => false,
    'loadingText' => 'Memproses…',
])

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class(['bs-button', "bs-button--{$variant}"]) }}>
        {{ $slot }}
    </a>
@else
    <button
        type="{{ $type }}"
        @disabled($disabled)
        data-loading-text="{{ $loadingText }}"
        {{ $attributes->class(['bs-button', "bs-button--{$variant}"]) }}
    >
        {{ $slot }}
    </button>
@endif
