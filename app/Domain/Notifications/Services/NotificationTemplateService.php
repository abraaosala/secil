<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Services;

use App\Domain\Shared\DomainException;
use eftec\bladeone\BladeOne;

final class NotificationTemplateService
{
    private readonly BladeOne $blade;

    public function __construct(?BladeOne $blade = null)
    {
        $base = dirname(__DIR__, 4);
        $this->blade = $blade ?? new BladeOne(
            $base.'/resources/views',
            $base.'/storage/framework/views',
            BladeOne::MODE_AUTO,
        );
    }

    /**
     * @param  array<string, mixed>  $dados
     * @return array{assunto: string, mensagem: string}
     */
    public function renderizar(string $template, array $dados = []): array
    {
        $nome = 'notifications.'.$template;

        if (! is_file(dirname(__DIR__, 4).'/resources/views/notifications/'.$template.'.blade.php')) {
            throw new DomainException('Template de notificação inexistente: '.$template);
        }

        $texto = trim($this->blade->run($nome, $dados));
        $linhas = preg_split('/\R/', $texto) ?: [];
        $assunto = trim((string) ($dados['assunto'] ?? ($linhas[0] ?? 'Secil Marítima')));
        $mensagem = trim(preg_replace('/^.+?\R/', '', $texto) ?? $texto);
        if ($mensagem === '') {
            $mensagem = $assunto;
        }

        return [
            'assunto' => mb_substr($assunto, 0, 180),
            'mensagem' => mb_substr($mensagem, 0, 4000),
        ];
    }
}
