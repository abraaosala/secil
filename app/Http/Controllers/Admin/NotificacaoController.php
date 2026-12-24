<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Notifications\Enums\CanalNotificacao;
use App\Domain\Notifications\Jobs\SendNotificationJob;
use App\Infrastructure\Persistence\Eloquent\Notifications\NotificationLog;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class NotificacaoController
{
    public function __construct(
        private readonly SendNotificationJob $job,
    ) {}

    public function index(Request $request): Response
    {
        $status = trim((string) $request->query('status', ''));
        $canal = trim((string) $request->query('canal', ''));

        $query = NotificationLog::query()->orderByDesc('id');
        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($canal !== '') {
            $query->where('canal', $canal);
        }

        $logs = $query->limit(100)->get();
        $linhas = [];
        foreach ($logs as $log) {
            $linhas[] = [
                'id' => $log->id,
                'canal' => $log->canal,
                'template' => $log->template,
                'destinatario' => $log->destinatario,
                'assunto' => $log->assunto ?? '-',
                'status' => $log->status,
                'modo' => $log->modo,
                'tentativas' => $log->tentativas,
                'erro' => $log->erro,
                'enviado_em' => $log->enviado_em?->format('d/m/Y H:i:s') ?? '-',
                'created_at' => $log->created_at?->format('d/m/Y H:i:s') ?? '-',
            ];
        }

        $canais = array_map(static fn (CanalNotificacao $c): string => $c->value, CanalNotificacao::cases());

        return new Response(view('admin.notificacoes.index', [
            'linhas' => $linhas,
            'status' => $status,
            'canal' => $canal,
            'canais' => $canais,
            'contadores' => [
                'enviadas' => NotificationLog::query()->where('status', 'enviado')->count(),
                'pendentes' => NotificationLog::query()->where('status', 'pendente')->count(),
                'falhadas' => NotificationLog::query()->where('status', 'falhou')->count(),
            ],
        ]));
    }

    public function processar(): Response
    {
        $resultado = $this->job->executar();

        flash()->success(sprintf(
            'Notificações: %d enviadas, %d pendentes, %d falhadas',
            $resultado['enviadas'],
            $resultado['pendentes'],
            $resultado['falhadas'],
        ));

        return back();
    }

    public function enviarTeste(Request $request): Response
    {
        $dados = $request->validate([
            'canal' => 'required|in:whatsapp,sms,email',
            'destinatario' => 'required|string|max:180',
        ]);

        try {
            $this->job->agendar(
                canal: $dados['canal'],
                template: 'confirmacao_reserva',
                destinatario: $dados['destinatario'],
                dados: [
                    'codigoReserva' => 'TESTE01',
                    'nomePassageiro' => 'Teste de Envio',
                    'valorTotal' => 'Kz 0,00',
                    'codigoQrCode' => 'SECIL-TESTE',
                ],
                referenciaTipo: 'teste',
            );
            flash()->success('Notificação de teste registada e processada.');
        } catch (\Throwable $e) {
            flash()->error('Falha no envio de teste: '.$e->getMessage());
        }

        return back();
    }
}
