@props(['item', 'comPosicao' => false, 'posicao' => null, 'arrasta' => false, 'selecionavel' => false])
@php
    use DynamikaSolucoesWeb\AdminBase\Support\Arquivos\IconeDoArquivo;

    $legenda = $item->getCustomProperty('legenda');
@endphp
<li id="media-row-{{ $item->id }}" class="arquivo" data-id="{{ $item->id }}">
    <a href="{{ $item->getUrl() }}" target="_blank" rel="noopener" class="arquivo-miniatura" title="Abrir {{ $item->file_name }}">
        @if (str_contains($item->mime_type, 'image'))
            <img src="{{ $item->getAvailableUrl(['preview']) }}" alt="{{ $legenda }}" loading="lazy">
        @else
            <i class="fas {{ IconeDoArquivo::para($item) }}" aria-hidden="true"></i>
        @endif
    </a>
    @if ($selecionavel)
        <label class="arquivo-selecionar" title="Selecionar">
            <input type="checkbox" class="form-check-input arquivo-marcar" value="{{ $item->id }}" aria-label="Selecionar {{ $item->file_name }}">
        </label>
    @endif
    @if ($arrasta)
        <span class="arquivo-mover" title="Arraste para mudar a ordem" aria-hidden="true"><i class="fas fa-grip-vertical"></i></span>
    @endif
    <div class="arquivo-dados">
        <div class="arquivo-titulo">
            <a href="{{ $item->getUrl() }}" target="_blank" rel="noopener" class="arquivo-nome" title="{{ $item->file_name }}">{{ $item->file_name }}</a>
            <span class="arquivo-tipo">{{ strtoupper(pathinfo($item->file_name, PATHINFO_EXTENSION)) }}, {{ $item->human_readable_size }}</span>
        </div>
        @if ($slot->isNotEmpty())
            <div class="arquivo-extra">{{ $slot }}</div>
        @endif
        <div class="arquivo-campos">
            <label>Legenda
                <input type="text" class="form-control form-control-sm update-media" data-id="{{ $item->id }}" name="legenda" value="{{ $legenda }}">
            </label>
            <label>Publicação
                <input type="date" class="form-control form-control-sm update-media" data-id="{{ $item->id }}" name="data_publicacao" value="{{ $item->getCustomProperty('data_publicacao') }}">
            </label>
            @if ($comPosicao)
                <label>Posição
                    <input type="number" class="form-control form-control-sm update-media" data-id="{{ $item->id }}" name="order_column" min="1" value="{{ $posicao ?? $item->order_column }}">
                </label>
            @endif
        </div>
    </div>
    <button type="button" class="arquivo-excluir delete-media" data-id="{{ $item->id }}" title="Excluir" aria-label="Excluir {{ $item->file_name }}">
        <i class="fas fa-trash" aria-hidden="true"></i>
    </button>
</li>
