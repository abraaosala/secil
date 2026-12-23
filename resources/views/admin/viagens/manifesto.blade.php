@extends('layouts.app')

@section('title', 'Manifesto de Bordo - ' . ($viagem->codigo ?? 'Viagem'))

@section('content')
@php
    $passagensRows = [];
    foreach ($passagens as $p) {
        $doc = $p->documentoUsado;
        $passagensRows[] = [
            'id' => $p->id,
            'passageiro' => $p->passageiro?->nome_completo ?? '-',
            'documento' => $doc ? trim(($doc->tipo ?? '') . ' ' . ($doc->numero ?? '')) : '-',
            'classe' => $p->classe,
            'assento' => $p->assento_camarote ?: '-',
            'status' => $p->status,
            'bagagens' => $p->bagagens->count(),
            'peso_bagagens' => (float) $p->bagagens->sum('peso_kg'),
        ];
    }

    $tripulantesRows = [];
    foreach ($tripulantes as $t) {
        $tripulantesRows[] = [
            'id' => $t->id,
            'nome' => $t->nome_completo,
            'cargo' => $t->cargo,
            'documento' => trim(($t->documento_tipo ?? '') . ' ' . ($t->documento_numero ?? '')),
            'validado_inamar' => (bool) $t->validado_inamar,
        ];
    }

    $relatorioBadges = [
        'pendente' => 'badge-warning',
        'enviado' => 'badge-info',
        'aceite' => 'badge-success',
        'rejeitado' => 'badge-error',
    ];
    $relatorioInicial = null;
    if ($ultimoRelatorio) {
        $relatorioInicial = [
            'id' => $ultimoRelatorio->id,
            'codigo' => $ultimoRelatorio->codigo,
            'status' => $ultimoRelatorio->status->value,
            'status_label' => $ultimoRelatorio->status->label(),
            'protocolo_inamar' => $ultimoRelatorio->protocoloInamar,
            'hash_sha256' => $ultimoRelatorio->hashSha256,
            'assinatura_sha256' => $ultimoRelatorio->assinaturaSha256,
            'gerado_em' => $ultimoRelatorio->geradoEm?->format('d/m/Y H:i:s'),
            'enviado_em' => $ultimoRelatorio->enviadoEm?->format('d/m/Y H:i:s'),
        ];
    }
@endphp

