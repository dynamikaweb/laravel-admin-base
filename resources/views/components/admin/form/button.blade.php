@props([
    'label' => null,
    'theme' => 'secondary',
    'icon' => null,
    'type' => 'button',
])
<button type="{{ $type }}" {{ $attributes->class(['btn', "btn-{$theme}" => $theme]) }}>
    @if ($icon)<i class="{{ $icon }}"></i>@endif
    @if ($label)<span @if ($icon) class="ms-1" @endif>{{ html_entity_decode($label) }}</span>@endif
    {{ $slot }}
</button>
