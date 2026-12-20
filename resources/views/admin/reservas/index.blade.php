@extends('layouts.app')

@section('title', 'Reservas')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-semibold text-ocean-900">Reservas</h1>
            <p class="text-sm text-sand-500 mt-1">Gerenciar reservas de passagens</p>
        </div>
        <a href="{{ url('/admin/reservas/create') }}" class="btn btn-primary">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span>Nova Reserva</span>
        </a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="GET" class="flex flex-col sm:flex-row gap-4">
                <div class="flex-1 relative">
                    <input
                        type="search"
                        name="q"
                        value="{{ $search ?? '' }}"
                        placeholder="Buscar por codigo, passageiro..."
                        class="search-input"
                        aria-label="Buscar reservas"
                    >
                </div>
                <select name="status" class="select w-auto" aria-label="Filtrar por status">
                    <option value="">Todos os status</option>
                    <option value="pendente" {{ ($status ?? '') === 'pendente' ? 'selected' : '' }}>Pendente</option>
                    <option value="confirmada" {{ ($status ?? '') === 'confirmada' ? 'selected' : '' }}>Confirmada</option>
                    <option value="cancelada" {{ ($status ?? '') === 'cancelada' ? 'selected' : '' }}>Cancelada</option>
                    <option value="expirada" {{ ($status ?? '') === 'expirada' ? 'selected' : '' }}>Expirada</option>
                </select>
                <button type="submit" class="btn btn-primary whitespace-nowrap">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <span class="hidden sm:inline">Filtrar</span>
                </button>
                @if ($search || $status)
                    <a href="{{ url('/admin/reservas') }}" class="btn btn-secondary whitespace-nowrap">Limpar</a>
                @endif
            </form>
        </div>
    </div>

    @php
        $tableColumns = [
            ['key' => 'codigoReserva', 'label' => 'Codigo', 'render' => fn($r) => '<span class="font-mono font-medium text-ocean-900">'.e((string) $r->codigoReserva).'</span>'],
            ['key' => 'passageiroId', 'label' => 'Passageiro (ID)', 'render' => fn($r) => '<span class="font-mono text-xs">'.e((string) ($r->passageiroId ?? '-')).'</span>'],
            ['key' => 'status', 'label' => 'Status', 'render' => fn($r) => '<span class="status-'.e((string) $r->status).'">'.e(ucfirst((string) $r->status)).'</span>'],
            ['key' => 'dataReserva', 'label' => 'Data', 'render' => fn($r) => $r->dataReserva?->format('d/m/Y H:i') ?? '-'],
            ['key' => 'valorTotal', 'label' => 'Valor (AOA)', 'render' => fn($r) => $r->valorTotal ? $r->valorTotal->formatado() : '-'],
            ['key' => 'formaPagamento', 'label' => 'Pagamento', 'render' => fn($r) => $r->formaPagamento ?: '-'],
            ['key' => 'expiraEm', 'label' => 'Expira', 'render' => fn($r) => $r->expiraEm?->format('d/m/Y H:i') ?? '-'],
        ];
    @endphp

    @include('components.admin.table', [
        'title' => 'Reservas',
        'columns' => $tableColumns,
        'rows' => $reservas,
        'showUrl' => fn($r) => url('/admin/reservas/' . $r->id),
        'createUrl' => url('/admin/reservas/create'),
        'createLabel' => 'Nova Reserva',
        'emptyMessage' => 'Nenhuma reserva encontrada',
    ])
@endsection
