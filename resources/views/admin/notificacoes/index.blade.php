@extends('layouts.app')

@section('title', 'Notificações')

@section('content')
@php
    $statusBadges = [
        'enviado' => 'badge-success',
        'pendente' => 'badge-warning',
        'falhou' => 'badge-error',
    ];
@endphp

<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-3xl font-semibold text-ocean-900">Notificações</h1>
            <p class="mt-1 text-sm text-sand-500">Envio multi-canal (WhatsApp, SMS, Email), templates e registo de tentativas.</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="badge badge-success">{{ $contadores['enviadas'] }} enviadas</span>
            <span class="badge badge-warning">{{ $contadores['pendentes'] }} pendentes</span>
            <span class="badge badge-error">{{ $contadores['falhadas'] }} falhadas</span>
        </div>
    </div>

    <div class="card">
        <div class="card-header flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-lg font-semibold text-ocean-900">Envio de teste</h2>
            <form method="POST" action="{{ url('/admin/notificacoes/processar') }}">
                {!! csrf_field() !!}
                <button type="submit" class="btn btn-secondary btn-sm">Processar pendentes</button>
            </form>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ url('/admin/notificacoes/teste') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                {!! csrf_field() !!}
                <div class="flex-1">
                    <label for="canal" class="label">Canal</label>
                    <select id="canal" name="canal" class="select">
                        @foreach($canais as $c)
                            <option value="{{ $c }}">{{ ucfirst($c) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex-1">
                    <label for="destinatario" class="label">Destinatário (telefone ou email)</label>
                    <input id="destinatario" name="destinatario" type="text" class="input" placeholder="+244 923 000 000" required>
                </div>
                <button type="submit" class="btn btn-primary">Enviar teste</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-lg font-semibold text-ocean-900">Histórico (últimos 100)</h2>
            <form method="GET" action="{{ url('/admin/notificacoes') }}" class="flex items-center gap-2">
                <label class="text-sm text-sand-600" for="f-canal">Canal</label>
                <select id="f-canal" name="canal" class="select w-auto" onchange="this.form.submit()">
                    <option value="" {{ $canal === '' ? 'selected' : '' }}>Todos</option>
                    @foreach($canais as $c)
                        <option value="{{ $c }}" {{ $canal === $c ? 'selected' : '' }}>{{ ucfirst($c) }}</option>
                    @endforeach
                </select>
                <label class="text-sm text-sand-600" for="f-status">Estado</label>
                <select id="f-status" name="status" class="select w-auto" onchange="this.form.submit()">
                    <option value="" {{ $status === '' ? 'selected' : '' }}>Todos</option>
                    <option value="enviado" {{ $status === 'enviado' ? 'selected' : '' }}>Enviadas</option>
                    <option value="pendente" {{ $status === 'pendente' ? 'selected' : '' }}>Pendentes</option>
                    <option value="falhou" {{ $status === 'falhou' ? 'selected' : '' }}>Falhadas</option>
                </select>
            </form>
        </div>
        <div class="card-body p-0">
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Criado em</th>
                            <th>Canal</th>
                            <th>Template</th>
                            <th>Destinatário</th>
                            <th>Estado</th>
                            <th>Modo</th>
                            <th>Tentativas</th>
                            <th>Detalhe</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($linhas as $linha)
                            <tr>
                                <td class="font-mono text-xs text-sand-600">{{ $linha['created_at'] }}</td>
                                <td class="text-sm font-medium">{{ ucfirst($linha['canal']) }}</td>
                                <td class="font-mono text-xs">{{ $linha['template'] }}</td>
                                <td class="text-sm">{{ $linha['destinatario'] }}</td>
                                <td><span class="badge {{ $statusBadges[$linha['status']] ?? 'badge-secondary' }}">{{ ucfirst($linha['status']) }}</span></td>
                                <td class="text-xs">{{ ucfirst($linha['modo']) }}</td>
                                <td class="text-xs">{{ $linha['tentativas'] }}</td>
                                <td class="text-xs text-sand-500">{{ $linha['erro'] ?? ($linha['enviado_em'] !== '-' ? 'Enviado '.$linha['enviado_em'] : '-') }}</td>
                            </tr>
                        @endforeach
                        @if(count($linhas) === 0)
                            <tr>
                                <td colspan="8" class="py-10 text-center text-sand-500">Sem notificações para este filtro.</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
