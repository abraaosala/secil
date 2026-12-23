<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Manifesto de Bordo - {{ $viagem->codigo ?? '' }}</title>
    <style>
        @page { margin: 24px 28px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; margin: 0; }
        h1, h2, h3, p { margin: 0; }
        .header { border-bottom: 2px solid #0f3d5e; padding-bottom: 10px; margin-bottom: 14px; }
        .brand { font-size: 18px; font-weight: 700; color: #0f3d5e; letter-spacing: 0.5px; }
        .subtitle { font-size: 11px; color: #475569; margin-top: 2px; }
        .title { margin-top: 10px; font-size: 15px; font-weight: 700; color: #0f172a; text-transform: uppercase; }
        .meta { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .meta td { padding: 4px 6px; vertical-align: top; }
        .meta .label { width: 18%; color: #64748b; font-size: 10px; text-transform: uppercase; }
        .meta .value { font-weight: 600; color: #0f172a; }
        .section { margin-top: 16px; }
        .section-title { font-size: 12px; font-weight: 700; color: #0f3d5e; margin-bottom: 6px; text-transform: uppercase; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; }
        table.list { width: 100%; border-collapse: collapse; font-size: 10px; }
        table.list th, table.list td { border: 1px solid #cbd5e1; padding: 5px 4px; vertical-align: top; }
        table.list th { background: #f1f5f9; color: #334155; text-transform: uppercase; font-size: 9px; text-align: left; }
        .totals { width: 100%; margin-top: 8px; border-collapse: collapse; }
        .totals td { padding: 6px; border: 1px solid #cbd5e1; background: #f8fafc; font-size: 10px; }
        .totals .k { color: #64748b; text-transform: uppercase; font-size: 9px; display: block; }
        .totals .v { font-weight: 700; color: #0f172a; font-size: 12px; }
        .status-embarcado { color: #166534; font-weight: 700; }
        .status-confirmada, .status-emitida { color: #92400e; font-weight: 700; }
        .status-no_show, .status-cancelada { color: #991b1b; font-weight: 700; }
        .footer { margin-top: 18px; font-size: 9px; color: #64748b; border-top: 1px solid #cbd5e1; padding-top: 8px; }
        .signatures { margin-top: 28px; width: 100%; }
        .signatures td { width: 50%; padding-top: 24px; text-align: center; font-size: 10px; color: #334155; }
        .line { border-top: 1px solid #334155; margin: 0 24px 4px 24px; }
        .muted { color: #64748b; }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">SECIL MARÍTIMA</div>
        <div class="subtitle">Operação de Transporte Marítimo de Passageiros · Angola</div>
        <div class="title">Manifesto de Bordo / Lista de Passageiros</div>
        <table class="meta">
            <tr>
                <td class="label">Código da viagem</td>
                <td class="value">{{ $viagem->codigo ?? '-' }}</td>
                <td class="label">Estado</td>
                <td class="value">{{ ucfirst(str_replace('_', ' ', $viagem->status ?? '-')) }}</td>
            </tr>
            <tr>
                <td class="label">Navio</td>
                <td class="value">{{ $navio->nome ?? ('#'.$viagem->navioId) }} @if(!empty($navio?->imo)) (IMO {{ $navio->imo }}) @endif</td>
                <td class="label">Bandeira</td>
                <td class="value">{{ $navio->bandeira ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Origem</td>
                <td class="value">{{ $portoOrigem->nome ?? $viagem->portoOrigemId }} ({{ $portoOrigem->cidade ?? '-' }})</td>
                <td class="label">Destino</td>
                <td class="value">{{ $portoDestino->nome ?? $viagem->portoDestinoId }} ({{ $portoDestino->cidade ?? '-' }})</td>
            </tr>
            <tr>
                <td class="label">Partida</td>
                <td class="value">{{ $viagem->dataPartida?->format('d/m/Y H:i') ?? '-' }}</td>
                <td class="label">Chegada prevista</td>
                <td class="value">{{ $viagem->dataChegadaPrevista?->format('d/m/Y H:i') ?? '-' }}</td>
            </tr>
        </table>
    </div>

    <table class="totals">
        <tr>
            <td><span class="k">Passagens</span><span class="v">{{ $totais['passagens'] ?? 0 }}</span></td>
            <td><span class="k">Embarcados</span><span class="v">{{ $totais['embarcados'] ?? 0 }}</span></td>
            <td><span class="k">Pendentes</span><span class="v">{{ $totais['pendentes'] ?? 0 }}</span></td>
            <td><span class="k">Desembarcados</span><span class="v">{{ $totais['desembarcados'] ?? 0 }}</span></td>
            <td><span class="k">No-show</span><span class="v">{{ $totais['no_show'] ?? 0 }}</span></td>
            <td><span class="k">Tripulantes</span><span class="v">{{ $totais['tripulantes'] ?? 0 }}</span></td>
            <td><span class="k">Bagagens</span><span class="v">{{ $totais['bagagens'] ?? 0 }} ({{ number_format((float)($totais['peso_bagagens_kg'] ?? 0), 1, ',', '.') }} kg)</span></td>
        </tr>
    </table>

    <div class="section">
        <div class="section-title">Passageiros</div>
        <table class="list">
            <thead>
                <tr>
                    <th style="width:28px;">#</th>
                    <th>Nome do passageiro</th>
                    <th style="width:110px;">Documento</th>
                    <th style="width:70px;">Classe</th>
                    <th style="width:55px;">Assento</th>
                    <th style="width:45px;">Bag.</th>
                    <th style="width:55px;">Peso kg</th>
                    <th style="width:75px;">Estado</th>
                </tr>
            </thead>
            <tbody>
                @forelse($passagens as $i => $p)
                    @php
                        $doc = $p->documentoUsado;
                        $docTexto = $doc ? (($doc->tipo ?? '') . ' ' . ($doc->numero ?? '')) : '-';
                        $peso = 0.0;
                        foreach ($p->bagagens as $b) { $peso += (float) $b->peso_kg; }
                        $status = (string) $p->status;
                    @endphp
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $p->passageiro?->nome_completo ?? '-' }}</td>
                        <td>{{ trim($docTexto) !== '' ? $docTexto : '-' }}</td>
                        <td>{{ ucfirst((string) $p->classe) }}</td>
                        <td>{{ $p->assento_camarote ?: '-' }}</td>
                        <td class="text-right">{{ $p->bagagens->count() }}</td>
                        <td class="text-right">{{ number_format($peso, 1, ',', '.') }}</td>
                        <td class="status-{{ $status }}">{{ ucfirst(str_replace('_', ' ', $status)) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="muted" style="text-align:center; padding: 14px;">Sem passagens registadas para esta viagem.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="section">
        <div class="section-title">Tripulação embarcada</div>
        <table class="list">
            <thead>
                <tr>
                    <th style="width:28px;">#</th>
                    <th>Nome</th>
                    <th style="width:140px;">Cargo</th>
                    <th style="width:130px;">Documento / Registo</th>
                    <th style="width:90px;">Validação INAMAR</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tripulantes as $i => $t)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $t->nome_completo }}</td>
                        <td>{{ $t->cargo }}</td>
                        <td>{{ trim(($t->documento_tipo ?? '') . ' ' . ($t->documento_numero ?? '')) ?: ($t->numero_registro ?: '-') }}</td>
                        <td>{{ $t->validado_inamar ? 'Validado' : 'Pendente' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted" style="text-align:center; padding: 14px;">Sem tripulação registada para esta viagem.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <table class="signatures">
        <tr>
            <td>
                <div class="line"></div>
                Responsável de Terminal / Check-in
            </td>
            <td>
                <div class="line"></div>
                Comandante / Responsável INAMAR
            </td>
        </tr>
    </table>

    <div class="footer">
        Gerado em {{ $geradoEm ?? now()->format('d/m/Y H:i:s') }} · Secil Marítima · Documento operacional para controlo de embarque e reporte INAMAR.
    </div>
</body>
</html>
