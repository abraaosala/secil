@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    $receitaDia = (int) ($m['receita']['dia'] ?? 0);
    $receitaSemana = (int) ($m['receita']['semana'] ?? 0);
    $receitaMes = (int) ($m['receita']['mes'] ?? 0);
    $fmtKz = fn (int $c) => number_format((int) floor($c / 100), 0, ',', '.') . ' Kz';
@endphp

<div class="space-y-6" x-data="dashboardOperacional()" x-init="init()">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-ocean-500">Sala de operações</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight text-ocean-900">Dashboard operacional</h1>
            <p class="mt-1 text-sm text-sand-600">Passageiros, ocupação, certificados e receita — visão viva da operação marítima.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <div class="flex items-center gap-2 rounded-full border border-sand-300 bg-sand-100/80 px-3 py-2 text-xs text-sand-600">
                <span class="relative flex h-2.5 w-2.5">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-teal-400 opacity-70"></span>
                    <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-teal-500"></span>
                </span>
                <span>Actualizado <span x-text="lastUpdated" class="font-medium text-ocean-800">{{ $m['gerado_em'] ?? '' }}</span></span>
            </div>
            <button type="button" @click="refresh()" class="btn btn-secondary" :class="loading ? 'opacity-70 pointer-events-none' : ''">
                <svg class="h-4 w-4" :class="loading ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span x-text="loading ? 'A actualizar…' : 'Actualizar'">Actualizar</span>
            </button>
            <a href="{{ url('/admin/relatorios-gerenciais') }}" class="btn btn-primary">Relatórios gerenciais</a>
        </div>
    </div>

    <!-- KPI cards -->
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card overflow-hidden">
            <div class="card-body">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-sand-500">A bordo agora</p>
                        <p class="mt-2 text-3xl font-semibold tabular-nums text-ocean-900" x-text="fmtInt(data.a_bordo_agora)">{{ number_format((int) ($m['a_bordo_agora'] ?? 0), 0, ',', '.') }}</p>
                        <p class="mt-1 text-xs text-sand-500">passageiros embarcados</p>
                    </div>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-teal-100 text-teal-700">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </div>
                </div>
                <div class="mt-4 flex items-center gap-2 text-xs">
                    <span class="inline-flex items-center gap-1 rounded-full bg-teal-50 px-2 py-0.5 font-medium text-teal-700">ao vivo</span>
                    <span class="text-sand-500">todas as viagens activas</span>
                </div>
            </div>
            <div class="h-1 w-full bg-gradient-to-r from-teal-500 to-ocean-400"></div>
        </div>

        <div class="card overflow-hidden">
            <div class="card-body">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-sand-500">Taxa de no-show</p>
                        <p class="mt-2 text-3xl font-semibold tabular-nums" :class="(data.no_show?.rate||0) > 10 ? 'text-crimson-700' : 'text-ocean-900'" x-text="fmtPct(data.no_show?.rate)">{{ number_format((float) ($m['no_show']['rate'] ?? 0), 1, ',', '.') }}%</p>
                        <p class="mt-1 text-xs text-sand-500"><span x-text="fmtInt(data.no_show?.total)">{{ (int) ($m['no_show']['total'] ?? 0) }}</span> de <span x-text="fmtInt(data.no_show?.base)">{{ (int) ($m['no_show']['base'] ?? 0) }}</span> passagens</p>
                    </div>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-crimson-50 text-crimson-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.67 18h16.66a1 1 0 00.87-1.5l-7.5-13a1 1 0 00-1.74 0z"/></svg>
                    </div>
                </div>
                <div class="mt-4 h-1.5 w-full overflow-hidden rounded-full bg-sand-200">
                    <div class="h-full rounded-full bg-crimson-500 transition-all" :style="'width:'+Math.min(100,(data.no_show?.rate||0))+'%'" style="width: {{ min(100, (float) ($m['no_show']['rate'] ?? 0)) }}%"></div>
                </div>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="card-body">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-sand-500">Certificados a vencer</p>
                        <p class="mt-2 text-3xl font-semibold tabular-nums text-ocean-900" x-text="fmtInt(data.certificados?.ate_30)">{{ (int) ($m['certificados']['ate_30'] ?? 0) }}</p>
                        <p class="mt-1 text-xs text-sand-500">nos próximos 30 dias</p>
                    </div>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    </div>
                </div>
                <div class="mt-4 flex flex-wrap gap-2 text-[11px]">
                    <span class="rounded-full bg-crimson-50 px-2 py-0.5 font-medium text-crimson-700"><span x-text="fmtInt(data.certificados?.ate_5)">{{ (int) ($m['certificados']['ate_5'] ?? 0) }}</span> em 5d</span>
                    <span class="rounded-full bg-amber-50 px-2 py-0.5 font-medium text-amber-700"><span x-text="fmtInt(data.certificados?.ate_15)">{{ (int) ($m['certificados']['ate_15'] ?? 0) }}</span> em 15d</span>
                    <span class="rounded-full bg-sand-200 px-2 py-0.5 font-medium text-sand-700"><span x-text="fmtInt(data.certificados?.vencidos)">{{ (int) ($m['certificados']['vencidos'] ?? 0) }}</span> vencidos</span>
                </div>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="card-body">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-sand-500">Receita (mês)</p>
                        <p class="mt-2 text-3xl font-semibold tabular-nums text-ocean-900" x-text="fmtKz(data.receita?.mes)">{{ $fmtKz($receitaMes) }}</p>
                        <p class="mt-1 text-xs text-sand-500">reservas confirmadas</p>
                    </div>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-ocean-100 text-ocean-700">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-3 text-xs">
                    <div class="rounded-lg bg-sand-100 px-3 py-2">
                        <p class="text-sand-500">Hoje</p>
                        <p class="mt-0.5 font-semibold text-ocean-900" x-text="fmtKz(data.receita?.dia)">{{ $fmtKz($receitaDia) }}</p>
                    </div>
                    <div class="rounded-lg bg-sand-100 px-3 py-2">
                        <p class="text-sand-500">Semana</p>
                        <p class="mt-0.5 font-semibold text-ocean-900" x-text="fmtKz(data.receita?.semana)">{{ $fmtKz($receitaSemana) }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts -->
    <div class="grid gap-6 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="card-header flex items-center justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold text-ocean-900">Ocupação — últimos 7 dias</h2>
                    <p class="mt-0.5 text-xs text-sand-500">Lugares ocupados / capacidade das viagens do dia</p>
                </div>
                <span class="rounded-full bg-ocean-50 px-2.5 py-1 text-[11px] font-medium text-ocean-700">%</span>
            </div>
            <div class="card-body">
                <div class="relative h-64"><canvas id="chartOcupacao7"></canvas></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="text-base font-semibold text-ocean-900">No-show por rota</h2>
                <p class="mt-0.5 text-xs text-sand-500">Taxa de não comparência (%)</p>
            </div>
            <div class="card-body">
                <div class="relative h-64"><canvas id="chartNoShowRota"></canvas></div>
            </div>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="card-header flex items-center justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold text-ocean-900">Receita — últimos 30 dias</h2>
                    <p class="mt-0.5 text-xs text-sand-500">Reservas confirmadas (AOA)</p>
                </div>
                <span class="rounded-full bg-teal-50 px-2.5 py-1 text-[11px] font-medium text-teal-700">Kz</span>
            </div>
            <div class="card-body">
                <div class="relative h-64"><canvas id="chartReceita30"></canvas></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold text-ocean-900">Próximas partidas</h2>
                    <p class="mt-0.5 text-xs text-sand-500">Viagens em agenda</p>
                </div>
                <a href="{{ url('/admin/viagens') }}" class="text-xs font-medium text-ocean-600 hover:text-ocean-800">Ver todas</a>
            </div>
            <div class="divide-y divide-sand-200">
                <template x-if="(data.proximas_viagens||[]).length === 0">
                    <p class="px-5 py-8 text-center text-sm text-sand-500">Sem viagens agendadas.</p>
                </template>
                <template x-for="v in (data.proximas_viagens||[])" :key="v.id">
                    <div class="flex items-center gap-3 px-5 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-ocean-900">
                                <span x-text="v.codigo"></span>
                                <span class="text-sand-400">·</span>
                                <span class="text-sand-600" x-text="(v.origem_nome||'?') + ' → ' + (v.destino_nome||'?')"></span>
                            </p>
                            <p class="mt-0.5 text-xs text-sand-500"><span x-text="v.navio_nome||'Navio'"></span> · <span x-text="fmtDate(v.data_partida)"></span></p>
                        </div>
                        <span class="badge" :class="badgeStatus(v.status)" x-text="labelStatus(v.status)"></span>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <!-- Tables -->
    <div class="grid gap-6 xl:grid-cols-2">
        <div class="card">
            <div class="card-header">
                <h2 class="text-base font-semibold text-ocean-900">Ocupação por viagem activa</h2>
                <p class="mt-0.5 text-xs text-sand-500">Viagens em operação (check-in a chegada)</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-sand-200 text-sm">
                    <thead class="bg-sand-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Viagem / Rota</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Navio</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Ocupação</th>
                            <th class="px-4 py-3 text-right text-[11px] font-semibold uppercase tracking-wider text-sand-500">%</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sand-100 bg-white">
                        <template x-if="(data.ocupacao_por_viagem||[]).length === 0">
                            <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-sand-500">Nenhuma viagem activa no momento.</td></tr>
                        </template>
                        <template x-for="v in (data.ocupacao_por_viagem||[])" :key="v.id">
                            <tr class="hover:bg-sand-50/70">
                                <td class="px-4 py-3">
                                    <p class="font-medium text-ocean-900" x-text="v.codigo"></p>
                                    <p class="text-xs text-sand-500" x-text="v.rota"></p>
                                </td>
                                <td class="px-4 py-3 text-sand-700" x-text="v.navio"></td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="h-2 w-28 overflow-hidden rounded-full bg-sand-200">
                                            <div class="h-full rounded-full transition-all" :class="v.percentual >= 90 ? 'bg-crimson-500' : (v.percentual >= 70 ? 'bg-amber-500' : 'bg-teal-500')" :style="'width:'+Math.min(100,v.percentual)+'%'"></div>
                                        </div>
                                        <span class="text-xs tabular-nums text-sand-600"><span x-text="v.embarcados"></span>/<span x-text="v.capacidade"></span></span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold tabular-nums" :class="v.percentual >= 90 ? 'text-crimson-700' : 'text-ocean-900'" x-text="fmtPct(v.percentual)"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold text-ocean-900">Certificados a vencer (30 dias)</h2>
                    <p class="mt-0.5 text-xs text-sand-500">Documentos de passageiros e tripulação</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-sand-200 text-sm">
                    <thead class="bg-sand-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Titular</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Documento</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-sand-500">Validade</th>
                            <th class="px-4 py-3 text-right text-[11px] font-semibold uppercase tracking-wider text-sand-500">Estado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sand-100 bg-white">
                        <template x-if="(data.certificados?.lista||[]).length === 0">
                            <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-sand-500">Nenhum certificado a vencer nos próximos 30 dias.</td></tr>
                        </template>
                        <template x-for="(c, idx) in (data.certificados?.lista||[])" :key="idx">
                            <tr class="hover:bg-sand-50/70">
                                <td class="px-4 py-3">
                                    <p class="font-medium text-ocean-900" x-text="c.titular"></p>
                                    <p class="text-xs text-sand-500" x-text="c.tipo"></p>
                                </td>
                                <td class="px-4 py-3 text-sand-700">
                                    <span x-text="c.documento"></span>
                                    <span class="text-sand-400" x-text="c.numero ? ' · '+c.numero : ''"></span>
                                </td>
                                <td class="px-4 py-3 tabular-nums text-sand-700" x-text="c.validade"></td>
                                <td class="px-4 py-3 text-right">
                                    <span class="badge" :class="c.dias < 0 ? 'badge-crimson' : (c.dias <= 5 ? 'badge-crimson' : (c.dias <= 15 ? 'badge-amber' : 'badge-warning'))" x-text="c.dias < 0 ? ('vencido ' + Math.abs(c.dias) + 'd') : (c.dias + ' dias')"></span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
const dashboardCharts = {};
function dashboardOperacional() {
    const initial = @json($m);
    return {
        data: initial,
        loading: false,
        lastUpdated: initial.gerado_em || '',
        timer: null,
        init() {
            this.renderCharts();
            this.timer = setInterval(() => this.refresh(), 60000);
            document.addEventListener('visibilitychange', () => {
                if (document.hidden) { clearInterval(this.timer); this.timer = null; }
                else if (!this.timer) { this.refresh(); this.timer = setInterval(() => this.refresh(), 60000); }
            });
        },
        async refresh() {
            this.loading = true;
            try {
                const res = await fetch('{{ url('/admin/dashboard/data') }}', { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const json = await res.json();
                if (json && json.data) {
                    this.data = json.data;
                    this.lastUpdated = json.data.gerado_em || this.lastUpdated;
                    this.renderCharts();
                }
            } catch (e) { console.warn('Dashboard refresh failed', e); }
            finally { this.loading = false; }
        },
        fmtInt(v) { return new Intl.NumberFormat('pt-AO').format(Number(v || 0)); },
        fmtPct(v) { return Number(v || 0).toLocaleString('pt-AO', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + '%'; },
        fmtKz(c) { const k = Math.floor(Number(c || 0) / 100); return this.fmtInt(k) + ' Kz'; },
        fmtDate(v) { if (!v) return '-'; const d = new Date(String(v).replace(' ', 'T')); if (isNaN(d.getTime())) return v; return d.toLocaleString('pt-AO', { day:'2-digit', month:'2-digit', hour:'2-digit', minute:'2-digit' }); },
        labelStatus(s) { const m = {programada:'Programada',checkin_aberto:'Check-in aberto',embarcando:'Embarcando',partida:'Partiu',em_transito:'Em trânsito',chegada:'Chegada',concluida:'Concluída',cancelada:'Cancelada'}; return m[s] || s || '-'; },
        badgeStatus(s) { const m = {programada:'badge-info',checkin_aberto:'badge-ocean',embarcando:'badge-warning',partida:'badge-success',em_transito:'badge-success',chegada:'badge-info',concluida:'badge-secondary',cancelada:'badge-crimson'}; return m[s] || 'badge-info'; },
        renderCharts() {
            if (typeof Chart === 'undefined') return;
            Chart.defaults.font.family = "'DM Sans', system-ui, sans-serif";
            Chart.defaults.color = '#5b6b73';
            this.renderOcupacao7();
            this.renderReceita30();
            this.renderNoShowRota();
        },
        renderOcupacao7() {
            const s = JSON.parse(JSON.stringify(this.data.series?.ocupacao_7_dias || {labels:[],values:[]}));
            const cfg = { type:'bar', data:{ labels:s.labels, datasets:[{ label:'Ocupação (%)', data:s.values, backgroundColor:'rgba(15,76,92,0.78)', hoverBackgroundColor:'#0f4c5c', borderRadius:6, borderSkipped:false, maxBarThickness:42 }] }, options:{ responsive:true, maintainAspectRatio:false, plugins:{ legend:{display:false}, tooltip:{callbacks:{label:(c)=>' '+c.parsed.y+'%'}} }, scales:{ x:{grid:{display:false}}, y:{beginAtZero:true, max:100, ticks:{callback:(v)=>v+'%'}, grid:{color:'rgba(15,42,51,0.06)'}} } } };
            this.upsertChart('chartOcupacao7', cfg);
        },
        renderReceita30() {
            const s = JSON.parse(JSON.stringify(this.data.series?.receita_30_dias || {labels:[],values:[]}));
            const valuesKz = (s.values||[]).map(v => Math.round(Number(v||0)/100));
            const ctx = document.getElementById('chartReceita30');
            let gradient = 'rgba(45,138,110,0.25)';
            if (ctx) { const g = ctx.getContext('2d').createLinearGradient(0,0,0,260); g.addColorStop(0,'rgba(45,138,110,0.35)'); g.addColorStop(1,'rgba(45,138,110,0.0)'); gradient = g; }
            const cfg = { type:'line', data:{ labels:s.labels, datasets:[{ label:'Receita (Kz)', data:valuesKz, borderColor:'#2d8a6e', backgroundColor:gradient, fill:true, tension:0.35, pointRadius:0, pointHoverRadius:4, borderWidth:2.5 }] }, options:{ responsive:true, maintainAspectRatio:false, interaction:{mode:'index',intersect:false}, plugins:{ legend:{display:false}, tooltip:{callbacks:{label:(c)=>' '+new Intl.NumberFormat('pt-AO').format(c.parsed.y)+' Kz'}} }, scales:{ x:{grid:{display:false}, ticks:{maxTicksLimit:10}}, y:{beginAtZero:true, ticks:{callback:(v)=>new Intl.NumberFormat('pt-AO',{notation:'compact'}).format(v)}, grid:{color:'rgba(15,42,51,0.06)'}} } } };
            this.upsertChart('chartReceita30', cfg);
        },
        renderNoShowRota() {
            const s = JSON.parse(JSON.stringify(this.data.series?.no_show_por_rota || {labels:[],values:[]}));
            const colors = ['#0f4c5c','#2d8a6e','#c89b3c','#d97757','#7a8a94','#a8b5bd'];
            const hasData = (s.labels||[]).length > 0;
            const cfg = { type:'doughnut', data:{ labels: hasData ? s.labels : ['Sem dados'], datasets:[{ data: hasData ? s.values : [1], backgroundColor: hasData ? colors : ['#e8edf0'], borderWidth:0, hoverOffset:6 }] }, options:{ responsive:true, maintainAspectRatio:false, cutout:'68%', plugins:{ legend:{ position:'bottom', labels:{ boxWidth:10, padding:12, usePointStyle:true } }, tooltip:{ callbacks:{ label:(c)=> hasData ? (' '+c.label+': '+c.parsed+'%') : ' Sem dados' } } } } };
            this.upsertChart('chartNoShowRota', cfg);
        },
        upsertChart(id, cfg) {
            const el = document.getElementById(id);
            if (!el) return;
            if (dashboardCharts[id]) { dashboardCharts[id].data = cfg.data; dashboardCharts[id].options = cfg.options; dashboardCharts[id].update('none'); }
            else { dashboardCharts[id] = new Chart(el, cfg); }
        }
    };
}
</script>
@endsection
