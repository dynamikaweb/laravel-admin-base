@php
    use DynamikaSolucoesWeb\AdminBase\Enums\Colecao;
    use DynamikaSolucoesWeb\AdminBase\Support\Arquivos\DonoDeArquivos;

    $modelName = strtolower(class_basename($model));
    $gridId = "grid-{$modelName}-{$collection}";
@endphp

<section>
    <div class="row justify-content-center">
        <div class="col-12 text-center">
            <legend>{{ ucfirst($collection) }}</legend>

            <x-admin.form.file 
                name="file_upload[]"
                id="input-{{ $modelName }}-{{ $collection }}"
                accept="{{ Colecao::aceitaNoNavegador($collection) }}"
                multiple
                :config="[
                    'language' => 'pt-BR',
                    'multiple' => true,
                    'maxFileCount' => config('uploads.max_files'),
                    'allowedFileExtensions' => Colecao::extensoes($collection),
                    'showUpload' => true,
                    'uploadUrl' => route('admin.media.upload'),
                    'uploadExtraData' => [
                        '_token' => csrf_token(),
                        'model_id' => $model->id,
                        'model_type' => get_class($model),
                        'collection' => $collection
                    ],
                    'fileActionSettings' => [
                        'showUpload' => false,
                        'showRotate' => false,
                    ]
                ]"
            />
        </div>
    </div>

    <div class="row justify-content-center mt-4">
        <div class="col-12 text-center">
            <legend>Anexos</legend>
            <div id="{{ $gridId }}">
                @include('admin.commons._grid-arquivos', [
                    'media' => $model->getMedia($collection),
                    'gridId' => $gridId,
                    'collection' => $collection
                ])
            </div>
        </div>
    </div>
</section>

@push('js')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const modelClass = "{{ DonoDeArquivos::paraTela($model) }}";
        const el = document.getElementById('input-{{ $modelName }}-{{ $collection }}');

        el.addEventListener('admin-upload:concluido', async () => {
            const parametros = new URLSearchParams({
                id: "{{ $model->id }}",
                model: modelClass,
                collection: "{{ $collection }}"
            });

            let resposta, html;
            try {
                resposta = await fetch('{{ route("admin.media.grid") }}?' + parametros, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                html = await resposta.text();
            } catch (erro) {
                console.error("Erro ao atualizar grid:", erro);
                showToast('error', 'Upload feito, mas houve erro ao atualizar a lista.', 'warning');
                return;
            }

            if (!resposta.ok) {
                console.error("Erro ao atualizar grid:", html);
                showToast('error', 'Upload feito, mas houve erro ao atualizar a lista.', 'warning');
                return;
            }

            document.getElementById('{{ $gridId }}').innerHTML = html;

            Swal.fire({
                title: 'Arquivo(s) enviado(s) com sucesso!',
                icon: 'success',
                toast: true,
                position: 'bottom-end',
                showConfirmButton: true,
                confirmButtonText: 'Limpar lista',
                showCancelButton: true,
                cancelButtonText: 'Fechar',
                timer: 10000,
                timerProgressBar: true,
                background: '#28a745',
                iconColor: '#fff',
                customClass: {
                    confirmButton: 'btn btn-sm btn-light ms-2',
                    cancelButton: 'btn btn-sm btn-light ms-2',
                    title: 'text-white',
                },
                buttonsStyling: false
            }).then((result) => {
                if (result.value == true) {
                    el.adminUpload.limpar();
                }
            });
        });

        el.addEventListener('admin-upload:erro', (e) => {
            showToast('error', e.detail.mensagem, 'danger');
        });
    });
</script>
@endpush
