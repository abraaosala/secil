@extends('layouts.app')

@section('title', 'Bagagens')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-semibold text-ocean-900">Bagagens</h1>
            <p class="text-sm text-sand-500 mt-1">Gerenciar bagagens, pesos e movimentação</p>
        </div>
        <a href="{{ url('/admin/bagagens/create') }}" class="btn btn-primary">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span>Nova Bagagem</span>
        </a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="GET" class="flex flex-col sm:flex-row gap-4">
                <div class="flex-1">
                    <label for="passagem_id" class="label">Passagem ID</label>
                    <input
                        type="text"
                        name="passagem_id"
                        value="{{ $passagemId ?? '' }}"
                        placeholder="ID da passagem"
                        class="input"
                    >
                </div>
                <div>
                    <label for="status" class="label">Status</label>
                    <select name="status" class="select">
                        <option value="">Todos</option>
                        @foreach ($statusOptions as $option)
                            <option value="{{ $option }}" {{ ($status ?? '') === $option ? 'selected' : '' }}>
                                {{ ucfirst($option) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="btn btn-primary whitespace-nowrap">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <span class="hidden sm:inline">Filtrar</span>
                    </button>
                    @if ($passagemId || $status)
                        <a href="{{ url('/admin/bagagens') }}" class="btn btn-secondary whitespace-nowrap">Limpar</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    @php
        $tableColumns = [
            ['key' => 'tipo', 'label' => 'Tipo', 'render' => fn($b) => ucfirst((string) ($b->tipo ?? '-'))],
            ['key' => 'pesoKg', 'label' => 'Peso (kg)', 'render' => fn($b) => number_format((float) ($b->pesoKg ?? 0), 1)],
            ['key' => 'dimensoes', 'label' => 'Dimensoes', 'render' => fn($b) => $b->dimensoes ?: '-'],
            ['key' => 'etiquetaRfid', 'label' => 'Etiqueta RFID', 'render' => fn($b) => $b->etiquetaRfid ? '<code class="font-mono text-xs">'.e((string) $b->etiquetaRfid).'</code>' : '-'],
            ['key' => 'passagemId', 'label' => 'Passagem ID', 'render' => fn($b) => '<a href="'.url('/admin/passagens/'.($b->passagemId ?? '')).'" class="font-mono text-ocean-600 hover:underline">'.e((string) ($b->passagemId ?? '-')).'</a>'],
            ['key' => 'status', 'label' => 'Status', 'render' => fn($b) => '<span class="status-'.e((string) ($b->status ?? '')).'">'.e(ucfirst((string) ($b->status ?? '-'))).'</span>'],
        ];
    @endphp

    @include('components.admin.table', [
        'title' => 'Bagagens',
        'columns' => $tableColumns,
        'rows' => $bagagens,
        'showUrl' => fn($b) => url('/admin/bagagens/' . $b->id),
        'createUrl' => url('/admin/bagagens/create'),
        'createLabel' => 'Nova Bagagem',
        'emptyMessage' => 'Nenhuma bagagem encontrada',
    ])
@endsection