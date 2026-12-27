@props([
    'id',
    'title' => null,
    'size' => null,
    'theme' => null,
    'icon' => null,
    'vCentered' => false,
    'scrollable' => false,
    'staticBackdrop' => false,
])
<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-hidden="true" @if ($title) aria-labelledby="{{ $id }}-titulo" @endif
     @if ($staticBackdrop) data-bs-backdrop="static" data-bs-keyboard="false" @endif {{ $attributes }}>
    <div @class([
        'modal-dialog',
        "modal-{$size}" => in_array($size, ['sm', 'lg', 'xl'], true),
        'modal-dialog-centered' => $vCentered,
        'modal-dialog-scrollable' => $scrollable,
    ])>
        <div class="modal-content">
            <div @class(['modal-header', "text-bg-{$theme}" => $theme])>
                <h5 class="modal-title" id="{{ $id }}-titulo">
                    @if ($icon)<i class="{{ $icon }} me-2"></i>@endif{{ $title }}
                </h5>
                <button type="button" @class(['btn-close', 'btn-close-white' => in_array($theme, ['primary', 'secondary', 'success', 'danger', 'info', 'dark'], true)]) data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                {{ $slot }}
            </div>
            <div class="modal-footer">
                @isset($footerSlot)
                    {{ $footerSlot }}
                @else
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
                @endisset
            </div>
        </div>
    </div>
</div>
