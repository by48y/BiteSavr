@props([
    'type' => 'info',
    'dismissible' => false,
])

<div
    {{ $attributes->class(['bs-alert', "bs-alert--{$type}"]) }}
    role="{{ $type === 'error' ? 'alert' : 'status' }}"
    @if ($dismissible) data-dismissible-alert @endif
>
    <div>{{ $slot }}</div>
    @if ($dismissible)
        <button class="bs-alert__close" type="button" data-dismiss-alert aria-label="Tutup pesan">
            <span aria-hidden="true">×</span>
        </button>
    @endif
</div>
