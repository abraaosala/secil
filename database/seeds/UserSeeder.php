<?php

declare(strict_types=1);

use Phinx\Seed\AbstractSeed;

final class UserSeeder extends AbstractSeed
{
    public function getDependencies(): array
    {
        return ['RolesAndPermissionsSeeder'];
    }

    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        $adminEmail = 'admin@secil.co.ao';

        $admin = $this->fetchRow(
            sprintf("SELECT id FROM user WHERE email = '%s'", $adminEmail)
        );

        if (! $admin) {
            $this->table('user')->insert([
                'name' => 'Administrador',
                'email' => $adminEmail,
                'password' => password_hash('admin123', PASSWORD_BCRYPT),
                'created_at' => $now,
                'updated_at' => $now,
            ])->saveData();

            $admin = $this->fetchRow(
                sprintf("SELECT id FROM user WHERE email = '%s'", $adminEmail)
            );
        }

        $role = $this->fetchRow("SELECT id FROM roles WHERE name = 'admin' AND guard_name = 'web'");

        if ($admin && $role) {
            $modelType = 'App\\Infrastructure\\Persistence\\Eloquent\\Auth\\User';
            $modelId = (int) $admin['id'];
            $roleId = (int) $role['id'];

            $assigned = $this->fetchRow(
                sprintf(
                    "SELECT role_id FROM model_has_roles WHERE role_id = %d AND model_id = %d AND model_type = '%s'",
                    $roleId,
                    $modelId,
                    $modelType
                )
            );

            if (! $assigned) {
                $this->table('model_has_roles')->insert([
                    'role_id' => $roleId,
                    'model_type' => $modelType,
                    'model_id' => $modelId,
                ])->saveData();
            }
        }
    }
}
