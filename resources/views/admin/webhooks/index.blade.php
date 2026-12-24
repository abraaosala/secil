@extends('layouts.app')

@section('title', 'Webhooks Portal Vendas')

@section('content')
@php
    $statusBadges = [
        'processado' => 'badge-success',
        'duplicado' => 'badge-info',
        'rejeitado' => 'badge-warning',
        'erro' => 'badge-error',
        'recebido' => 'badge-secondary',
    ];
@endphp

<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-3xl font-semibold text-ocean-900">Webhooks — Portal Vendas</h1>
            <p class="mt-1 text-sm text-sand-500">Receção autenticada de reservas, criação de passagens e idempotência por código.</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="badge badge-success">{{ $processados }} processados</span>
            <span class="badge badge-info">{{ $duplicados }} duplicados</span>
            <span class="badge badge-warning">{{ $rejeitados }} rejeitados</span>
        </div>
    </div>

    <div class="card">
        <div class="card-header flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-lg font-semibold text-ocean-900">Histórico (últimos 100)</h2>
            <form method="GET" action="{{ url('/admin/webhooks') }}" class="flex items-center gap-2">
                <label class="text-sm text-sand-600" for="f-status">Estado</label>
                <select id="f-status" name="status" class="select w-auto" onchange="this.form.submit()">
                    <option value="" {{ $status === '' ? 'selected' : '' }}>Todos</option>
                    <option value="processado" {{ $status === 'processado' ? 'selected' : '' }}>Processados</option>
                    <option value="duplicado" {{ $status === 'duplicado' ? 'selected' : '' }}>Duplicados</option>
                    <option value="rejeitado" {{ $status === 'rejeitado' ? 'selected' : '' }}>Rejeitados</option>
                    <option value="erro" {{ $status === 'erro' ? 'selected' : '' }}>Erros</option>
                </select>
            </form>
        </div>
        <div class="card-body p-0">
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Recebido em</th>
                            <th>Evento</th>
                            <th>Código Reserva</th>
                            <th>Estado</th>
                            <th>HTTP</th>
                            <th>Reserva / Passagem</th>
                            <th>IP</th>
                            <th>Erro</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($linhas as $linha)
                            <tr>
                                <td class="font-mono text-xs text-sand-600">{{ $linha['created_at'] }}</td>
                                <td class="font-mono text-xs">{{ $linha['evento_id'] }}</td>
                                <td class="font-mono text-xs">{{ $linha['codigo_reserva'] }}</td>
                                <td><span class="badge {{ $statusBadges[$linha['status']] ?? 'badge-secondary' }}">{{ ucfirst($linha['status']) }}</span></td>
                                <td class="text-xs">{{ $linha['http_status'] ?? '-' }}</td>
                                <td class="text-xs">{{ $linha['reserva_id'] ?? '-' }} / {{ $linha['passagem_id'] ?? '-' }}</td>
                                <td class="font-mono text-xs text-sand-600">{{ $linha['ip'] }}</td>
                                <td class="text-xs text-sand-500">{{ $linha['erro'] ?? '-' }}</td>
                            </tr>
                        @endforeach
                        @if(count($linhas) === 0)
                            <tr>
                                <td colspan="8" class="py-10 text-center text-sand-500">Sem eventos para este filtro.</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
