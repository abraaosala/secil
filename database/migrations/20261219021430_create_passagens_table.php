<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreatePassagensTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('passagens', ['collation' => 'utf8mb4_unicode_ci', 'signed' => false])
            ->addColumn('reserva_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('passageiro_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('partida_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('classe', 'string', ['limit' => 30])
            ->addColumn('assento_camarote', 'string', ['limit' => 20, 'null' => true])
            ->addColumn('tarifa_id', 'integer', ['signed' => false, 'null' => true])
            ->addColumn('status', 'string', ['limit' => 30, 'default' => 'emitida'])
            ->addColumn('qr_code', 'string', ['limit' => 128])
            ->addColumn('documento_usado_id', 'integer', ['signed' => false, 'null' => true])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['qr_code'], ['unique' => true, 'name' => 'uq_passagens_qr_code'])
            ->addIndex(['passageiro_id', 'partida_id'], ['unique' => true, 'name' => 'uq_passagens_passageiro_partida'])
            ->addIndex(['reserva_id'], ['name' => 'idx_passagens_reserva'])
            ->addIndex(['partida_id'], ['name' => 'idx_passagens_partida'])
            ->addIndex(['status'], ['name' => 'idx_passagens_status'])
            ->addForeignKey('reserva_id', 'reservas', 'id', [
                'delete' => 'CASCADE',
                'update' => 'NO_ACTION',
                'constraint' => 'fk_passagens_reserva',
            ])
            ->addForeignKey('passageiro_id', 'passageiros', 'id', [
                'delete' => 'RESTRICT',
                'update' => 'NO_ACTION',
                'constraint' => 'fk_passagens_passageiro',
            ])
            ->addForeignKey('documento_usado_id', 'documentos_pax', 'id', [
                'delete' => 'SET NULL',
                'update' => 'NO_ACTION',
                'constraint' => 'fk_passagens_documento',
            ])
            ->create();
    }
}
