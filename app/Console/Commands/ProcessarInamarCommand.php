<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Checkin\Jobs\ProcessarRelatoriosBordoJob;
use App\Domain\Checkin\ValueObjects\CheckinContexto;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'inamar:processar',
    description: 'Gera/envia relatórios de bordo pendentes e processa alertas operacionais INAMAR',
)]
final class ProcessarInamarCommand extends Command
{
    public function __construct(
        private readonly ProcessarRelatoriosBordoJob $job,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $resultado = $this->job->executar(CheckinContexto::paraJob('Comando inamar:processar'));

        $output->writeln(sprintf(
            '<info>Relatórios gerados: %d | enviados: %d | respostas: %d | alertas: %d</info>',
            $resultado['gerados'],
            $resultado['enviados'],
            $resultado['respostas'],
            $resultado['alertas'],
        ));

        return Command::SUCCESS;
    }
}
