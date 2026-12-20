<?php

declare(strict_types=1);

use Phinx\Seed\AbstractSeed;

final class PortoSeeder extends AbstractSeed
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        $portos = [
            [
                'codigo_un_locode' => 'AOLAD',
                'nome' => 'Porto de Luanda',
                'cidade' => 'Luanda',
                'provincia' => 'Luanda',
                'latitude' => -8.8383000,
                'longitude' => 13.2344000,
                'terminal_passageiros' => 1,
                'terminal_carga' => 1,
                'ativo' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'codigo_un_locode' => 'AOLOB',
                'nome' => 'Porto do Lobito',
                'cidade' => 'Lobito',
                'provincia' => 'Benguela',
                'latitude' => -12.3622000,
                'longitude' => 13.5350000,
                'terminal_passageiros' => 1,
                'terminal_carga' => 1,
                'ativo' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'codigo_un_locode' => 'AOCAB',
                'nome' => 'Porto de Cabinda',
                'cidade' => 'Cabinda',
                'provincia' => 'Cabinda',
                'latitude' => -5.5560000,
                'longitude' => 12.1958000,
                'terminal_passageiros' => 1,
                'terminal_carga' => 1,
                'ativo' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'codigo_un_locode' => 'AOSOY',
                'nome' => 'Porto do Soyo',
                'cidade' => 'Soyo',
                'provincia' => 'Zaire',
                'latitude' => -6.1333000,
                'longitude' => 12.3667000,
                'terminal_passageiros' => 1,
                'terminal_carga' => 1,
                'ativo' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'codigo_un_locode' => 'AONAM',
                'nome' => 'Porto do Namibe',
                'cidade' => 'Namibe',
                'provincia' => 'Namibe',
                'latitude' => -15.1962000,
                'longitude' => 12.1522000,
                'terminal_passageiros' => 1,
                'terminal_carga' => 1,
                'ativo' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'codigo_un_locode' => 'AOPAI',
                'nome' => 'Porto Amboim',
                'cidade' => 'Porto Amboim',
                'provincia' => 'Cuanza Sul',
                'latitude' => -10.7258000,
                'longitude' => 13.7408000,
                'terminal_passageiros' => 1,
                'terminal_carga' => 1,
                'ativo' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'codigo_un_locode' => 'AOKAP',
                'nome' => 'Porto de Kapossoca',
                'cidade' => 'Kapossoca',
                'provincia' => 'Zaire',
                'latitude' => -6.2167000,
                'longitude' => 12.4167000,
                'terminal_passageiros' => 1,
                'terminal_carga' => 0,
                'ativo' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'codigo_un_locode' => 'AOMUS',
                'nome' => 'Porto do Mussulo',
                'cidade' => 'Mussulo',
                'provincia' => 'Luanda',
                'latitude' => -8.9167000,
                'longitude' => 13.0833000,
                'terminal_passageiros' => 1,
                'terminal_carga' => 0,
                'ativo' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        $this->table('portos')->insert($portos)->saveData();
    }
}
