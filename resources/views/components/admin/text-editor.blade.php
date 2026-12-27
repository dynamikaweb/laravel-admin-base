@props(['name' => 'conteudo', 'value' => '', 'module' => 'Geral', 'config' => null, 'label' => null, 'id' => null, 'imagens' => true, 'alinhamento' => false])
@php
    use DynamikaSolucoesWeb\AdminBase\Support\Formulario\Campo;
    $id ??= 'editor-' . str_replace(['[', ']'], ['-', ''], $name);
    $erro = Campo::erro($errors ?? null, $name);
    $opcoes = [
        'height' => $config['height'] ?? 250,
        'uploadUrl' => route('admin.media.editor-upload'),
        'modulo' => $module ?? 'geral',
        'imagens' => (bool) $imagens,
        'alinhamento' => (bool) $alinhamento,
    ];
@endphp
<div class="mb-3">
    @if ($label)
        <label for="{{ $id }}" class="form-label">{{ html_entity_decode($label) }}</label>
    @endif
    <textarea id="{{ $id }}" name="{{ $name }}" data-admin-editor="{{ json_encode($opcoes) }}"
        {{ $attributes->class(['form-control', 'is-invalid' => $erro]) }}>{{ old($name, $value) }}</textarea>
    @if ($erro)
        <div class="invalid-feedback d-block">{{ $erro }}</div>
    @endif
</div>
