@extends('layouts.app')

@section('title', 'Tripulantes Embarcados - ' . $viagem->codigo)

@section('content')
<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-4">
            <a href="{{ url('/admin/viagens/'.$viagem->id) }}" class="btn btn-ghost btn-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Voltar
            </a>
            <div>
                <h1 class="text-3xl font-semibold text-ocean-900">Tripulantes Embarcados</h1>
                <p class="text-sm text-sand-500 mt-1">{{ $viagem->codigo }} - {{ $navio->nome }}</p>
            </div>
        </div>
    </div>

    <!-- Validação INAMAR Summary -->
    <div class="card">
        <div class="card-header flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <h2 class="text-lg font-semibold text-ocean-900">Status INAMAR</h2>
            <a href="{{ url('/admin/tripulacao/viagem/'.$viagem->id.'/validacao') }}" class="btn btn-primary btn-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
                Ver Validação Completa
            </a>
        </div>
        <div class="card-body">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="p-4 rounded-lg {{ $validacao['valido'] ? 'bg-emerald-50 border border-emerald-200' : 'bg-crimson-50 border border-crimson-200' }}">
                    <div class="text-2xl font-bold {{ $validacao['valido'] ? 'text-emerald-700' : 'text-crimson-700' }}">
                        {{ $validacao['valido'] ? 'CONFORME' : 'NÃO CONFORME' }}
                    </div>
                    <div class="text-sm {{ $validacao['valido'] ? 'text-emerald-600' : 'text-crimson-600' }}">
                        {{ $validacao['valido'] ? 'Tripulação mínima atendida' : 'Requisitos INAMAR não atendidos' }}
                    </div>
                </div>
                <div class="p-4 rounded-lg bg-sand-50 border border-sand-200">
                    <div class="text-2xl font-bold text-ocean-700">{{ $validacao['total_tripulantes'] }}</div>
                    <div class="text-sm text-sand-600">Total Tripulantes</div>
                </div>
                <div class="p-4 rounded-lg bg-sand-50 border border-sand-200">
                    <div class="text-2xl font-bold text-ocean-700">{{ $validacao['total_validados'] }}</div>
                    <div class="text-sm text-sand-600">Validados INAMAR</div>
                </div>
            </div>
            @if (!empty($validacao['motivos']))
                <div class="mt-4 p-3 bg-crimson-50 border border-crimson-200 rounded-lg">
                    <div class="font-medium text-crimson-800 mb-2">Motivos de não conformidade:</div>
                    <ul class="list-disc list-inside text-sm text-crimson-700 space-y-1">
                        @foreach ($validacao['motivos'] as $motivo)
                            <li>{{ $motivo }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>

    <!-- Adicionar Tripulante -->
    <div class="card">
        <div class="card-header">
            <h2 class="text-lg font-semibold text-ocean-900">Adicionar Tripulante</h2>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ url('/admin/tripulacao/viagem/'.$viagem->id.'/tripulantes') }}" class="space-y-4">
                {!! csrf_field() !!}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="form-group">
                        <label for="cargo" class="label">Cargo <span class="text-crimson-500">*</span></label>
                        <input type="text" id="cargo" name="cargo" required class="input" maxlength="60" placeholder="Ex: comandante, marinheiro" aria-required="true">
                        @error('cargo')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-group">
                        <label for="nome_completo" class="label">Nome Completo <span class="text-crimson-500">*</span></label>
                        <input type="text" id="nome_completo" name="nome_completo" required class="input" maxlength="180" autocomplete="name" aria-required="true">
                        @error('nome_completo')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-group">
                        <label for="numero_registro" class="label">Nº Registro</label>
                        <input type="text" id="numero_registro" name="numero_registro" class="input" maxlength="60" placeholder="REG-001">
                        @error('numero_registro')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-group">
                        <label for="documento_tipo" class="label">Tipo Documento</label>
                        <select id="documento_tipo" name="documento_tipo" class="select">
                            <option value="">Selecione</option>
                            <option value="cdc">CDC (Caderneta de Inscrição e Registro)</option>
                            <option value="passaporte">Passaporte</option>
                            <option value="bi">Bilhete de Identidade</option>
                            <option value="outro">Outro</option>
                        </select>
                        @error('documento_tipo')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-group">
                        <label for="documento_numero" class="label">Nº Documento</label>
                        <input type="text" id="documento_numero" name="documento_numero" class="input" maxlength="60">
                        @error('documento_numero')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-group">
                        <label for="documento_validade" class="label">Validade Documento</label>
                        <input type="date" id="documento_validade" name="documento_validade" class="input" min="{{ now()->format('Y-m-d') }}">
                        @error('documento_validade')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-group sm:col-span-2 lg:col-span-4 flex items-end">
                        <button type="submit" class="btn btn-primary">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Adicionar Tripulante
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Lista de Tripulantes -->
    <div class="card">
        <div class="card-header">
            <h2 class="text-lg font-semibold text-ocean-900">Tripulantes Embarcados ({{ $tripulantes->count() ?? count($tripulantes) }})</h2>
        </div>
        <div class="card-body p-0">
            @if (empty($tripulantes))
                <div class="card-body text-center py-12">
                    <svg class="mx-auto h-12 w-12 text-sand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <p class="mt-2 text-sm text-sand-500">Nenhum tripulante adicionado a esta viagem</p>
                </div>
            @else
                <div class="table-container">
                    <table class="table" role="table">
                        <thead>
                            <tr>
                                <th scope="col">Cargo</th>
                                <th scope="col">Nome</th>
                                <th scope="col">Registro</th>
                                <th scope="col">Documento</th>
                                <th scope="col">Validade</th>
                                <th scope="col" class="w-28 text-center">INAMAR</th>
                                <th scope="col" class="w-24 text-center">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tripulantes as $t)
                                <tr class="{{ !$t->validadoInamar && ($t->documentoValidade && $t->documentoValidade->lt(\Carbon\CarbonImmutable::now())) ? 'bg-crimson-50' : '' }}">
                                    <td><span class="badge badge-primary">{{ $t->cargo }}</span></td>
                                    <td class="font-medium text-ocean-900">{{ $t->nomeCompleto }}</td>
                                    <td>{{ $t->numeroRegistro ?? '—' }}</td>
                                    <td>{{ $t->documentoTipo ? strtoupper($t->documentoTipo).': '.$t->documentoNumero : '—' }}</td>
                                    <td>
                                        @if ($t->documentoValidade)
                                            <span class="{{ $t->documentoValidade->lt(\Carbon\CarbonImmutable::now()) ? 'text-crimson-600' : 'text-ocean-900' }}">
                                                {{ $t->documentoValidade->format('d/m/Y') }}
                                            </span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if ($t->validadoInamar)
                                            <span class="badge badge-success">Validado</span>
                                        @elseif ($t->documentoTipo && $t->documentoNumero && $t->documentoValidade && !$t->documentoValidade->lt(\Carbon\CarbonImmutable::now()))
                                            <form method="POST" action="{{ url('/admin/tripulacao/tripulante/'.$t->id.'/validar') }}" class="inline">
                                                {!! csrf_field() !!}
                                                <button type="submit" class="btn btn-ghost btn-sm btn-success" onclick="return confirm('Validar este tripulante para INAMAR?')">
                                                    <svg class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                    </svg>
                                                </button>
                                            </form>
                                        @else
                                            <span class="badge badge-warning">Pendente</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <form method="POST" action="{{ url('/admin/tripulacao/tripulante/'.$t->id.'/delete') }}" class="inline">
                                            {!! csrf_field() !!}
                                            <button type="submit" class="btn btn-ghost btn-sm btn-error" onclick="return confirm('Remover este tripulante?')">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <!-- Pendentes de Validação -->
    @if (!empty($pendentes))
    <div class="card">
        <div class="card-header bg-amber-50 border-b border-amber-200">
            <h2 class="text-lg font-semibold text-amber-800 flex items-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                Pendentes de Validação ({{ count($pendentes) }})
            </h2>
        </div>
        <div class="card-body">
            <ul class="space-y-2">
                @foreach ($pendentes as $t)
                    <li class="flex items-center justify-between p-3 bg-amber-50 rounded-lg">
                        <div>
                            <div class="font-medium text-ocean-900">{{ $t->nomeCompleto }}</div>
                            <div class="text-sm text-sand-600">{{ $t->cargo }} - {{ $t->documentoTipo ?? 'sem documento' }} {{ $t->documentoNumero ?? '' }}</div>
                        </div>
                        <form method="POST" action="{{ url('/admin/tripulacao/tripulante/'.$t->id.'/validar') }}" class="inline">
                            {!! csrf_field() !!}
                            <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Validar este tripulante para INAMAR?')">Validar</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif
</div>
@endsection