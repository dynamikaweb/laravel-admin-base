@extends('admin.layouts.app')

@section('subtitle', 'Novo grupo de acesso')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Início</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.grupos.index') }}">Grupos de acesso</a></li>
    <li class="breadcrumb-item active">Novo</li>
@stop

@section('content')
    <x-admin.crud-header title="Novo grupo de acesso" :showButtons="['list']"/>

    @component('admin.grupo._form', ['model' => null, 'selecionadas' => $selecionadas])
    @endcomponent
@endsection
