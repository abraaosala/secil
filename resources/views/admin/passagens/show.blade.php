@extends('layouts.app')

@section('title', 'Passagem: ' . $passagem->qrCode)

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
        <div>
            <a href="{{ url('/admin/passagens') }}" class="btn btn-ghost btn-sm mb-4 inline-flex">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Voltar
            </a>
            <h1 class="text-3xl font-semibold text-ocean-900">Passagem <span class="font-mono">{{ $passagem->qrCode }}</span></h1>
            <p class="text-sm text-sand-500 mt-1">
                <span class="status-{{ $passagem->status }}">{{ ucfirst(str_replace('_', '-', $passagem->status)) }}</span>
            </p>
        </div>
        <div class="flex gap-2 flex-wrap">
            @if ($passagem->podeFazerCheckin())
                <a href="{{ url('/terminal/checkin/' . $passagem->qrCode) }}" class="btn btn-primary" target="_blank">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    Abrir Check-in Terminal
                </a>
            @endif
            @if ($passagem->estaEmbarcada())
                <form method="POST" action="{{ url('/admin/passagens/' . $passagem->id . '/checkout') }}" class="inline">
                    {!! csrf_field() !!}
                                <button type="submit" class="btn btn-warning">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
                        Check-out
                    </button>
                </form>
            @endif
            @if ($passagem->status === 'emitida' || $passagem->status === 'confirmada')
                <form method="POST" action="{{ url('/admin/passagens/' . $passagem->id . '/no-show') }}" onsubmit="return confirm('Marcar como no-show?');" class="inline">
                    {!! csrf_field() !!}
                                <button type="submit" class="btn btn-danger btn-sm">No-show</button>
                </form>
            @endif
            <a href="{{ url('/admin/auditoria/passagem/' . $passagem->id) }}" class="btn btn-ghost btn-sm">Histórico / Auditoria</a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <!-- QR Code Card -->
            <div class="card">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">Código QR</h2>
                </div>
                <div class="card-body">
                    <div class="qr-display">
                        <div class="qr-code" id="qrcode"></div>
                        <div>
                            <p class="text-sm font-mono text-ocean-900 break-all">{{ $passagem->qrCode }}</p>
                            <p class="text-xs text-sand-500 mt-1">Escanear para check-in</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detalhes -->
            <div class="card">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">Detalhes da Passagem</h2>
                </div>
                <div class="card-body">
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">QR Code</dt>
                            <dd class="mt-1 text-sm font-mono text-ocean-900">{{ $passagem->qrCode }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Status</dt>
                            <dd class="mt-1"><span class="status-{{ $passagem->status }}">{{ ucfirst(str_replace('_', '-', $passagem->status)) }}</span></dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Classe</dt>
                            <dd class="mt-1 text-sm text-ocean-900">{{ ucfirst($passagem->classe) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Assento / Camarote</dt>
                            <dd class="mt-1 text-sm text-ocean-900">{{ $passagem->assentoCamarote ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Reserva</dt>
                            <dd class="mt-1 text-sm text-ocean-900">
                                @if ($reserva)
                                    <a href="{{ url('/admin/reservas/' . $reserva->id) }}" class="font-mono hover:underline">{{ $reserva->codigoReserva }}</a>
                                @else
                                    -
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Partida</dt>
                            <dd class="mt-1 text-sm text-ocean-900">ID: {{ $passagem->partidaId }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Passageiro</dt>
                            <dd class="mt-1 text-sm text-ocean-900">
                                @php
                                    $passageiro = \App\Infrastructure\Persistence\Eloquent\Passageiros\Passageiro::find($passagem->passageiroId);
                                @endphp
                                @if ($passageiro)
                                    <a href="{{ url('/admin/passageiros/' . $passageiro->id) }}" class="font-medium hover:underline">{{ $passageiro->nomeCompleto }}</a>
                                @else
                                    -
                                @endif
                            </dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Documento Usado</dt>
                            <dd class="mt-1 text-sm text-ocean-900">
                                @if ($documentoUsado)
                                    <span class="font-mono">{{ strtoupper($documentoUsado['tipo'] ?? '') }}: {{ $documentoUsado['numero'] ?? '' }}</span>
                                @else
                                    -
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Emitida em</dt>
                            <dd class="mt-1 text-sm text-ocean-900">{{ $passagem->createdAt?->format('d/m/Y H:i') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Atualizada em</dt>
                            <dd class="mt-1 text-sm text-ocean-900">{{ $passagem->updatedAt?->format('d/m/Y H:i') }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <!-- Bagagens -->
            <div class="card">
                <div class="card-header flex items-center justify-between">
                    <h2 class="text-lg font-semibold">Bagagens</h2>
                    <a href="{{ url('/admin/bagagens/create?passagem_id=' . $passagem->id) }}" class="btn btn-secondary btn-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                        Adicionar
                    </a>
                </div>
                <div class="card-body">
                    @if (!empty($resumo['bagagens'] ?? []))
                        <div class="space-y-3">
                            @foreach ($resumo['bagagens'] as $bag)
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 p-4 bg-sand-300/30 rounded-lg border border-sand-300/50">
                                    <div class="flex items-center gap-4 min-w-0">
                                        <div class="w-10 h-10 rounded-lg bg-rust-500/10 flex items-center justify-center flex-shrink-0">
                                            <svg class="w-5 h-5 text-rust-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                                            </svg>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="text-sm font-medium text-ocean-900">{{ ucfirst($bag['tipo'] ?? '') }}</p>
                                            <p class="text-sm text-sand-500 font-mono">{{ number_format($bag['peso_kg'] ?? 0, 1) }} kg</p>
                                            <p class="text-xs text-sand-400">
                                                <span class="status-{{ $bag['status'] }}">{{ ucfirst($bag['status']) }}</span>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        @if ($bag['status'] === 'registrada')
                                            <form method="POST" action="{{ url('/admin/bagagens/' . $bag['id'] . '/embarcar') }}">
                                                {!! csrf_field() !!}
                                                                                        <button type="submit" class="btn btn-primary btn-sm">Embarcar</button>
                                            </form>
                                        @elseif ($bag['status'] === 'embarcada')
                                            <form method="POST" action="{{ url('/admin/bagagens/' . $bag['id'] . '/desembarcar') }}">
                                                {!! csrf_field() !!}
                                                                                        <button type="submit" class="btn btn-warning btn-sm">Desembarcar</button>
                                            </form>
                                        @elseif ($bag['status'] === 'desembarcada')
                                            <form method="POST" action="{{ url('/admin/bagagens/' . $bag['id'] . '/entregar') }}">
                                                {!! csrf_field() !!}
                                                                                        <button type="submit" class="btn btn-success btn-sm">Entregar</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-sand-500 text-center py-8">Nenhuma bagagem registrada.</p>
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
                    @if ($passagem->podeFazerCheckin())
                        <a href="{{ url('/terminal/checkin/' . $passagem->qrCode) }}" class="btn btn-primary w-full justify-center" target="_blank">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                            Check-in no Terminal
                        </a>
                    @endif

                    @if ($passagem->estaEmbarcada())
                        <form method="POST" action="{{ url('/admin/passagens/' . $passagem->id . '/checkout') }}" class="w-full">
                            {!! csrf_field() !!}
                                                <button type="submit" class="btn btn-warning w-full justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
                                Check-out (Desembarque)
                            </button>
                        </form>
                    @endif

                    <a href="{{ url('/admin/bagagens?passagem_id=' . $passagem->id) }}" class="btn btn-secondary w-full justify-center">Gerenciar Bagagens</a>

                    @if ($passagem->status === 'emitida' || $passagem->status === 'confirmada')
                        <form method="POST" action="{{ url('/admin/passagens/' . $passagem->id . '/no-show') }}" onsubmit="return confirm('Marcar como no-show?');" class="w-full">
                            {!! csrf_field() !!}
                                                <button type="submit" class="btn btn-danger w-full justify-center">Marcar No-show</button>
                        </form>
                    @endif

                    <a href="{{ url('/admin/passagens/' . $passagem->id . '/excesso') }}" class="btn btn-secondary w-full justify-center">Ver Excesso de Bagagem</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Generate QR Code
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof QRCode !== 'undefined' && document.getElementById('qrcode')) {
                new QRCode(document.getElementById('qrcode'), {
                    text: '{{ $passagem->qrCode }}',
                    width: 200,
                    height: 200,
                    colorDark: '#0B1D2E',
                    colorLight: '#F5F0E8',
                    correctLevel: QRCode.CorrectLevel.M
                });
            }
        });
    </script>

    @push('head')
        <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    @endpush
@endsection