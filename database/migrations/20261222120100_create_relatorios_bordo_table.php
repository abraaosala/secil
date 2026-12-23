<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateRelatoriosBordoTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('relatorios_bordo', ['collation' => 'utf8mb4_unicode_ci', 'signed' => false])
            ->addColumn('viagem_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('codigo', 'string', ['limit' => 80, 'null' => false])
            ->addColumn('versao', 'integer', ['signed' => false, 'default' => 1])
            ->addColumn('status', 'string', ['limit' => 30, 'default' => 'pendente'])
            ->addColumn('payload_json', 'text', ['null' => false])
            ->addColumn('hash_sha256', 'char', ['limit' => 64, 'null' => false])
            ->addColumn('assinatura_sha256', 'char', ['limit' => 64, 'null' => false])
            ->addColumn('gerado_por', 'string', ['limit' => 180, 'null' => true])
            ->addColumn('gerado_em', 'datetime', ['null' => false])
            ->addColumn('enviado_em', 'datetime', ['null' => true])
            ->addColumn('protocolo_inamar', 'string', ['limit' => 100, 'null' => true])
            ->addColumn('resposta_inamar', 'text', ['null' => true])
            ->addColumn('erro_envio', 'text', ['null' => true])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['codigo'], ['unique' => true, 'name' => 'uq_relatorios_bordo_codigo'])
            ->addIndex(['viagem_id'], ['name' => 'idx_relatorios_bordo_viagem'])
            ->addIndex(['status'], ['name' => 'idx_relatorios_bordo_status'])
            ->addIndex(['hash_sha256'], ['name' => 'idx_relatorios_bordo_hash'])
            ->addIndex(['gerado_em'], ['name' => 'idx_relatorios_bordo_gerado_em'])
            ->addForeignKey('viagem_id', 'viagens', 'id', [
                'delete' => 'CASCADE',
                'update' => 'NO_ACTION',
                'constraint' => 'fk_relatorios_bordo_viagem',
            ])
            ->create();
    }
}
