@extends('layouts.app')

@section('title', 'Nova Reserva')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="mb-6">
        <a href="{{ url('/admin/reservas') }}" class="btn btn-ghost btn-sm mb-4 inline-flex">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Voltar
        </a>
        <h1 class="text-3xl font-semibold text-ocean-900">Nova Reserva</h1>
        <p class="text-sm text-sand-500 mt-1">Criar uma nova reserva de passagem</p>
    </div>

    <form method="POST" action="{{ url('/admin/reservas') }}" class="card">
        {!! csrf_field() !!}
        <div class="card-body space-y-6">
            <fieldset>
                <legend class="text-sm font-medium text-ocean-900 mb-4">Dados da Reserva</legend>

                <div class="form-group">
                    <label for="passageiro_id" class="label">Passageiro <span class="text-crimson-500" aria-hidden="true">*</span></label>
                    <select id="passageiro_id" name="passageiro_id" required class="select" aria-required="true">
                        <option value="">Selecione um passageiro</option>
                        @if (isset($passageiro))
                            <option value="{{ $passageiro->id }}" selected>{{ $passageiro->nomeCompleto }}</option>
                        @else
                            @foreach (\App\Infrastructure\Persistence\Eloquent\Passageiros\Passageiro::orderBy('nome_completo')->get() as $p)
                                <option value="{{ $p->id }}">{{ $p->nome_completo }}</option>
                            @endforeach
                        @endif
                    </select>
                    @error('passageiro_id')
                        <p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-row form-row-2">
                    <div class="form-group">
                        <label for="partida_id" class="label">Partida (Viagem)</label>
                        <select id="partida_id" name="partida_id" class="select">
                            <option value="">Selecione uma partida</option>
                            @foreach (\App\Infrastructure\Persistence\Eloquent\Navios\Viagem::where('data_partida', '>=', now())->orderBy('data_partida')->get() as $partida)
                                <option value="{{ $partida->id }}">{{ $partida->navio?->nome ?? 'Navio' }} - {{ $partida->data_partida->format('d/m/Y H:i') }} ({{ $partida->portoOrigem?->nome }} → {{ $partida->portoDestino?->nome }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="valor_total_kz" class="label">Valor Total (Kz)</label>
                        <input type="number" id="valor_total_kz" name="valor_total_kz" value="{{ old('valor_total_kz', 0) }}" step="0.01" min="0" class="input">
                    </div>
                </div>

                <div class="form-group">
                    <label for="expira_em" class="label">Expira em</label>
                    <input type="datetime-local" id="expira_em" name="expira_em" value="{{ old('expira_em', now()->addHours(24)->format('Y-m-d\TH:i')) }}" class="input">
                </div>
            </fieldset>

            <div class="card-footer border-t border-sand-300 justify-end">
                <a href="{{ url('/admin/reservas') }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    Criar Reserva
                </button>
            </div>
        </div>
    </form>
</div>
@endsection