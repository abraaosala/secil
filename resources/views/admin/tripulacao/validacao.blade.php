@extends('layouts.app')

@section('title', 'Validação INAMAR - ' . $viagem->codigo)

@section('content')
<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-4">
            <a href="{{ url('/admin/tripulacao/viagem/'.$viagem->id) }}" class="btn btn-ghost btn-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Voltar
            </a>
            <div>
                <h1 class="text-3xl font-semibold text-ocean-900">Validação INAMAR</h1>
                <p class="text-sm text-sand-500 mt-1">{{ $viagem->codigo }} - {{ $navio->nome }}</p>
            </div>
        </div>
    </div>

    <!-- Resultado Principal -->
    <div class="card">
        <div class="card-header flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <h2 class="text-lg font-semibold text-ocean-900">Resultado da Validação</h2>
            <div class="flex items-center gap-3">
                @if ($validacao['valido'])
                    <span class="badge badge-success text-lg px-4 py-2">CONFORME</span>
                @else
                    <span class="badge badge-error text-lg px-4 py-2">NÃO CONFORME</span>
                @endif
            </div>
        </div>
        <div class="card-body">
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
                <div class="p-4 rounded-lg bg-sand-50 border border-sand-200">
                    <div class="text-3xl font-bold text-ocean-700">{{ $validacao['total_tripulantes'] }}</div>
                    <div class="text-sm text-sand-600">Total Tripulantes</div>
                </div>
                <div class="p-4 rounded-lg {{ $validacao['total_validados'] > 0 ? 'bg-emerald-50 border-emerald-200' : 'bg-sand-50 border-sand-200' }}">
                    <div class="text-3xl font-bold {{ $validacao['total_validados'] > 0 ? 'text-emerald-700' : 'text-sand-600' }}">{{ $validacao['total_validados'] }}</div>
                    <div class="text-sm {{ $validacao['total_validados'] > 0 ? 'text-emerald-600' : 'text-sand-600' }}">Validados INAMAR</div>
                </div>
                <div class="p-4 rounded-lg {{ $validacao['pendentes_validacao'] > 0 ? 'bg-amber-50 border-amber-200' : 'bg-sand-50 border-sand-200' }}">
                    <div class="text-3xl font-bold {{ $validacao['pendentes_validacao'] > 0 ? 'text-amber-700' : 'text-sand-600' }}">{{ $validacao['pendentes_validacao'] }}</div>
                    <div class="text-sm {{ $validacao['pendentes_validacao'] > 0 ? 'text-amber-600' : 'text-sand-600' }}">Pendentes Validação</div>
                </div>
                <div class="p-4 rounded-lg {{ $validacao['pode_partir'] ? 'bg-emerald-50 border-emerald-200' : 'bg-crimson-50 border-crimson-200' }}">
                    <div class="text-3xl font-bold {{ $validacao['pode_partir'] ? 'text-emerald-700' : 'text-crimson-700' }}">
                        {{ $validacao['pode_partir'] ? 'PODE PARTIR' : 'BLOQUEADO' }}
                    </div>
                    <div class="text-sm {{ $validacao['pode_partir'] ? 'text-emerald-600' : 'text-crimson-600' }}">Para Partida</div>
                </div>
            </div>

            @if (!empty($validacao['motivos']))
                <div class="p-4 bg-crimson-50 border border-crimson-200 rounded-lg">
                    <div class="font-medium text-crimson-800 mb-3">Requisitos INAMAR não atendidos:</div>
                    <ul class="list-disc list-inside text-sm text-crimson-700 space-y-1">
                        @foreach ($validacao['motivos'] as $motivo)
                            <li>{{ $motivo }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>

    <!-- Detalhes por Cargo -->
    <div class="card">
        <div class="card-header">
            <h2 class="text-lg font-semibold text-ocean-900">Detalhes por Cargo</h2>
        </div>
        <div class="card-body p-0">
            @if (empty($validacao['requisitos']))
                <div class="card-body text-center py-12">
                    <svg class="mx-auto h-12 w-12 text-sand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <p class="mt-2 text-sm text-sand-500">Nenhum requisito de tripulação mínima definido para este navio</p>
                </div>
            @else
                <div class="table-container">
                    <table class="table" role="table">
                        <thead>
                            <tr>
                                <th scope="col">Cargo</th>
                                <th scope="col" class="w-24 text-center">INAMAR</th>
                                <th scope="col" class="w-24 text-center">Mínimo</th>
                                <th scope="col" class="w-24 text-center">Validados</th>
                                <th scope="col" class="w-24 text-center">Pendentes</th>
                                <th scope="col" class="w-32 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($validacao['requisitos'] as $req)
                                <tr class="{{ !$req['atendido'] && $req['obrigatorio_inamar'] ? 'bg-crimson-50' : '' }}">
                                    <td class="font-medium text-ocean-900">{{ $req['cargo'] }}</td>
                                    <td class="text-center">
                                        @if ($req['obrigatorio_inamar'])
                                            <span class="badge badge-success">Obrigatório</span>
                                        @else
                                            <span class="badge badge-secondary">Opcional</span>
                                        @endif
                                    </td>
                                    <td class="text-center font-medium">{{ $req['minimo'] }}</td>
                                    <td class="text-center font-medium {{ $req['validados'] >= $req['minimo'] ? 'text-emerald-700' : 'text-ocean-900' }}">{{ $req['validados'] }}</td>
                                    <td class="text-center {{ $req['pendentes'] > 0 ? 'text-amber-600' : 'text-sand-500' }}">{{ $req['pendentes'] }}</td>
                                    <td class="text-center">
                                        @if ($req['atendido'])
                                            <span class="badge badge-success">Atendido</span>
                                        @elseif ($req['obrigatorio_inamar'])
                                            <span class="badge badge-error">Faltando</span>
                                        @else
                                            <span class="badge badge-warning">Parcial</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <!-- Cargos Extras (sem requisito definido) -->
    @if (!empty($validacao['cargos_extras']))
    <div class="card">
        <div class="card-header bg-amber-50 border-b border-amber-200">
            <h2 class="text-lg font-semibold text-amber-800 flex items-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                Cargos sem Requisito Definido
            </h2>
        </div>
        <div class="card-body">
            <p class="text-sm text-amber-700 mb-3">Os seguintes cargos têm tripulantes embarcados mas não possuem requisito INAMAR definido:</p>
            <div class="flex flex-wrap gap-2">
                @foreach ($validacao['cargos_extras'] as $cargo)
                    <span class="badge badge-warning">{{ $cargo }}</span>
                @endforeach
            </div>
        </div>
    </div>
    @endif
</div>
@endsection