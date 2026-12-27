@extends('admin.layouts.app')

@section('subtitle', 'Grupos de acesso')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Início</a></li>
    <li class="breadcrumb-item active">Grupos de acesso</li>
@stop

@section('content')
    @php
        $setor = collect(app(\DynamikaSolucoesWeb\AdminBase\Support\Permissoes\CatalogoPermissoes::class)->setores())->first();
        $modulos = collect($setor['modulos'] ?? [])->pluck('nome')->map(fn (string $nome) => \Illuminate\Support\Str::lcfirst($nome))->take(3)->join(', ', ' e ');
    @endphp
    <x-admin.crud-header title="Grupos de acesso" :showButtons="['add']">
        <a href="{{ url('admin/usuarios') }}" class="btn btn-info ms-1">
            <i class="fas fa-users me-1"></i> Usuários
        </a>
    </x-admin.crud-header>

    <div class="callout callout-info py-2 mb-3">
        <p class="mb-0 small">
            Um <strong>grupo</strong> reúne permissões (<em>Ver, Criar, Editar, Excluir</em>) dos módulos de um ou mais setores.
            @if ($setor)
                Ex.: o grupo <em>{{ $setor['nome'] }}</em> dá acesso completo a {{ $modulos }}.
            @endif
            Cada usuário pode estar em vários grupos e ainda receber permissões avulsas no próprio cadastro.
        </p>
    </div>

    <livewire:grupo-table/>
@endsection
