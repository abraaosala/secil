<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateAuditLogsTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('audit_logs', ['collation' => 'utf8mb4_unicode_ci', 'signed' => false])
            ->addColumn('user_id', 'integer', ['null' => true])
            ->addColumn('action', 'string', ['limit' => 20, 'null' => false])
            ->addColumn('model', 'string', ['limit' => 120, 'null' => false])
            ->addColumn('model_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('old_values', 'text', ['null' => true])
            ->addColumn('new_values', 'text', ['null' => true])
            ->addColumn('ip', 'string', ['limit' => 45, 'null' => true])
            ->addColumn('user_agent', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['model', 'model_id'], ['name' => 'idx_audit_logs_model'])
            ->addIndex(['user_id'], ['name' => 'idx_audit_logs_user'])
            ->addIndex(['action'], ['name' => 'idx_audit_logs_action'])
            ->addIndex(['created_at'], ['name' => 'idx_audit_logs_created_at'])
            ->create();
    }
}
