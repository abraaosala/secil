<?php

declare(strict_types=1);

use Phinx\Seed\AbstractSeed;

final class PassageiroSeeder extends AbstractSeed
{
    public function getDependencies(): array
    {
        return ['PortoSeeder'];
    }

    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        $passageiros = [
            [
                'nome_completo' => 'Maria da Silva Santos',
                'data_nascimento' => '1985-03-15',
                'telefone' => '+244 923 456 789',
                'email' => 'maria.santos@email.com',
                'nacionalidade' => 'Angolana',
                'necessidades_especiais_json' => json_encode([]),
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nome_completo' => 'João Miguel Ferreira',
                'data_nascimento' => '1992-07-22',
                'telefone' => '+244 934 567 890',
                'email' => 'joao.ferreira@email.com',
                'nacionalidade' => 'Angolana',
                'necessidades_especiais_json' => json_encode(['assento_preferencial' => true]),
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nome_completo' => 'Ana Paula Costa',
                'data_nascimento' => '1978-11-08',
                'telefone' => '+244 945 678 901',
                'email' => 'ana.costa@email.com',
                'nacionalidade' => 'Angolana',
                'necessidades_especiais_json' => json_encode([]),
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nome_completo' => 'Pedro Afonso Ndlovu',
                'data_nascimento' => '1995-01-30',
                'telefone' => '+244 956 789 012',
                'email' => 'pedro.ndlovu@email.com',
                'nacionalidade' => 'Angolana',
                'necessidades_especiais_json' => json_encode(['cadeira_rodas' => true]),
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nome_completo' => 'Isabel Cristina Gomes',
                'data_nascimento' => '2000-09-12',
                'telefone' => '+244 967 890 123',
                'email' => 'isabel.gomes@email.com',
                'nacionalidade' => 'Angolana',
                'necessidades_especiais_json' => json_encode([]),
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nome_completo' => 'Carlos Eduardo Mendes',
                'data_nascimento' => '1988-05-18',
                'telefone' => '+244 978 901 234',
                'email' => 'carlos.mendes@email.com',
                'nacionalidade' => 'Angolana',
                'necessidades_especiais_json' => json_encode(['deficiencia_visual' => true]),
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nome_completo' => 'Luísa Fernanda Vieira',
                'data_nascimento' => '1990-12-03',
                'telefone' => '+244 989 012 345',
                'email' => 'luisa.vieira@email.com',
                'nacionalidade' => 'Angolana',
                'necessidades_especiais_json' => json_encode([]),
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nome_completo' => 'Ricardo António Lopes',
                'data_nascimento' => '1982-04-25',
                'telefone' => '+244 990 123 456',
                'email' => 'ricardo.lopes@email.com',
                'nacionalidade' => 'Angolana',
                'necessidades_especiais_json' => json_encode([]),
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        $passageirosTable = $this->table('passageiros');
        $passageirosTable->insert($passageiros)->saveData();

        // Obter IDs inseridos
        $inserted = $this->fetchAll('SELECT id, nome_completo FROM passageiros ORDER BY id');
        $passageiroMap = [];
        foreach ($inserted as $row) {
            $passageiroMap[$row['nome_completo']] = $row['id'];
        }

        // Documentos
        $documentos = [
            [
                'passageiro_id' => $passageiroMap['Maria da Silva Santos'],
                'tipo' => 'bi',
                'numero' => '000123456LA042',
                'data_emissao' => '2020-01-15',
                'data_validade' => '2030-01-15',
                'orgao_emissor' => 'SME',
                'arquivo_path' => null,
                'verificado' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'passageiro_id' => $passageiroMap['Maria da Silva Santos'],
                'tipo' => 'passaporte',
                'numero' => 'N1234567',
                'data_emissao' => '2021-06-10',
                'data_validade' => '2031-06-10',
                'orgao_emissor' => 'SME',
                'arquivo_path' => null,
                'verificado' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'passageiro_id' => $passageiroMap['João Miguel Ferreira'],
                'tipo' => 'bi',
                'numero' => '000789012LB123',
                'data_emissao' => '2019-03-20',
                'data_validade' => '2029-03-20',
                'orgao_emissor' => 'SME',
                'arquivo_path' => null,
                'verificado' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'passageiro_id' => $passageiroMap['Ana Paula Costa'],
                'tipo' => 'bi',
                'numero' => '000345678LD456',
                'data_emissao' => '2018-09-01',
                'data_validade' => '2028-09-01',
                'orgao_emissor' => 'SME',
                'arquivo_path' => null,
                'verificado' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'passageiro_id' => $passageiroMap['Pedro Afonso Ndlovu'],
                'tipo' => 'bi',
                'numero' => '000567890LE789',
                'data_emissao' => '2022-02-14',
                'data_validade' => '2032-02-14',
                'orgao_emissor' => 'SME',
                'arquivo_path' => null,
                'verificado' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'passageiro_id' => $passageiroMap['Isabel Cristina Gomes'],
                'tipo' => 'bi',
                'numero' => '000901234LF012',
                'data_emissao' => '2021-11-30',
                'data_validade' => '2031-11-30',
                'orgao_emissor' => 'SME',
                'arquivo_path' => null,
                'verificado' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'passageiro_id' => $passageiroMap['Carlos Eduardo Mendes'],
                'tipo' => 'bi',
                'numero' => '000234567LG345',
                'data_emissao' => '2020-07-05',
                'data_validade' => '2030-07-05',
                'orgao_emissor' => 'SME',
                'arquivo_path' => null,
                'verificado' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'passageiro_id' => $passageiroMap['Luísa Fernanda Vieira'],
                'tipo' => 'bi',
                'numero' => '000678901LH678',
                'data_emissao' => '2019-12-18',
                'data_validade' => '2029-12-18',
                'orgao_emissor' => 'SME',
                'arquivo_path' => null,
                'verificado' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'passageiro_id' => $passageiroMap['Ricardo António Lopes'],
                'tipo' => 'bi',
                'numero' => '000890123LI901',
                'data_emissao' => '2022-08-22',
                'data_validade' => '2032-08-22',
                'orgao_emissor' => 'SME',
                'arquivo_path' => null,
                'verificado' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        $documentosTable = $this->table('documentos_pax');
        $documentosTable->insert($documentos)->saveData();

        // Necessidades especiais
        $necessidades = [
            [
                'passageiro_id' => $passageiroMap['João Miguel Ferreira'],
                'tipo' => 'assento_preferencial',
                'descricao' => 'Necessita assento preferencial por condição médica',
                'assistencia_necessaria' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'passageiro_id' => $passageiroMap['Pedro Afonso Ndlovu'],
                'tipo' => 'cadeira_rodas',
                'descricao' => 'Usuário de cadeira de rodas - necessita rampa e assento adaptado',
                'assistencia_necessaria' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'passageiro_id' => $passageiroMap['Carlos Eduardo Mendes'],
                'tipo' => 'deficiencia_visual',
                'descricao' => 'Deficiência visual parcial - necessita acompanhamento',
                'assistencia_necessaria' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        $necessidadesTable = $this->table('necessidades_especiais');
        $necessidadesTable->insert($necessidades)->saveData();
    }
}
