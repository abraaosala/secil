@extends('layouts.app')

@section('title', 'Viagens')

@section('content')
<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-semibold text-ocean-900">Viagens</h1>
            <p class="text-sm text-sand-500 mt-1">Programação e gestão de viagens</p>
        </div>
        <a href="{{ url('/admin/viagens/create') }}" class="btn btn-primary">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span>Nova Viagem</span>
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
                        placeholder="Buscar por código, navio..."
                        class="search-input"
                        aria-label="Buscar viagens"
                    >
                </div>
                <div class="relative">
                    <select name="status" class="select pr-10" aria-label="Filtrar por status">
                        <option value="">Todos os status</option>
                        <option value="programada" {{ ($status ?? '') === 'programada' ? 'selected' : '' }}>Programada</option>
                        <option value="checkin_aberto" {{ ($status ?? '') === 'checkin_aberto' ? 'selected' : '' }}>Check-in Aberto</option>
                        <option value="embarcando" {{ ($status ?? '') === 'embarcando' ? 'selected' : '' }}>Embarcando</option>
                        <option value="partida" {{ ($status ?? '') === 'partida' ? 'selected' : '' }}>Partida</option>
                        <option value="em_transito" {{ ($status ?? '') === 'em_transito' ? 'selected' : '' }}>Em Trânsito</option>
                        <option value="chegada" {{ ($status ?? '') === 'chegada' ? 'selected' : '' }}>Chegada</option>
                        <option value="concluida" {{ ($status ?? '') === 'concluida' ? 'selected' : '' }}>Concluída</option>
                        <option value="cancelada" {{ ($status ?? '') === 'cancelada' ? 'selected' : '' }}>Cancelada</option>
                    </select>
                </div>
                <div class="relative">
                    <select name="navio_id" class="select pr-10" aria-label="Filtrar por navio">
                        <option value="">Todos os navios</option>
                        @foreach ($navios as $navio)
                            <option value="{{ $navio->id }}" {{ ($navioId ?? '') == $navio->id ? 'selected' : '' }}>{{ $navio->nome }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-primary whitespace-nowrap">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <span class="hidden sm:inline">Buscar</span>
                </button>
                @if ($search || $status || $navioId)
                    <a href="{{ url('/admin/viagens') }}" class="btn btn-secondary whitespace-nowrap">Limpar</a>
                @endif
            </form>
        </div>
    </div>

    <!-- Table -->
    @php
        $tableColumns = [
            ['key' => 'codigo', 'label' => 'Código'],
            ['key' => 'navio', 'label' => 'Navio', 'render' => fn($r) => $r->navio->nome ?? $r->navioId],
            ['key' => 'portoOrigem', 'label' => 'Origem', 'render' => fn($r) => $r->portoOrigem->nome ?? $r->portoOrigemId],
            ['key' => 'portoDestino', 'label' => 'Destino', 'render' => fn($r) => $r->portoDestino->nome ?? $r->portoDestinoId],
            ['key' => 'data_partida', 'label' => 'Partida', 'render' => fn($r) => $r->dataPartida?->format('d/m/Y H:i') ?? '—'],
            ['key' => 'status', 'label' => 'Status', 'badge' => fn($r) => match($r->status) {
                'programada' => 'badge-primary',
                'checkin_aberto' => 'badge-info',
                'embarcando' => 'badge-warning',
                'partida' => 'badge-primary',
                'em_transito' => 'badge-info',
                'chegada' => 'badge-success',
                'concluida' => 'badge-success',
                'cancelada' => 'badge-error',
                default => 'badge-secondary',
            }],
        ];
        $tableRows = $viagens;
        $tableShowUrl = fn($r) => url('/admin/viagens/'.$r->id);
        $tableEditUrl = fn($r) => url('/admin/viagens/'.$r->id.'/edit');
        $tableCreateUrl = url('/admin/viagens/create');
        $tableCreateLabel = 'Nova Viagem';
        $tableEmptyMessage = 'Nenhuma viagem encontrada';
    @endphp

    @include('components.admin.table', [
        'title' => 'Viagens',
        'columns' => $tableColumns,
        'rows' => $tableRows,
        'showUrl' => $tableShowUrl,
        'editUrl' => $tableEditUrl,
        'createUrl' => $tableCreateUrl,
        'createLabel' => $tableCreateLabel,
        'emptyMessage' => $tableEmptyMessage,
    ])
@endsection