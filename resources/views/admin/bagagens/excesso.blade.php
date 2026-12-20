@extends('layouts.app')

@section('title', 'Excesso de Bagagem')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
        <div>
            <a href="{{ url('/admin/passagens/' . $passagem->id) }}" class="btn btn-ghost btn-sm mb-4 inline-flex">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Voltar à Passagem
            </a>
            <h1 class="text-3xl font-semibold text-ocean-900">Excesso de Bagagem</h1>
            <p class="text-sm text-sand-500 mt-1">Passagem: <span class="font-mono">{{ $passagem->qrCode }}</span></p>
        </div>
    </div>

    <div class="max-w-2xl">
        <div class="card">
            <div class="card-header">
                <h2 class="text-lg font-semibold">Resumo de Excesso</h2>
            </div>
            <div class="card-body">
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Excesso Total</dt>
                        <dd class="mt-1 text-2xl font-semibold text-ocean-900">{{ number_format($excessoTotal, 1) }} kg</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-sand-500 uppercase tracking-wider">Taxa Estimada</dt>
                        <dd class="mt-1 text-2xl font-semibold {{ $taxaTotal->kwanzas > 0 ? 'text-rust-600' : 'text-emerald-600' }}">
                            {{ number_format($taxaTotal->kwanzas, 0, ',', '.') }} AOA
                        </dd>
                    </div>
                </dl>

                @if ($excessoTotal > 0)
                    <div class="alert alert-warning mt-6">
                        <p class="font-medium">Atenção: esta passagem possui excesso de bagagem.</p>
                        <p class="text-sm mt-1">A taxa deve ser cobrada antes do embarque conforme política da companhia.</p>
                    </div>
                @else
                    <div class="alert alert-success mt-6">
                        <p class="font-medium">Nenhum excesso de bagagem detectado.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection