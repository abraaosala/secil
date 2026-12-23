@extends('layouts.app')

@section('title', 'Relatório ' . $relatorio->codigo)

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
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <a href="{{ url('/admin/relatorios') }}" class="btn btn-ghost btn-sm mb-4 inline-flex">Voltar</a>
            <h1 class="text-3xl font-semibold text-ocean-900 font-mono">{{ $relatorio->codigo }}</h1>
            <p class="mt-1 text-sm text-sand-500">
                Viagem {{ $viagem?->codigo ?? ('#' . $relatorio->viagemId) }} · Versão {{ $relatorio->versao }} ·
                <span class="badge {{ $statusBadges[$relatorio->status->value] ?? 'badge-secondary' }}">{{ $status_label }}</span>
            </p>
        </div>
        @if($relatorio->podeEnviar())
            <form method="POST" action="{{ url('/admin/relatorios/' . $relatorio->id . '/enviar') }}">
                {!! csrf_field() !!}
                <button type="submit" class="btn btn-primary">Enviar à INAMAR</button>
            </form>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div class="card">
            <div class="card-header">
                <h2 class="text-lg font-semibold text-ocean-900">Integridade e Envio</h2>
            </div>
            <div class="card-body space-y-3 text-sm">
                <div class="flex items-center justify-between">
                    <span class="text-sand-500">Assinatura SHA256</span>
                    @if($assinatura_valida)
                        <span class="badge badge-success">Válida</span>
                    @else
                        <span class="badge badge-error">Inválida</span>
                    @endif
                </div>
                <div>
                    <span class="text-sand-500 block text-xs">Hash SHA256 do payload</span>
                    <code class="font-mono text-xs break-all">{{ $relatorio->hashSha256 }}</code>
                </div>
                <div>
                    <span class="text-sand-500 block text-xs">Assinatura HMAC-SHA256</span>
                    <code class="font-mono text-xs break-all">{{ $relatorio->assinaturaSha256 }}</code>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-sand-500">Gerado</span>
                    <span>{{ $relatorio->geradoPor ?? '-' }} · {{ $relatorio->geradoEm?->format('d/m/Y H:i:s') ?? '-' }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-sand-500">Enviado</span>
                    <span>{{ $relatorio->enviadoEm?->format('d/m/Y H:i:s') ?? '-' }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-sand-500">Protocolo INAMAR</span>
                    <span class="font-mono">{{ $relatorio->protocoloInamar ?? '-' }}</span>
                </div>
                @if($relatorio->respostaInamar)
                    <div>
                        <span class="text-sand-500 block text-xs">Resposta INAMAR</span>
                        <pre class="text-xs bg-sand-100 p-3 rounded overflow-x-auto">{{ $relatorio->respostaInamar }}</pre>
                    </div>
                @endif
                @if($relatorio->erroEnvio)
                    <div>
                        <span class="text-crimson-700 block text-xs">Erro de envio</span>
                        <p class="text-xs">{{ $relatorio->erroEnvio }}</p>
                    </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="text-lg font-semibold text-ocean-900">Registar Resposta INAMAR</h2>
                <p class="text-sm text-sand-500">Usado em simulações ou quando o protocolo é confirmado fora do sistema.</p>
            </div>
            <div class="card-body">
                @if($relatorio->aguardaResposta())
                    <form method="POST" action="{{ url('/admin/relatorios/' . $relatorio->id . '/resposta') }}" class="space-y-4 max-w-[640px]">
                        {!! csrf_field() !!}
                        <div>
                            <label class="label" for="estado">Estado</label>
                            <select id="estado" name="status" class="select w-full" required>
                                <option value="aceite">Aceite</option>
                                <option value="rejeitado">Rejeitado</option>
                            </select>
                        </div>
                        <div>
                            <label class="label" for="motivo">Motivo / Observação</label>
                            <textarea id="motivo" name="motivo" class="input w-full" rows="3"></textarea>
                        </div>
                        <div class="flex justify-center">
                            <button type="submit" class="btn btn-primary">Registar resposta</button>
                        </div>
                    </form>
                @else
                    <p class="text-sm text-sand-500">Este relatório não está a aguardar resposta da INAMAR.</p>
                @endif
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="text-lg font-semibold text-ocean-900">Resumo do Payload Assinado</h2>
        </div>
        <div class="card-body">
            <pre class="text-xs bg-sand-100 p-4 rounded overflow-x-auto">{{ json_encode($relatorio->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
        </div>
    </div>
</div>
@endsection
