<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateViagensTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('viagens', ['collation' => 'utf8mb4_unicode_ci', 'signed' => false])
            ->addColumn('codigo', 'string', ['limit' => 30])
            ->addColumn('navio_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('porto_origem_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('porto_destino_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('data_partida', 'datetime', ['null' => false])
            ->addColumn('data_chegada_prevista', 'datetime', ['null' => true])
            ->addColumn('data_chegada_real', 'datetime', ['null' => true])
            ->addColumn('status', 'string', ['limit' => 30, 'default' => 'programada'])
            ->addColumn('tarifa_economica_centavos', 'integer', ['signed' => false, 'default' => 0])
            ->addColumn('tarifa_executiva_centavos', 'integer', ['signed' => false, 'null' => true])
            ->addColumn('observacoes', 'text', ['null' => true])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['codigo'], ['unique' => true, 'name' => 'uq_viagens_codigo'])
            ->addIndex(['navio_id'], ['name' => 'idx_viagens_navio'])
            ->addIndex(['porto_origem_id'], ['name' => 'idx_viagens_origem'])
            ->addIndex(['porto_destino_id'], ['name' => 'idx_viagens_destino'])
            ->addIndex(['data_partida'], ['name' => 'idx_viagens_data_partida'])
            ->addIndex(['status'], ['name' => 'idx_viagens_status'])
            ->addForeignKey('navio_id', 'navios', 'id', [
                'delete' => 'RESTRICT',
                'update' => 'NO_ACTION',
                'constraint' => 'fk_viagens_navio',
            ])
            ->addForeignKey('porto_origem_id', 'portos', 'id', [
                'delete' => 'RESTRICT',
                'update' => 'NO_ACTION',
                'constraint' => 'fk_viagens_origem',
            ])
            ->addForeignKey('porto_destino_id', 'portos', 'id', [
                'delete' => 'RESTRICT',
                'update' => 'NO_ACTION',
                'constraint' => 'fk_viagens_destino',
            ])
            ->create();
    }
}
