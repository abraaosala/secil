<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Infrastructure\Persistence\Eloquent\Integrations\WebhookLog;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class WebhookLogController
{
    public function index(Request $request): Response
    {
        $status = trim((string) $request->query('status', ''));
        $query = WebhookLog::query()->orderByDesc('id');
        if ($status !== '') {
            $query->where('status', $status);
        }

        $linhas = [];
        foreach ($query->limit(100)->get() as $log) {
            $linhas[] = [
                'id' => $log->id,
                'evento_id' => $log->evento_id ?? '-',
                'codigo_reserva' => $log->codigo_reserva ?? '-',
                'status' => $log->status,
                'http_status' => $log->http_status,
                'ip' => $log->ip ?? '-',
                'erro' => $log->erro,
                'reserva_id' => $log->reserva_id,
                'passagem_id' => $log->passagem_id,
                'created_at' => $log->created_at?->format('d/m/Y H:i:s') ?? '-',
            ];
        }

        return new Response(view('admin.webhooks.index', [
            'linhas' => $linhas,
            'status' => $status,
            'processados' => WebhookLog::query()->where('status', 'processado')->count(),
            'duplicados' => WebhookLog::query()->where('status', 'duplicado')->count(),
            'rejeitados' => WebhookLog::query()->where('status', 'rejeitado')->count(),
        ]));
    }
}
