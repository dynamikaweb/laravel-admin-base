@php
    use DynamikaSolucoesWeb\AdminBase\Support\Arquivos\DonoDeArquivos;
    use DynamikaSolucoesWeb\AdminBase\Support\Arquivos\PaginaDeArquivos;

    $busca ??= '';
    $pagina = PaginaDeArquivos::de($media, $busca, $aPartir ?? 0, $quantos ?? PaginaDeArquivos::POR_VEZ);
    $primeiro = $media->first();
    $varios = $pagina->enviados > 1;
    $soFotos = $media->isNotEmpty() && $media->every(fn ($item) => str_contains($item->mime_type, 'image'));
@endphp
<div class="arquivos-lista"
    @if ($primeiro) data-endereco="{{ route('admin.media.grid', ['model' => DonoDeArquivos::paraTela($primeiro->model_type), 'id' => $primeiro->model_id, 'collection' => $primeiro->collection_name]) }}" @endif
    data-alterar="{{ route('admin.media.update') }}"
    data-excluir="{{ route('admin.media.delete', ':id') }}"
    data-por-vez="{{ PaginaDeArquivos::POR_VEZ }}"
    data-encontrados="{{ $pagina->encontrados }}"
    @if (! empty($reloadOnDelete)) data-recarregar @endif
>
    <div class="arquivos-barra" @if (! $varios) hidden @endif>
        <label class="arquivos-todos">
            <input type="checkbox" class="form-check-input">
            <span>Selecionar todos</span>
        </label>
        <input type="search" class="form-control form-control-sm arquivos-busca" placeholder="Buscar por nome ou legenda" aria-label="Buscar por nome ou legenda" value="{{ $busca }}" @if ($pagina->enviados <= PaginaDeArquivos::POR_VEZ) hidden @endif>
    </div>

    <ul @class(['arquivos', 'arquivos--fotos' => $soFotos])>
        @foreach ($pagina->itens as $indice => $item)
            <x-admin.arquivo :item="$item" :com-posicao="$varios" :posicao="$indice + 1" :arrasta="$varios && $busca === ''" :selecionavel="$varios" />
        @endforeach
    </ul>
    <p class="arquivos-vazio">{{ $busca === '' ? 'Nenhum arquivo enviado.' : 'Nenhum arquivo encontrado.' }}</p>

    <div class="arquivos-rodape">
        @if ($pagina->encontrados > PaginaDeArquivos::POR_VEZ || $busca !== '')
            <span role="status">{{ $pagina->mostrados }} de {{ $pagina->encontrados }}{{ $busca === '' ? '' : ' encontrados' }}</span>
        @endif
        @if ($pagina->temMais())
            <button type="button" class="btn btn-sm btn-outline-secondary arquivos-mais">Mostrar mais</button>
            <button type="button" class="btn btn-sm btn-link arquivos-mais" data-tudo>Mostrar todos</button>
        @endif
    </div>

    <div class="arquivos-selecao" hidden>
        <span role="status"></span>
        <button type="button" class="btn btn-sm btn-outline-secondary arquivos-limpar">Limpar seleção</button>
        <button type="button" class="btn btn-sm btn-danger arquivos-excluir">Excluir</button>
    </div>
</div>
