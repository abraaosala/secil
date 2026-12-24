<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Notifications\Jobs\SendNotificationJob;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'notifications:processar',
    description: 'Processa envio e retry de notificações pendentes (WhatsApp/SMS/Email)',
)]
final class ProcessarNotificacoesCommand extends Command
{
    public function __construct(
        private readonly SendNotificationJob $job,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('limite', null, InputOption::VALUE_REQUIRED, 'Máximo de notificações por execução', '50');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $limite = (int) $input->getOption('limite');
        $resultado = $this->job->executar($limite > 0 ? $limite : 50);

        $output->writeln(sprintf(
            '<info>Enviadas: %d | pendentes: %d | falhadas: %d</info>',
            $resultado['enviadas'],
            $resultado['pendentes'],
            $resultado['falhadas'],
        ));

        return Command::SUCCESS;
    }
}
