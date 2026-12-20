<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateTripulacaoEmbarcadaTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('tripulacao_embarcada', ['collation' => 'utf8mb4_unicode_ci', 'signed' => false])
            ->addColumn('viagem_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('navio_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('cargo', 'string', ['limit' => 60])
            ->addColumn('nome_completo', 'string', ['limit' => 180])
            ->addColumn('numero_registro', 'string', ['limit' => 50, 'null' => true])
            ->addColumn('documento_tipo', 'string', ['limit' => 30, 'null' => true])
            ->addColumn('documento_numero', 'string', ['limit' => 50, 'null' => true])
            ->addColumn('documento_validade', 'date', ['null' => true])
            ->addColumn('validado_inamar', 'boolean', ['default' => false])
            ->addColumn('validado_em', 'datetime', ['null' => true])
            ->addColumn('validado_por', 'string', ['limit' => 180, 'null' => true])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['viagem_id'], ['name' => 'idx_tripulacao_embarcada_viagem'])
            ->addIndex(['navio_id'], ['name' => 'idx_tripulacao_embarcada_navio'])
            ->addIndex(['viagem_id', 'cargo'], ['name' => 'idx_tripulacao_embarcada_viagem_cargo'])
            ->addForeignKey('viagem_id', 'viagens', 'id', [
                'delete' => 'CASCADE',
                'update' => 'NO_ACTION',
                'constraint' => 'fk_tripulacao_embarcada_viagem',
            ])
            ->addForeignKey('navio_id', 'navios', 'id', [
                'delete' => 'RESTRICT',
                'update' => 'NO_ACTION',
                'constraint' => 'fk_tripulacao_embarcada_navio',
            ])
            ->create();
    }
}
