<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateNotificationLogsTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('notification_logs', ['collation' => 'utf8mb4_unicode_ci', 'signed' => false])
            ->addColumn('canal', 'string', ['limit' => 20, 'null' => false])
            ->addColumn('template', 'string', ['limit' => 60, 'null' => false])
            ->addColumn('destinatario', 'string', ['limit' => 180, 'null' => false])
            ->addColumn('assunto', 'string', ['limit' => 180, 'null' => true])
            ->addColumn('mensagem', 'text', ['null' => false])
            ->addColumn('status', 'string', ['limit' => 20, 'default' => 'pendente'])
            ->addColumn('modo', 'string', ['limit' => 20, 'default' => 'simulacao'])
            ->addColumn('referencia_tipo', 'string', ['limit' => 40, 'null' => true])
            ->addColumn('referencia_id', 'integer', ['signed' => false, 'null' => true])
            ->addColumn('tentativas', 'integer', ['signed' => false, 'default' => 0])
            ->addColumn('resposta', 'text', ['null' => true])
            ->addColumn('erro', 'text', ['null' => true])
            ->addColumn('enviado_em', 'datetime', ['null' => true])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['status'], ['name' => 'idx_notification_logs_status'])
            ->addIndex(['canal', 'status'], ['name' => 'idx_notification_logs_canal_status'])
            ->addIndex(['referencia_tipo', 'referencia_id'], ['name' => 'idx_notification_logs_referencia'])
            ->addIndex(['created_at'], ['name' => 'idx_notification_logs_created_at'])
            ->create();
    }
}
