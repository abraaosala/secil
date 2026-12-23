<?php

declare(strict_types=1);

namespace App\Domain\Shared\Enums;

enum TipoAlertaOperacional: string
{
    case RELATORIO_PENDENTE = 'relatorio_pendente';
    case RELATORIO_REJEITADO = 'relatorio_rejeitado';
    case ASSINATURA_INVALIDA = 'assinatura_invalida';
    case TRIPULACAO_NAO_VALIDADA = 'tripulacao_nao_validada';

    public function label(): string
    {
        return match ($this) {
            self::RELATORIO_PENDENTE => 'Relatório pendente de envio',
            self::RELATORIO_REJEITADO => 'Relatório rejeitado pela INAMAR',
            self::ASSINATURA_INVALIDA => 'Assinatura SHA256 inválida',
            self::TRIPULACAO_NAO_VALIDADA => 'Tripulação por validar INAMAR',
        };
    }
}
