<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateAlertasOperacionaisTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('alertas_operacionais', ['collation' => 'utf8mb4_unicode_ci', 'signed' => false])
            ->addColumn('tipo', 'string', ['limit' => 60, 'null' => false])
            ->addColumn('severidade', 'string', ['limit' => 20, 'default' => 'aviso'])
            ->addColumn('status', 'string', ['limit' => 20, 'default' => 'aberta'])
            ->addColumn('viagem_id', 'integer', ['signed' => false, 'null' => true])
            ->addColumn('passagem_id', 'integer', ['signed' => false, 'null' => true])
            ->addColumn('relatorio_id', 'integer', ['signed' => false, 'null' => true])
            ->addColumn('titulo', 'string', ['limit' => 180, 'null' => false])
            ->addColumn('mensagem', 'text', ['null' => true])
            ->addColumn('resolvida_em', 'datetime', ['null' => true])
            ->addColumn('resolvida_por', 'string', ['limit' => 180, 'null' => true])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['status'], ['name' => 'idx_alertas_operacionais_status'])
            ->addIndex(['tipo'], ['name' => 'idx_alertas_operacionais_tipo'])
            ->addIndex(['viagem_id'], ['name' => 'idx_alertas_operacionais_viagem'])
            ->addIndex(['created_at'], ['name' => 'idx_alertas_operacionais_created_at'])
            ->addForeignKey('viagem_id', 'viagens', 'id', [
                'delete' => 'CASCADE',
                'update' => 'NO_ACTION',
                'constraint' => 'fk_alertas_operacionais_viagem',
            ])
            ->addForeignKey('passagem_id', 'passagens', 'id', [
                'delete' => 'CASCADE',
                'update' => 'NO_ACTION',
                'constraint' => 'fk_alertas_operacionais_passagem',
            ])
            ->addForeignKey('relatorio_id', 'relatorios_bordo', 'id', [
                'delete' => 'SET NULL',
                'update' => 'NO_ACTION',
                'constraint' => 'fk_alertas_operacionais_relatorio',
            ])
            ->create();
    }
}
