@extends('layouts.app')

@section('title', 'Relatórios de Bordo / INAMAR')

@section('content')
@php
    $statusBadges = [
        'pendente' => 'badge-warning',
        'enviado' => 'badge-info',
        'aceite' => 'badge-success',
        'rejeitado' => 'badge-error',
    ];
@endphp

<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-3xl font-semibold text-ocean-900">Relatórios de Bordo</h1>
            <p class="mt-1 text-sm text-sand-500">Manifesto assinado com SHA256, estados de envio INAMAR e processamento periódico.</p>
        </div>
        <form method="POST" action="{{ url('/admin/relatorios/processar') }}">
            {!! csrf_field() !!}
            <button type="submit" class="btn btn-primary">Processar INAMAR</button>
        </form>
    </div>

    <div class="card">
        <div class="card-header flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-lg font-semibold text-ocean-900">Histórico de Relatórios ({{ $total }})</h2>
            <form method="GET" action="{{ url('/admin/relatorios') }}" class="flex items-center gap-2">
                <label class="text-sm text-sand-600" for="f-status">Estado</label>
                <select id="f-status" name="status" class="select w-auto" onchange="this.form.submit()">
                    <option value="">Todos</option>
                    @foreach($statuses as $valor => $rotulo)
                        <option value="{{ $valor }}" {{ $status === $valor ? 'selected' : '' }}>{{ $rotulo }}</option>
                    @endforeach
                </select>
            </form>
        </div>
        <div class="card-body p-0">
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Viagem</th>
                            <th>Estado INAMAR</th>
                            <th>Assinatura</th>
                            <th>Gerado por / em</th>
                            <th>Protocolo</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($linhas as $linha)
                            <tr>
                                <td>
                                    <a href="{{ url('/admin/relatorios/' . $linha['id']) }}" class="font-mono text-xs font-medium text-ocean-700 hover:underline">{{ $linha['codigo'] }}</a>
                                    <span class="block text-xs text-sand-500">v{{ $linha['versao'] }} · {{ $linha['hash_resumido'] }}</span>
                                </td>
                                <td class="text-sm">{{ $linha['viagem_codigo'] }}</td>
                                <td><span class="badge {{ $statusBadges[$linha['status']] ?? 'badge-secondary' }}">{{ $linha['status_label'] }}</span></td>
                                <td>
                                    @if($linha['assinatura_valida'])
                                        <span class="badge badge-success">Válida</span>
                                    @else
                                        <span class="badge badge-error">Inválida</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="text-sm">{{ $linha['gerado_por'] }}</span>
                                    <span class="block text-xs text-sand-500">{{ $linha['gerado_em'] }}</span>
                                </td>
                                <td class="font-mono text-xs">{{ $linha['protocolo_inamar'] }}</td>
                                <td>
                                    <a href="{{ url('/admin/relatorios/' . $linha['id']) }}" class="btn btn-ghost btn-sm">Detalhes</a>
                                </td>
                            </tr>
                        @endforeach
                        @if(count($linhas) === 0)
                            <tr>
                                <td colspan="7" class="py-10 text-center text-sand-500">Nenhum relatório gerado. Processe a fila INAMAR ou gere a partir do manifesto de bordo.</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
