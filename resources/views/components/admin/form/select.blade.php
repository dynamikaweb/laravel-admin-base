@props([
    'name',
    'id' => null,
    'label' => null,
    'igroupSize' => null,
    'labelClass' => null,
    'fgroupClass' => null,
    'igroupClass' => null,
    'disableFeedback' => false,
    'errorKey' => null,
    'pesquisavel' => false,
    'config' => [],
])
@php
    use DynamikaSolucoesWeb\AdminBase\Support\Formulario\Campo;
    $id ??= $name;
    $erro = $disableFeedback ? null : Campo::erro($errors ?? null, $name, $errorKey);
    $tomSelect = $pesquisavel || $attributes->has('multiple');
    $opcoesTom = array_filter([
        'placeholder' => $config['placeholder'] ?? $attributes->get('placeholder'),
    ]);
@endphp
<div class="{{ Campo::classeGrupo($fgroupClass) }}">
    @if ($label)
        <label for="{{ $id }}" class="form-label {{ $labelClass }}">{{ html_entity_decode($label) }}</label>
    @endif
    <div class="{{ Campo::classeInputGroup($igroupSize, $igroupClass) }} {{ $erro ? 'has-validation' : '' }}">
        {{ $prependSlot ?? '' }}
        <select id="{{ $id }}" name="{{ $name }}" @if ($tomSelect) data-admin-select="{{ json_encode((object) $opcoesTom) }}" @endif
            {{ $attributes->class(['form-select', 'is-invalid' => $erro]) }}>
            {{ $slot }}
        </select>
        {{ $appendSlot ?? '' }}
        @if ($erro)
            <div class="invalid-feedback">{{ $erro }}</div>
        @endif
    </div>
    {{ $bottomSlot ?? '' }}
</div>
