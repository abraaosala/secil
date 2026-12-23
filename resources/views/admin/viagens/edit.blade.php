@extends('layouts.app')

@section('title', 'Editar Viagem: ' . $viagem->codigo)

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="mb-6">
        <a href="{{ url('/admin/viagens/'.$viagem->id) }}" class="btn btn-ghost btn-sm mb-4 inline-flex">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Voltar
        </a>
        <h1 class="text-3xl font-semibold text-ocean-900">Editar Viagem</h1>
        <p class="text-sm text-sand-500 mt-1">{{ $viagem->codigo }}</p>
    </div>

    <form method="POST" action="{{ url('/admin/viagens/'.$viagem->id) }}" class="card">
        {!! csrf_field() !!}
        <div class="card-body space-y-6">
            <!-- Identificação -->
            <fieldset>
                <legend class="text-sm font-medium text-ocean-900 mb-4">Identificação</legend>
                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="codigo" class="label">Código <span class="text-crimson-500">*</span></label>
                        <input type="text" id="codigo" name="codigo" value="{{ old('codigo', $viagem->codigo) }}" required class="input" maxlength="20" style="text-transform: uppercase" autocomplete="off" aria-required="true">
                        <p class="mt-1 text-xs text-sand-500">Ex: VIA-001, LAD-LOB-001</p>
                        @error('codigo')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-group">
                        <label for="navio_id" class="label">Navio <span class="text-crimson-500">*</span></label>
                        <select id="navio_id" name="navio_id" class="select" required aria-required="true">
                            <option value="">Selecione um navio</option>
                            @foreach ($navios as $navio)
                                <option value="{{ $navio->id }}" {{ old('navio_id', $viagem->navioId) == $navio->id ? 'selected' : '' }}>
                                    {{ $navio->nome }} ({{ $navio->tipo }})
                                </option>
                            @endforeach
                        </select>
                        @error('navio_id')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </fieldset>

            <!-- Portos -->
            <fieldset>
                <legend class="text-sm font-medium text-ocean-900 mb-4">Portos</legend>
                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="porto_origem_id" class="label">Porto de Origem <span class="text-crimson-500">*</span></label>
                        <select id="porto_origem_id" name="porto_origem_id" class="select" required aria-required="true">
                            <option value="">Selecione o porto de origem</option>
                            @foreach ($portos as $porto)
                                <option value="{{ $porto->id }}" {{ old('porto_origem_id', $viagem->portoOrigemId) == $porto->id ? 'selected' : '' }}>
                                    {{ $porto->nome }} ({{ $porto->codigo_un_locode }}) - {{ $porto->cidade }}
                                </option>
                            @endforeach
                        </select>
                        @error('porto_origem_id')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-group">
                        <label for="porto_destino_id" class="label">Porto de Destino <span class="text-crimson-500">*</span></label>
                        <select id="porto_destino_id" name="porto_destino_id" class="select" required aria-required="true">
                            <option value="">Selecione o porto de destino</option>
                            @foreach ($portos as $porto)
                                <option value="{{ $porto->id }}" {{ old('porto_destino_id', $viagem->portoDestinoId) == $porto->id ? 'selected' : '' }}>
                                    {{ $porto->nome }} ({{ $porto->codigo_un_locode }}) - {{ $porto->cidade }}
                                </option>
                            @endforeach
                        </select>
                        @error('porto_destino_id')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </fieldset>

            <!-- Datas -->
            <fieldset>
                <legend class="text-sm font-medium text-ocean-900 mb-4">Datas</legend>
                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="data_partida" class="label">Data/Hora de Partida <span class="text-crimson-500">*</span></label>
                        <input type="datetime-local" id="data_partida" name="data_partida" value="{{ old('data_partida', $viagem->dataPartida?->format('Y-m-d\\TH:i') ?? '') }}" class="input" required aria-required="true">
                        @error('data_partida')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-group">
                        <label for="data_chegada_prevista" class="label">Data/Hora de Chegada Prevista</label>
                        <input type="datetime-local" id="data_chegada_prevista" name="data_chegada_prevista" value="{{ old('data_chegada_prevista', $viagem->dataChegadaPrevista?->format('Y-m-d\\TH:i') ?? '') }}" class="input">
                        @error('data_chegada_prevista')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </fieldset>

            <!-- Tarifas -->
            <fieldset>
                <legend class="text-sm font-medium text-ocean-900 mb-4">Tarifas (Kz)</legend>
                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="tarifa_economica_kwanzas" class="label">Tarifa Econômica <span class="text-crimson-500">*</span></label>
                        <input type="number" id="tarifa_economica_kwanzas" name="tarifa_economica_kwanzas" value="{{ old('tarifa_economica_kwanzas', $viagem->tarifaEconomica ? number_format($viagem->tarifaEconomica->paraKwanzas(), 2, '.', '') : '') }}" class="input" min="0" step="0.01" required aria-required="true">
                        @error('tarifa_economica_kwanzas')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-group">
                        <label for="tarifa_executiva_kwanzas" class="label">Tarifa Executiva</label>
                        <input type="number" id="tarifa_executiva_kwanzas" name="tarifa_executiva_kwanzas" value="{{ old('tarifa_executiva_kwanzas', $viagem->tarifaExecutiva ? number_format($viagem->tarifaExecutiva->paraKwanzas(), 2, '.', '') : '') }}" class="input" min="0" step="0.01">
                        @error('tarifa_executiva_kwanzas')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </fieldset>

            <div class="form-group">
                <label for="observacoes" class="label">Observações</label>
                <textarea id="observacoes" name="observacoes" class="textarea" rows="3" placeholder="Informações adicionais...">{{ old('observacoes', $viagem->observacoes ?? '') }}</textarea>
                @error('observacoes')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
            </div>

            <!-- Actions -->
            <div class="card-footer border-t border-sand-300 justify-end">
                <a href="{{ url('/admin/viagens/'.$viagem->id) }}" class="btn btn-secondary">Cancelar</a>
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