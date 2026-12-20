<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateTripulacaoMinimaTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('tripulacao_minima', ['collation' => 'utf8mb4_unicode_ci', 'signed' => false])
            ->addColumn('navio_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('cargo', 'string', ['limit' => 60])
            ->addColumn('quantidade_minima', 'integer', ['signed' => false, 'default' => 1])
            ->addColumn('obrigatorio_inamar', 'boolean', ['default' => true])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['navio_id'], ['name' => 'idx_tripulacao_minima_navio'])
            ->addIndex(['navio_id', 'cargo'], ['unique' => true, 'name' => 'uq_tripulacao_minima_navio_cargo'])
            ->addForeignKey('navio_id', 'navios', 'id', [
                'delete' => 'CASCADE',
                'update' => 'NO_ACTION',
                'constraint' => 'fk_tripulacao_minima_navio',
            ])
            ->create();
    }
}
