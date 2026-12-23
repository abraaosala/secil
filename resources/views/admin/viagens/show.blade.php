@extends('layouts.app')

@section('title', 'Viagem: ' . $viagem->codigo)

@section('content')
<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-4">
            <a href="{{ url('/admin/viagens') }}" class="btn btn-ghost btn-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Voltar
            </a>
            <div>
                <h1 class="text-3xl font-semibold text-ocean-900">{{ $viagem->codigo }}</h1>
                <div class="flex items-center gap-3 mt-1">
                    <span class="badge badge-primary">{{ $navio->nome ?? $viagem->navioId }}</span>
                    @php
                        $statusBadge = match($viagem->status) {
                            'programada' => 'badge-primary',
                            'checkin_aberto' => 'badge-info',
                            'embarcando' => 'badge-warning',
                            'partida' => 'badge-primary',
                            'em_transito' => 'badge-info',
                            'chegada' => 'badge-success',
                            'concluida' => 'badge-success',
                            'cancelada' => 'badge-error',
                            default => 'badge-secondary',
                        };
                    @endphp
                    <span class="badge {{ $statusBadge }}">{{ $viagem->status }}</span>
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ url('/admin/viagens/'.$viagem->id.'/edit') }}" class="btn btn-secondary">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z" />
                </svg>
                Editar
            </a>

            <form method="POST" action="{{ url('/admin/viagens/'.$viagem->id.'/delete') }}" class="inline">
                {!! csrf_field() !!}
                <button type="submit" class="btn btn-error" onclick="return confirm('Tem certeza que deseja cancelar esta viagem?')">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    Cancelar
                </button>
            </form>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="card">
            <div class="card-body text-center">
                <div class="text-3xl font-bold text-ocean-900">{{ $viagem->dataPartida?->format('d/m/Y') ?? '—' }}</div>
                <div class="text-sm text-sand-500">Data Partida</div>
            </div>
        </div>
        <div class="card">
            <div class="card-body text-center">
                <div class="text-3xl font-bold text-ocean-900">{{ $viagem->dataPartida?->format('H:i') ?? '—' }}</div>
                <div class="text-sm text-sand-500">Hora Partida</div>
            </div>
        </div>
        <div class="card">
            <div class="card-body text-center">
                <div class="text-3xl font-bold text-ocean-900">{{ $viagem->dataChegadaPrevista?->format('d/m/Y H:i') ?? '—' }}</div>
                <div class="text-sm text-sand-500">Chegada Prevista</div>
            </div>
        </div>
        <div class="card">
            <div class="card-body text-center">
                <div class="text-3xl font-bold text-ocean-900">{{ $viagem->tarifaEconomica ? 'Kz '.number_format($viagem->tarifaEconomica->paraKwanzas(), 2, ',', '.') : '—' }}</div>
                <div class="text-sm text-sand-500">Tarifa Econômica</div>
            </div>
        </div>
        <div class="card">
            <div class="card-body text-center">
                <div class="text-3xl font-bold text-ocean-900">{{ $viagem->tarifaExecutiva ? 'Kz '.number_format($viagem->tarifaExecutiva->paraKwanzas(), 2, ',', '.') : '—' }}</div>
                <div class="text-sm text-sand-500">Tarifa Executiva</div>
            </div>
        </div>
    </div>

    <!-- Details -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="card lg:col-span-2">
            <div class="card-header">
                <h2 class="text-lg font-semibold text-ocean-900">Informações da Viagem</h2>
            </div>
            <div class="card-body space-y-4">
                <dl class="space-y-3">
                    <div class="grid grid-cols-2 gap-2">
                        <dt class="text-sand-500">Navio</dt>
                        <dd class="font-medium text-ocean-900">{{ $navio->nome ?? $viagem->navioId }}</dd>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <dt class="text-sand-500">Porto de Origem</dt>
                        <dd class="font-medium text-ocean-900">{{ $portoOrigem->nome ?? $viagem->portoOrigemId }} ({{ $portoOrigem->cidade ?? '' }})</dd>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <dt class="text-sand-500">Porto de Destino</dt>
                        <dd class="font-medium text-ocean-900">{{ $portoDestino->nome ?? $viagem->portoDestinoId }} ({{ $portoDestino->cidade ?? '' }})</dd>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <dt class="text-sand-500">Data/Hora Partida</dt>
                        <dd class="font-medium text-ocean-900">{{ $viagem->dataPartida?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <dt class="text-sand-500">Data/Hora Chegada Prevista</dt>
                        <dd class="font-medium text-ocean-900">{{ $viagem->dataChegadaPrevista?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <dt class="text-sand-500">Data/Hora Chegada Real</dt>
                        <dd class="font-medium text-ocean-900">{{ $viagem->dataChegadaReal?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <dt class="text-sand-500">Tarifa Econômica</dt>
                        <dd class="font-medium text-ocean-900">{{ $viagem->tarifaEconomica ? 'Kz '.number_format($viagem->tarifaEconomica->paraKwanzas(), 2, ',', '.') : '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <dt class="text-sand-500">Tarifa Executiva</dt>
                        <dd class="font-medium text-ocean-900">{{ $viagem->tarifaExecutiva ? 'Kz '.number_format($viagem->tarifaExecutiva->paraKwanzas(), 2, ',', '.') : '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <dt class="text-sand-500">Observações</dt>
                        <dd class="font-medium text-ocean-900">{{ $viagem->observacoes ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <dt class="text-sand-500">Criada em</dt>
                        <dd class="font-medium text-ocean-900">{{ $viagem->createdAt?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <dt class="text-sand-500">Atualizada em</dt>
                        <dd class="font-medium text-ocean-900">{{ $viagem->updatedAt?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="text-lg font-semibold text-ocean-900">Ações Rápidas</h2>
            </div>
            <div class="card-body space-y-3">
                <a href="{{ url('/admin/tripulacao/viagem/'.$viagem->id) }}" class="btn btn-primary w-full justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    Gerenciar Tripulação
                </a>
                <a href="{{ url('/admin/viagens/' . $viagem->id . '/manifesto') }}" class="btn btn-primary w-full justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Manifesto / Lista de Bordo
                </a>
                <a href="{{ url('/admin/passagens?viagem_id='.$viagem->id) }}" class="btn btn-secondary w-full justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 010 4v3a1 1 0 01-1 1H3m10-7a1 1 0 011 1v3a1 1 0 11-2 0v-3a1 1 0 011-1zm-6 3a1 1 0 011-1h2a1 1 0 110 2H10a1 1 0 01-1-1zM3 21h18" />
                    </svg>
                    Ver Passagens
                </a>
                <a href="{{ url('/terminal/checkin?viagem_id='.$viagem->id) }}" class="btn btn-info w-full justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    Terminal Check-in
                </a>
            </div>
        </div>
    </div>

    <!-- Status Actions -->
    @if (in_array($viagem->status, ['programada', 'checkin_aberto', 'embarcando', 'partida', 'em_transito', 'chegada']))
    <div class="card">
        <div class="card-header">
            <h2 class="text-lg font-semibold text-ocean-900">Transições de Status</h2>
        </div>
        <div class="card-body">
            <div class="flex flex-wrap gap-2">
                @if ($viagem->status === 'programada')
                    <form method="POST" action="{{ url('/admin/viagens/'.$viagem->id.'/abrir-checkin') }}" class="inline">
                        {!! csrf_field() !!}
                        <button type="submit" class="btn btn-primary" onclick="return confirm('Abrir check-in para esta viagem?')">Abrir Check-in</button>
                    </form>
                @elseif ($viagem->status === 'checkin_aberto')
                    <form method="POST" action="{{ url('/admin/viagens/'.$viagem->id.'/iniciar-embarque') }}" class="inline">
                        {!! csrf_field() !!}
                        <button type="submit" class="btn btn-primary" onclick="return confirm('Iniciar embarque?')">Iniciar Embarque</button>
                    </form>
                @elseif ($viagem->status === 'embarcando')
                    <form method="POST" action="{{ url('/admin/viagens/'.$viagem->id.'/partir') }}" class="inline">
                        {!! csrf_field() !!}
                        <button type="submit" class="btn btn-primary" onclick="return confirm('Confirmar partida da viagem?')">Partir</button>
                    </form>
                @elseif ($viagem->status === 'partida')
                    <form method="POST" action="{{ url('/admin/viagens/'.$viagem->id.'/em-transito') }}" class="inline">
                        {!! csrf_field() !!}
                        <button type="submit" class="btn btn-primary">Em Trânsito</button>
                    </form>
                @elseif ($viagem->status === 'em_transito')
                    <form method="POST" action="{{ url('/admin/viagens/'.$viagem->id.'/chegar') }}" class="inline">
                        {!! csrf_field() !!}
                        <button type="submit" class="btn btn-primary" onclick="return confirm('Registrar chegada?')">Chegar</button>
                    </form>
                @elseif ($viagem->status === 'chegada')
                    <form method="POST" action="{{ url('/admin/viagens/'.$viagem->id.'/concluir') }}" class="inline">
                        {!! csrf_field() !!}
                        <button type="submit" class="btn btn-success">Concluir</button>
                    </form>
                @endif

                @if (in_array($viagem->status, ['programada', 'checkin_aberto', 'embarcando', 'partida', 'em_transito']))
                    <form method="POST" action="{{ url('/admin/viagens/'.$viagem->id.'/cancelar') }}" class="inline">
                        {!! csrf_field() !!}
                        <button type="submit" class="btn btn-error" onclick="return confirm('Tem certeza que deseja cancelar esta viagem?')">Cancelar</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
