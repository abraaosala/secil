<?php

declare(strict_types=1);

use Phinx\Seed\AbstractSeed;

final class RolesAndPermissionsSeeder extends AbstractSeed
{
    public function getDependencies(): array
    {
        return [];
    }

    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        $roles = [
            ['name' => 'admin', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'operacoes', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'balcao_checkin', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'capitao', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'apoio_terminal', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'financeiro', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now],
        ];

        // Insert roles (idempotent)
        $rolesTable = $this->table('roles');
        foreach ($roles as $role) {
            $exists = $this->fetchRow(
                sprintf("SELECT id FROM roles WHERE name = '%s' AND guard_name = '%s'", $role['name'], $role['guard_name'])
            );
            if (! $exists) {
                $rolesTable->insert($role)->saveData();
            }
        }

        // Minimal permission set (expand per phase)
        $permissions = [
            'passageiros.ver',
            'passageiros.criar',
            'passageiros.editar',
            'reservas.ver',
            'reservas.criar',
            'reservas.confirmar',
            'checkin.executar',
            'checkin.ver_lista_bordo',
            'relatorio_bordo.gerar',
            'navios.ver',
            'navios.editar',
            'viagens.ver',
            'viagens.editar',
            'tripulacao.ver',
            'tripulacao.editar',
            'dashboard.ver',
        ];

        $permsTable = $this->table('permissions');
        foreach ($permissions as $perm) {
            $exists = $this->fetchRow(
                sprintf("SELECT id FROM permissions WHERE name = '%s' AND guard_name = 'web'", $perm)
            );
            if (! $exists) {
                $permsTable->insert([
                    'name' => $perm,
                    'guard_name' => 'web',
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->saveData();
            }
        }
    }
}
