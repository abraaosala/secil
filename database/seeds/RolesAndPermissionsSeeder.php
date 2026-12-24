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
        $guard = 'web';

        $roles = [
            'admin',
            'operacoes',
            'balcao_checkin',
            'capitao',
            'apoio_terminal',
            'financeiro',
        ];

        $rolesTable = $this->table('roles');
        foreach ($roles as $name) {
            $exists = $this->fetchRow(
                sprintf("SELECT id FROM roles WHERE name = '%s' AND guard_name = '%s'", $name, $guard)
            );
            if (! $exists) {
                $rolesTable->insert([
                    'name' => $name,
                    'guard_name' => $guard,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->saveData();
            }
        }

        $permissions = [
            'dashboard.ver',
            'passageiros.ver',
            'passageiros.criar',
            'passageiros.editar',
            'passageiros.excluir',
            'passageiros.documentos.verificar',
            'reservas.ver',
            'reservas.criar',
            'reservas.confirmar',
            'reservas.cancelar',
            'reservas.expirar',
            'reservas.partida',
            'passagens.ver',
            'passagens.emitir',
            'passagens.confirmar',
            'passagens.checkin',
            'passagens.checkout',
            'passagens.no_show',
            'passagens.cancelar',
            'passagens.assento',
            'checkin.executar',
            'checkin.ver_lista_bordo',
            'terminal.operar',
            'bagagens.ver',
            'bagagens.criar',
            'bagagens.operar',
            'bagagens.peso',
            'navios.ver',
            'navios.criar',
            'navios.editar',
            'navios.excluir',
            'navios.status',
            'viagens.ver',
            'viagens.criar',
            'viagens.editar',
            'viagens.excluir',
            'viagens.estado',
            'viagens.manifesto.ver',
            'tripulacao.ver',
            'tripulacao.editar',
            'tripulacao.validar',
            'auditoria.ver',
            'relatorio_bordo.ver',
            'relatorio_bordo.gerar',
            'relatorio_bordo.enviar',
            'relatorio_bordo.resposta',
            'relatorio_bordo.processar',
            'relatorio_gerencial.ver',
            'alertas.ver',
            'alertas.resolver',
            'notificacoes.ver',
            'notificacoes.enviar',
            'notificacoes.processar',
            'webhooks.ver',
        ];

        $permsTable = $this->table('permissions');
        foreach ($permissions as $name) {
            $exists = $this->fetchRow(
                sprintf("SELECT id FROM permissions WHERE name = '%s' AND guard_name = '%s'", $name, $guard)
            );
            if (! $exists) {
                $permsTable->insert([
                    'name' => $name,
                    'guard_name' => $guard,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->saveData();
            }
        }

        $grants = [
            'admin' => $permissions,
            'operacoes' => [
                'dashboard.ver',
                'passageiros.ver', 'passageiros.criar', 'passageiros.editar', 'passageiros.documentos.verificar',
                'reservas.ver', 'reservas.criar', 'reservas.confirmar', 'reservas.cancelar', 'reservas.expirar', 'reservas.partida',
                'passagens.ver', 'passagens.emitir', 'passagens.confirmar', 'passagens.checkin', 'passagens.checkout',
                'passagens.no_show', 'passagens.cancelar', 'passagens.assento',
                'checkin.ver_lista_bordo', 'terminal.operar',
                'bagagens.ver', 'bagagens.criar', 'bagagens.operar', 'bagagens.peso',
                'navios.ver', 'navios.editar', 'navios.status',
                'viagens.ver', 'viagens.criar', 'viagens.editar', 'viagens.estado', 'viagens.manifesto.ver',
                'tripulacao.ver', 'tripulacao.editar', 'tripulacao.validar',
                'auditoria.ver',
                'relatorio_bordo.ver', 'relatorio_bordo.gerar', 'relatorio_bordo.enviar',
                'relatorio_bordo.resposta', 'relatorio_bordo.processar',
                'relatorio_gerencial.ver',
                'alertas.ver', 'alertas.resolver',
                'notificacoes.ver', 'notificacoes.enviar', 'notificacoes.processar', 'webhooks.ver',
            ],
            'balcao_checkin' => [
                'dashboard.ver',
                'passageiros.ver', 'passageiros.criar', 'passageiros.editar', 'passageiros.documentos.verificar',
                'reservas.ver',
                'passagens.ver', 'passagens.checkin', 'passagens.checkout', 'passagens.no_show', 'passagens.assento',
                'checkin.executar', 'checkin.ver_lista_bordo', 'terminal.operar',
                'bagagens.ver', 'bagagens.criar', 'bagagens.operar', 'bagagens.peso',
                'viagens.ver', 'viagens.manifesto.ver',
                'auditoria.ver', 'alertas.ver',
            ],
            'capitao' => [
                'dashboard.ver',
                'passagens.ver', 'passagens.checkin', 'passagens.checkout', 'passagens.no_show',
                'checkin.ver_lista_bordo',
                'bagagens.ver',
                'viagens.ver', 'viagens.estado', 'viagens.manifesto.ver',
                'tripulacao.ver', 'tripulacao.validar',
                'auditoria.ver',
                'relatorio_bordo.ver', 'relatorio_bordo.gerar', 'relatorio_bordo.enviar',
                'alertas.ver', 'alertas.resolver',
                'notificacoes.ver', 'notificacoes.enviar', 'notificacoes.processar', 'webhooks.ver',
            ],
            'apoio_terminal' => [
                'dashboard.ver',
                'passageiros.ver',
                'passagens.ver',
                'checkin.executar', 'checkin.ver_lista_bordo', 'terminal.operar',
                'bagagens.ver', 'bagagens.operar',
                'viagens.ver',
                'alertas.ver',
            ],
            'financeiro' => [
                'dashboard.ver',
                'passageiros.ver',
                'reservas.ver',
                'passagens.ver',
                'bagagens.ver',
                'navios.ver',
                'viagens.ver',
                'auditoria.ver',
                'relatorio_bordo.ver',
                'relatorio_gerencial.ver',
            ],
        ];

        $roleIds = [];
        foreach ($this->fetchAll('SELECT id, name FROM roles') as $row) {
            $roleIds[$row['name']] = (int) $row['id'];
        }

        $permissionIds = [];
        foreach ($this->fetchAll('SELECT id, name FROM permissions') as $row) {
            $permissionIds[$row['name']] = (int) $row['id'];
        }

        $pivotTable = $this->table('role_has_permissions');
        foreach ($grants as $roleName => $names) {
            $roleId = $roleIds[$roleName] ?? null;
            if ($roleId === null) {
                continue;
            }

            foreach ($names as $permissionName) {
                $permissionId = $permissionIds[$permissionName] ?? null;
                if ($permissionId === null) {
                    continue;
                }

                $exists = $this->fetchRow(
                    sprintf('SELECT permission_id FROM role_has_permissions WHERE role_id = %d AND permission_id = %d', $roleId, $permissionId)
                );
                if (! $exists) {
                    $pivotTable->insert([
                        'permission_id' => $permissionId,
                        'role_id' => $roleId,
                    ])->saveData();
                }
            }
        }
    }
}
