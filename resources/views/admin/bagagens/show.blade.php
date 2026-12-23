@extends('layouts.app')

@section('title', 'Bagagem')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
        <div>
            <a href="{{ url('/admin/bagagens' . ($passagem ? '?passagem_id=' . $passagem->id : '')) }}" class="btn btn-ghost btn-sm mb-4 inline-flex">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Voltar
            </a>
            <h1 class="text-3xl font-semibold text-ocean-900">Bagagem</h1>
            <p class="text-sm text-sand-500 mt-1">ID: <span class="font-mono">{{ $bagagem->id }}</span></p>
        </div>
        <div class="flex gap-2 flex-wrap">
            @if ($bagagem->status === 'registrada')
                <form method="POST" action="{{ url('/admin/bagagens/' . $bagagem->id . '/embarcar') }}">
                    {!! csrf_field() !!}
                                <button type="submit" class="btn btn-primary">Embarcar</button>
                </form>
            @elseif ($bagagem->status === 'embarcada')
                <form method="POST" action="{{ url('/admin/bagagens/' . $bagagem->id . '/desembarcar') }}">
                    {!! csrf_field() !!}
                                <button type="submit" class="btn btn-warning">Desembarcar</button>
                </form>
            @elseif ($bagagem->status === 'desembarcada')
                <form method="POST" action="{{ url('/admin/bagagens/' . $bagagem->id . '/entregar') }}">
                    {!! csrf_field() !!}
                                <button type="submit" class="btn btn-success">Entregar</button>
                </form>
            @endif

            @if (!in_array($bagagem->status, ['entregue', 'extraviada']))
                <form method="POST" action="{{ url('/admin/bagagens/' . $bagagem->id . '/extraviar') }}" onsubmit="return confirm('Marcar esta bagagem como extraviada?');">
                    {!! csrf_field() !!}
                                <button type="submit" class="btn btn-danger btn-sm">Marcar extraviada</button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="card">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">Detalhes da Bagagem</h2>
                </div>
                <div class="card-body">
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Tipo</dt>
                            <dd class="mt-1 text-sm text-ocean-900">{{ ucfirst($bagagem->tipo ?? '-') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Status</dt>
                            <dd class="mt-1"><span class="status-{{ $bagagem->status }}">{{ ucfirst($bagagem->status) }}</span></dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Peso</dt>
                            <dd class="mt-1 text-sm text-ocean-900 font-medium">{{ number_format($bagagem->pesoKg ?? 0, 1) }} kg</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Dimensões</dt>
                            <dd class="mt-1 text-sm text-ocean-900">{{ $bagagem->dimensoes ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Etiqueta RFID</dt>
                            <dd class="mt-1 text-sm font-mono text-ocean-900">{{ $bagagem->etiquetaRfid ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Passagem</dt>
                            <dd class="mt-1 text-sm text-ocean-900">
                                @if ($passagem)
                                    <a href="{{ url('/admin/passagens/' . $passagem->id) }}" class="font-mono hover:underline">{{ $passagem->qrCode }}</a>
                                @else
                                    ID: {{ $bagagem->passagemId }}
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            @if (!in_array($bagagem->status, ['entregue', 'extraviada']))
            <div class="card">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">Atualizar Peso</h2>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ url('/admin/bagagens/' . $bagagem->id . '/peso') }}" class="flex gap-3 items-end">
                        {!! csrf_field() !!}
                                        <div class="form-group flex-1 mb-0">
                            <label for="peso_kg" class="label">Peso (kg)</label>
                            <input type="number" id="peso_kg" name="peso_kg" value="{{ $bagagem->pesoKg }}" step="0.1" min="0" max="100" required class="input">
                        </div>
                        <button type="submit" class="btn btn-primary">Atualizar</button>
                    </form>
                </div>
            </div>
            @endif
        </div>

        <div class="space-y-6">
            <div class="card">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">Ações</h2>
                </div>
                <div class="card-body space-y-2">
                    @if ($passagem)
                        <a href="{{ url('/admin/passagens/' . $passagem->id) }}" class="btn btn-secondary w-full justify-center">Ver Passagem</a>
                        <a href="{{ url('/admin/bagagens/excesso/' . $passagem->id) }}" class="btn btn-secondary w-full justify-center">Ver Excesso</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection