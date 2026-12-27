@props([
    'title' => null,
    'theme' => null,
    'themeMode' => null,
    'icon' => null,
    'collapsible' => null,
    'bodyClass' => null,
])
@php
    $recolhido = $collapsible === 'collapsed';
@endphp
<div {{ $attributes->class([
    'card mb-3',
    "card-{$theme}" => $theme,
    'card-outline' => $theme && $themeMode === 'outline',
    "text-bg-{$theme}" => $theme && $themeMode === 'full',
    'collapsed-card' => $recolhido,
]) }}>
    @if ($title || $collapsible)
        <div class="card-header">
            <h3 class="card-title">
                @if ($icon)<i class="{{ $icon }} me-1"></i>@endif{{ $title }}
            </h3>
            @if ($collapsible)
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse" aria-label="Recolher">
                        <i data-lte-icon="expand" class="bi bi-plus-lg"></i>
                        <i data-lte-icon="collapse" class="bi bi-dash-lg"></i>
                    </button>
                </div>
            @endif
        </div>
    @endif
    <div class="card-body {{ $bodyClass }}">
        {{ $slot }}
    </div>
    @isset($footerSlot)
        <div class="card-footer">{{ $footerSlot }}</div>
    @endisset
</div>