<div class="space-y-6" x-data="manifestoBordo({
    dadosUrl: '{{ url('/admin/viagens/' . $viagem->id . '/manifesto/dados') }}',
    initial: {
        totais: @json($totais),
        passagens: @json($passagensRows),
        tripulantes: @json($tripulantesRows),
        relatorio: @json($relatorioInicial),
        atualizado_em: '{{ now()->format('H:i:s') }}'
    }
})" x-init="start()">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div class="flex items-start gap-4">
            <a href="{{ url('/admin/viagens/' . $viagem->id) }}" class="btn btn-ghost btn-sm mt-1">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Voltar
            </a>
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-sand-500">Operação / INAMAR</p>
                <h1 class="text-3xl font-semibold text-ocean-900">Manifesto de Bordo</h1>
                <p class="mt-1 text-sm text-sand-600">
                    Viagem <span class="font-mono font-medium text-ocean-900">{{ $viagem->codigo }}</span>
                    <span class="mx-2 text-sand-400">•</span>
                    {{ $navio->nome ?? ('Navio #'.$viagem->navioId) }}
                    <span class="mx-2 text-sand-400">•</span>
                    {{ $portoOrigem->nome ?? $viagem->portoOrigemId }} → {{ $portoDestino->nome ?? $viagem->portoDestinoId }}
                </p>
                <p class="mt-1 text-xs text-sand-500">
                    Partida: {{ $viagem->dataPartida?->format('d/m/Y H:i') ?? '-' }}
                    @if($viagem->dataChegadaPrevista)
                        <span class="mx-2 text-sand-300">|</span> Chegada prevista: {{ $viagem->dataChegadaPrevista->format('d/m/Y H:i') }}
                    @endif
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div class="mr-2 text-xs text-sand-500">
                <span class="inline-flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full" :class="loading ? 'bg-amber-400 animate-pulse' : 'bg-emerald-500'"></span>
                    Atualizado às <span class="font-mono" x-text="atualizadoEm"></span>
                </span>
            </div>
            <button type="button" class="btn btn-secondary btn-sm" @click="refresh()" :disabled="loading">
                <svg class="w-4 h-4" :class="loading ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                Atualizar
            </button>
            <a href="{{ url('/admin/viagens/' . $viagem->id . '/manifesto/pdf') }}" target="_blank" class="btn btn-primary btn-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                PDF INAMAR
            </a>
            <form method="POST" action="{{ url('/admin/viagens/' . $viagem->id . '/manifesto/enviar') }}">
                {!! csrf_field() !!}
                <button type="submit" class="btn btn-secondary btn-sm">Gerar e Enviar INAMAR</button>
            </form>
            <a href="{{ url('/admin/relatorios') }}" class="btn btn-ghost btn-sm">Relatórios</a>
        </div>
    </div>

    <div class="card">
        <div class="card-header flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-ocean-900">Relatório de Bordo / INAMAR</h2>
                <p class="text-sm text-sand-500">Assinatura SHA256 do manifesto e estado do envio à autoridade marítima.</p>
            </div>
            <form method="POST" action="{{ url('/admin/viagens/' . $viagem->id . '/manifesto/relatorio') }}">
                {!! csrf_field() !!}
                <button type="submit" class="btn btn-primary btn-sm">Gerar nova versão</button>
            </form>
        </div>
        <div class="card-body" x-show="relatorio">
            <template x-if="relatorio">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <p class="text-xs uppercase tracking-wide text-sand-500">Código</p>
                        <p class="mt-1 font-mono text-sm font-medium text-ocean-900" x-text="relatorio.codigo"></p>
                        <a :href="'/admin/relatorios/' + relatorio.id" class="text-xs text-ocean-700 hover:underline">Ver detalhes</a>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-sand-500">Estado INAMAR</p>
                        <p class="mt-1"><span class="badge" :class="statusRelatorioClass(relatorio.status)" x-text="relatorio.status_label"></span></p>
                        <p class="mt-1 text-xs text-sand-500" x-text="'Protocolo: ' + (relatorio.protocolo_inamar || '-')"></p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-sand-500">Hash SHA256</p>
                        <p class="mt-1 font-mono text-[11px] text-ocean-900 break-all" x-text="relatorio.hash_sha256"></p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-sand-500">Datas</p>
                        <p class="mt-1 text-xs text-sand-600">Gerado: <span x-text="relatorio.gerado_em || '-'"></span></p>
                        <p class="text-xs text-sand-600">Enviado: <span x-text="relatorio.enviado_em || '-'"></span></p>
                    </div>
                </div>
            </template>
        </div>
        <div class="card-body" x-show="!relatorio">
            <p class="text-sm text-sand-500">Ainda não foi gerado nenhum relatório assinado para esta viagem.</p>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-8">
        <div class="card"><div class="card-body py-4"><p class="text-xs uppercase tracking-wide text-sand-500">Passagens</p><p class="mt-1 text-2xl font-semibold text-ocean-900" x-text="totais.passagens"></p></div></div>
        <div class="card"><div class="card-body py-4"><p class="text-xs uppercase tracking-wide text-sand-500">Embarcados</p><p class="mt-1 text-2xl font-semibold text-emerald-700" x-text="totais.embarcados"></p></div></div>
        <div class="card"><div class="card-body py-4"><p class="text-xs uppercase tracking-wide text-sand-500">Pendentes</p><p class="mt-1 text-2xl font-semibold text-amber-700" x-text="totais.pendentes"></p></div></div>
        <div class="card"><div class="card-body py-4"><p class="text-xs uppercase tracking-wide text-sand-500">Desembarc.</p><p class="mt-1 text-2xl font-semibold text-ocean-700" x-text="totais.desembarcados"></p></div></div>
        <div class="card"><div class="card-body py-4"><p class="text-xs uppercase tracking-wide text-sand-500">No-show</p><p class="mt-1 text-2xl font-semibold text-crimson-700" x-text="totais.no_show"></p></div></div>
        <div class="card"><div class="card-body py-4"><p class="text-xs uppercase tracking-wide text-sand-500">Tripulantes</p><p class="mt-1 text-2xl font-semibold text-ocean-900" x-text="totais.tripulantes"></p></div></div>
        <div class="card"><div class="card-body py-4"><p class="text-xs uppercase tracking-wide text-sand-500">Bagagens</p><p class="mt-1 text-2xl font-semibold text-ocean-900" x-text="totais.bagagens"></p></div></div>
        <div class="card"><div class="card-body py-4"><p class="text-xs uppercase tracking-wide text-sand-500">Peso total</p><p class="mt-1 text-2xl font-semibold text-ocean-900"><span x-text="formatPeso(totais.peso_bagagens_kg)"></span><span class="text-sm font-normal text-sand-500"> kg</span></p></div></div>
    </div>

    <div class="card">
        <div class="card-header flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-ocean-900">Passageiros / Manifesto</h2>
                <p class="text-sm text-sand-500">Lista operacional para controlo de embarque e reporte INAMAR.</p>
            </div>
            <div class="flex items-center gap-2">
                <label class="text-sm text-sand-600" for="filtro-status">Estado</label>
                <select id="filtro-status" class="select w-auto" x-model="filtroStatus">
                    <option value="">Todos</option>
                    <option value="embarcado">Embarcado</option>
                    <option value="confirmada">Confirmada</option>
                    <option value="emitida">Emitida</option>
                    <option value="desembarcado">Desembarcado</option>
                    <option value="no_show">No-show</option>
                    <option value="cancelada">Cancelada</option>
                </select>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Passageiro</th>
                            <th>Documento</th>
                            <th>Classe</th>
                            <th>Assento</th>
                            <th>Bagagens</th>
                            <th>Peso (kg)</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(p, idx) in passagensFiltradas()" :key="p.id">
                            <tr>
                                <td class="text-sand-500" x-text="idx + 1"></td>
                                <td class="font-medium text-ocean-900" x-text="p.passageiro"></td>
                                <td class="font-mono text-xs" x-text="p.documento"></td>
                                <td x-text="formatClasse(p.classe)"></td>
                                <td class="font-mono" x-text="p.assento"></td>
                                <td x-text="p.bagagens"></td>
                                <td x-text="formatPeso(p.peso_bagagens)"></td>
                                <td>
                                    <span class="badge" :class="statusClass(p.status)" x-text="statusLabel(p.status)"></span>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="passagensFiltradas().length === 0">
                            <td colspan="8" class="py-10 text-center text-sand-500">Nenhuma passagem encontrada para este filtro.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="text-lg font-semibold text-ocean-900">Tripulação Embarcada</h2>
            <p class="text-sm text-sand-500">Tripulantes registados para a viagem (validação INAMAR).</p>
        </div>
        <div class="card-body p-0">
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nome</th>
                            <th>Cargo</th>
                            <th>Documento</th>
                            <th>Validação INAMAR</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(t, idx) in tripulantes" :key="t.id">
                            <tr>
                                <td class="text-sand-500" x-text="idx + 1"></td>
                                <td class="font-medium text-ocean-900" x-text="t.nome"></td>
                                <td x-text="t.cargo"></td>
                                <td class="font-mono text-xs" x-text="t.documento || '-'"></td>
                                <td>
                                    <span class="badge" :class="t.validado_inamar ? 'badge-success' : 'badge-warning'" x-text="t.validado_inamar ? 'Validado' : 'Pendente'"></span>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="tripulantes.length === 0">
                            <td colspan="5" class="py-10 text-center text-sand-500">Nenhum tripulante registado para esta viagem.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-ocean-900">Auditoria de Check-in/out</h2>
                <p class="text-sm text-sand-500">Últimas operações registadas nesta viagem (quem, quando, terminal e motivo).</p>
            </div>
            <a href="{{ url('/admin/auditoria?viagem_id=' . $viagem->id) }}" class="btn btn-ghost btn-sm">Ver auditoria completa</a>
        </div>
        <div class="card-body p-0">
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Quando</th>
                            <th>Ação</th>
                            <th>Terminal / Origem</th>
                            <th>Operador</th>
                            <th>Motivo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($auditorias as $aud)
                            <tr>
                                <td class="font-mono text-xs text-sand-600">{{ $aud->ocorridoEm?->format('d/m/Y H:i:s') ?? '-' }}</td>
                                <td class="text-sm font-medium">{{ $aud->acao->label() }}</td>
                                <td class="text-xs">{{ $aud->terminal ?? '-' }} <span class="text-sand-500">({{ $aud->origem }})</span></td>
                                <td class="text-sm">{{ $aud->operador ?? '-' }}</td>
                                <td class="text-xs text-sand-600">{{ $aud->motivo ?? '-' }}</td>
                            </tr>
                        @endforeach
                        @if(count($auditorias) === 0)
                            <tr>
                                <td colspan="5" class="py-10 text-center text-sand-500">Sem ações de check-in/out registadas até ao momento.</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function manifestoBordo(config) {
    return {
        dadosUrl: config.dadosUrl,
        totais: config.initial.totais || {},
        passagens: config.initial.passagens || [],
        tripulantes: config.initial.tripulantes || [],
        relatorio: config.initial.relatorio || null,
        atualizadoEm: config.initial.atualizado_em || '',
        filtroStatus: '',
        loading: false,
        timer: null,
        start() {
            this.timer = setInterval(() => this.refresh(), 30000);
        },
        async refresh() {
            if (this.loading) return;
            this.loading = true;
            try {
                const res = await fetch(this.dadosUrl, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) throw new Error('Falha ao carregar manifesto');
                const data = await res.json();
                this.totais = data.totais || this.totais;
                this.passagens = data.passagens || [];
                this.tripulantes = data.tripulantes || [];
                this.relatorio = data.relatorio || null;
                this.atualizadoEm = data.atualizado_em || this.atualizadoEm;
            } catch (e) {
                console.error(e);
            } finally {
                this.loading = false;
            }
        },
        passagensFiltradas() {
            if (!this.filtroStatus) return this.passagens;
            return this.passagens.filter(p => p.status === this.filtroStatus);
        },
        statusClass(status) {
            const map = {
                embarcado: 'badge-success',
                desembarcado: 'badge-ocean',
                confirmada: 'badge-info',
                emitida: 'badge-warning',
                no_show: 'badge-error',
                cancelada: 'badge-secondary'
            };
            return map[status] || 'badge-secondary';
        },
        statusLabel(status) {
            const map = {
                embarcado: 'Embarcado',
                desembarcado: 'Desembarcado',
                confirmada: 'Confirmada',
                emitida: 'Emitida',
                no_show: 'No-show',
                cancelada: 'Cancelada'
            };
            return map[status] || status;
        },
        formatClasse(value) {
            if (!value) return '-';
            return value.charAt(0).toUpperCase() + value.slice(1);
        },
        statusRelatorioClass(status) {
            const map = {
                pendente: 'badge-warning',
                enviado: 'badge-info',
                aceite: 'badge-success',
                rejeitado: 'badge-error'
            };
            return map[status] || 'badge-secondary';
        },
        formatPeso(value) {
            const n = Number(value || 0);
            return n.toLocaleString('pt-AO', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
        }
    };
}
</script>
@endsection

