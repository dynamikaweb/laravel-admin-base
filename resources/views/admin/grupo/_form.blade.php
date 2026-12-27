<div class="grupo-form">
    <form method="POST" action="{{ isset($model->id) ? route('admin.grupos.update', $model->id) : route('admin.grupos.store') }}">
        @csrf
        @if(isset($model->id)) @method('PUT') @endif

        <div class="row">
            <div class="col-md-5">
                <x-admin.form.input name="name" label="Nome do grupo" placeholder="Ex.: Suporte: atendimento"
                    value="{{ old('name', $model->name ?? '') }}" maxlength="125" required/>
            </div>
            <div class="col-md-7">
                <x-admin.form.input name="descricao" label="Descrição" placeholder="Para quem é este grupo e o que ele pode fazer"
                    value="{{ old('descricao', $model->descricao ?? '') }}" maxlength="500"/>
            </div>
        </div>

        @isset($model->id)
            <p class="text-muted small mb-2">
                <i class="fas fa-users me-1"></i>
                {{ $totalUsuarios }} {{ $totalUsuarios === 1 ? 'usuário está' : 'usuários estão' }} neste grupo.
                As alterações valem imediatamente para todos.
            </p>
        @endisset

        <label class="d-block mb-1">Permissões</label>
        @error('permissoes')
            <div class="alert alert-danger py-2">{{ $message }}</div>
        @enderror
        @error('permissoes.*')
            <div class="alert alert-danger py-2">{{ $message }}</div>
        @enderror

        <x-admin.matriz-permissoes name="permissoes" :selecionadas="old('permissoes', $selecionadas ?? [])" />

        <p class="text-muted small mt-2">
            <i class="fas fa-info-circle me-1"></i>
            {{ config('permissoes.liberado_para_todos', 'Painel inicial, Meus dados, envio de arquivos e o Como usar') }} são liberados para todos os usuários.
        </p>

        <hr>
        <div class="row text-center">
            <div class="col-12">
                <x-admin.form.button type="submit" label="Salvar" theme="success" icon="fas fa-save"/>
            </div>
        </div>
    </form>
</div>
