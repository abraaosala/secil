<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateNecessidadesEspeciaisTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('necessidades_especiais', ['collation' => 'utf8mb4_unicode_ci', 'signed' => false])
            ->addColumn('passageiro_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('tipo', 'string', ['limit' => 60])
            ->addColumn('descricao', 'text', ['null' => true])
            ->addColumn('assistencia_necessaria', 'boolean', ['default' => false])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['passageiro_id'], ['name' => 'idx_necessidades_passageiro'])
            ->addForeignKey('passageiro_id', 'passageiros', 'id', [
                'delete' => 'CASCADE',
                'update' => 'NO_ACTION',
                'constraint' => 'fk_necessidades_passageiro',
            ])
            ->create();
    }
}
