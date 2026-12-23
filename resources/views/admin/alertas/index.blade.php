@extends('layouts.app')

@section('title', 'Alertas Operacionais')

@section('content')
@php
    $severidadeBadges = [
        'critica' => 'badge-error',
        'aviso' => 'badge-warning',
        'info' => 'badge-info',
    ];
@endphp

<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-3xl font-semibold text-ocean-900">Alertas Operacionais</h1>
            <p class="mt-1 text-sm text-sand-500">Pendências INAMAR, falhas de envio e assinaturas inválidas detetadas pelos jobs.</p>
        </div>
        <span class="badge badge-warning">{{ $abertas }} em aberto</span>
    </div>

    <div class="card">
        <div class="card-header flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-lg font-semibold text-ocean-900">Lista de Alertas</h2>
            <form method="GET" action="{{ url('/admin/alertas') }}" class="flex items-center gap-2">
                <label class="text-sm text-sand-600" for="f-status">Estado</label>
                <select id="f-status" name="status" class="select w-auto" onchange="this.form.submit()">
                    <option value="aberta" {{ $status === 'aberta' ? 'selected' : '' }}>Abertas</option>
                    <option value="resolvida" {{ $status === 'resolvida' ? 'selected' : '' }}>Resolvidas</option>
                    <option value="" {{ $status === '' ? 'selected' : '' }}>Todas</option>
                </select>
            </form>
        </div>
        <div class="card-body p-0">
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Aberto em</th>
                            <th>Severidade</th>
                            <th>Tipo</th>
                            <th>Viagem</th>
                            <th>Descrição</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($linhas as $linha)
                            <tr>
                                <td class="font-mono text-xs text-sand-600">{{ $linha['criado_em'] }}</td>
                                <td><span class="badge {{ $severidadeBadges[$linha['severidade']] ?? 'badge-secondary' }}">{{ ucfirst($linha['severidade']) }}</span></td>
                                <td class="text-sm font-medium text-ocean-900">{{ $linha['tipo_label'] }}</td>
                                <td class="text-sm">{{ $linha['viagem_codigo'] }}</td>
                                <td>
                                    <span class="text-sm block">{{ $linha['titulo'] }}</span>
                                    <span class="text-xs text-sand-500 block">{{ $linha['mensagem'] }}</span>
                                </td>
                                <td>
                                    @if($linha['status'] === 'aberta')
                                        <form method="POST" action="{{ url('/admin/alertas/' . $linha['id'] . '/resolver') }}">
                                            {!! csrf_field() !!}
                                            <button type="submit" class="btn btn-secondary btn-sm">Resolver</button>
                                        </form>
                                    @else
                                        <span class="badge badge-success">Resolvida</span>
                                        <span class="block text-xs text-sand-500">{{ $linha['resolvida_por'] }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        @if(count($linhas) === 0)
                            <tr>
                                <td colspan="6" class="py-10 text-center text-sand-500">Sem alertas para este filtro.</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
