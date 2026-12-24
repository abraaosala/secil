@extends('layouts.app')

@section('title', 'Relatórios gerenciais')

@section('content')
@php
    $titulos = ['ocupacao' => 'Ocupação', 'receita' => 'Receita', 'pontualidade' => 'Pontualidade', 'no_show' => 'No-show'];
    $tipoAtual = $tipo ?? 'ocupacao';
    $qs = http_build_query(array_filter($filtros ?? [], fn ($v) => $v !== '' && $v !== null));
    $baseExport = url('/admin/relatorios-gerenciais/export');
@endphp

<div class="space-y-6">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-ocean-500">Gestão</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight text-ocean-900">Relatórios gerenciais</h1>
            <p class="mt-1 text-sm text-sand-600">Ocupação, receita, pontualidade e no-show — filtre e exporte em CSV ou PDF.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ $baseExport }}/csv?tipo={{ urlencode($tipoAtual) }}&{{ $qs }}" class="btn btn-secondary">Exportar CSV</a>
            <a href="{{ $baseExport }}/pdf?tipo={{ urlencode($tipoAtual) }}&{{ $qs }}" class="btn btn-primary">Exportar PDF</a>
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        @foreach ($titulos as $key => $label)
            <a href="{{ url('/admin/relatorios-gerenciais') }}?tipo={{ $key }}&{{ $qs }}" class="rounded-full px-4 py-2 text-sm font-medium transition {{ $tipoAtual === $key ? 'bg-ocean-800 text-white shadow-sm' : 'bg-sand-100 text-ocean-700 border border-sand-300 hover:bg-sand-200' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header"><h2 class="text-base font-semibold text-ocean-900">Filtros</h2></div>
        <div class="card-body">
            <form method="GET" action="{{ url('/admin/relatorios-gerenciais') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-6">
                <input type="hidden" name="tipo" value="{{ $tipoAtual }}">
                <div><label class="label" for="f-de">De</label><input id="f-de" type="date" name="de" value="{{ e($filtros['de'] ?? '') }}" class="input"></div>
                <div><label class="label" for="f-ate">Até</label><input id="f-ate" type="date" name="ate" value="{{ e($filtros['ate'] ?? '') }}" class="input"></div>
                <div><label class="label" for="f-navio">Navio</label><select id="f-navio" name="navio_id" class="input"><option value="">Todos</option>@foreach (($navios ?? []) as $n)<option value="{{ $n->id }}" {{ (string) ($filtros['navio_id'] ?? '') === (string) $n->id ? 'selected' : '' }}>{{ $n->nome }}</option>@endforeach</select></div>
                <div><label class="label" for="f-origem">Porto origem</label><select id="f-origem" name="porto_origem_id" class="input"><option value="">Todos</option>@foreach (($portos ?? []) as $p)<option value="{{ $p->id }}" {{ (string) ($filtros['porto_origem_id'] ?? '') === (string) $p->id ? 'selected' : '' }}>{{ $p->nome }}</option>@endforeach</select></div>
                <div><label class="label" for="f-destino">Porto destino</label><select id="f-destino" name="porto_destino_id" class="input"><option value="">Todos</option>@foreach (($portos ?? []) as $p)<option value="{{ $p->id }}" {{ (string) ($filtros['porto_destino_id'] ?? '') === (string) $p->id ? 'selected' : '' }}>{{ $p->nome }}</option>@endforeach</select></div>
                <div class="flex items-end gap-2"><button type="submit" class="btn btn-primary w-full">Aplicar</button></div>
                @if ($tipoAtual === 'receita')
                    <div><label class="label" for="f-forma">Forma de pagamento</label><input id="f-forma" type="text" name="forma_pagamento" value="{{ e($filtros['forma_pagamento'] ?? '') }}" class="input" placeholder="ex.: multicaixa"></div>
                @endif
                @if ($tipoAtual === 'no_show')
                    <div><label class="label" for="f-noshow">Mostrar</label><select id="f-noshow" name="apenas_no_show" class="input"><option value="1" {{ ($filtros['apenas_no_show'] ?? '1') === '1' ? 'selected' : '' }}>Apenas no-show</option><option value="0" {{ ($filtros['apenas_no_show'] ?? '') === '0' ? 'selected' : '' }}>Todos (inclui comparecidos)</option></select></div>
                @endif
            </form>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @if ($tipoAtual === 'ocupacao')
            <div class="card"><div class="card-body"><p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-sand-500">Viagens</p><p class="mt-2 text-2xl font-semibold text-ocean-900">{{ number_format((int) ($dados['totais']['viagens'] ?? 0), 0, ',', '.') }}</p></div></div>
            <div class="card"><div class="card-body"><p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-sand-500">Ocupados / Capacidade</p><p class="mt-2 text-2xl font-semibold text-ocean-900">{{ number_format((int) ($dados['totais']['ocupados'] ?? 0), 0, ',', '.') }} <span class="text-base font-normal text-sand-500">/ {{ number_format((int) ($dados['totais']['capacidade'] ?? 0), 0, ',', '.') }}</span></p></div></div>
            <div class="card"><div class="card-body"><p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-sand-500">Ocupação média</p><p class="mt-2 text-2xl font-semibold text-ocean-900">{{ number_format((float) ($dados['totais']['percentual'] ?? 0), 1, ',', '.') }}%</p></div></div>
        @elseif ($tipoAtual === 'receita')
            <div class="card"><div class="card-body"><p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-sand-500">Reservas confirmadas</p><p class="mt-2 text-2xl font-semibold text-ocean-900">{{ number_format((int) ($dados['totais']['quantidade'] ?? 0), 0, ',', '.') }}</p></div></div>
            <div class="card"><div class="card-body"><p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-sand-500">Receita total</p><p class="mt-2 text-2xl font-semibold text-ocean-900">{{ $dados['totais']['valor'] ?? '0 Kz' }}</p></div></div>
        @elseif ($tipoAtual === 'pontualidade')
            <div class="card"><div class="card-body"><p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-sand-500">Viagens (com ATA)</p><p class="mt-2 text-2xl font-semibold text-ocean-900">{{ number_format((int) ($dados['totais']['viagens'] ?? 0), 0, ',', '.') }}</p></div></div>
            <div class="card"><div class="card-body"><p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-sand-500">Taxa de pontualidade</p><p class="mt-2 text-2xl font-semibold text-ocean-900">{{ number_format((float) ($dados['totais']['taxa_pontualidade'] ?? 0), 1, ',', '.') }}%</p></div></div>
            <div class="card"><div class="card-body"><p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-sand-500">Pontuais / Atrasadas</p><p class="mt-2 text-2xl font-semibold text-ocean-900">{{ (int) ($dados['totais']['pontuais'] ?? 0) }} <span class="text-base font-normal text-sand-500">/ {{ (int) ($dados['totais']['atrasadas'] ?? 0) }}</span></p></div></div>
            <div class="card"><div class="card-body"><p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-sand-500">Atraso médio</p><p class="mt-2 text-2xl font-semibold text-ocean-900">{{ $dados['totais']['atraso_medio'] ?? '0 min' }}</p></div></div>
        @elseif ($tipoAtual === 'no_show')
            <div class="card"><div class="card-body"><p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-sand-500">Registos</p><p class="mt-2 text-2xl font-semibold text-ocean-900">{{ number_format((int) ($dados['totais']['total'] ?? 0), 0, ',', '.') }}</p></div></div>
            <div class="card"><div class="card-body"><p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-sand-500">No-shows</p><p class="mt-2 text-2xl font-semibold text-crimson-700">{{ number_format((int) ($dados['totais']['no_shows'] ?? 0), 0, ',', '.') }}</p></div></div>
            <div class="card"><div class="card-body"><p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-sand-500">Taxa de no-show</p><p class="mt-2 text-2xl font-semibold text-ocean-900">{{ number_format((float) ($dados['totais']['taxa'] ?? 0), 1, ',', '.') }}%</p></div></div>
        @endif
    </div>

    <div class="card">
        <div class="card-header flex items-center justify-between">
            <h2 class="text-base font-semibold text-ocean-900">{{ $titulos[$tipoAtual] ?? 'Relatório' }}</h2>
            <span class="text-xs text-sand-500">{{ count($dados['linhas'] ?? []) }} registo(s)</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-sand-200 text-sm">
                <thead class="bg-sand-50">
                    <tr>
                        @if ($tipoAtual === 'ocupacao')
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Viagem</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Data</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Navio</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Rota</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Estado</th>
                            <th class="px-4 py-3 text-right text-[11px] font-semibold uppercase tracking-wider text-sand-500">Ocupados</th>
                            <th class="px-4 py-3 text-right text-[11px] font-semibold uppercase tracking-wider text-sand-500">Capacidade</th>
                            <th class="px-4 py-3 text-right text-[11px] font-semibold uppercase tracking-wider text-sand-500">Ocupação</th>
                        @elseif ($tipoAtual === 'receita')
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Código</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Data</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Passageiro</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Viagem</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Rota</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Pagamento</th>
                            <th class="px-4 py-3 text-right text-[11px] font-semibold uppercase tracking-wider text-sand-500">Valor</th>
                        @elseif ($tipoAtual === 'pontualidade')
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Viagem</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Navio</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Rota</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Partida</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">ETA</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">ATA</th>
                            <th class="px-4 py-3 text-right text-[11px] font-semibold uppercase tracking-wider text-sand-500">Desvio</th>
                            <th class="px-4 py-3 text-right text-[11px] font-semibold uppercase tracking-wider text-sand-500">Pontual</th>
                        @else
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Passageiro</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Viagem</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Data partida</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Navio</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Rota</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Classe</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Estado</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-sand-100 bg-white">
                    @forelse (($dados['linhas'] ?? []) as $l)
                        <tr class="hover:bg-sand-50/70">
                            @if ($tipoAtual === 'ocupacao')
                                <td class="px-4 py-3 font-medium text-ocean-900">{{ $l['viagem'] }}</td>
                                <td class="px-4 py-3 text-sand-700">{{ $l['data'] }}</td>
                                <td class="px-4 py-3 text-sand-700">{{ $l['navio'] }}</td>
                                <td class="px-4 py-3 text-sand-700">{{ $l['rota'] }}</td>
                                <td class="px-4 py-3"><span class="badge badge-info">{{ $l['status'] }}</span></td>
                                <td class="px-4 py-3 text-right tabular-nums text-sand-700">{{ $l['ocupados'] }}</td>
                                <td class="px-4 py-3 text-right tabular-nums text-sand-700">{{ $l['capacidade'] }}</td>
                                <td class="px-4 py-3 text-right font-semibold tabular-nums {{ ($l['percentual'] ?? 0) >= 90 ? 'text-crimson-700' : 'text-ocean-900' }}">{{ number_format((float) $l['percentual'], 1, ',', '.') }}%</td>
                            @elseif ($tipoAtual === 'receita')
                                <td class="px-4 py-3 font-medium text-ocean-900">{{ $l['codigo'] }}</td>
                                <td class="px-4 py-3 text-sand-700">{{ $l['data'] }}</td>
                                <td class="px-4 py-3 text-sand-700">{{ $l['passageiro'] }}</td>
                                <td class="px-4 py-3 text-sand-700">{{ $l['viagem'] }}</td>
                                <td class="px-4 py-3 text-sand-700">{{ $l['rota'] }}</td>
                                <td class="px-4 py-3 text-sand-700">{{ $l['forma_pagamento'] }}</td>
                                <td class="px-4 py-3 text-right font-semibold tabular-nums text-ocean-900">{{ $l['valor'] }}</td>
                            @elseif ($tipoAtual === 'pontualidade')
                                <td class="px-4 py-3 font-medium text-ocean-900">{{ $l['viagem'] }}</td>
                                <td class="px-4 py-3 text-sand-700">{{ $l['navio'] }}</td>
                                <td class="px-4 py-3 text-sand-700">{{ $l['rota'] }}</td>
                                <td class="px-4 py-3 text-sand-700">{{ $l['partida'] }}</td>
                                <td class="px-4 py-3 text-sand-700">{{ $l['eta'] }}</td>
                                <td class="px-4 py-3 text-sand-700">{{ $l['ata'] }}</td>
                                <td class="px-4 py-3 text-right tabular-nums {{ ($l['desvio_min'] ?? 0) > 5 ? 'text-crimson-700 font-semibold' : 'text-teal-700' }}">{{ $l['desvio'] }}</td>
                                <td class="px-4 py-3 text-right">@if ($l['pontual'])<span class="badge badge-success">Sim</span>@else<span class="badge badge-crimson">Não</span>@endif</td>
                            @else
                                <td class="px-4 py-3 font-medium text-ocean-900">{{ $l['passageiro'] }}</td>
                                <td class="px-4 py-3 text-sand-700">{{ $l['viagem'] }}</td>
                                <td class="px-4 py-3 text-sand-700">{{ $l['data_partida'] }}</td>
                                <td class="px-4 py-3 text-sand-700">{{ $l['navio'] }}</td>
                                <td class="px-4 py-3 text-sand-700">{{ $l['rota'] }}</td>
                                <td class="px-4 py-3 text-sand-700">{{ $l['classe'] }}</td>
                                <td class="px-4 py-3">@if (($l['status'] ?? '') === 'no_show')<span class="badge badge-crimson">No-show</span>@else<span class="badge badge-success">{{ $l['status'] }}</span>@endif</td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-10 text-center text-sm text-sand-500">Sem dados para os filtros seleccionados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
