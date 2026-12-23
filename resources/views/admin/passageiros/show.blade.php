@extends('layouts.app')

@section('title', 'Passageiro: ' . $passageiro->nomeCompleto)

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
        <div>
            <a href="{{ url('/admin/passageiros') }}" class="btn btn-ghost btn-sm mb-4 inline-flex">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Voltar
            </a>
            <h1 class="text-3xl font-semibold text-ocean-900">{{ $passageiro->nomeCompleto }}</h1>
            <p class="text-sm text-sand-500 mt-1">ID: <span class="font-mono">{{ $passageiro->id }}</span></p>
        </div>
        <div class="flex gap-2">
            <a href="{{ url('/admin/passageiros/' . $passageiro->id . '/edit') }}" class="btn btn-secondary">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z" />
                </svg>
                Editar
            </a>
            <form method="POST" action="{{ url('/admin/passageiros/' . $passageiro->id . '/delete') }}" onsubmit="return confirm('Tem certeza que deseja remover este passageiro?');">
                {!! csrf_field() !!}
                <button type="submit" class="btn btn-danger">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                    Remover
                </button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Info -->
        <div class="lg:col-span-2 space-y-6">
            <div class="card">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">Dados Pessoais</h2>
                </div>
                <div class="card-body">
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Nome Completo</dt>
                            <dd class="mt-1 text-sm text-ocean-900">{{ $passageiro->nomeCompleto }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Nacionalidade</dt>
                            <dd class="mt-1 text-sm text-ocean-900">{{ $passageiro->nacionalidade }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Data de Nascimento</dt>
                            <dd class="mt-1 text-sm text-ocean-900">
                                {{ $passageiro->dataNascimento ? $passageiro->dataNascimento->format('d/m/Y') : '-' }}
                                @if($passageiro->getIdade())
                                    <span class="text-sand-500">({{ $passageiro->getIdade() }} anos)</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Telefone</dt>
                            <dd class="mt-1 text-sm text-ocean-900">{{ $passageiro->telefone ?? '-' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Email</dt>
                            <dd class="mt-1 text-sm text-ocean-900">{{ $passageiro->email ?? '-' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <!-- Documentos -->
            <div class="card">
                <div class="card-header flex items-center justify-between">
                    <h2 class="text-lg font-semibold">Documentos</h2>
                </div>
                <div class="card-body">
                    @if (!empty($documentos))
                        <div class="space-y-3">
                            @foreach ($documentos as $doc)
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 p-4 bg-sand-300/30 rounded-lg border border-sand-300/50">
                                    <div class="flex items-center gap-4 min-w-0">
                                        <div class="w-10 h-10 rounded-lg bg-ocean-500/10 flex items-center justify-center flex-shrink-0">
                                            <svg class="w-5 h-5 text-ocean-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="text-sm font-medium text-ocean-900">{{ strtoupper(str_replace('_', ' ', $doc['tipo'] ?? '')) }}</p>
                                            <p class="text-sm text-sand-500 font-mono">{{ $doc['numero'] ?? '' }}</p>
                                            <p class="text-xs text-sand-400 mt-0.5">
                                                @if (!empty($doc['data_emissao']))
                                                    Emitido: {{ date('d/m/Y', strtotime($doc['data_emissao'])) }}
                                                @endif
                                                @if (!empty($doc['data_validade']))
                                                    · Vence: {{ date('d/m/Y', strtotime($doc['data_validade'])) }}
                                                    @if (strtotime($doc['data_validade']) < time())
                                                        <span class="text-crimson-600 font-medium">(Vencido)</span>
                                                    @endif
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        @if (empty($doc['verificado']))
                                            <form method="POST" action="{{ url('/admin/passageiros/' . $passageiro->id . '/documentos/' . $doc['id'] . '/verificar') }}">
                                                {!! csrf_field() !!}
                                                                                        <button type="submit" class="btn btn-success btn-sm">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                    </svg>
                                                    Verificar
                                                </button>
                                            </form>
                                        @else
                                            <span class="badge badge-emerald">Verificado</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-sand-500 text-center py-8">Nenhum documento cadastrado.</p>
                    @endif
                </div>
            </div>
        </div>

        <!-- Sidebar Info -->
        <div class="space-y-6">
            <div class="card">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">Necessidades Especiais</h2>
                </div>
                <div class="card-body">
                    @if ($passageiro->temNecessidadesEspeciais())
                        <ul class="space-y-2">
                            @foreach ($passageiro->getNecessidadesEspeciais() as $necessidade)
                                <li class="flex items-center gap-2 text-sm text-ocean-900">
                                    <svg class="w-4 h-4 text-amber-500 flex-shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                                    </svg>
                                    {{ ucwords(str_replace('_', ' ', $necessidade)) }}
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-sm text-sand-500">Nenhuma necessidade especial registrada.</p>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">Ações Rápidas</h2>
                </div>
                <div class="card-body space-y-2">
                    <a href="{{ url('/admin/reservas/create?passageiro_id=' . $passageiro->id) }}" class="btn btn-primary w-full justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Nova Reserva
                    </a>
                    <a href="{{ url('/admin/reservas?passageiro_id=' . $passageiro->id) }}" class="btn btn-secondary w-full justify-center">
                        Ver Reservas
                    </a>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">Informações do Sistema</h2>
                </div>
                <div class="card-body">
                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-sand-500">Cadastrado em</dt>
                            <dd class="text-ocean-900">{{ $passageiro->createdAt ? $passageiro->createdAt->format('d/m/Y H:i') : '-' }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-sand-500">Atualizado em</dt>
                            <dd class="text-ocean-900">{{ $passageiro->updatedAt ? $passageiro->updatedAt->format('d/m/Y H:i') : '-' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection