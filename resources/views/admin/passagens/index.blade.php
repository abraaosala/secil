@extends('layouts.app')

@section('title', 'Passagens')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-semibold text-ocean-900">Passagens</h1>
            <p class="text-sm text-sand-500 mt-1">Gerenciar passagens emitidas e check-in</p>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="GET" class="flex flex-col sm:flex-row gap-4">
                <div class="flex-1 relative">
                    <input
                        type="search"
                        name="q"
                        value="{{ $search ?? '' }}"
                        placeholder="Buscar por QR code, passageiro, reserva..."
                        class="search-input"
                        aria-label="Buscar passagens"
                    >
                </div>
                <select name="status" class="select w-auto" aria-label="Filtrar por status">
                    <option value="">Todos</option>
                    <option value="emitida" {{ ($status ?? '') === 'emitida' ? 'selected' : '' }}>Emitida</option>
                    <option value="confirmada" {{ ($status ?? '') === 'confirmada' ? 'selected' : '' }}>Confirmada</option>
                    <option value="embarcado" {{ ($status ?? '') === 'embarcado' ? 'selected' : '' }}>Embarcado</option>
                    <option value="desembarcado" {{ ($status ?? '') === 'desembarcado' ? 'selected' : '' }}>Desembarcado</option>
                    <option value="cancelada" {{ ($status ?? '') === 'cancelada' ? 'selected' : '' }}>Cancelada</option>
                    <option value="no_show" {{ ($status ?? '') === 'no_show' ? 'selected' : '' }}>No-show</option>
                </select>
                <select name="classe" class="select w-auto" aria-label="Filtrar por classe">
                    <option value="">Todas classes</option>
                    <option value="economica" {{ ($classe ?? '') === 'economica' ? 'selected' : '' }}>Econômica</option>
                    <option value="executiva" {{ ($classe ?? '') === 'executiva' ? 'selected' : '' }}>Executiva</option>
                    <option value="vip" {{ ($classe ?? '') === 'vip' ? 'selected' : '' }}>VIP</option>
                </select>
                <button type="submit" class="btn btn-primary whitespace-nowrap">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    <span class="hidden sm:inline">Filtrar</span>
                </button>
            </form>
        </div>
    </div>

    @php
        $tableColumns = [
            ['key' => 'qrCode', 'label' => 'QR Code', 'width' => '180px', 'render' => fn($r) => '<code class="text-xs font-mono bg-sand-300/50 px-2 py-1 rounded">'.e((string) ($r->qrCode ?? '')).'</code>'],
            ['key' => 'passageiroId', 'label' => 'Passageiro (ID)', 'render' => fn($r) => '<span class="font-mono text-xs">'.e((string) ($r->passageiroId ?? '-')).'</span>'],
            ['key' => 'reservaId', 'label' => 'Reserva (ID)', 'render' => fn($r) => '<span class="font-mono text-xs">'.e((string) ($r->reservaId ?? '-')).'</span>'],
            ['key' => 'classe', 'label' => 'Classe', 'render' => fn($r) => ucfirst((string) ($r->classe ?? '-'))],
            ['key' => 'status', 'label' => 'Status', 'render' => fn($r) => '<span class="status-'.e($r->status->value).'">'.e(ucfirst(str_replace('_', '-', $r->status->value))).'</span>'],
            ['key' => 'assentoCamarote', 'label' => 'Assento/Camarote', 'render' => fn($r) => $r->assentoCamarote ?: '-'],
            ['key' => 'createdAt', 'label' => 'Emitida em', 'render' => fn($r) => $r->createdAt?->format('d/m/Y H:i') ?? '-'],
        ];
    @endphp

    @include('components.admin.table', [
        'title' => 'Passagens',
        'columns' => $tableColumns,
        'rows' => $passagens,
        'showUrl' => fn($r) => url('/admin/passagens/' . $r->id),
        'createUrl' => null,
        'emptyMessage' => 'Nenhuma passagem encontrada',
    ])
@endsection