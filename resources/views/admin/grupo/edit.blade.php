@extends('admin.layouts.app')

@section('subtitle', 'Editar grupo de acesso')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Início</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.grupos.index') }}">Grupos de acesso</a></li>
    <li class="breadcrumb-item active">Editar</li>
@stop

@section('content')
    <x-admin.crud-header title="Editar grupo de acesso" :showButtons="['list']"/>

    @component('admin.grupo._form', ['model' => $model, 'selecionadas' => $selecionadas, 'totalUsuarios' => $totalUsuarios])
    @endcomponent
@endsection
