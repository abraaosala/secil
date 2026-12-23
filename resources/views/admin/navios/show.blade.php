@extends('layouts.app')

@section('title', 'Navio: ' . $navio->nome)

@section('content')
<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-4">
            <a href="{{ url('/admin/navios') }}" class="btn btn-ghost btn-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Voltar
            </a>
            <div>
                <h1 class="text-3xl font-semibold text-ocean-900">{{ $navio->nome }}</h1>
                <div class="flex items-center gap-3 mt-1">
                    @if ($navio->imo)
                        <span class="badge badge-primary">IMO {{ $navio->imo }}</span>
                    @endif
                    <span class="badge badge-{{ $navio->tipo }}">{{ $navio->tipo }}</span>
                    @php
                        $statusBadge = match($navio->status) {
                            'ativo' => 'badge-success',
                            'inativo' => 'badge-secondary',
                            'manutencao' => 'badge-warning',
                            'descomissionado' => 'badge-error',
                            default => 'badge-secondary',
                        };
                    @endphp
                    <span class="badge {{ $statusBadge }}">{{ $navio->status }}</span>
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ url('/admin/navios/'.$navio->id.'/edit') }}" class="btn btn-secondary">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z" />
                </svg>
                Editar
            </a>
            <form method="POST" action="{{ url('/admin/navios/'.$navio->id.'/delete') }}" class="inline">
                {!! csrf_field() !!}
                <button type="submit" class="btn btn-error" onclick="return confirm('Tem certeza que deseja excluir este navio?')">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                    Excluir
                </button>
            </form>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="card">
            <div class="card-body text-center">
                <div class="text-3xl font-bold text-ocean-900">{{ number_format($navio->capacidadePassageiros) }}</div>
                <div class="text-sm text-sand-500">Capacidade Passageiros</div>
            </div>
        </div>
        <div class="card">
            <div class="card-body text-center">
                <div class="text-3xl font-bold text-ocean-900">{{ number_format($navio->capacidadeTripulacao) }}</div>
                <div class="text-sm text-sand-500">Capacidade Tripulação</div>
            </div>
        </div>
        <div class="card">
            <div class="card-body text-center">
                <div class="text-3xl font-bold text-ocean-900">{{ $navio->comprimentoM ? number_format($navio->comprimentoM, 2).' m' : '—' }}</div>
                <div class="text-sm text-sand-500">Comprimento</div>
            </div>
        </div>
        <div class="card">
            <div class="card-body text-center">
                <div class="text-3xl font-bold text-ocean-900">{{ $navio->anoConstrucao ?? '—' }}</div>
                <div class="text-sm text-sand-500">Ano Construção</div>
            </div>
        </div>
    </div>

    <!-- Details -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="card lg:col-span-2">
            <div class="card-header">
                <h2 class="text-lg font-semibold text-ocean-900">Detalhes</h2>
            </div>
            <div class="card-body space-y-4">
                <dl class="space-y-3">
                    <div class="grid grid-cols-2 gap-2">
                        <dt class="text-sand-500">Bandeira</dt>
                        <dd class="font-medium text-ocean-900">{{ $navio->bandeira ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <dt class="text-sand-500">IMO</dt>
                        <dd class="font-medium text-ocean-900">{{ $navio->imo ?? 'Não informado' }}</dd>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <dt class="text-sand-500">Largura</dt>
                        <dd class="font-medium text-ocean-900">{{ $navio->larguraM ? number_format($navio->larguraM, 2).' m' : '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <dt class="text-sand-500">Calado</dt>
                        <dd class="font-medium text-ocean-900">{{ $navio->caladoM ? number_format($navio->caladoM, 2).' m' : '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <dt class="text-sand-500">Observações</dt>
                        <dd class="font-medium text-ocean-900">{{ $navio->observacoes ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <dt class="text-sand-500">Cadastrado em</dt>
                        <dd class="font-medium text-ocean-900">{{ $navio->createdAt?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <dt class="text-sand-500">Atualizado em</dt>
                        <dd class="font-medium text-ocean-900">{{ $navio->updatedAt?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="text-lg font-semibold text-ocean-900">Ações Rápidas</h2>
            </div>
            <div class="card-body space-y-3">
                <a href="{{ url('/admin/tripulacao/navio/'.$navio->id) }}" class="btn btn-primary w-full justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    Gerenciar Tripulação Mínima
                </a>
                <a href="{{ url('/admin/viagens?navio_id='.$navio->id) }}" class="btn btn-secondary w-full justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 3h7v7m0-7L10 14M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                    Ver Viagens
                </a>
            </div>
        </div>
    </div>

    <!-- Viagens Recentes -->
    @if ($viagens && $viagens->total() > 0)
    <div class="card">
        <div class="card-header flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <h2 class="text-lg font-semibold text-ocean-900">Viagens Recentes</h2>
            <a href="{{ url('/admin/viagens?navio_id='.$navio->id) }}" class="btn btn-ghost btn-sm">Ver todas</a>
        </div>
        <div class="card-body p-0">
            <div class="table-container">
                <table class="table" role="table">
                    <thead>
                        <tr>
                            <th scope="col">Código</th>
                            <th scope="col">Origem → Destino</th>
                            <th scope="col">Partida</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="w-24 text-center">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($viagens as $viagem)
                            <tr>
                                <td class="font-medium text-ocean-900">{{ $viagem->codigo }}</td>
                                <td>
                                    <div class="text-sm text-ocean-900">{{ $viagem->portoOrigem->nome ?? $viagem->portoOrigemId }}</div>
                                    <div class="text-xs text-sand-500">{{ $viagem->portoDestino->nome ?? $viagem->portoDestinoId }}</div>
                                </td>
                                <td class="text-sm text-ocean-900">{{ $viagem->dataPartida?->format('d/m/Y H:i') }}</td>
                                <td>
                                    @php
                                        $viagemStatusBadge = match($viagem->status) {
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
                                    <span class="badge {{ $viagemStatusBadge }}">{{ $viagem->status }}</span>
                                </td>
                                <td class="text-center">
                                    <a href="{{ url('/admin/viagens/'.$viagem->id) }}" class="btn btn-ghost btn-sm" aria-label="Ver viagem {{ $viagem->codigo }}">
                                        <svg class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7z" />
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-footer justify-center">
                <nav class="pagination" aria-label="Paginação">
                    @if ($viagens->onFirstPage())
                        <span class="pagination-link disabled" aria-disabled="true"><svg class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg></span>
                    @else
                        <a href="{{ $viagens->previousPageUrl() }}" class="pagination-link" aria-label="Página anterior"><svg class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg></a>
                    @endif
                    @foreach ($viagens->getUrlRange(1, $viagens->lastPage()) as $page => $url)
                        @if ($page == $viagens->currentPage())
                            <span class="pagination-link active" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="pagination-link">{{ $page }}</a>
                        @endif
                    @endforeach
                    @if ($viagens->hasMorePages())
                        <a href="{{ $viagens->nextPageUrl() }}" class="pagination-link" aria-label="Próxima página"><svg class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg></a>
                    @else
                        <span class="pagination-link disabled" aria-disabled="true"><svg class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg></span>
                    @endif
                </nav>
            </div>
        </div>
    </div>
    @else
    <div class="card">
        <div class="card-body text-center py-12">
            <svg class="mx-auto h-12 w-12 text-sand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z" />
            </svg>
            <p class="mt-2 text-sm text-sand-500">Nenhuma viagem associada a este navio</p>
            <a href="{{ url('/admin/viagens/create?navio_id='.$navio->id) }}" class="btn btn-primary mt-4 inline-flex">Criar Primeira Viagem</a>
        </div>
    </div>
    @endif
</div>
@endsection