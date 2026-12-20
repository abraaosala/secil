<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateReservasTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('reservas', ['collation' => 'utf8mb4_unicode_ci', 'signed' => false])
            ->addColumn('codigo_reserva', 'string', ['limit' => 16])
            ->addColumn('passageiro_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('partida_id', 'integer', ['signed' => false, 'null' => true])
            ->addColumn('status', 'string', ['limit' => 30, 'default' => 'pendente'])
            ->addColumn('data_reserva', 'datetime', ['null' => false])
            ->addColumn('valor_total_centavos', 'integer', ['signed' => false, 'default' => 0])
            ->addColumn('forma_pagamento', 'string', ['limit' => 40, 'null' => true])
            ->addColumn('expira_em', 'datetime', ['null' => true])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['codigo_reserva'], ['unique' => true, 'name' => 'uq_reservas_codigo'])
            ->addIndex(['passageiro_id'], ['name' => 'idx_reservas_passageiro'])
            ->addIndex(['partida_id'], ['name' => 'idx_reservas_partida'])
            ->addIndex(['status'], ['name' => 'idx_reservas_status'])
            ->addForeignKey('passageiro_id', 'passageiros', 'id', [
                'delete' => 'RESTRICT',
                'update' => 'NO_ACTION',
                'constraint' => 'fk_reservas_passageiro',
            ])
            ->create();
    }
}
