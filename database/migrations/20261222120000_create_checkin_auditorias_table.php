<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateCheckinAuditoriasTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('checkin_auditorias', ['collation' => 'utf8mb4_unicode_ci', 'signed' => false])
            ->addColumn('passagem_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('viagem_id', 'integer', ['signed' => false, 'null' => true])
            ->addColumn('acao', 'string', ['limit' => 30, 'null' => false])
            ->addColumn('origem', 'string', ['limit' => 20, 'default' => 'terminal'])
            ->addColumn('terminal', 'string', ['limit' => 60, 'null' => true])
            ->addColumn('usuario_id', 'integer', ['signed' => false, 'null' => true])
            ->addColumn('operador', 'string', ['limit' => 180, 'null' => true])
            ->addColumn('status_anterior', 'string', ['limit' => 30, 'null' => true])
            ->addColumn('status_novo', 'string', ['limit' => 30, 'null' => true])
            ->addColumn('documento_id', 'integer', ['signed' => false, 'null' => true])
            ->addColumn('motivo', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('ip', 'string', ['limit' => 45, 'null' => true])
            ->addColumn('metadata_json', 'text', ['null' => true])
            ->addColumn('ocorrido_em', 'datetime', ['null' => false])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['passagem_id'], ['name' => 'idx_checkin_auditorias_passagem'])
            ->addIndex(['viagem_id'], ['name' => 'idx_checkin_auditorias_viagem'])
            ->addIndex(['acao'], ['name' => 'idx_checkin_auditorias_acao'])
            ->addIndex(['terminal'], ['name' => 'idx_checkin_auditorias_terminal'])
            ->addIndex(['ocorrido_em'], ['name' => 'idx_checkin_auditorias_ocorrido_em'])
            ->addForeignKey('passagem_id', 'passagens', 'id', [
                'delete' => 'CASCADE',
                'update' => 'NO_ACTION',
                'constraint' => 'fk_checkin_auditorias_passagem',
            ])
            ->addForeignKey('viagem_id', 'viagens', 'id', [
                'delete' => 'SET NULL',
                'update' => 'NO_ACTION',
                'constraint' => 'fk_checkin_auditorias_viagem',
            ])
            ->create();
    }
}
