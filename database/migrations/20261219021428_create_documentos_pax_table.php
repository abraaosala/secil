<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateDocumentosPaxTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('documentos_pax', ['collation' => 'utf8mb4_unicode_ci', 'signed' => false])
            ->addColumn('passageiro_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('tipo', 'string', ['limit' => 30])
            ->addColumn('numero', 'string', ['limit' => 60])
            ->addColumn('data_emissao', 'date', ['null' => true])
            ->addColumn('data_validade', 'date', ['null' => true])
            ->addColumn('orgao_emissor', 'string', ['limit' => 120, 'null' => true])
            ->addColumn('arquivo_path', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('verificado', 'boolean', ['default' => false])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['passageiro_id'], ['name' => 'idx_documentos_pax_passageiro'])
            ->addIndex(['tipo', 'numero'], ['unique' => true, 'name' => 'uq_documentos_pax_tipo_numero'])
            ->addIndex(['data_validade'], ['name' => 'idx_documentos_pax_validade'])
            ->addForeignKey('passageiro_id', 'passageiros', 'id', [
                'delete' => 'CASCADE',
                'update' => 'NO_ACTION',
                'constraint' => 'fk_documentos_pax_passageiro',
            ])
            ->create();
    }
}
