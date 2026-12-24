<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>{{ $titulo }} — Secil Marítima</title>
    <style>
        @page { margin: 20px 22px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1f2937; margin: 0; }
        .header { border-bottom: 2px solid #0f3d5e; padding-bottom: 8px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: flex-end; }
        .brand { font-size: 15px; font-weight: 700; color: #0f3d5e; letter-spacing: 0.5px; }
        .subtitle { font-size: 9px; color: #475569; margin-top: 2px; }
        .meta { font-size: 8px; color: #64748b; text-align: right; }
        h1 { margin: 0; font-size: 13px; color: #0f172a; text-transform: uppercase; }
        .filters { margin: 8px 0 12px; font-size: 8px; color: #475569; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #0f3d5e; color: #ffffff; text-align: left; padding: 6px 5px; font-size: 8px; text-transform: uppercase; }
        td { padding: 5px; border-bottom: 1px solid #e2e8f0; font-size: 8px; }
        tr:nth-child(even) td { background: #f8fafc; }
        .num { text-align: right; }
        .empty { text-align: center; padding: 24px; color: #64748b; }
        .footer { margin-top: 12px; border-top: 1px solid #cbd5e1; padding-top: 6px; font-size: 8px; color: #64748b; display: flex; justify-content: space-between; }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <div class="brand">SECIL MARÍTIMA</div>
            <div class="subtitle">Sistema de Gestão Operacional · Relatórios gerenciais</div>
        </div>
        <div class="meta">Gerado em {{ $geradoEm }}<br>{{ count($linhas) }} registo(s)</div>
    </div>

    <h1>{{ $titulo }}</h1>
    <div class="filters">
        @php
            $f = array_filter($filtros ?? [], fn ($v) => $v !== '' && $v !== null);
        @endphp
        @if (empty($f))
            Sem filtros aplicados (todos os registos).
        @else
            @foreach ($f as $k => $v)
                {{ ucfirst(str_replace('_', ' ', $k)) }}: <strong>{{ is_string($v) ? $v : (string) $v }}</strong>&nbsp;&nbsp;
            @endforeach
        @endif
    </div>

    @if (empty($linhas))
        <p class="empty">Sem dados para os filtros seleccionados.</p>
    @else
        <table>
            <thead>
                <tr>
                    @foreach ($cabecalhos as $h)
                        <th>{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($linhas as $linha)
                    <tr>
                        @foreach ($linha as $valor)
                            <td>{{ is_bool($valor) ? ($valor ? 'Sim' : 'Não') : (string) $valor }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        <span>Documento gerado automaticamente — {{ $titulo }}</span>
        <span>Página 1</span>
    </div>
</body>
</html>
