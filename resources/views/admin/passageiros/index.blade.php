@extends('layouts.app')

@section('title', 'Passageiros')

@section('content')
<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-semibold text-ocean-900">Passageiros</h1>
            <p class="text-sm text-sand-500 mt-1">Gerenciar cadastro de passageiros e documentos</p>
        </div>
        <a href="{{ url('/admin/passageiros/create') }}" class="btn btn-primary">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span>Novo Passageiro</span>
        </a>
    </div>

    <!-- Search & Filters -->
    <div class="card">
        <div class="card-body">
            <form method="GET" class="flex flex-col sm:flex-row gap-4">
                <div class="flex-1 relative">
                    <input
                        type="search"
                        name="q"
                        value="{{ $search ?? '' }}"
                        placeholder="Buscar por nome, email, telefone..."
                        class="search-input"
                        aria-label="Buscar passageiros"
                    >
                </div>
                <button type="submit" class="btn btn-primary whitespace-nowrap">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <span class="hidden sm:inline">Buscar</span>
                </button>
                @if ($search)
                    <a href="{{ url('/admin/passageiros') }}" class="btn btn-secondary whitespace-nowrap">Limpar</a>
                @endif
            </form>
        </div>
    </div>

    <!-- Table -->
    @php
        $tableColumns = [
            ['key' => 'id', 'label' => 'ID', 'width' => '80px'],
            ['key' => 'nome_completo', 'label' => 'Nome'],
            ['key' => 'email', 'label' => 'Email'],
            ['key' => 'telefone', 'label' => 'Telefone'],
            ['key' => 'nacionalidade', 'label' => 'Nacionalidade'],
            ['key' => 'created_at', 'label' => 'Cadastrado', 'render' => fn($r) => $r->created_at?->format('d/m/Y H:i') ?? '-'],
        ];
        $tableRows = $passageiros;
        $tableShowUrl = fn($r) => url('/admin/passageiros/' . $r->id);
        $tableEditUrl = fn($r) => url('/admin/passageiros/' . $r->id . '/edit');
        $tableCreateUrl = url('/admin/passageiros/create');
        $tableCreateLabel = 'Novo Passageiro';
        $tableEmptyMessage = 'Nenhum passageiro encontrado';
    @endphp

    @include('components.admin.table', [
        'title' => 'Passageiros',
        'columns' => $tableColumns,
        'rows' => $tableRows,
        'showUrl' => $tableShowUrl,
        'editUrl' => $tableEditUrl,
        'createUrl' => $tableCreateUrl,
        'createLabel' => $tableCreateLabel,
        'emptyMessage' => $tableEmptyMessage,
    ])
@endsection