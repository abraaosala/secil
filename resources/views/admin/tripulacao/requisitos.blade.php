@extends('layouts.app')

@section('title', 'Tripulação Mínima - ' . $navio->nome)

@section('content')
<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-4">
            <a href="{{ url('/admin/navios/'.$navio->id) }}" class="btn btn-ghost btn-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Voltar
            </a>
            <div>
                <h1 class="text-3xl font-semibold text-ocean-900">Tripulação Mínima</h1>
                <p class="text-sm text-sand-500 mt-1">{{ $navio->nome }} - Requisitos INAMAR</p>
            </div>
        </div>
    </div>

    <!-- Criar Requisito -->
    <div class="card">
        <div class="card-header">
            <h2 class="text-lg font-semibold text-ocean-900">Adicionar/Atualizar Requisito</h2>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ url('/admin/tripulacao/navio/'.$navio->id.'/requisitos') }}" class="flex flex-col sm:flex-row gap-4">
                {!! csrf_field() !!}
                <div class="form-group flex-1">
                    <label for="cargo" class="label">Cargo <span class="text-crimson-500">*</span></label>
                    <input type="text" id="cargo" name="cargo" required class="input" maxlength="60" placeholder="Ex: comandante, marinheiro, motorista" aria-required="true">
                    @error('cargo')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                </div>
                <div class="form-group w-32">
                    <label for="quantidade_minima" class="label">Mínimo <span class="text-crimson-500">*</span></label>
                    <input type="number" id="quantidade_minima" name="quantidade_minima" value="1" required class="input" min="1" max="50" aria-required="true">
                    @error('quantidade_minima')<p class="mt-1 text-sm text-crimson-600">{{ $message }}</p>@enderror
                </div>
                <div class="form-group w-40 flex items-end">
                    <label class="label">INAMAR</label>
                    <div class="flex items-center gap-2">
                        <input type="checkbox" id="obrigatorio_inamar" name="obrigatorio_inamar" checked class="w-4 h-4 text-ocean-600 border-sand-300 rounded focus:ring-ocean-500">
                        <label for="obrigatorio_inamar" class="text-sm text-ocean-900 cursor-pointer">Obrigatório</label>
                    </div>
                </div>
                <div class="form-group flex items-end">
                    <button type="submit" class="btn btn-primary">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        <span class="hidden sm:inline">Salvar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Lista de Requisitos -->
    <div class="card">
        <div class="card-header">
            <h2 class="text-lg font-semibold text-ocean-900">Requisitos Definidos</h2>
        </div>
        <div class="card-body p-0">
            @if (empty($requisitos))
                <div class="card-body text-center py-12">
                    <svg class="mx-auto h-12 w-12 text-sand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <p class="mt-2 text-sm text-sand-500">Nenhum requisito de tripulação definido para este navio</p>
                </div>
            @else
                <div class="table-container">
                    <table class="table" role="table">
                        <thead>
                            <tr>
                                <th scope="col">Cargo</th>
                                <th scope="col" class="w-24 text-center">Mínimo</th>
                                <th scope="col" class="w-40 text-center">INAMAR</th>
                                <th scope="col" class="w-32 text-center">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($requisitos as $req)
                                <tr>
                                    <td class="font-medium text-ocean-900">{{ $req->cargo }}</td>
                                    <td class="text-center">{{ $req->quantidadeMinima }}</td>
                                    <td class="text-center">
                                        @if ($req->obrigatorioInamar)
                                            <span class="badge badge-success">Sim</span>
                                        @else
                                            <span class="badge badge-secondary">Não</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <form method="POST" action="{{ url('/admin/tripulacao/requisito/'.$req->id.'/delete') }}" class="inline">
                                            {!! csrf_field() !!}
                                            <button type="submit" class="btn btn-ghost btn-sm btn-error" onclick="return confirm('Remover este requisito?')">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <!-- Link para tripulantes embarcados -->
    <div class="card">
        <div class="card-body text-center">
            <a href="{{ url('/admin/tripulacao/viagens?navio_id='.$navio->id) }}" class="btn btn-secondary">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 3h7v7m0-7L10 14M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z" />
                </svg>
                Gerenciar Tripulantes Embarcados por Viagem
            </a>
        </div>
    </div>
</div>
@endsection