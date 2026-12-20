<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreatePortosTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('portos', ['collation' => 'utf8mb4_unicode_ci', 'signed' => false])
            ->addColumn('codigo_un_locode', 'string', ['limit' => 10, 'null' => true])
            ->addColumn('nome', 'string', ['limit' => 120])
            ->addColumn('cidade', 'string', ['limit' => 120])
            ->addColumn('provincia', 'string', ['limit' => 120, 'null' => true])
            ->addColumn('latitude', 'decimal', ['precision' => 10, 'scale' => 7, 'null' => true])
            ->addColumn('longitude', 'decimal', ['precision' => 10, 'scale' => 7, 'null' => true])
            ->addColumn('terminal_passageiros', 'boolean', ['default' => true])
            ->addColumn('terminal_carga', 'boolean', ['default' => true])
            ->addColumn('ativo', 'boolean', ['default' => true])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['codigo_un_locode'], ['unique' => true, 'name' => 'idx_portos_codigo_un_locode_unique'])
            ->addIndex(['cidade'], ['name' => 'idx_portos_cidade'])
            ->addIndex(['ativo'], ['name' => 'idx_portos_ativo'])
            ->create();
    }
}
