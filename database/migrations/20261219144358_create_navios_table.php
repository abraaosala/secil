<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateNaviosTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('navios', ['collation' => 'utf8mb4_unicode_ci', 'signed' => false])
            ->addColumn('nome', 'string', ['limit' => 120])
            ->addColumn('imo', 'string', ['limit' => 7, 'null' => true])
            ->addColumn('bandeira', 'string', ['limit' => 60, 'default' => 'Angola'])
            ->addColumn('tipo', 'string', ['limit' => 40, 'default' => 'ferry'])
            ->addColumn('capacidade_passageiros', 'integer', ['signed' => false, 'default' => 0])
            ->addColumn('capacidade_tripulacao', 'integer', ['signed' => false, 'default' => 0])
            ->addColumn('comprimento_m', 'decimal', ['precision' => 6, 'scale' => 2, 'null' => true])
            ->addColumn('largura_m', 'decimal', ['precision' => 6, 'scale' => 2, 'null' => true])
            ->addColumn('calado_m', 'decimal', ['precision' => 5, 'scale' => 2, 'null' => true])
            ->addColumn('ano_construcao', 'integer', ['signed' => false, 'null' => true])
            ->addColumn('status', 'string', ['limit' => 30, 'default' => 'ativo'])
            ->addColumn('observacoes', 'text', ['null' => true])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['imo'], ['unique' => true, 'name' => 'uq_navios_imo'])
            ->addIndex(['status'], ['name' => 'idx_navios_status'])
            ->addIndex(['tipo'], ['name' => 'idx_navios_tipo'])
            ->create();
    }
}
