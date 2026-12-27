@props([
    'name',
    'id' => null,
    'label' => null,
    'config' => [],
    'presetMode' => null,
    'labelClass' => null,
    'fgroupClass' => null,
    'igroupSize' => null,
    'disableFeedback' => false,
    'errorKey' => null,
])
@php
    use DynamikaSolucoesWeb\AdminBase\Support\Formulario\Campo;
    $id ??= $name;
    $erro = $disableFeedback ? null : Campo::erro($errors ?? null, $name, $errorKey);
    $opcoes = array_intersect_key($config, array_flip(['uploadUrl', 'uploadExtraData', 'allowedFileExtensions', 'maxFileCount', 'maxFileSize']));
    $ajax = ! empty($opcoes['uploadUrl']);
@endphp
<div class="{{ Campo::classeGrupo($fgroupClass) }} admin-upload" data-admin-upload-raiz>
    @if ($label)
        <label for="{{ $id }}" class="form-label {{ $labelClass }}">{{ html_entity_decode($label) }}</label>
    @endif
    <div class="{{ Campo::classeInputGroup($igroupSize) }}">
        <input type="file" id="{{ $id }}" name="{{ $name }}" data-admin-upload="{{ json_encode($opcoes) }}"
            {{ $attributes->except(['placeholder'])->class(['form-control', 'is-invalid' => $erro]) }}>
    </div>
    <div class="admin-upload-lista"></div>
    @if ($erro)
        <div class="invalid-feedback d-block">{{ $erro }}</div>
    @endif
    <div class="alert alert-danger py-2 px-3 mt-2 mb-0 small d-none" data-admin-upload-erro role="alert"></div>
    <div class="admin-upload-acoes">
        @if ($ajax)
            <button type="button" class="btn btn-info btn-sm d-none" data-admin-upload-enviar>
                <i class="fas fa-upload me-1"></i> Enviar arquivos
            </button>
        @endif
        <button type="button" class="btn btn-default btn-sm d-none" data-admin-upload-limpar>
            <i class="fas fa-times me-1"></i> Limpar
        </button>
    </div>
</div>
