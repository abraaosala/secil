@extends('layouts.app')

@section('title', 'Reserva: ' . $reserva->codigoReserva)

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
        <div>
            <a href="{{ url('/admin/reservas') }}" class="btn btn-ghost btn-sm mb-4 inline-flex">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Voltar
            </a>
            <h1 class="text-3xl font-semibold text-ocean-900">Reserva <span class="font-mono">{{ $reserva->codigoReserva }}</span></h1>
            <p class="text-sm text-sand-500 mt-1">
                <span class="status-{{ $reserva->status }}">{{ ucfirst($reserva->status) }}</span>
            </p>
        </div>
        <div class="flex gap-2 flex-wrap">
            @if ($reserva->estaPendente())
                <form method="POST" action="{{ url('/admin/reservas/' . $reserva->id . '/confirmar') }}">
                    {!! csrf_field() !!}
                                <select name="forma_pagamento" class="select w-auto" required>
                        <option value="multicaixa">Multicaixa</option>
                        <option value="referencia_multicaixa">Referência Multicaixa</option>
                        <option value="cartao">Cartão</option>
                        <option value="dinheiro">Dinheiro</option>
                        <option value="transferencia">Transferência</option>
                        <option value="outro">Outro</option>
                    </select>
                    <button type="submit" class="btn btn-success btn-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                        Confirmar
                    </button>
                </form>
                <form method="POST" action="{{ url('/admin/reservas/' . $reserva->id . '/cancelar') }}" onsubmit="return confirm('Cancelar esta reserva?');">
                    {!! csrf_field() !!}
                                <button type="submit" class="btn btn-danger btn-sm">Cancelar</button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="card">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">Detalhes da Reserva</h2>
                </div>
                <div class="card-body">
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Código</dt>
                            <dd class="mt-1 text-sm font-mono text-ocean-900">{{ $reserva->codigoReserva }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Status</dt>
                            <dd class="mt-1"><span class="status-{{ $reserva->status }}">{{ ucfirst($reserva->status) }}</span></dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Data da Reserva</dt>
                            <dd class="mt-1 text-sm text-ocean-900">{{ $reserva->dataReserva?->format('d/m/Y H:i') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Valor Total</dt>
                            <dd class="mt-1 text-sm font-semibold text-ocean-900">{{ $reserva->valorTotal?->formatado() ?? '0,00 AOA' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Forma de Pagamento</dt>
                            <dd class="mt-1 text-sm text-ocean-900">{{ $reserva->formaPagamento ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Expira em</dt>
                            <dd class="mt-1 text-sm text-ocean-900 {{ $reserva->estaExpirada() ? 'text-crimson-600 font-medium' : '' }}">{{ $reserva->expiraEm?->format('d/m/Y H:i') ?? 'Não expira' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Passageiro</dt>
                            <dd class="mt-1 text-sm text-ocean-900">
                                @if ($passageiro)
                                    <a href="{{ url('/admin/passageiros/' . $passageiro->id) }}" class="font-medium hover:underline">{{ $passageiro->nomeCompleto }}</a>
                                @else
                                    -
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            @if ($reserva->partidaId)
                <div class="card">
                    <div class="card-header">
                        <h2 class="text-lg font-semibold">Partida Atribuída</h2>
                    </div>
                    <div class="card-body">
                        <p class="text-sm text-sand-500">ID da Partida: {{ $reserva->partidaId }}</p>
                        <p class="text-sm text-sand-500">Use <a href="#" class="text-ocean-600 hover:underline">Viagens</a> para ver detalhes completos.</p>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">Passagem Gerada</h2>
                </div>
                <div class="card-body">
                    @php
                        $passagem = \App\Infrastructure\Persistence\Eloquent\Passageiros\Passagem::where('reserva_id', $reserva->id)->first();
                    @endphp
                    @if ($passagem)
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-medium text-ocean-900">{{ $passagem->qr_code }}</p>
                                <p class="text-sm text-sand-500">Classe: {{ ucfirst((string) $passagem->classe) }} · Status: <span class="status-{{ $passagem->status }}">{{ ucfirst($passagem->status) }}</span></p>
                            </div>
                            <a href="{{ url('/admin/passagens/' . $passagem->id) }}" class="btn btn-primary btn-sm">Ver Passagem</a>
                        </div>
                    @else
                        <p class="text-sm text-sand-500">Nenhuma passagem emitida para esta reserva.</p>
                        @if ($reserva->estaConfirmada())
                            <form method="POST" action="{{ url('/admin/passagens/emitir') }}" class="mt-3">
                                {!! csrf_field() !!}
                                                        <input type="hidden" name="reserva_id" value="{{ $reserva->id }}">
                                <div class="form-row form-row-2">
                                    <div class="form-group">
                                        <label for="classe" class="label">Classe</label>
                                        <select id="classe" name="classe" class="select">
                                            <option value="economica">Econômica</option>
                                            <option value="executiva">Executiva</option>
                                            <option value="vip">VIP</option>
                                        </select>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary w-full sm:w-auto mt-3">Emitir Passagem</button>
                            </form>
                        @endif
                    @endif
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="card">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">Ações</h2>
                </div>
                <div class="card-body space-y-2">
                    @if ($reserva->estaPendente())
                        <form method="POST" action="{{ url('/admin/reservas/' . $reserva->id . '/confirmar') }}">
                            {!! csrf_field() !!}
                                                <select name="forma_pagamento" class="select w-full mb-2" required>
                                <option value="multicaixa">Multicaixa</option>
                                <option value="referencia_multicaixa">Referência Multicaixa</option>
                                <option value="cartao">Cartão</option>
                                <option value="dinheiro">Dinheiro</option>
                                <option value="transferencia">Transferência</option>
                                <option value="outro">Outro</option>
                            </select>
                            <button type="submit" class="btn btn-success w-full">Confirmar Reserva</button>
                        </form>
                        <form method="POST" action="{{ url('/admin/reservas/' . $reserva->id . '/cancelar') }}" onsubmit="return confirm('Cancelar esta reserva?');">
                            {!! csrf_field() !!}
                                                <button type="submit" class="btn btn-danger w-full">Cancelar Reserva</button>
                        </form>
                    @endif

                    @if ($reserva->estaConfirmada() && !$reserva->partidaId)
                        <form method="POST" action="{{ url('/admin/reservas/' . $reserva->id . '/partida') }}" class="space-y-2">
                            {!! csrf_field() !!}
                                                <label class="label">Atribuir Partida</label>
                            <select name="partida_id" class="select" required>
                                <option value="">Selecione...</option>
                                @foreach (\App\Infrastructure\Persistence\Eloquent\Navios\Viagem::where('data_partida', '>=', now())->orderBy('data_partida')->get() as $partida)
                                    <option value="{{ $partida->id }}">{{ $partida->navio?->nome ?? 'Navio' }} - {{ $partida->data_partida->format('d/m/Y H:i') }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-primary w-full">Atribuir</button>
                        </form>
                    @endif

                    <a href="{{ url('/admin/passagens/emitir?reserva_id=' . $reserva->id) }}" class="btn btn-secondary w-full">Emitir Passagem</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection