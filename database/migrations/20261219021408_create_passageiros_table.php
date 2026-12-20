<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreatePassageirosTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('passageiros', ['collation' => 'utf8mb4_unicode_ci', 'signed' => false])
            ->addColumn('nome_completo', 'string', ['limit' => 180])
            ->addColumn('data_nascimento', 'date', ['null' => true])
            ->addColumn('telefone', 'string', ['limit' => 30, 'null' => true])
            ->addColumn('email', 'string', ['limit' => 180, 'null' => true])
            ->addColumn('nacionalidade', 'string', ['limit' => 60, 'default' => 'Angolana'])
            ->addColumn('necessidades_especiais_json', 'json', ['null' => true])
            ->addColumn('created_at', 'datetime', ['null' => true])
            ->addColumn('updated_at', 'datetime', ['null' => true])
            ->addIndex(['nome_completo'], ['name' => 'idx_passageiros_nome'])
            ->addIndex(['email'], ['name' => 'idx_passageiros_email'])
            ->create();
    }
}
