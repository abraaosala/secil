<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateWebhookLogsTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('webhook_logs', ['collation' => 'utf8mb4_unicode_ci', 'signed' => false])
            ->addColumn('origem', 'string', ['limit' => 60, 'null' => false])
            ->addColumn('evento_id', 'string', ['limit' => 120, 'null' => true])
            ->addColumn('codigo_reserva', 'string', ['limit' => 32, 'null' => true])
            ->addColumn('metodo', 'string', ['limit' => 10, 'default' => 'POST'])
            ->addColumn('caminho', 'string', ['limit' => 180, 'null' => false])
            ->addColumn('ip', 'string', ['limit' => 45, 'null' => true])
            ->addColumn('status', 'string', ['limit' => 20, 'default' => 'recebido'])
            ->addColumn('http_status', 'integer', ['signed' => false, 'null' => true])
            ->addColumn('payload', 'text', ['null' => true])
            ->addColumn('resposta', 'text', ['null' => true])
            ->addColumn('erro', 'text', ['null' => true])
            ->addColumn('reserva_id', 'integer', ['signed' => false, 'null' => true])
            ->addColumn('passagem_id', 'integer', ['signed' => false, 'null' => true])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['origem', 'status'], ['name' => 'idx_webhook_logs_origem_status'])
            ->addIndex(['evento_id'], ['name' => 'idx_webhook_logs_evento_id'])
            ->addIndex(['codigo_reserva'], ['name' => 'idx_webhook_logs_codigo_reserva'])
            ->addIndex(['created_at'], ['name' => 'idx_webhook_logs_created_at'])
            ->create();
    }
}
