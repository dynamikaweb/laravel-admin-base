<div class="table-responsive">
    <table class="table table-sm table-hover border">
        <thead>
            <tr class="bg-light">
                <th>Legenda</th>
                <th>Publicação</th>
                @if($media->count() > 1)
                    <th width="80px">Posição</th>
                @endif
                <th></th>
                <th width="100px">Ações</th>
            </tr>
        </thead>
        <tbody>
            @foreach($media->sortBy('order_column') as $item)
                <tr id="media-row-{{ $item->id }}">
                    <td>
                        <input type="text" class="form-control form-control-sm update-media" 
                               data-id="{{ $item->id }}" name="legenda" 
                               value="{{ $item->getCustomProperty('legenda') ?? null }}" placeholder="{{ $item->file_name }}">
                    </td>
                    <td>
                        <input type="date" class="form-control form-control-sm update-media" 
                               data-id="{{ $item->id }}" name="data_publicacao" 
                               value="{{ $item->getCustomProperty('data_publicacao') }}">
                    </td>
                    @if($media->count() > 1)
                        <td>
                            <input type="number" class="form-control form-control-sm update-media" 
                                data-id="{{ $item->id }}" name="order_column" 
                                value="{{ $item->order_column }}">
                        </td>
                    @endif
                    <td class="text-center">
                        @if(str_contains($item->mime_type, 'image'))
                            <a href="{{ $item->getUrl() }}" target="_blank">
                                <img src="{{ $item->getAvailableUrl(['preview']) }}" width="150px" alt="" class="img-thumbnail">
                            </a>
                        @elseif(str_contains($item->mime_type, 'video'))
                            <a href="{{ $item->getUrl() }}" target="_blank" class="text-info">
                                <div class="d-flex flex-column align-items-center">
                                    <i class="fas fa-video fa-2x"></i>
                                </div>
                            </a>
                        @elseif(str_contains($item->mime_type, 'audio'))
                            <a href="{{ $item->getUrl() }}" target="_blank" class="text-info">
                                <div class="d-flex flex-column align-items-center">
                                    <i class="fas fa-volume-up fa-2x"></i>
                                </div>
                            </a>
                        @else
                            <a href="{{ $item->getUrl() }}" target="_blank">
                                <i class="fas {{ \DynamikaSolucoesWeb\AdminBase\Support\Arquivos\IconeDoArquivo::para($item) }} fa-2x"></i>
                            </a>
                        @endif
                    </td>
                    <td class="text-center">
                        <button type="button" class="btn btn-xs btn-danger delete-media" data-id="{{ $item->id }}" title="Excluir">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

@push('js')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const csrf = document.querySelector('meta[name="csrf-token"]').content;
        const cabecalhos = { 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' };

        document.removeEventListener('change', window.gridArquivosAoAlterar);
        document.removeEventListener('click', window.gridArquivosAoExcluir);

        window.gridArquivosAoAlterar = async (e) => {
            const input = e.target.closest('.update-media');
            if (!input) return;

            const id = input.dataset.id;
            const field = input.getAttribute('name');
            const value = input.value;

            input.classList.add('is-loading');
            input.style.opacity = '0.5';

            try {
                const resposta = await fetch('{{ route("admin.media.update") }}', {
                    method: 'POST',
                    headers: cabecalhos,
                    body: new URLSearchParams({
                        _token: '{{ csrf_token() }}',
                        id: id,
                        field: field,
                        value: value
                    })
                });

                if (resposta.ok) {
                    input.classList.remove('is-loading');
                    input.style.opacity = '1';
                    showToast('success', 'Alteração salva!', 'success');
                    return;
                }

                const corpo = await resposta.json().catch(() => ({}));
                input.classList.add('is-invalid');
                input.style.opacity = '1';
                showToast('error', corpo.message, 'danger');
            } catch (erro) {
                input.classList.add('is-invalid');
                input.style.opacity = '1';
                showToast('error', erro.message, 'danger');
            }
        };

        window.gridArquivosAoExcluir = (e) => {
            const btn = e.target.closest('.delete-media');
            if (!btn) return;

            const id = btn.dataset.id;
            const row = document.getElementById(`media-row-${id}`);

            let url = "{{ route('admin.media.delete', ':id') }}";
            url = url.replace(':id', id);

            Swal.fire({
                title: 'Você tem certeza?',
                text: "Esta ação não poderá ser revertida!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sim, deletar!',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.value == true) {
                    fetch(url, {
                        method: 'DELETE',
                        headers: cabecalhos,
                        body: new URLSearchParams({ _token: '{{ csrf_token() }}' })
                    }).then((resposta) => {
                        if (!resposta.ok) {
                            showToast('error', 'Erro ao excluir arquivo.', 'danger');
                            return;
                        }
                        @if(!empty($reloadOnDelete))
                            window.location.reload();
                        @else
                            if (row) {
                                row.style.transition = 'opacity 400ms';
                                row.style.opacity = '0';
                                setTimeout(() => row.remove(), 400);
                            }
                            showToast('success', 'Arquivo removido com sucesso!', 'success');
                        @endif
                    }).catch(() => {
                        showToast('error', 'Erro ao excluir arquivo.', 'danger');
                    });
                }
            })

        };

        document.addEventListener('change', window.gridArquivosAoAlterar);
        document.addEventListener('click', window.gridArquivosAoExcluir);
    });
</script>
@endpush
