<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateBagagensTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('bagagens', ['collation' => 'utf8mb4_unicode_ci', 'signed' => false])
            ->addColumn('passagem_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('tipo', 'string', ['limit' => 30, 'default' => 'mala'])
            ->addColumn('peso_kg', 'decimal', ['precision' => 6, 'scale' => 2, 'default' => 0])
            ->addColumn('dimensoes', 'string', ['limit' => 60, 'null' => true])
            ->addColumn('etiqueta_rfid', 'string', ['limit' => 60, 'null' => true])
            ->addColumn('status', 'string', ['limit' => 30, 'default' => 'registrada'])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['passagem_id'], ['name' => 'idx_bagagens_passagem'])
            ->addIndex(['etiqueta_rfid'], ['unique' => true, 'name' => 'uq_bagagens_rfid'])
            ->addForeignKey('passagem_id', 'passagens', 'id', [
                'delete' => 'CASCADE',
                'update' => 'NO_ACTION',
                'constraint' => 'fk_bagagens_passagem',
            ])
            ->create();
    }
}
