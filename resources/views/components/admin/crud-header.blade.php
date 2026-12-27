@props(['title', 'showButtons' => [], 'modelId' => null, 'routeName' => null, 'routeParams' => []])

@php
    $showButtons = $showButtons ?: [];
    $prefixo = $routeName ?? Str::beforeLast((string) Route::currentRouteName(), '.');

    $doRegistro = $modelId ? [...$routeParams, $modelId] : $routeParams;

    $botoes = collect([
        'list'    => ['rota' => 'index', 'titulo' => 'Listar', 'classe' => 'btn btn-outline-secondary', 'icone' => 'bi bi-list-ul', 'parametros' => $routeParams],
        'add'     => ['rota' => 'create', 'titulo' => 'Incluir', 'classe' => 'btn btn-info', 'icone' => 'bi bi-plus-lg', 'parametros' => $routeParams],
        'view'    => ['rota' => 'show', 'titulo' => 'Visualizar', 'classe' => 'btn btn-outline-secondary', 'icone' => 'bi bi-eye', 'parametros' => $doRegistro],
        'edit'    => ['rota' => 'edit', 'titulo' => 'Editar', 'classe' => 'btn btn-outline-secondary', 'icone' => 'bi bi-pencil', 'parametros' => $doRegistro],
        'trashed' => ['rota' => 'trashed', 'titulo' => 'Lixeira', 'classe' => 'btn btn-outline-danger', 'icone' => 'fas fa-trash-restore', 'parametros' => $routeParams],
    ])->filter(fn ($botao, $chave) => Route::has("{$prefixo}.{$botao['rota']}") && ($chave !== 'trashed' || auth()->user()?->is_admin));
@endphp

<div class="pagina-cabecalho">
    <h1 class="pagina-titulo">{{ $title }}</h1>
    <div class="pagina-acoes">
        @foreach ($showButtons as $chave)
            @if ($botao = $botoes->get($chave))
                <a href="{{ route("{$prefixo}.{$botao['rota']}", $botao['parametros']) }}" class="{{ $botao['classe'] }}">
                    <i class="{{ $botao['icone'] }}"></i> {{ $botao['titulo'] }}
                </a>
            @endif
        @endforeach
        {{ $slot }}
        @if (in_array('delete', $showButtons, true) && $modelId)
            <button type="button" class="btn btn-outline-danger" onclick="confirmDeleteForm('{{ $modelId }}')">
                <i class="bi bi-trash3"></i> Excluir
            </button>
            <form id="form-delete-{{ $modelId }}" action="{{ route("{$prefixo}.destroy", $doRegistro) }}" method="POST" style="display: none;">
                @csrf
                @method('DELETE')
            </form>
        @endif
    </div>
</div>
