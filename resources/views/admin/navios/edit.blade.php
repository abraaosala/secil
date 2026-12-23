@extends('layouts.app')

@section('title', 'Editar Navio: ' . $navio->nome)

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="mb-6">
        <a href="{{ url('/admin/navios/'.$navio->id) }}" class="btn btn-ghost btn-sm mb-4 inline-flex">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Voltar
        </a>
        <h1 class="text-3xl font-semibold text-ocean-900">Editar Navio</h1>
        <p class="text-sm text-sand-500 mt-1">{{ $navio->nome }}</p>
    </div>

    <form method="POST" action="{{ url('/admin/navios/'.$navio->id) }}" class="card">
        {!! csrf_field() !!}
        <div class="card-body space-y-6">
            <!-- Identificação -->
            <fieldset>
                <legend class="text-sm font-medium text-ocean-900 mb-4">Identificação</legend>
                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="nome" class="label">Nome <span class="text-crimson-500">*</span></label>
                        <input type="text" id="nome" name="nome" value="{{ old('nome', $navio->nome) }}" required class="input" maxlength="120" autocomplete="off" aria-required="true">
                        @error('nome')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-group">
                        <label for="imo" class="label">IMO</label>
                        <input type="text" id="imo" name="imo" value="{{ old('imo', $navio->imo ?? '') }}" class="input" maxlength="7" placeholder="9074729" pattern="[0-9]{7}">
                        <p class="mt-1 text-xs text-sand-500">Número IMO com 7 dígitos (opcional)</p>
                        @error('imo')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="bandeira" class="label">Bandeira</label>
                        <input type="text" id="bandeira" name="bandeira" value="{{ old('bandeira', $navio->bandeira ?? 'Angola') }}" class="input" maxlength="60">
                        @error('bandeira')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-group">
                        <label for="tipo" class="label">Tipo <span class="text-crimson-500">*</span></label>
                        <select id="tipo" name="tipo" class="select" required aria-required="true">
                            <option value="ferry" {{ old('tipo', $navio->tipo) === 'ferry' ? 'selected' : '' }}>Ferry</option>
                            <option value="catamara" {{ old('tipo', $navio->tipo) === 'catamara' ? 'selected' : '' }}>Catamarã</option>
                            <option value="carga" {{ old('tipo', $navio->tipo) === 'carga' ? 'selected' : '' }}>Carga</option>
                            <option value="misto" {{ old('tipo', $navio->tipo) === 'misto' ? 'selected' : '' }}>Misto</option>
                        </select>
                        @error('tipo')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </fieldset>

            <!-- Capacidade -->
            <fieldset>
                <legend class="text-sm font-medium text-ocean-900 mb-4">Capacidade</legend>
                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="capacidade_passageiros" class="label">Capacidade de Passageiros <span class="text-crimson-500">*</span></label>
                        <input type="number" id="capacidade_passageiros" name="capacidade_passageiros" value="{{ old('capacidade_passageiros', $navio->capacidadePassageiros) }}" class="input" min="0" max="5000" required aria-required="true">
                        @error('capacidade_passageiros')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-group">
                        <label for="capacidade_tripulacao" class="label">Capacidade de Tripulação</label>
                        <input type="number" id="capacidade_tripulacao" name="capacidade_tripulacao" value="{{ old('capacidade_tripulacao', $navio->capacidadeTripulacao) }}" class="input" min="0" max="200">
                        @error('capacidade_tripulacao')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </fieldset>

            <!-- Características -->
            <fieldset>
                <legend class="text-sm font-medium text-ocean-900 mb-4">Características Técnicas</legend>
                <div class="form-row form-row-3">
                    <div class="form-group">
                        <label for="comprimento_m" class="label">Comprimento (m)</label>
                        <input type="number" id="comprimento_m" name="comprimento_m" value="{{ old('comprimento_m', $navio->comprimentoM ?? '') }}" class="input" step="0.01" min="0" max="500">
                        @error('comprimento_m')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-group">
                        <label for="largura_m" class="label">Largura (m)</label>
                        <input type="number" id="largura_m" name="largura_m" value="{{ old('largura_m', $navio->larguraM ?? '') }}" class="input" step="0.01" min="0" max="100">
                        @error('largura_m')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-group">
                        <label for="calado_m" class="label">Calado (m)</label>
                        <input type="number" id="calado_m" name="calado_m" value="{{ old('calado_m', $navio->caladoM ?? '') }}" class="input" step="0.01" min="0" max="30">
                        @error('calado_m')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="ano_construcao" class="label">Ano de Construção</label>
                        <input type="number" id="ano_construcao" name="ano_construcao" value="{{ old('ano_construcao', $navio->anoConstrucao ?? '') }}" class="input" min="1900" max="{{ date('Y') }}">
                        @error('ano_construcao')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-group">
                        <label for="status" class="label">Status</label>
                        <select id="status" name="status" class="select">
                            <option value="ativo" {{ old('status', $navio->status) === 'ativo' ? 'selected' : '' }}>Ativo</option>
                            <option value="inativo" {{ old('status', $navio->status) === 'inativo' ? 'selected' : '' }}>Inativo</option>
                            <option value="manutencao" {{ old('status', $navio->status) === 'manutencao' ? 'selected' : '' }}>Manutenção</option>
                            <option value="descomissionado" {{ old('status', $navio->status) === 'descomissionado' ? 'selected' : '' }}>Descomissionado</option>
                        </select>
                        @error('status')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </fieldset>

            <div class="form-group">
                <label for="observacoes" class="label">Observações</label>
                <textarea id="observacoes" name="observacoes" class="textarea" rows="3" placeholder="Informações adicionais...">{{ old('observacoes', $navio->observacoes ?? '') }}</textarea>
                @error('observacoes')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
            </div>

            <!-- Actions -->
            <div class="card-footer border-t border-sand-300 justify-end">
                <a href="{{ url('/admin/navios/'.$navio->id) }}" class="btn btn-secondary">Cancelar</a>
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