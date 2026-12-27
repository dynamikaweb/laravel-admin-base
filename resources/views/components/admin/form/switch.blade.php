@props([
    'name',
    'id' => null,
    'label' => null,
    'config' => [],
    'checked' => null,
    'labelClass' => null,
    'fgroupClass' => null,
    'igroupSize' => null,
    'igroupClass' => null,
    'disableFeedback' => false,
    'errorKey' => null,
])
@php
    use DynamikaSolucoesWeb\AdminBase\Support\Formulario\Campo;
    $id ??= $name;
    $erro = $disableFeedback ? null : Campo::erro($errors ?? null, $name, $errorKey);
    $ligado = (bool) ($config['state'] ?? $checked ?? false);
    $textoLigado = $attributes->get('data-on-text', 'Sim');
    $textoDesligado = $attributes->get('data-off-text', 'Não');
    $corLigado = $attributes->get('data-on-color', 'success');
    $atributos = $attributes->except(['data-on-text', 'data-off-text', 'data-on-color', 'data-off-color', 'data-size', 'checked']);
@endphp
<div class="{{ Campo::classeGrupo($fgroupClass) }}">
    @if ($label)
        <label for="{{ $id }}" class="form-label d-block {{ $labelClass }}">{{ html_entity_decode($label) }}</label>
    @endif
    <div class="form-check form-switch admin-switch admin-switch-{{ $corLigado }} {{ $igroupSize === 'lg' ? 'fs-5' : '' }}">
        <input type="checkbox" role="switch" id="{{ $id }}" name="{{ $name }}" value="true" @checked($ligado)
            {{ $atributos->class(['form-check-input', 'is-invalid' => $erro]) }}>
        <label class="form-check-label" for="{{ $id }}">
            <span class="admin-switch-on">{{ $textoLigado }}</span><span class="admin-switch-off">{{ $textoDesligado }}</span>
        </label>
        @if ($erro)
            <div class="invalid-feedback">{{ $erro }}</div>
        @endif
    </div>
    {{ $bottomSlot ?? '' }}
</div>

@once
    @push('css')
        <style>
            .admin-switch .form-check-input { cursor: pointer; }
            .admin-switch .form-check-input:not(:checked) ~ .form-check-label .admin-switch-on,
            .admin-switch .form-check-input:checked ~ .form-check-label .admin-switch-off { display: none; }
            .admin-switch .form-check-label { color: var(--bs-secondary-color); user-select: none; }
            .admin-switch-success .form-check-input:checked { background-color: var(--bs-success); border-color: var(--bs-success); }
            .admin-switch-danger .form-check-input:checked { background-color: var(--bs-danger); border-color: var(--bs-danger); }
            .admin-switch-warning .form-check-input:checked { background-color: var(--bs-warning); border-color: var(--bs-warning); }
            .admin-switch-info .form-check-input:checked { background-color: var(--bs-info); border-color: var(--bs-info); }
        </style>
    @endpush
@endonce
