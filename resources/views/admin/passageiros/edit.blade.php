@extends('layouts.app')

@section('title', 'Editar Passageiro')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="mb-6">
        <a href="{{ url('/admin/passageiros/' . $passageiro->id) }}" class="btn btn-ghost btn-sm mb-4 inline-flex">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Voltar
        </a>
        <h1 class="text-3xl font-semibold text-ocean-900">Editar Passageiro</h1>
        <p class="text-sm text-sand-500 mt-1">Atualize os dados do passageiro</p>
    </div>

    <form method="POST" action="{{ url('/admin/passageiros/' . $passageiro->id) }}" class="card">
        {!! csrf_field() !!}
        <div class="card-body space-y-6">
            <!-- Dados Pessoais -->
            <fieldset>
                <legend class="text-sm font-medium text-ocean-900 mb-4">Dados Pessoais</legend>
                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="nome_completo" class="label">Nome Completo <span class="text-crimson-500" aria-hidden="true">*</span></label>
                        <input type="text" id="nome_completo" name="nome_completo" value="{{ old('nome_completo', $passageiro->nomeCompleto) }}" required class="input" maxlength="180" autocomplete="name" aria-required="true">
                        @error('nome_completo')
                            <p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label for="nacionalidade" class="label">Nacionalidade</label>
                        <input type="text" id="nacionalidade" name="nacionalidade" value="{{ old('nacionalidade', $passageiro->nacionalidade) }}" class="input" maxlength="60">
                        @error('nacionalidade')
                            <p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="data_nascimento" class="label">Data de Nascimento</label>
                        <input type="date" id="data_nascimento" name="data_nascimento" value="{{ old('data_nascimento', $passageiro->dataNascimento?->format('Y-m-d')) }}" class="input" max="{{ now()->format('Y-m-d') }}">
                        @error('data_nascimento')
                            <p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label for="telefone" class="label">Telefone</label>
                        <input type="tel" id="telefone" name="telefone" value="{{ old('telefone', $passageiro->telefone) }}" class="input" maxlength="30" placeholder="+244 9XX XXX XXX" autocomplete="tel">
                        @error('telefone')
                            <p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="form-group">
                    <label for="email" class="label">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email', $passageiro->email) }}" class="input" maxlength="180" autocomplete="email">
                    @error('email')
                        <p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>
                    @enderror
                </div>
            </fieldset>

            <!-- Necessidades Especiais -->
            <fieldset>
                <legend class="text-sm font-medium text-ocean-900 mb-4">Necessidades Especiais</legend>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @php
                        $necessidadesAtuais = $passageiro->getNecessidadesEspeciais();
                        $necessidadesEspeciais = [
                            'cadeira_rodas' => 'Cadeira de Rodas',
                            'deficiencia_visual' => 'Deficiência Visual',
                            'deficiencia_auditiva' => 'Deficiência Auditiva',
                            'gestante' => 'Gestante',
                            'idoso' => 'Idoso',
                            'menor_desacompanhado' => 'Menor Desacompanhado',
                            'assento_preferencial' => 'Assento Preferencial',
                            'outro' => 'Outro',
                        ];
                    @endphp
                    @foreach($necessidadesEspeciais as $value => $label)
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="necessidades_especiais[]" value="{{ $value }}" {{ in_array($value, old('necessidades_especiais', $necessidadesAtuais)) ? 'checked' : '' }} class="w-4 h-4 text-ocean-600 border-sand-300 rounded focus:ring-ocean-500">
                            <span class="text-sm text-ocean-900">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                <div class="form-group mt-3">
                    <label for="necessidades_descricao" class="label">Descrição / Observações</label>
                    <textarea id="necessidades_descricao" name="necessidades_descricao" class="textarea" rows="3" placeholder="Detalhes adicionais...">{{ old('necessidades_descricao') }}</textarea>
                </div>
            </fieldset>

            <!-- Documents Section -->
            <fieldset>
                <legend class="text-sm font-medium text-ocean-900 mb-4 flex items-center justify-between">
                    Documentos
                    <a href="#" class="btn btn-secondary btn-sm" data-modal="add-document">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Adicionar
                    </a>
                </legend>

                @if (!empty($documentos))
                    <div class="space-y-3">
                        @foreach ($documentos as $doc)
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 p-4 bg-sand-300/30 rounded-lg">
                                <div class="flex items-center gap-4 min-w-0 flex-1">
                                    <div class="w-10 h-10 rounded-lg bg-ocean-500/10 flex items-center justify-center flex-shrink-0">
                                        <svg class="w-5 h-5 text-ocean-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium text-ocean-900 truncate">{{ strtoupper($doc['tipo'] ?? '') }}</p>
                                        <p class="text-sm text-sand-500 font-mono">{{ $doc['numero'] ?? '' }}</p>
                                        <p class="text-xs text-sand-400">
                                            {{ $doc['data_emissao'] ? 'Emitido: ' . date('d/m/Y', strtotime($doc['data_emissao'])) : '' }}
                                            {{ $doc['data_validade'] ? ' | Vence: ' . date('d/m/Y', strtotime($doc['data_validade'])) : '' }}
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    @if (!($doc['verificado'] ?? false))
                                        <form method="POST" action="{{ url('/admin/passageiros/' . $passageiro->id . '/documentos/' . $doc['id'] . '/verificar') }}">
                                            {!! csrf_field() !!}
                                                                                <button type="submit" class="btn btn-success btn-sm">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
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
                    <p class="text-sm text-sand-500 text-center py-8">Nenhum documento cadastrado</p>
                @endif
            </fieldset>

            <!-- Actions -->
            <div class="card-footer border-t border-sand-300 justify-end">
                <a href="{{ url('/admin/passageiros') }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    Salvar Alterações
                </button>
            </div>
        </div>
    </form>
</div>
@endsection