@extends('layouts.app')

@section('title', 'Novo Passageiro')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="mb-6">
        <a href="{{ url('/admin/passageiros') }}" class="btn btn-ghost btn-sm mb-4 inline-flex">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Voltar
        </a>
        <h1 class="text-3xl font-semibold text-ocean-900">Novo Passageiro</h1>
        <p class="text-sm text-sand-500 mt-1">Preencha os dados do passageiro</p>
    </div>

    <form method="POST" action="{{ url('/admin/passageiros') }}" class="card">
        {!! csrf_field() !!}
        <div class="card-body space-y-6">
            <!-- Dados Pessoais -->
            <fieldset>
                <legend class="text-sm font-medium text-ocean-900 mb-4">Dados Pessoais</legend>
                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="nome_completo" class="label">Nome Completo <span class="text-crimson-500" aria-hidden="true">*</span></label>
                        <input type="text" id="nome_completo" name="nome_completo" value="{{ old('nome_completo') }}" required class="input" maxlength="180" autocomplete="name" aria-required="true">
                        @error('nome_completo')
                            <p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label for="nacionalidade" class="label">Nacionalidade</label>
                        <input type="text" id="nacionalidade" name="nacionalidade" value="{{ old('nacionalidade', 'Angolana') }}" class="input" maxlength="60">
                        @error('nacionalidade')
                            <p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="data_nascimento" class="label">Data de Nascimento</label>
                        <input type="date" id="data_nascimento" name="data_nascimento" value="{{ old('data_nascimento') }}" class="input" max="{{ now()->format('Y-m-d') }}">
                        @error('data_nascimento')
                            <p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label for="telefone" class="label">Telefone</label>
                        <input type="tel" id="telefone" name="telefone" value="{{ old('telefone') }}" class="input" maxlength="30" placeholder="+244 9XX XXX XXX" autocomplete="tel">
                        @error('telefone')
                            <p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="form-group">
                    <label for="email" class="label">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" class="input" maxlength="180" autocomplete="email">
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
                            <input type="checkbox" name="necessidades_especiais[]" value="{{ $value }}" {{ in_array($value, old('necessidades_especiais', [])) ? 'checked' : '' }} class="w-4 h-4 text-ocean-600 border-sand-300 rounded focus:ring-ocean-500">
                            <span class="text-sm text-ocean-900">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                <div class="form-group mt-3">
                    <label for="necessidades_descricao" class="label">Descrição / Observações</label>
                    <textarea id="necessidades_descricao" name="necessidades_descricao" class="textarea" rows="3" placeholder="Detalhes adicionais sobre necessidades especiais...">{{ old('necessidades_descricao') }}</textarea>
                </div>
            </fieldset>

            <!-- Actions -->
            <div class="card-footer border-t border-sand-300 justify-end">
                <a href="{{ url('/admin/passageiros') }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    Salvar Passageiro
                </button>
            </div>
        </div>
    </form>
</div>
@endsection