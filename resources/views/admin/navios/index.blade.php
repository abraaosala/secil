@extends('layouts.app')

@section('title', 'Navios')

@section('content')
<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-semibold text-ocean-900">Navios</h1>
            <p class="text-sm text-sand-500 mt-1">Frota de navios e embarcações</p>
        </div>
        <a href="{{ url('/admin/navios/create') }}" class="btn btn-primary">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span>Novo Navio</span>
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
                        placeholder="Buscar por nome, IMO, tipo..."
                        class="search-input"
                        aria-label="Buscar navios"
                    >
                </div>
                <div class="relative">
                    <select name="status" class="select pr-10" aria-label="Filtrar por status">
                        <option value="">Todos os status</option>
                        <option value="ativo" {{ ($status ?? '') === 'ativo' ? 'selected' : '' }}>Ativo</option>
                        <option value="inativo" {{ ($status ?? '') === 'inativo' ? 'selected' : '' }}>Inativo</option>
                        <option value="manutencao" {{ ($status ?? '') === 'manutencao' ? 'selected' : '' }}>Manutenção</option>
                        <option value="descomissionado" {{ ($status ?? '') === 'descomissionado' ? 'selected' : '' }}>Descomissionado</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary whitespace-nowrap">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <span class="hidden sm:inline">Buscar</span>
                </button>
                @if ($search || $status)
                    <a href="{{ url('/admin/navios') }}" class="btn btn-secondary whitespace-nowrap">Limpar</a>
                @endif
            </form>
        </div>
    </div>

    <!-- Table -->
    @php
        $tableColumns = [
            ['key' => 'id', 'label' => 'ID', 'width' => '80px'],
            ['key' => 'nome', 'label' => 'Nome'],
            ['key' => 'imo', 'label' => 'IMO'],
            ['key' => 'tipo', 'label' => 'Tipo', 'render' => fn($r) => '<span class="badge badge-'.$r->tipo.'">'.$r->tipo.'</span>'],
            ['key' => 'capacidade_passageiros', 'label' => 'Pax', 'render' => fn($r) => number_format($r->capacidade_passageiros)],
            ['key' => 'capacidade_tripulacao', 'label' => 'Trip.', 'render' => fn($r) => number_format($r->capacidade_tripulacao)],
            ['key' => 'status', 'label' => 'Status', 'badge' => fn($r) => match($r->status) {
                'ativo' => 'badge-success',
                'inativo' => 'badge-secondary',
                'manutencao' => 'badge-warning',
                'descomissionado' => 'badge-error',
                default => 'badge-secondary',
            }],
        ];
        $tableRows = $navios;
        $tableShowUrl = fn($r) => url('/admin/navios/'.$r->id);
        $tableEditUrl = fn($r) => url('/admin/navios/'.$r->id.'/edit');
        $tableCreateUrl = url('/admin/navios/create');
        $tableCreateLabel = 'Novo Navio';
        $tableEmptyMessage = 'Nenhum navio encontrado';
    @endphp

    @include('components.admin.table', [
        'title' => 'Navios',
        'columns' => $tableColumns,
        'rows' => $tableRows,
        'showUrl' => $tableShowUrl,
        'editUrl' => $tableEditUrl,
        'createUrl' => $tableCreateUrl,
        'createLabel' => $tableCreateLabel,
        'emptyMessage' => $tableEmptyMessage,
    ])
@endsection