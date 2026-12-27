@props([
    'name',
    'id' => null,
    'label' => null,
    'config' => [],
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
    $formato = $config['format'] ?? 'DD/MM/YYYY HH:mm';
    $opcoes = Campo::formatoFlatpickr($formato);
    $icone = ($opcoes['noCalendar'] ?? false) ? 'far fa-clock' : 'far fa-calendar-alt';
@endphp
<div class="{{ Campo::classeGrupo($fgroupClass) }}">
    @if ($label)
        <label for="{{ $id }}" class="form-label {{ $labelClass }}">{{ html_entity_decode($label) }}</label>
    @endif
    <div class="{{ Campo::classeInputGroup($igroupSize, $igroupClass) }} {{ $erro ? 'has-validation' : '' }}">
        {{ $prependSlot ?? '' }}
        <input id="{{ $id }}" name="{{ $name }}" autocomplete="off" data-admin-data="{{ json_encode($opcoes) }}"
            {{ $attributes->class(['form-control', 'is-invalid' => $erro]) }}>
        @isset($appendSlot)
            {{ $appendSlot }}
        @else
            <label class="input-group-text" for="{{ $id }}"><i class="{{ $icone }}"></i></label>
        @endisset
        @if ($erro)
            <div class="invalid-feedback">{{ $erro }}</div>
        @endif
    </div>
    {{ $bottomSlot ?? '' }}
</div>
