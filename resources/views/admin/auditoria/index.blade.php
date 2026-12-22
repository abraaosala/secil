@extends('layouts.app')

@section('title', 'Auditoria de Check-in/out')

@section('content')
@php
    $acaoBadges = [
        'checkin' => 'badge-success',
        'checkout' => 'badge-ocean',
        'falha_checkin' => 'badge-error',
        'falha_checkout' => 'badge-error',
        'no_show' => 'badge-warning',
    ];
@endphp

<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-3xl font-semibold text-ocean-900">Auditoria de Check-in/out</h1>
            <p class="mt-1 text-sm text-sand-500">Registo imutável de quem, quando, em que terminal e com que motivo operou cada passagem.</p>
        </div>
        <span class="badge badge-ocean">{{ $total }} registos</span>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="text-lg font-semibold text-ocean-900">Filtros</h2>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ url('/admin/auditoria') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label class="label" for="f-acao">Ação</label>
                    <select id="f-acao" name="acao" class="select w-full">
                        <option value="">Todas</option>
                        @foreach($acoes as $valor => $rotulo)
                            <option value="{{ $valor }}" {{ $filtros['acao'] === $valor ? 'selected' : '' }}>{{ $rotulo }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="f-origem">Origem</label>
                    <select id="f-origem" name="origem" class="select w-full">
                        <option value="">Todas</option>
                        <option value="terminal" {{ $filtros['origem'] === 'terminal' ? 'selected' : '' }}>Terminal</option>
                        <option value="admin" {{ $filtros['origem'] === 'admin' ? 'selected' : '' }}>Painel administrativo</option>
                        <option value="job" {{ $filtros['origem'] === 'job' ? 'selected' : '' }}>Processo automático</option>
                    </select>
                </div>
                <div>
                    <label class="label" for="f-terminal">Terminal</label>
                    <input id="f-terminal" type="text" name="terminal" class="input w-full" value="{{ $filtros['terminal'] }}" placeholder="TERMINAL-WEB">
                </div>
                <div>
                    <label class="label" for="f-viagem">Viagem</label>
                    <select id="f-viagem" name="viagem_id" class="select w-full">
                        <option value="">Todas</option>
                        @foreach($viagens as $v)
                            <option value="{{ $v->id }}" {{ $filtros['viagem_id'] === (string) $v->id ? 'selected' : '' }}>{{ $v->codigo }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="f-de">De</label>
                    <input id="f-de" type="date" name="de" class="input w-full" value="{{ $filtros['de'] }}">
                </div>
                <div>
                    <label class="label" for="f-ate">Até</label>
                    <input id="f-ate" type="date" name="ate" class="input w-full" value="{{ $filtros['ate'] }}">
                </div>
                <div class="flex items-end gap-2 sm:col-span-2">
                    <button type="submit" class="btn btn-primary">Filtrar</button>
                    <a href="{{ url('/admin/auditoria') }}" class="btn btn-ghost">Limpar</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="text-lg font-semibold text-ocean-900">Histórico Operacional</h2>
        </div>
        <div class="card-body p-0">
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Quando</th>
                            <th>Ação</th>
                            <th>Origem / Terminal</th>
                            <th>Operador</th>
                            <th>Passagem / Viagem</th>
                            <th>Transição</th>
                            <th>Motivo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($linhas as $linha)
                            <tr>
                                <td class="font-mono text-xs text-sand-600">{{ $linha['ocorrido_em'] }}</td>
                                <td><span class="badge {{ $acaoBadges[$linha['acao']] ?? 'badge-secondary' }}">{{ $linha['acao_label'] }}</span></td>
                                <td>
                                    <span class="text-sm text-ocean-900">{{ $linha['terminal'] }}</span>
                                    <span class="block text-xs text-sand-500">{{ ucfirst($linha['origem']) }} @if($linha['ip'] !== '-') · {{ $linha['ip'] }} @endif</span>
                                </td>
                                <td class="text-sm">{{ $linha['operador'] }}</td>
                                <td>
                                    <a href="{{ url('/admin/auditoria/passagem/' . $linha['passagem_id']) }}" class="text-ocean-700 hover:underline font-mono text-xs">#{{ $linha['passagem_id'] }}</a>
                                    <span class="block text-xs text-sand-500">{{ $linha['viagem_codigo'] }}</span>
                                </td>
                                <td class="font-mono text-xs">{{ $linha['status_anterior'] }} → {{ $linha['status_novo'] }}</td>
                                <td class="text-xs text-sand-600">{{ $linha['motivo'] }}</td>
                            </tr>
                        @endforeach
                        @if(count($linhas) === 0)
                            <tr>
                                <td colspan="7" class="py-10 text-center text-sand-500">Nenhum registo de auditoria para os filtros selecionados.</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
