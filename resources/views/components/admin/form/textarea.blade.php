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
])
@php
    use DynamikaSolucoesWeb\AdminBase\Support\Formulario\Campo;
    $id ??= $name;
    $erro = $disableFeedback ? null : Campo::erro($errors ?? null, $name, $errorKey);
@endphp
<div class="{{ Campo::classeGrupo($fgroupClass) }}">
    @if ($label)
        <label for="{{ $id }}" class="form-label {{ $labelClass }}">{{ html_entity_decode($label) }}</label>
    @endif
    <div class="{{ Campo::classeInputGroup($igroupSize, $igroupClass) }} {{ $erro ? 'has-validation' : '' }}">
        {{ $prependSlot ?? '' }}
        <textarea id="{{ $id }}" name="{{ $name }}" {{ $attributes->class(['form-control', 'is-invalid' => $erro]) }}>{{ $slot }}</textarea>
        {{ $appendSlot ?? '' }}
        @if ($erro)
            <div class="invalid-feedback">{{ $erro }}</div>
        @endif
    </div>
    {{ $bottomSlot ?? '' }}
</div>
