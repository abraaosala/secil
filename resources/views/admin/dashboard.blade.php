@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-ocean-500">Visão geral</p>
            <h1 class="mt-2 text-3xl font-semibold text-ocean-900">Dashboard operacional</h1>
            <p class="mt-1 text-sm text-sand-500">Acompanhe passageiros, reservas, passagens e bagagens num só lugar.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ url('/admin/reservas/create') }}" class="btn btn-primary">Nova reserva</a>
            <a href="{{ url('/admin/passageiros/create') }}" class="btn btn-secondary">Novo passageiro</a>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <a href="{{ url('/admin/passageiros') }}" class="card group transition hover:-translate-y-0.5 hover:shadow-md">
            <div class="card-body">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-medium text-sand-500">Passageiros</p>
                        <p class="mt-2 text-3xl font-semibold text-ocean-900">{{ number_format($stats['passageiros'], 0, ',', '.') }}</p>
                        <p class="mt-2 text-xs text-sand-500">Total registado no sistema</p>
                    </div>
                    <div class="rounded-xl bg-ocean-50 p-3 text-ocean-700">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                </div>
            </div>
        </a>

        <a href="{{ url('/admin/reservas?status=pendente') }}" class="card group transition hover:-translate-y-0.5 hover:shadow-md">
            <div class="card-body">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-medium text-sand-500">Reservas pendentes</p>
                        <p class="mt-2 text-3xl font-semibold text-ocean-900">{{ number_format($stats['reservas_pendentes'], 0, ',', '.') }}</p>
                        <p class="mt-2 text-xs text-amber-700">Aguardam confirmação/pagamento</p>
                    </div>
                    <div class="rounded-xl bg-amber-50 p-3 text-amber-700">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
            </div>
        </a>

        <a href="{{ url('/admin/passagens?status=confirmada') }}" class="card group transition hover:-translate-y-0.5 hover:shadow-md">
            <div class="card-body">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-medium text-sand-500">Prontas para embarque</p>
                        <p class="mt-2 text-3xl font-semibold text-ocean-900">{{ number_format($stats['passagens_confirmadas'], 0, ',', '.') }}</p>
                        <p class="mt-2 text-xs text-emerald-700">Passagens confirmadas</p>
                    </div>
                    <div class="rounded-xl bg-emerald-50 p-3 text-emerald-700">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
            </div>
        </a>

        <a href="{{ url('/admin/bagagens') }}" class="card group transition hover:-translate-y-0.5 hover:shadow-md">
            <div class="card-body">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-medium text-sand-500">Bagagens registadas</p>
                        <p class="mt-2 text-3xl font-semibold text-ocean-900">{{ number_format($stats['bagagens_registradas'], 0, ',', '.') }}</p>
                        <p class="mt-2 text-xs {{ $stats['bagagens_extraviadas'] > 0 ? 'text-crimson-600' : 'text-sand-500' }}">
                            {{ $stats['bagagens_extraviadas'] }} extraviada(s)
                        </p>
                    </div>
                    <div class="rounded-xl bg-sand-200 p-3 text-ocean-700">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8 8-4-4-5 5" />
                        </svg>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="card-header flex items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold text-ocean-900">Últimas reservas</h2>
                    <p class="text-sm text-sand-500">Atividade recente de vendas/reservas.</p>
                </div>
                <a href="{{ url('/admin/reservas') }}" class="btn btn-ghost btn-sm">Ver todas</a>
            </div>
            <div class="card-body p-0">
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Passageiro</th>
                                <th>Status</th>
                                <th>Data</th>
                                <th class="text-right">Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($ultimasReservas as $reserva)
                                <tr>
                                    <td>
                                        <a href="{{ url('/admin/reservas/' . $reserva->id) }}" class="font-mono text-sm text-ocean-700 hover:underline">
                                            {{ $reserva->codigo_reserva }}
                                        </a>
                                    </td>
                                    <td class="text-sm text-ocean-900">{{ $reserva->passageiro?->nome_completo ?? '—' }}</td>
                                    <td><span class="status-{{ $reserva->status }}">{{ ucfirst($reserva->status) }}</span></td>
                                    <td class="text-sm text-sand-500">{{ $reserva->data_reserva ? \Carbon\CarbonImmutable::parse($reserva->data_reserva)->format('d/m/Y H:i') : '—' }}</td>
                                    <td class="text-right font-mono text-sm text-ocean-900">{{ number_format(((int) $reserva->valor_total_centavos) / 100, 0, ',', '.') }} Kz</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-10 text-center text-sm text-sand-500">Ainda não há reservas registadas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="text-lg font-semibold text-ocean-900">Ações rápidas</h2>
                <p class="text-sm text-sand-500">Fluxos mais usados no balcão.</p>
            </div>
            <div class="card-body space-y-3">
                <a href="{{ url('/admin/passageiros/create') }}" class="flex items-center justify-between rounded-lg border border-sand-300 px-4 py-3 hover:bg-sand-200 transition">
                    <div>
                        <p class="text-sm font-medium text-ocean-900">Registar passageiro</p>
                        <p class="text-xs text-sand-500">Criar ficha e documentos</p>
                    </div>
                    <span class="text-ocean-500">→</span>
                </a>
                <a href="{{ url('/admin/reservas/create') }}" class="flex items-center justify-between rounded-lg border border-sand-300 px-4 py-3 hover:bg-sand-200 transition">
                    <div>
                        <p class="text-sm font-medium text-ocean-900">Criar reserva</p>
                        <p class="text-xs text-sand-500">Reservar lugar para um passageiro</p>
                    </div>
                    <span class="text-ocean-500">→</span>
                </a>
                <a href="{{ url('/admin/passagens') }}" class="flex items-center justify-between rounded-lg border border-sand-300 px-4 py-3 hover:bg-sand-200 transition">
                    <div>
                        <p class="text-sm font-medium text-ocean-900">Gerir passagens</p>
                        <p class="text-xs text-sand-500">Emitir, confirmar, check-in/out</p>
                    </div>
                    <span class="text-ocean-500">→</span>
                </a>
                <a href="{{ url('/admin/bagagens') }}" class="flex items-center justify-between rounded-lg border border-sand-300 px-4 py-3 hover:bg-sand-200 transition">
                    <div>
                        <p class="text-sm font-medium text-ocean-900">Controlar bagagens</p>
                        <p class="text-xs text-sand-500">Registo, embarque e entrega</p>
                    </div>
                    <span class="text-ocean-500">→</span>
                </a>

                <div class="mt-4 rounded-lg bg-ocean-50 p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-ocean-600">Resumo rápido</p>
                    <dl class="mt-3 space-y-2 text-sm">
                        <div class="flex items-center justify-between">
                            <dt class="text-sand-600">Reservas confirmadas</dt>
                            <dd class="font-medium text-ocean-900">{{ $stats['reservas_confirmadas'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-sand-600">Passagens emitidas</dt>
                            <dd class="font-medium text-ocean-900">{{ $stats['passagens_emitidas'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-sand-600">Embarcados hoje</dt>
                            <dd class="font-medium text-ocean-900">{{ $stats['embarcados_hoje'] }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header flex items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-ocean-900">Últimas passagens</h2>
                <p class="text-sm text-sand-500">Emissões e movimentos recentes.</p>
            </div>
            <a href="{{ url('/admin/passagens') }}" class="btn btn-ghost btn-sm">Ver todas</a>
        </div>
        <div class="card-body p-0">
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>QR Code</th>
                            <th>Passageiro</th>
                            <th>Classe</th>
                            <th>Status</th>
                            <th>Emitida em</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($ultimasPassagens as $passagem)
                            <tr>
                                <td>
                                    <a href="{{ url('/admin/passagens/' . $passagem->id) }}" class="font-mono text-xs text-ocean-700 hover:underline">
                                        {{ $passagem->qr_code }}
                                    </a>
                                </td>
                                <td class="text-sm text-ocean-900">{{ $passagem->passageiro?->nome_completo ?? '—' }}</td>
                                <td class="text-sm text-sand-600">{{ ucfirst((string) $passagem->classe) }}</td>
                                <td><span class="status-{{ $passagem->status }}">{{ ucfirst(str_replace('_', '-', (string) $passagem->status)) }}</span></td>
                                <td class="text-sm text-sand-500">{{ $passagem->created_at ? \Carbon\CarbonImmutable::parse($passagem->created_at)->format('d/m/Y H:i') : '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-sm text-sand-500">Ainda não há passagens emitidas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
