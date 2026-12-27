@props([
    'name',
    'id' => null,
    'label' => null,
    'labelClass' => null,
    'fgroupClass' => null,
    'disableFeedback' => false,
    'errorKey' => null,
    'value' => null,
])
@php
    use DynamikaSolucoesWeb\AdminBase\Support\Formulario\Campo;
    $id ??= $name;
    $erro = $disableFeedback ? null : Campo::erro($errors ?? null, $name, $errorKey);

    $cor = strtolower(trim((string) ($value ?? $attributes->get('data-color'))));
    if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $cor, $m)) {
        $cor = "#{$m[1]}{$m[1]}{$m[2]}{$m[2]}{$m[3]}{$m[3]}";
    }
    $cor = preg_match('/^#[0-9a-f]{6}$/', $cor) ? $cor : null;
@endphp
<div class="{{ Campo::classeGrupo($fgroupClass) }}">
    @if ($label)
        <label for="{{ $id }}" class="form-label {{ $labelClass }}">{{ html_entity_decode($label) }}</label>
    @endif
    <input type="color" id="{{ $id }}" name="{{ $name }}" @if ($cor) value="{{ $cor }}" @endif
        {{ $attributes->except(['data-color'])->class(['form-control form-control-color', 'is-invalid' => $erro]) }}>
    @if ($erro)
        <div class="invalid-feedback d-block">{{ $erro }}</div>
    @endif
</div>
