@extends('layouts.app')

@section('title', 'Auditoria da Passagem')

@section('content')
<div class="space-y-6">
    <div>
        <a href="{{ url('/admin/auditoria') }}" class="btn btn-ghost btn-sm mb-4 inline-flex">Voltar à Auditoria</a>
        <h1 class="text-3xl font-semibold text-ocean-900">Histórico da Passagem</h1>
        @if($passagem)
            <p class="mt-1 text-sm text-sand-500">
                {{ $passagem->passageiro?->nome_completo ?? 'Passageiro' }} ·
                <span class="font-mono">{{ $passagem->qr_code }}</span> ·
                <span class="status-{{ $passagem->status }}">{{ $passagem->status }}</span>
            </p>
        @else
            <p class="mt-1 text-sm text-sand-500">Passagem #{{ $passagemId ?? '' }}</p>
        @endif
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="text-lg font-semibold text-ocean-900">Linha do Tempo</h2>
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
                            <th>Transição</th>
                            <th>Motivo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($linhas as $linha)
                            <tr>
                                <td class="font-mono text-xs text-sand-600">{{ $linha['ocorrido_em'] }}</td>
                                <td class="font-medium">{{ $linha['acao_label'] }}</td>
                                <td>
                                    <span class="text-sm">{{ $linha['terminal'] }}</span>
                                    <span class="block text-xs text-sand-500">{{ ucfirst($linha['origem']) }} @if($linha['ip'] !== '-') · {{ $linha['ip'] }} @endif</span>
                                </td>
                                <td class="text-sm">{{ $linha['operador'] }}</td>
                                <td class="font-mono text-xs">{{ $linha['status_anterior'] }} → {{ $linha['status_novo'] }}</td>
                                <td class="text-xs text-sand-600">{{ $linha['motivo'] }}</td>
                            </tr>
                        @endforeach
                        @if(count($linhas) === 0)
                            <tr>
                                <td colspan="6" class="py-10 text-center text-sand-500">Ainda não existem registos de auditoria para esta passagem.</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
