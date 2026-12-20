<?php

declare(strict_types=1);

use Phinx\Seed\AbstractSeed;

final class NavioSeeder extends AbstractSeed
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        $navios = [
            [
                'nome' => 'Kuito',
                'imo' => '9074729',
                'bandeira' => 'Angola',
                'tipo' => 'ferry',
                'capacidade_passageiros' => 350,
                'capacidade_tripulacao' => 25,
                'comprimento_m' => 82.50,
                'largura_m' => 14.20,
                'calado_m' => 4.10,
                'ano_construcao' => 1993,
                'status' => 'ativo',
                'observacoes' => 'Ferry principal Luanda - Lobito',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nome' => 'Cabinda',
                'imo' => '9156771',
                'bandeira' => 'Angola',
                'tipo' => 'ferry',
                'capacidade_passageiros' => 280,
                'capacidade_tripulacao' => 22,
                'comprimento_m' => 76.30,
                'largura_m' => 13.50,
                'calado_m' => 3.90,
                'ano_construcao' => 1996,
                'status' => 'ativo',
                'observacoes' => 'Ferry Luanda - Cabinda - Soyo',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nome' => 'Mussulo',
                'imo' => '9234567',
                'bandeira' => 'Angola',
                'tipo' => 'catamara',
                'capacidade_passageiros' => 150,
                'capacidade_tripulacao' => 12,
                'comprimento_m' => 45.00,
                'largura_m' => 10.50,
                'calado_m' => 2.50,
                'ano_construcao' => 2001,
                'status' => 'ativo',
                'observacoes' => 'Catamarã alta velocidade Luanda - Mussulo',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'nome' => 'Namibe',
                'imo' => '9312345',
                'bandeira' => 'Angola',
                'tipo' => 'ferry',
                'capacidade_passageiros' => 400,
                'capacidade_tripulacao' => 30,
                'comprimento_m' => 95.00,
                'largura_m' => 16.00,
                'calado_m' => 4.50,
                'ano_construcao' => 2005,
                'status' => 'manutencao',
                'observacoes' => 'Em docagem programada',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        $this->table('navios')->insert($navios)->saveData();

        // Requisitos de tripulação mínima por navio (INAMAR)
        $requisitos = [
            // Kuito (id=1) - Ferry grande
            ['navio_id' => 1, 'cargo' => 'comandante', 'quantidade_minima' => 1, 'obrigatorio_inamar' => 1],
            ['navio_id' => 1, 'cargo' => 'imediato', 'quantidade_minima' => 1, 'obrigatorio_inamar' => 1],
            ['navio_id' => 1, 'cargo' => 'chefe_de_maquinas', 'quantidade_minima' => 1, 'obrigatorio_inamar' => 1],
            ['navio_id' => 1, 'cargo' => 'marinheiro', 'quantidade_minima' => 6, 'obrigatorio_inamar' => 1],
            ['navio_id' => 1, 'cargo' => 'motorista', 'quantidade_minima' => 3, 'obrigatorio_inamar' => 1],
            ['navio_id' => 1, 'cargo' => 'cozinheiro', 'quantidade_minima' => 1, 'obrigatorio_inamar' => 0],
            ['navio_id' => 1, 'cargo' => 'taifeiro', 'quantidade_minima' => 2, 'obrigatorio_inamar' => 0],
            ['navio_id' => 1, 'cargo' => 'eletricista', 'quantidade_minima' => 1, 'obrigatorio_inamar' => 1],
            ['navio_id' => 1, 'cargo' => 'enfermeiro', 'quantidade_minima' => 1, 'obrigatorio_inamar' => 0],

            // Cabinda (id=2) - Ferry médio
            ['navio_id' => 2, 'cargo' => 'comandante', 'quantidade_minima' => 1, 'obrigatorio_inamar' => 1],
            ['navio_id' => 2, 'cargo' => 'imediato', 'quantidade_minima' => 1, 'obrigatorio_inamar' => 1],
            ['navio_id' => 2, 'cargo' => 'chefe_de_maquinas', 'quantidade_minima' => 1, 'obrigatorio_inamar' => 1],
            ['navio_id' => 2, 'cargo' => 'marinheiro', 'quantidade_minima' => 5, 'obrigatorio_inamar' => 1],
            ['navio_id' => 2, 'cargo' => 'motorista', 'quantidade_minima' => 2, 'obrigatorio_inamar' => 1],
            ['navio_id' => 2, 'cargo' => 'cozinheiro', 'quantidade_minima' => 1, 'obrigatorio_inamar' => 0],
            ['navio_id' => 2, 'cargo' => 'taifeiro', 'quantidade_minima' => 1, 'obrigatorio_inamar' => 0],

            // Mussulo (id=3) - Catamarã
            ['navio_id' => 3, 'cargo' => 'comandante', 'quantidade_minima' => 1, 'obrigatorio_inamar' => 1],
            ['navio_id' => 3, 'cargo' => 'imediato', 'quantidade_minima' => 1, 'obrigatorio_inamar' => 1],
            ['navio_id' => 3, 'cargo' => 'chefe_de_maquinas', 'quantidade_minima' => 1, 'obrigatorio_inamar' => 1],
            ['navio_id' => 3, 'cargo' => 'marinheiro', 'quantidade_minima' => 3, 'obrigatorio_inamar' => 1],
            ['navio_id' => 3, 'cargo' => 'motorista', 'quantidade_minima' => 2, 'obrigatorio_inamar' => 1],

            // Namibe (id=4) - Ferry grande (em manutenção)
            ['navio_id' => 4, 'cargo' => 'comandante', 'quantidade_minima' => 1, 'obrigatorio_inamar' => 1],
            ['navio_id' => 4, 'cargo' => 'imediato', 'quantidade_minima' => 1, 'obrigatorio_inamar' => 1],
            ['navio_id' => 4, 'cargo' => 'chefe_de_maquinas', 'quantidade_minima' => 1, 'obrigatorio_inamar' => 1],
            ['navio_id' => 4, 'cargo' => 'marinheiro', 'quantidade_minima' => 7, 'obrigatorio_inamar' => 1],
            ['navio_id' => 4, 'cargo' => 'motorista', 'quantidade_minima' => 3, 'obrigatorio_inamar' => 1],
            ['navio_id' => 4, 'cargo' => 'cozinheiro', 'quantidade_minima' => 2, 'obrigatorio_inamar' => 0],
            ['navio_id' => 4, 'cargo' => 'taifeiro', 'quantidade_minima' => 2, 'obrigatorio_inamar' => 0],
            ['navio_id' => 4, 'cargo' => 'eletricista', 'quantidade_minima' => 1, 'obrigatorio_inamar' => 1],
            ['navio_id' => 4, 'cargo' => 'enfermeiro', 'quantidade_minima' => 1, 'obrigatorio_inamar' => 0],
        ];

        $this->table('tripulacao_minima')->insert($requisitos)->saveData();
    }
}
