@extends('layouts.app')

@section('title', 'Nova Bagagem')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="mb-6">
        <a href="{{ url('/admin/bagagens') }}" class="btn btn-ghost btn-sm mb-4 inline-flex">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Voltar
        </a>
        <h1 class="text-3xl font-semibold text-ocean-900">Nova Bagagem</h1>
        <p class="text-sm text-sand-500 mt-1">Registrar uma nova bagagem</p>
    </div>

    <form method="POST" action="{{ url('/admin/bagagens') }}" class="card">
        {!! csrf_field() !!}
        <div class="card-body space-y-6">
            <fieldset>
                <legend class="text-sm font-medium text-ocean-900 mb-4">Dados da Bagagem</legend>

                <div class="form-group">
                    <label for="passagem_id" class="label">Passagem <span class="text-crimson-500" aria-hidden="true">*</span></label>
                    <select id="passagem_id" name="passagem_id" required class="select" aria-required="true">
                        <option value="">Selecione uma passagem</option>
                        @if (isset($passagem))
                            <option value="{{ $passagem->id }}" selected>{{ $passagem->qrCode }} - {{ $passagem->passageiro?->nomeCompleto ?? 'ID: ' . $passagem->passageiroId }}</option>
                        @else
                            @foreach (\App\Infrastructure\Persistence\Eloquent\Passageiros\Passagem::whereIn('status', ['emitida', 'confirmada'])->with('passageiro')->get() as $p)
                                <option value="{{ $p->id }}">{{ $p->qrCode }} - {{ $p->passageiro?->nomeCompleto ?? 'ID: ' . $p->passageiroId }}</option>
                            @endforeach
                        @endif
                    </select>
                    @error('passagem_id')
                        <p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="tipo" class="label">Tipo <span class="text-crimson-500" aria-hidden="true">*</span></label>
                        <select id="tipo" name="tipo" required class="select" aria-required="true">
                            <option value="mala">Mala</option>
                            <option value="mochila">Mochila</option>
                            <option value="caixa">Caixa</option>
                            <option value="outro">Outro</option>
                        </select>
                        @error('tipo')
                            <p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label for="peso_kg" class="label">Peso (kg) <span class="text-crimson-500" aria-hidden="true">*</span></label>
                        <input type="number" id="peso_kg" name="peso_kg" value="{{ old('peso_kg') }}" step="0.1" min="0" max="100" required class="input" aria-required="true">
                        @error('peso_kg')
                            <p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="dimensoes" class="label">Dimensões (CxLxA cm)</label>
                        <input type="text" id="dimensoes" name="dimensoes" value="{{ old('dimensoes') }}" class="input" maxlength="60" placeholder="Ex: 55x35x25">
                        @error('dimensoes')
                            <p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label for="etiqueta_rfid" class="label">Etiqueta RFID</label>
                        <input type="text" id="etiqueta_rfid" name="etiqueta_rfid" value="{{ old('etiqueta_rfid') }}" class="input" maxlength="60" placeholder="Código da etiqueta RFID (opcional)">
                        @error('etiqueta_rfid')
                            <p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </fieldset>

            <div class="card-footer border-t border-sand-300 justify-end">
                <a href="{{ url('/admin/bagagens') }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    Registrar Bagagem
                </button>
            </div>
        </div>
    </form>
</div>
@endsection